<?php

namespace App\Http\Controllers\Api\Messaging;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use Illuminate\Http\Request;

class ParticipantController extends Controller
{
    /** POST /api/messaging/conversations/{id}/participants — tambah participant */
    public function store(Request $request, $id)
    {
        $request->validate([
            'participants'       => 'required|array|min:1',
            'participants.*.type'=> 'required|in:user,division',
            'participants.*.id'  => 'required|integer',
        ]);

        $conv = Conversation::forUser(auth()->user())->findOrFail($id);

        foreach ($request->participants as $p) {
            ConversationParticipant::firstOrCreate([
                'conversation_id'  => $conv->id,
                'participant_type' => $p['type'],
                'participant_id'   => $p['id'],
            ], ['role' => 'member']);
        }

        return response()->json(['message' => 'Participant ditambahkan']);
    }

    /** DELETE /api/messaging/conversations/{id}/participants/{type}/{participantId} */
    public function destroy($id, $type, $participantId)
    {
        $conv = Conversation::forUser(auth()->user())->findOrFail($id);

        ConversationParticipant::where('conversation_id', $conv->id)
            ->where('participant_type', $type)
            ->where('participant_id', $participantId)
            ->delete();

        return response()->json(['message' => 'Participant dihapus']);
    }
}
