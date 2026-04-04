<?php

namespace App\Http\Controllers\Api\Messaging;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageRead;
use App\Models\MessageTag;
use App\Models\ConversationParticipant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    /** GET /api/messaging/conversations/{convId}/messages — ambil pesan */
    public function index(Request $request, $convId)
    {
        $conv = $this->accessibleConversation($convId);

        $messages = Message::where('conversation_id', $conv->id)
            ->with(['sender', 'attachments', 'replyTo.sender', 'taggedUsers', 'reads'])
            ->orderBy('created_at', 'asc')
            ->paginate($request->get('per_page', 50));

        // Tandai semua sebagai terbaca
        $this->markAllRead($conv->id, auth()->id());

        return response()->json($messages);
    }

    /** POST /api/messaging/conversations/{convId}/messages — kirim pesan */
    public function store(Request $request, $convId)
    {
        $request->validate([
            'body'        => 'nullable|string',
            'type'        => 'in:text,file,image,system',
            'reply_to_id' => 'nullable|exists:t_messages,id',
            'color'       => 'nullable|string|size:7',
            'tagged_users'=> 'nullable|array',
            'tagged_users.*' => 'exists:users,id',
        ]);

        if (empty($request->body) && !$request->hasFile('attachment')) {
            return response()->json(['message' => 'Pesan tidak boleh kosong'], 422);
        }

        $conv = $this->accessibleConversation($convId);

        DB::beginTransaction();
        try {
            $message = Message::create([
                'conversation_id' => $conv->id,
                'sender_id'       => auth()->id(),
                'body'            => $request->body,
                'type'            => $request->type ?? 'text',
                'reply_to_id'     => $request->reply_to_id,
                'color'           => $request->color,
            ]);

            // Handle attachment
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $path = $file->store('messaging/attachments', 'public');
                $message->attachments()->create([
                    'file_path'  => $path,
                    'file_name'  => $file->getClientOriginalName(),
                    'mime_type'  => $file->getMimeType(),
                    'size'       => $file->getSize(),
                ]);
                $message->update(['type' => str_starts_with($file->getMimeType(), 'image/') ? 'image' : 'file']);
            }

            // Handle tags
            if ($request->filled('tagged_users')) {
                foreach ($request->tagged_users as $userId) {
                    MessageTag::firstOrCreate(['message_id' => $message->id, 'tagged_user_id' => $userId]);
                    // Auto-add sebagai participant jika belum ada
                    ConversationParticipant::firstOrCreate([
                        'conversation_id'  => $conv->id,
                        'participant_type' => 'user',
                        'participant_id'   => $userId,
                    ], ['role' => 'member']);
                }
            }

            // Sender otomatis read
            MessageRead::firstOrCreate(['message_id' => $message->id, 'user_id' => auth()->id()],
                ['read_at' => now()]);

            // Update conversation updated_at
            $conv->touch();

            DB::commit();
            return response()->json($message->load(['sender', 'attachments', 'replyTo.sender', 'taggedUsers']), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /** PUT /api/messaging/messages/{id} — edit pesan */
    public function update(Request $request, $id)
    {
        $message = Message::where('sender_id', auth()->id())->findOrFail($id);
        $request->validate(['body' => 'required|string']);
        $message->update(['body' => $request->body]);
        return response()->json($message->fresh(['sender', 'attachments', 'replyTo.sender']));
    }

    /** DELETE /api/messaging/messages/{id} — hapus pesan (soft delete) */
    public function destroy($id)
    {
        $message = Message::where('sender_id', auth()->id())->findOrFail($id);
        $message->delete();
        return response()->json(['message' => 'Pesan dihapus']);
    }

    /** PUT /api/messaging/messages/{id}/color — warna pesan */
    public function updateColor(Request $request, $id)
    {
        $request->validate(['color' => 'nullable|string|max:7']);
        $message = $this->findAccessibleMessage($id);
        $message->update(['color' => $request->color]);
        return response()->json(['message' => 'Warna diperbarui', 'color' => $message->color]);
    }

    /** PUT /api/messaging/messages/{id}/pin — pin/unpin pesan */
    public function pin($id)
    {
        $message = $this->findAccessibleMessage($id);
        $isPinned = !$message->is_pinned;
        $message->update([
            'is_pinned' => $isPinned,
            'pinned_by' => $isPinned ? auth()->id() : null,
            'pinned_at' => $isPinned ? now() : null,
        ]);
        return response()->json(['message' => $isPinned ? 'Pesan di-pin' : 'Pin dilepas', 'is_pinned' => $isPinned]);
    }

    /** GET /api/messaging/conversations/{convId}/messages/pinned — list pesan yang di-pin */
    public function pinned($convId)
    {
        $conv = $this->accessibleConversation($convId);
        $messages = Message::where('conversation_id', $conv->id)
            ->where('is_pinned', true)
            ->with(['sender', 'attachments'])
            ->orderByDesc('pinned_at')
            ->get();
        return response()->json($messages);
    }

    /** POST /api/messaging/messages/{id}/read — tandai pesan terbaca */
    public function markRead($id)
    {
        $message = Message::findOrFail($id);
        MessageRead::firstOrCreate(
            ['message_id' => $message->id, 'user_id' => auth()->id()],
            ['read_at' => now()]
        );
        return response()->json(['message' => 'Ditandai terbaca']);
    }

    /** GET /api/messaging/messages/{id}/reads — siapa saja yang sudah baca */
    public function reads($id)
    {
        $message = $this->findAccessibleMessage($id);

        $reads = MessageRead::where('message_id', $message->id)
            ->with(['user:id,name,email'])
            ->orderBy('read_at')
            ->get()
            ->map(fn($r) => [
                'user_id'  => $r->user_id,
                'name'     => $r->user->name ?? '-',
                'email'    => $r->user->email ?? '-',
                'read_at'  => $r->read_at,
            ]);

        return response()->json([
            'message_id'  => $message->id,
            'total_reads' => $reads->count(),
            'reads'       => $reads,
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function accessibleConversation($convId): Conversation
    {
        return Conversation::forUser(auth()->user())->findOrFail($convId);
    }

    private function findAccessibleMessage($id): Message
    {
        $message = Message::findOrFail($id);
        // Pastikan user adalah participant conversation ini
        $this->accessibleConversation($message->conversation_id);
        return $message;
    }

    private function markAllRead($convId, $userId): void
    {
        $unread = Message::where('conversation_id', $convId)
            ->whereDoesntHave('reads', fn($q) => $q->where('user_id', $userId))
            ->pluck('id');

        foreach ($unread as $msgId) {
            MessageRead::firstOrCreate(['message_id' => $msgId, 'user_id' => $userId], ['read_at' => now()]);
        }

        // Update last_read_at di participant
        ConversationParticipant::where('conversation_id', $convId)
            ->where('participant_type', 'user')
            ->where('participant_id', $userId)
            ->update(['last_read_at' => now()]);
    }
}
