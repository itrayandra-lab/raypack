<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatActionRequest extends Model
{
    protected $table = 't_chat_action_requests';

    protected $fillable = [
        'message_id',
        'conversation_id',
        'context_type',
        'context_id',
        'action_type',
        'status',
        'payload',
        'requested_by',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'payload' => 'json',
        'resolved_at' => 'datetime',
    ];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
