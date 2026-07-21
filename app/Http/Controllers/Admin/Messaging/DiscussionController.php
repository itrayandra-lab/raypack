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
                        $displayName = $otherPart->name;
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
                    'last_sender' => $lastMsg?->sender?->name ?? null,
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

        $messages = Message::whereIn('id', $sliceIds)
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
                $displayName = $other->name;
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
