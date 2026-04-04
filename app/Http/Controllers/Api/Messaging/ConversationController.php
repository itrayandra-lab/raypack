<?php

namespace App\Http\Controllers\Api\Messaging;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationController extends Controller
{
    /** GET /api/messaging/conversations — list conversation milik user login */
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = Conversation::forUser($user)
            ->with(['latestMessage.sender', 'participants'])
            ->withCount(['messages as unread_count' => function ($q) use ($user) {
                $q->whereDoesntHave('reads', fn($r) => $r->where('user_id', $user->id));
            }])
            ->orderByDesc('updated_at');

        if ($request->filled('context_type') && $request->filled('context_id')) {
            $query->forContext($request->context_type, $request->context_id);
        } elseif ($request->boolean('global')) {
            $query->global();
        }

        return response()->json($query->get());
    }

    /** POST /api/messaging/conversations — buat conversation baru */
    public function store(Request $request)
    {
        $request->validate([
            'type'         => 'required|in:direct,group,broadcast,contextual',
            'name'         => 'nullable|string|max:255',
            'color'        => 'nullable|string|size:7',
            'context_type' => 'nullable|string',
            'context_id'   => 'nullable|integer',
            'participants' => 'required|array|min:1',
            'participants.*.type' => 'required|in:user,division',
            'participants.*.id'   => 'required|integer',
        ]);

        DB::beginTransaction();
        try {
            $conv = Conversation::create([
                'type'         => $request->type,
                'name'         => $request->name,
                'color'        => $request->color,
                'context_type' => $request->context_type,
                'context_id'   => $request->context_id,
                'created_by'   => auth()->id(),
            ]);

            // Tambah creator sebagai admin
            ConversationParticipant::create([
                'conversation_id'  => $conv->id,
                'participant_type' => 'user',
                'participant_id'   => auth()->id(),
                'role'             => 'admin',
            ]);

            // Tambah participants lain
            foreach ($request->participants as $p) {
                if ($p['type'] === 'user' && $p['id'] == auth()->id()) continue;
                ConversationParticipant::firstOrCreate([
                    'conversation_id'  => $conv->id,
                    'participant_type' => $p['type'],
                    'participant_id'   => $p['id'],
                ], ['role' => 'member']);
            }

            DB::commit();
            return response()->json($conv->load('participants'), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /** GET /api/messaging/conversations/{id} — detail conversation */
    public function show($id)
    {
        $conv = $this->findAccessible($id);
        return response()->json($conv->load(['participants', 'messages.sender', 'messages.attachments', 'messages.replyTo.sender']));
    }

    /** PUT /api/messaging/conversations/{id}/color — ubah warna */
    public function updateColor(Request $request, $id)
    {
        $request->validate(['color' => 'required|string|size:7']);
        $conv = $this->findAccessible($id);
        $conv->update(['color' => $request->color]);
        return response()->json(['message' => 'Warna diperbarui', 'color' => $conv->color]);
    }

    /** PUT /api/messaging/conversations/{id}/pin — pin/unpin conversation */
    public function pin($id)
    {
        $conv = $this->findAccessible($id);
        $isPinned = !$conv->is_pinned;
        $conv->update([
            'is_pinned' => $isPinned,
            'pinned_by' => $isPinned ? auth()->id() : null,
            'pinned_at' => $isPinned ? now() : null,
        ]);
        return response()->json(['message' => $isPinned ? 'Conversation di-pin' : 'Pin dilepas', 'is_pinned' => $isPinned]);
    }

    /** DELETE /api/messaging/conversations/{id} — hapus conversation */
    public function destroy($id)
    {
        $conv = $this->findAccessible($id);
        $conv->delete();
        return response()->json(['message' => 'Conversation dihapus']);
    }

    /** GET /api/messaging/conversations/context — cari/buat conversation untuk context tertentu */
    public function findOrCreateContext(Request $request)
    {
        $request->validate([
            'context_type' => 'required|string',
            'context_id'   => 'required|integer',
        ]);

        $conv = Conversation::forContext($request->context_type, $request->context_id)->first();

        if (!$conv) {
            $conv = Conversation::create([
                'type'         => 'contextual',
                'context_type' => $request->context_type,
                'context_id'   => $request->context_id,
                'created_by'   => auth()->id(),
            ]);
            ConversationParticipant::create([
                'conversation_id'  => $conv->id,
                'participant_type' => 'user',
                'participant_id'   => auth()->id(),
                'role'             => 'admin',
            ]);
        }

        return response()->json($conv->load('participants'));
    }

    private function findAccessible($id): Conversation
    {
        $user = auth()->user();
        $conv = Conversation::forUser($user)->findOrFail($id);
        return $conv;
    }
}
