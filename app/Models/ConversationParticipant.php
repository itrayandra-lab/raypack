<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConversationParticipant extends Model
{
    protected $table = 't_conversation_participants';

    protected $fillable = [
        'conversation_id', 'participant_type', 'participant_id',
        'role', 'last_read_at', 'joined_at',
    ];

    protected $casts = [
        'last_read_at' => 'datetime',
        'joined_at'    => 'datetime',
    ];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }

    /** Resolve participant ke User atau Division */
    public function participantModel()
    {
        if ($this->participant_type === 'user') {
            return $this->belongsTo(User::class, 'participant_id');
        }
        return $this->belongsTo(Division::class, 'participant_id');
    }
}
