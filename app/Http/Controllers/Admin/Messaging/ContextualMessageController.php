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

class ContextualMessageController extends Controller
{
    /**
     * GET /portal/messaging/context/messages
     * Ambil pesan untuk context tertentu (context_type + context_id)
     */
    public function messages(Request $request)
    {
        $request->validate([
            'context_type' => 'required|string',
            'context_id'   => 'required|integer',
        ]);

        $conv = $this->findOrCreateConversation(
            $request->context_type,
            $request->context_id
        );

        $messages = Message::where('conversation_id', $conv->id)
            ->with(['sender:id,name', 'replyTo:id,body,sender_id', 'replyTo.sender:id,name', 'reads.user:id,name'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn($m) => [
                'id'          => $m->id,
                'body'        => $m->body,
                'color'       => $m->color,
                'is_pinned'   => $m->is_pinned,
                'created_at'  => $m->created_at->format('d/m/Y H:i'),
                'is_mine'     => $m->sender_id === Auth::id(),
                'sender'      => ['id' => $m->sender->id, 'name' => $m->sender->name],
                'reply_to'    => $m->replyTo ? [
                    'id'     => $m->replyTo->id,
                    'body'   => $m->replyTo->body,
                    'sender' => $m->replyTo->sender?->name ?? '-',
                ] : null,
                'reads'       => $m->reads->map(fn($r) => [
                    'user_id' => $r->user_id,
                    'name'    => $r->user->name ?? '-',
                    'read_at' => $r->read_at->format('d/m H:i'),
                ])->values(),
                'deleted'     => (bool)$m->deleted_at,
            ]);

        // Tandai semua terbaca
        $this->markAllRead($conv->id);

        return response()->json([
            'conversation_id' => $conv->id,
            'messages'        => $messages,
        ]);
    }

    /**
     * POST /portal/messaging/context/send
     * Kirim pesan baru
     */
    public function send(Request $request)
    {
        $request->validate([
            'context_type' => 'required|string',
            'context_id'   => 'required|integer',
            'body'         => 'required|string|max:2000',
            'reply_to_id'  => 'nullable|integer|exists:t_messages,id',
            'color'        => 'nullable|string|max:7',
        ]);

        $conv = $this->findOrCreateConversation(
            $request->context_type,
            $request->context_id
        );

        // Auto-join sender sebagai participant
        ConversationParticipant::firstOrCreate([
            'conversation_id'  => $conv->id,
            'participant_type' => 'user',
            'participant_id'   => Auth::id(),
        ], ['role' => 'member']);

        $message = Message::create([
            'conversation_id' => $conv->id,
            'sender_id'       => Auth::id(),
            'body'            => $request->body,
            'type'            => 'text',
            'reply_to_id'     => $request->reply_to_id,
            'color'           => $request->color,
        ]);

        // Sender otomatis read
        MessageRead::firstOrCreate(
            ['message_id' => $message->id, 'user_id' => Auth::id()],
            ['read_at' => now()]
        );

        $conv->touch();

        try {
            broadcast(new MessageSentBroadcast($message));
        } catch (\Throwable $e) {
            \Log::warning('Broadcast message skipped: ' . $e->getMessage());
        }

        $this->notifyOtherParticipants($conv->id, $request->body, $request->context_type, $request->context_id);

        $message->load(['sender:id,name', 'replyTo:id,body,sender_id', 'replyTo.sender:id,name']);

        return response()->json([
            'id'         => $message->id,
            'body'       => $message->body,
            'color'      => $message->color,
            'is_pinned'  => false,
            'created_at' => $message->created_at->format('d/m/Y H:i'),
            'is_mine'    => true,
            'sender'     => ['id' => Auth::id(), 'name' => Auth::user()->name],
            'reply_to'   => $message->replyTo ? [
                'id'     => $message->replyTo->id,
                'body'   => $message->replyTo->body,
                'sender' => $message->replyTo->sender?->name ?? '-',
            ] : null,
            'reads'      => [['user_id' => Auth::id(), 'name' => Auth::user()->name, 'read_at' => now()->format('d/m H:i')]],
        ], 201);
    }

    /**
     * DELETE /portal/messaging/context/messages/{id}
     */
    public function delete($id)
    {
        $message = Message::where('sender_id', Auth::id())->findOrFail($id);
        $message->delete();
        return response()->json(['message' => 'Pesan dihapus']);
    }

    /**
     * PUT /portal/messaging/context/messages/{id}
     */
    public function update(Request $request, $id)
    {
        $request->validate(['body' => 'required|string|max:2000']);
        $message = Message::where('sender_id', Auth::id())->findOrFail($id);
        $message->update(['body' => $request->body]);
        return response()->json(['body' => $message->body]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * GET /portal/messaging/context/messages/{id}/reads
     * Siapa saja yang sudah baca pesan ini
     */
    public function reads($id)
    {
        $message = Message::findOrFail($id);

        $reads = MessageRead::where('message_id', $message->id)
            ->with('user:id,name')
            ->orderBy('read_at')
            ->get()
            ->map(fn($r) => [
                'user_id' => $r->user_id,
                'name'    => $r->user->name ?? '-',
                'read_at' => $r->read_at->format('d/m H:i'),
            ]);

        return response()->json([
            'total' => $reads->count(),
            'reads' => $reads,
        ]);
    }

    private function findOrCreateConversation(string $contextType, int $contextId): Conversation
    {
        return Conversation::firstOrCreate(
            ['context_type' => $contextType, 'context_id' => $contextId],
            ['type' => 'contextual', 'created_by' => Auth::id()]
        );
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

    private function notifyOtherParticipants(int $convId, string $body, string $contextType, int $contextId): void
    {
        $otherIds = ConversationParticipant::where('conversation_id', $convId)
            ->where('participant_type', 'user')
            ->where('participant_id', '!=', Auth::id())
            ->pluck('participant_id');

        if ($otherIds->isEmpty()) return;

        $users = User::with('employee.division')->whereIn('id', $otherIds)->get();

        foreach ($users as $user) {
            Notification::create([
                'title'          => 'Pesan baru di Diskusi',
                'message'        => Auth::user()->name . ': ' . Str::limit($body, 100),
                'type'           => 'info',
                'redirect_url'   => $this->contextRedirectUrl($contextType, $contextId, $user),
                'from_user_id'   => Auth::id(),
                'to_user_id'     => $user->id,
            ]);
        }
    }

    private function contextRedirectUrl(string $contextType, int $contextId, ?User $user = null): ?string
    {
        if ($contextType === 'App\Models\SampleRequest') {
            if ($user && $user->employee && $user->employee->division) {
                $code = $user->employee->division->code_div;
                if (in_array($code, ['RND', 'R&D'])) {
                    return route('rnd.sample-requests.show', $contextId) . '#diskusi';
                }
            }
            return route('marketing.sample-requests.show', $contextId) . '#diskusi';
        }

        if ($contextType === 'App\Models\SampleDeliveryItem') {
            return route('delivery-note.feedback.show', $contextId) . '#komentar';
        }

        return null;
    }
}
