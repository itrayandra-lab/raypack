<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Conversation extends Model
{
    use SoftDeletes;

    protected $table = 't_conversations';

    protected $fillable = [
        'type', 'name', 'color', 'is_pinned', 'pinned_by', 'pinned_at',
        'context_type', 'context_id', 'created_by',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'pinned_at' => 'datetime',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function participants()
    {
        return $this->hasMany(ConversationParticipant::class, 'conversation_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class, 'conversation_id')->orderBy('created_at');
    }

    public function latestMessage()
    {
        return $this->hasOne(Message::class, 'conversation_id')->latestOfMany();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pinnedBy()
    {
        return $this->belongsTo(User::class, 'pinned_by');
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    /** Conversation yang user ini terlibat (langsung atau via divisi) */
    public function scopeForUser($query, User $user)
    {
        $divisionId = $user->employee?->division_id;

        return $query->whereHas('participants', function ($q) use ($user, $divisionId) {
            $q->where(function ($inner) use ($user, $divisionId) {
                $inner->where(function ($u) use ($user) {
                    $u->where('participant_type', 'user')
                      ->where('participant_id', $user->id);
                });
                if ($divisionId) {
                    $inner->orWhere(function ($d) use ($divisionId) {
                        $d->where('participant_type', 'division')
                          ->where('participant_id', $divisionId);
                    });
                }
            });
        });
    }

    /** Conversation yang terikat ke model tertentu */
    public function scopeForContext($query, string $contextType, int $contextId)
    {
        return $query->where('context_type', $contextType)
                     ->where('context_id', $contextId);
    }

    /** Hanya conversation global (tidak terikat context) */
    public function scopeGlobal($query)
    {
        return $query->whereNull('context_type');
    }
}
