<?php

namespace App\Http\Controllers\Admin\Messaging;

use App\Events\MessageSentBroadcast;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\MessageRead;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DiscussionController extends Controller
{
    public function index()
    {
        $page = 'Diskusi';
        return view('pages.admin.messaging.discussion.index', compact('page'));
    }

    public function usersByDivision(Request $request)
    {
        $request->validate(['division_code' => 'required|string|max:50']);

        $users = User::with('employee.division')
            ->where('is_active', true)
            ->whereHas('employee.division', fn($q) => $q->where('code_div', $request->division_code))
            ->when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->orderBy('name')
            ->paginate(10);

        $results = $users->getCollection()->map(fn($user) => [
            'id'   => $user->id,
            'text' => $user->name . ' (' . ($user->employee->division->division_name ?? '-') . ')',
            'name' => $user->name,
        ]);

        return response()->json([
            'results'    => $results,
            'pagination' => ['more' => $users->hasMorePages()],
        ]);
    }

    public function sendActionRequest(Request $request)
    {
        $request->validate([
            'receiver_id'  => 'required|exists:users,id',
            'context_type' => 'required|string',
            'context_id'   => 'required|integer',
            'action_type'  => 'required|string',
            'notes'        => 'required|string|max:2000',
            'detail_id'    => 'nullable|integer',
            'qty_kebutuhan' => 'nullable|numeric',
            'prod_display' => 'nullable|string|max:500',
            'po_number'    => 'nullable|string|max:100',
            'silent'       => 'nullable|in:0,1,true,false',
        ]);

        $myId = Auth::id();
        $receiverId = (int)$request->receiver_id;

        $myConvIds = ConversationParticipant::where('participant_type', 'user')
            ->where('participant_id', $myId)
            ->pluck('conversation_id');

        $receiverConvIds = ConversationParticipant::where('participant_type', 'user')
            ->where('participant_id', $receiverId)
            ->pluck('conversation_id');

        $commonIds = array_intersect($myConvIds->toArray(), $receiverConvIds->toArray());

        $conv = Conversation::whereIn('id', $commonIds)
            ->whereNull('context_type')
            ->first();

        if (!$conv) {
            $conv = Conversation::create([
                'type'       => 'direct',
                'created_by' => $myId,
            ]);

            ConversationParticipant::insert([
                ['conversation_id' => $conv->id, 'participant_type' => 'user', 'participant_id' => $myId, 'role' => 'member', 'joined_at' => now()],
                ['conversation_id' => $conv->id, 'participant_type' => 'user', 'participant_id' => $receiverId, 'role' => 'member', 'joined_at' => now()],
            ]);
        }

        $payload = ['notes' => $request->notes, 'check_id' => (int)$request->context_id];
        if ($request->filled('detail_id')) {
            $payload['detail_id'] = (int)$request->detail_id;
        }
        if ($request->filled('qty_kebutuhan')) {
            $payload['qty_kebutuhan'] = (float)$request->qty_kebutuhan;
        }
        if ($request->filled('prod_display')) {
            $payload['prod_display'] = $request->prod_display;
        }
        if ($request->filled('po_number')) {
            $payload['po_number'] = $request->po_number;
        }
        $payload['function_action'] = 't_purchase_request';
        $payload['note_purchasing'] = 'Pengajuan dari Gudang instruksi PPIC untuk Produk ' . ($request->prod_display ?? '-');

        \App\Models\ChatActionRequest::where('context_type', $request->context_type)
            ->where('context_id', $request->context_id)
            ->where('action_type', $request->action_type)
            ->where('status', 'pending')
            ->when($request->filled('detail_id'), fn($q) =>
                $q->where('payload->detail_id', (int)$request->detail_id)
            )
            ->update(['status' => 'cancelled', 'resolved_at' => now()]);

        $action = \App\Models\ChatActionRequest::create([
            'conversation_id' => $conv->id,
            'context_type'    => $request->context_type,
            'context_id'      => $request->context_id,
            'action_type'     => $request->action_type,
            'status'          => 'pending',
            'payload'         => $payload,
            'requested_by'    => $myId,
        ]);

        $body = "🧾 *Konfirmasi Ketersediaan Bahan*\n\n"
              . $request->notes;

        $message = Message::create([
            'conversation_id' => $conv->id,
            'sender_id'       => $myId,
            'body'            => $body,
            'type'            => 'text',
        ]);

        $action->update(['message_id' => $message->id]);

        MessageRead::firstOrCreate(
            ['message_id' => $message->id, 'user_id' => $myId],
            ['read_at' => now()]
        );

        $conv->touch();

        $actionData = [
            'action_request' => [
                'id'          => $action->id,
                'action_type' => $action->action_type,
                'status'      => $action->status,
                'payload'     => $action->payload,
                'requested_by' => $action->requested_by,
                'requester_name' => Auth::user()->name,
                'can_resolve' => $action->requested_by !== Auth::id(),
                'buttons'     => $this->getActionButtons($action->action_type),
            ],
        ];

        try {
            broadcast(new \App\Events\MessageSentBroadcast($message, $actionData));
        } catch (\Throwable $e) {
            \Log::warning('Broadcast message skipped: ' . $e->getMessage());
        }

        if (!$request->boolean('silent')) {
            $this->notifyOtherParticipants($conv->id, $request->notes);
        }

        return response()->json([
            'success'         => true,
            'conversation_id' => $conv->id,
            'message'         => 'Pesan berhasil dikirim',
        ]);
    }

    public function resolveAction(Request $request)
    {
        $request->validate([
            'action_id' => 'required|integer|exists:t_chat_action_requests,id',
            'response'  => 'required|string|in:available,unavailable,sudah,progress,belum,received',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $action = \App\Models\ChatActionRequest::findOrFail($request->action_id);

        if ($action->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Aksi sudah diproses sebelumnya'], 422);
        }

        if ($action->requested_by === Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Anda tidak bisa merespon aksi sendiri'], 403);
        }

        $actionPayload = $action->payload ?? [];
        $actionPayload['keterangan'] = $request->filled('keterangan') ? trim((string) $request->keterangan) : null;
        $actionPayload['response'] = $request->response;

        $statusMap = [
            'available'   => 'approved',
            'sudah'       => 'approved',
            'progress'    => 'approved',
            'received'    => 'approved',
            'unavailable' => 'rejected',
            'belum'       => 'rejected',
        ];

        $action->update([
            'status'      => $statusMap[$request->response] ?? 'rejected',
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
            'payload'     => $actionPayload,
        ]);

        $cancelQuery = \App\Models\ChatActionRequest::where('context_type', $action->context_type)
            ->where('context_id', $action->context_id)
            ->where('action_type', $action->action_type)
            ->where('status', 'pending');

        $detailId = $action->payload['detail_id'] ?? null;
        if ($detailId) {
            $cancelQuery->where('payload->detail_id', $detailId);
        }

        $cancelQuery->update(['status' => 'cancelled', 'resolved_at' => now()]);

        $isFvKonfirmasi = $action->action_type === 'formulation_verification_message';
        $label = match ($request->response) {
            'available'   => '✅ Ada',
            'unavailable' => '❌ Tidak Ada',
            'sudah'       => '✅ Sudah',
            'progress'    => '⏳ Progress',
            'belum'       => '❌ Belum',
            'received'    => $isFvKonfirmasi ? '✅ Oke, Sudah Saya Konfirmasi' : '✅ Oke, Terima Kasih',
            default       => '✅ Sudah',
        };
        if ($isFvKonfirmasi && $request->response === 'received') {
            $body = "Oke, sudah saya konfirmasi.\n"
                  . "Dikonfirmasi oleh: " . Auth::user()->name;
        } else {
            $body = "Status: {$label}\n"
                  . "Dikonfirmasi oleh: " . Auth::user()->name;
        }

        if ($request->filled('keterangan') && trim((string) $request->keterangan) !== '') {
            $body .= "\nKeterangan: " . trim((string) $request->keterangan);
        }

        $message = Message::create([
            'conversation_id' => $action->conversation_id,
            'sender_id'       => Auth::id(),
            'body'            => $body,
            'type'            => 'text',
            'reply_to_id'     => $action->message_id,
        ]);

        MessageRead::firstOrCreate(
            ['message_id' => $message->id, 'user_id' => Auth::id()],
            ['read_at' => now()]
        );

        $action->conversation->touch();

        try {
            broadcast(new \App\Events\MessageSentBroadcast($message));
        } catch (\Throwable $e) {
            \Log::warning('Broadcast resolve message skipped: ' . $e->getMessage());
        }

        $statusText = match ($request->response) {
            'available'   => 'Bahan tersedia',
            'unavailable' => 'Bahan tidak tersedia',
            'sudah'       => 'Permintaan prototype sudah dicek',
            'progress'    => 'Permintaan prototype masih dalam progress',
            'belum'       => 'Permintaan prototype belum dicek',
            'received'    => $isFvKonfirmasi ? 'Oke, sudah saya konfirmasi' : 'Pesan sudah diterima',
            default       => 'Konfirmasi diterima',
        };

        return response()->json([
            'success' => true,
            'message' => 'Konfirmasi diterima: ' . $statusText,
        ]);
    }

    public function actionRequestStatus(Request $request)
    {
        $request->validate([
            'context_type' => 'required|string',
            'context_id'   => 'required|integer',
            'detail_id'    => 'nullable|integer',
        ]);

        $query = \App\Models\ChatActionRequest::with(['requester:id,name', 'resolver:id,name'])
            ->where('context_type', $request->context_type)
            ->where('context_id', $request->context_id);

        if ($request->filled('detail_id')) {
            $query->where('payload->detail_id', (int)$request->detail_id);
        }

        $actions = $query->orderBy('created_at', 'desc')->get()->map(fn($a) => [
            'id'          => $a->id,
            'status'      => $a->status,
            'requester_name' => $a->requester->name ?? '-',
            'resolved_by_name' => $a->resolver?->name ?? null,
            'resolved_at' => $a->resolved_at ? $a->resolved_at->format('d/m/Y H:i') : null,
            'created_at'  => $a->created_at->format('d/m/Y H:i'),
            'notes'       => $a->payload['notes'] ?? '',
            'keterangan'  => $a->payload['keterangan'] ?? null,
        ]);

        return response()->json(['actions' => $actions]);
    }

    public function contacts(Request $request)
    {
        $search = $request->input('search');

        $users = User::with('employee.division')
            ->where('is_active', true)
            // ->where('id', '!=', auth()->id())
            ->when($search, function ($q) use ($search) {
                $q->where(function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10);

        $users->getCollection()->transform(function ($user) {
            $avatarUrl = null;
            $initials = strtoupper(implode('', array_map(fn($w) => substr($w, 0, 1), explode(' ', $user->name))));

            $avatarPath = null;
            if ($user->employee && $user->employee->avatar) {
                $avatarPath = $user->employee->avatar;
            } elseif ($user->avatar) {
                $avatarPath = 'storage/' . $user->avatar;
            }

            if ($avatarPath) {
                $diskPath = preg_replace('#^storage/#', '', $avatarPath);
                if (\Storage::disk('public')->exists($diskPath)) {
                    $avatarUrl = asset($avatarPath);
                }
            }

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $avatarUrl,
                'initials' => substr($initials, 0, 2),
                'division' => $user->division_name ?? '-',
            ];
        });

        return response()->json($users);
    }

    public function conversations()
    {
        $user = Auth::user();
        $userId = $user->id;

        // Auto-create self-chat jika belum ada
        $selfConv = Conversation::whereNull('context_type')
            ->whereHas('participants', function ($q) use ($userId) {
                $q->where('participant_type', 'user')->where('participant_id', $userId);
            })
            ->whereDoesntHave('participants', function ($q) use ($userId) {
                $q->where('participant_id', '!=', $userId);
            })
            ->first();

        if (!$selfConv) {
            $selfConv = Conversation::create([
                'type' => 'direct',
                'name' => $user->name . ' (catatan)',
                'created_by' => $userId,
            ]);
            ConversationParticipant::create([
                'conversation_id' => $selfConv->id,
                'participant_type' => 'user',
                'participant_id' => $userId,
                'role' => 'member',
                'joined_at' => now(),
            ]);
        }

        $convIds = ConversationParticipant::where('participant_type', 'user')
            ->where('participant_id', $userId)
            ->pluck('conversation_id');

        $conversations = Conversation::with('latestMessage.sender:id,name')
            ->whereIn('id', $convIds)
            ->whereNull('context_type')
            ->orderByDesc('updated_at')
            ->get()
            ->map(function ($conv) use ($userId, $user) {
                $otherPart = ConversationParticipant::where('conversation_id', $conv->id)
                    ->where('participant_id', '!=', $userId)
                    ->where('participant_type', 'user')
                    ->first()?->participantModel;

                // Self-chat: hanya 1 participant (user sendiri)
                $isSelfChat = !$otherPart && ConversationParticipant::where('conversation_id', $conv->id)->count() === 1;

                $isUser = $otherPart instanceof \App\Models\User;
                $displayName = $conv->name;

                if (!$displayName) {
                    if ($isUser) {
                        $displayName = $conv->context_type ? $this->shortenName($otherPart->name) : $otherPart->name;
                    } else {
                        $displayName = 'Percakapan';
                    }
                }

                $lastMsg = $conv->latestMessage;
                $unread = Message::where('conversation_id', $conv->id)
                    ->where('sender_id', '!=', $userId)
                    ->whereDoesntHave('reads', fn($q) => $q->where('user_id', $userId))
                    ->count();

                return [
                    'id' => $conv->id,
                    'name' => $displayName,
                    'other_user_id' => $isSelfChat ? $userId : ($isUser ? $otherPart->id : null),
                    'avatar' => $isSelfChat ? $this->getAvatarUrl($user) : ($isUser ? $this->getAvatarUrl($otherPart) : null),
                    'initials' => $isSelfChat ? $this->getInitials($user->name) : ($isUser ? $this->getInitials($otherPart->name) : '?'),
                    'last_message' => $lastMsg ? Str::limit($lastMsg->body, 60) : null,
                    'last_sender' => $lastMsg && $lastMsg->sender ? ($conv->context_type ? $this->shortenName($lastMsg->sender->name) : $lastMsg->sender->name) : null,
                    'last_time' => $lastMsg ? $this->formatTimeAgo($lastMsg->created_at) : null,
                    'unread' => $unread,
                    'is_self' => $isSelfChat,

                ];
            });

        return response()->json($conversations);
    }

    public function showConversation($id, Request $request)
    {
        $conv = Conversation::findOrFail($id);

        $perPage = (int)$request->input('per_page', 20);
        $page = (int)$request->input('page', 1);

        // Hitung offset: ambil dari oldest ke newest, tapi paginasi dari yang terbaru
        $total = Message::where('conversation_id', $conv->id)->count();

        // Ambil data dari oldest → newest, potong sesuai page
        $allIds = Message::where('conversation_id', $conv->id)
            ->orderBy('created_at', 'asc')
            ->pluck('id');

        // Page 1 = 20 latest, page 2 = 20 previous, etc
        $offset = max(0, $total - ($page * $perPage));
        $limit = $perPage;

        $sliceIds = $allIds->slice($offset, $limit);

        $allActions = \App\Models\ChatActionRequest::with(['requester:id,name', 'resolver:id,name'])
            ->where('conversation_id', $conv->id)
            ->get()
            ->map(fn($a) => [
                'id'          => $a->id,
                'message_id'  => $a->message_id,
                'action_type' => $a->action_type,
                'status'      => $a->status,
                'payload'     => $a->payload,
                'requested_by' => $a->requested_by,
                'requester_name' => $a->requester->name ?? '-',
                'resolved_by_name' => $a->resolver?->name ?? null,
                'resolved_at' => $a->resolved_at ? $a->resolved_at->format('d/m/Y H:i') : null,
                'can_resolve' => $a->requested_by !== Auth::id() && $a->status === 'pending',
                'buttons'     => $a->status === 'pending' ? $this->getActionButtons($a->action_type) : [],
            ]);

        $messages = Message::whereIn('id', $sliceIds)
            ->with(['sender:id,name', 'replyTo:id,body,sender_id', 'replyTo.sender:id,name', 'reads.user:id,name'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($m) use ($allActions) {
                $actionRequest = null;
                foreach ($allActions as $a) {
                    if ($a['message_id'] && $a['message_id'] === $m->id) {
                        $actionRequest = $a;
                        break;
                    }
                    $notes = $a['payload']['notes'] ?? '';
                    if (!$a['message_id'] && $notes && str_contains($m->body, $notes)) {
                        $actionRequest = $a;
                        break;
                    }
                }
                return [
                    'id' => $m->id,
                    'body' => $m->body,
                    'created_at' => $m->created_at->format('d/m/Y H:i'),
                    'is_mine' => $m->sender_id === Auth::id(),
                    'sender' => ['id' => $m->sender_id, 'name' => $m->sender->name],
                    'reply_to' => $m->replyTo ? [
                        'id' => $m->replyTo->id,
                        'body' => $m->replyTo->body,
                        'sender' => $m->replyTo->sender?->name ?? '-',
                    ] : null,
                    'reads' => $m->reads->map(fn($r) => [
                        'user_id' => $r->user_id,
                        'name' => $r->user->name ?? '-',
                        'read_at' => $r->read_at->format('d/m H:i'),
                    ])->values(),
                    'action_request' => $actionRequest,
                ];
            });

        $hasMore = $offset > 0;
        $nextPage = $hasMore ? $page + 1 : null;

        $this->markAllRead($conv->id);

        $other = ConversationParticipant::where('conversation_id', $conv->id)
            ->where('participant_type', 'user')
            ->where('participant_id', '!=', Auth::id())
            ->first()?->participantModel;

        $isSelfChat = !$other && ConversationParticipant::where('conversation_id', $conv->id)->count() === 1;
        $isUser = $other instanceof \App\Models\User;
        $displayName = $conv->name;
        if (!$displayName) {
            if ($isSelfChat) {
                $displayName = Auth::user()->name . ' (catatan)';
            } elseif ($isUser) {
                $displayName = $conv->context_type ? $this->shortenName($other->name) : $other->name;
            } else {
                $displayName = 'Percakapan';
            }
        }

        $userModel = $isSelfChat ? Auth::user() : $other;

        return response()->json([
            'conversation' => [
                'id' => $conv->id,
                'name' => $displayName,
                'other_user_id' => $isSelfChat ? Auth::id() : ($isUser ? $other->id : null),
                'avatar' => $userModel ? $this->getAvatarUrl($userModel) : null,
                'initials' => $userModel ? $this->getInitials($userModel->name) : '?',
            ],
            'messages' => $messages,
            'has_more' => $hasMore,
            'next_page' => $nextPage,
            'total' => $total,
        ]);
    }

    public function searchMessages(Request $request, $id)
    {
        $conv = Conversation::findOrFail($id);

        $request->validate(['q' => 'required|string|max:200']);
        $q = $request->input('q');

        $messages = Message::where('conversation_id', $conv->id)
            ->where('body', 'like', "%{$q}%")
            ->with(['sender:id,name', 'replyTo:id,body,sender_id', 'replyTo.sender:id,name', 'reads.user:id,name'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn($m) => [
                'id' => $m->id,
                'body' => $m->body,
                'created_at' => $m->created_at->format('d/m/Y H:i'),
                'is_mine' => $m->sender_id === Auth::id(),
                'sender' => ['id' => $m->sender_id, 'name' => $m->sender->name],
                'reply_to' => $m->replyTo ? [
                    'id' => $m->replyTo->id,
                    'body' => $m->replyTo->body,
                    'sender' => $m->replyTo->sender?->name ?? '-',
                ] : null,
                'reads' => $m->reads->map(fn($r) => [
                    'user_id' => $r->user_id,
                    'name' => $r->user->name ?? '-',
                    'read_at' => $r->read_at->format('d/m H:i'),
                ])->values(),
            ]);

        return response()->json([
            'messages' => $messages,
            'total' => $messages->count(),
        ]);
    }

    public function startConversation(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $otherId = (int)$request->user_id;
        $myId = Auth::id();



        $myConvIds = ConversationParticipant::where('participant_type', 'user')
            ->where('participant_id', $myId)
            ->pluck('conversation_id');

        $conv = Conversation::whereNull('context_type')
            ->whereIn('id', $myConvIds)
            ->whereHas('participants', function ($q) use ($otherId) {
                $q->where('participant_type', 'user')->where('participant_id', $otherId);
            })
            ->first();

        if (!$conv) {
            $conv = Conversation::create([
                'type' => 'direct',
                'created_by' => $myId,
            ]);

            ConversationParticipant::insert([
                ['conversation_id' => $conv->id, 'participant_type' => 'user', 'participant_id' => $myId, 'role' => 'member', 'joined_at' => now()],
                ['conversation_id' => $conv->id, 'participant_type' => 'user', 'participant_id' => $otherId, 'role' => 'member', 'joined_at' => now()],
            ]);
        }

        return response()->json(['id' => $conv->id]);
    }

    public function sendMessage(Request $request, $id)
    {
        $conv = Conversation::findOrFail($id);

        $request->validate([
            'body' => 'required|string|max:2000',
            'reply_to_id' => 'nullable|integer|exists:t_messages,id',
        ]);

        ConversationParticipant::firstOrCreate([
            'conversation_id' => $conv->id,
            'participant_type' => 'user',
            'participant_id' => Auth::id(),
        ], ['role' => 'member', 'joined_at' => now()]);

        $message = Message::create([
            'conversation_id' => $conv->id,
            'sender_id' => Auth::id(),
            'body' => $request->body,
            'type' => 'text',
            'reply_to_id' => $request->reply_to_id,
        ]);

        MessageRead::firstOrCreate(
            ['message_id' => $message->id, 'user_id' => Auth::id()],
            ['read_at' => now()]
        );

        $this->markAllRead($conv->id);
        $conv->touch();

        try {
            broadcast(new MessageSentBroadcast($message));
        } catch (\Throwable $e) {
            \Log::warning('Broadcast message skipped: ' . $e->getMessage());
        }

        $this->notifyOtherParticipants($conv->id, $request->body);

        $message->load(['sender:id,name', 'replyTo:id,body,sender_id', 'replyTo.sender:id,name']);

        return response()->json([
            'id' => $message->id,
            'body' => $message->body,
            'created_at' => $message->created_at->format('d/m/Y H:i'),
            'is_mine' => true,
            'sender' => ['id' => Auth::id(), 'name' => Auth::user()->name],
            'reply_to' => $message->replyTo ? [
                'id' => $message->replyTo->id,
                'body' => $message->replyTo->body,
                'sender' => $message->replyTo->sender?->name ?? '-',
            ] : null,
            'reads' => [['user_id' => Auth::id(), 'name' => Auth::user()->name, 'read_at' => now()->format('d/m H:i')]],
        ], 201);
    }

    public function markAsRead($id)
    {
        $conv = Conversation::findOrFail($id);
        $this->markAllRead($conv->id);
        return response()->json(['success' => true]);
    }

    private function markAllRead(int $convId): void
    {
        $unread = Message::where('conversation_id', $convId)
            ->whereDoesntHave('reads', fn($q) => $q->where('user_id', Auth::id()))
            ->pluck('id');

        foreach ($unread as $msgId) {
            MessageRead::firstOrCreate(
                ['message_id' => $msgId, 'user_id' => Auth::id()],
                ['read_at' => now()]
            );
        }
    }

    private function notifyOtherParticipants(int $convId, string $body): void
    {
        $otherIds = ConversationParticipant::where('conversation_id', $convId)
            ->where('participant_type', 'user')
            ->where('participant_id', '!=', Auth::id())
            ->pluck('participant_id');

        if ($otherIds->isEmpty()) return;

        foreach ($otherIds as $uid) {
            Notification::create([
                'title' => 'Pesan baru',
                'message' => Auth::user()->name . ': ' . Str::limit($body, 100),
                'type' => 'info',
                'redirect_url' => route('discussion.index', ['conv' => $convId]),
                'from_user_id' => Auth::id(),
                'to_user_id' => $uid,
            ]);
        }
    }

    private function getAvatarUrl(?User $user): ?string
    {
        if (!$user) return null;
        $avatarPath = null;
        if ($user->employee && $user->employee->avatar) {
            $avatarPath = $user->employee->avatar;
        } elseif ($user->avatar) {
            $avatarPath = 'storage/' . $user->avatar;
        }
        if ($avatarPath) {
            $diskPath = preg_replace('#^storage/#', '', $avatarPath);
            if (\Storage::disk('public')->exists($diskPath)) {
                return asset($avatarPath);
            }
        }
        return null;
    }

    private function getInitials(string $name): string
    {
        return substr(strtoupper(implode('', array_map(fn($w) => substr($w, 0, 1), explode(' ', $name)))), 0, 2);
    }

    public function deleteMessage($id)
    {
        $message = Message::where('sender_id', Auth::id())->findOrFail($id);
        $message->delete();
        return response()->json(['message' => 'Pesan dihapus']);
    }

    private function getActionButtons(string $actionType): array
    {
        return match ($actionType) {
            'warehouse_material_check' => [
                ['key' => 'available', 'label' => 'Ada', 'style' => 'success'],
                ['key' => 'unavailable', 'label' => 'Tidak Ada', 'style' => 'danger'],
            ],
            'prototype_rnd_confirmation' => [
                ['key' => 'sudah', 'label' => 'Sudah', 'style' => 'success'],
                ['key' => 'progress', 'label' => 'Progress', 'style' => 'info'],
                ['key' => 'belum', 'label' => 'Belum', 'style' => 'danger'],
            ],
            'formulation_verification_message' => [
                ['key' => 'received', 'label' => 'Oke, Terima Kasih', 'style' => 'success'],
            ],
            default => [],
        };
    }

    private function shortenName(string $name): string
    {
        $parts = explode(' ', trim($name));
        if (count($parts) <= 1) return $name;
        $first = array_shift($parts);
        $initials = '';
        foreach ($parts as $p) {
            $initials .= strtoupper(substr($p, 0, 1));
        }
        return $first . ' ' . $initials;
    }

    private function formatTimeAgo($date): string
    {
        $diffInMinutes = now()->diffInMinutes($date);

        if ($diffInMinutes < 2) {
            return 'Baru saja';
        }

        if ($diffInMinutes < 60) {
            return $diffInMinutes . ' menit lalu';
        }

        $diffInHours = now()->diffInHours($date);
        if ($diffInHours < 24) {
            return $diffInHours . ' jam lalu';
        }

        $diffInDays = now()->diffInDays($date);
        if ($diffInDays < 7) {
            return $diffInDays . ' hari lalu';
        }

        return $date->format('d/m/Y');
    }
}
