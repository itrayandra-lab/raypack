<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'title',
        'message',
        'type',
        'redirect_url',
        'from_user_id',
        'to_user_id',
        'to_division_id',
    ];

    public function fromUser()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser()
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function toDivision()
    {
        return $this->belongsTo(Division::class, 'to_division_id');
    }

    public function readByUsers()
    {
        return $this->belongsToMany(User::class, 'notification_reads', 'notification_id', 'user_id')
                    ->withPivot('read_at')
                    ->withTimestamps();
    }

    public function isReadBy($userId)
    {
        return $this->readByUsers()->where('user_id', $userId)->exists();
    }

    public function markAsReadBy($userId)
    {
        if (!$this->isReadBy($userId)) {
            $this->readByUsers()->attach($userId, ['read_at' => now()]);
        }
    }

    public function getTotalReadsAttribute()
    {
        return $this->readByUsers()->count();
    }

    public function scopeForUser($query, $userId)
    {
        $user = User::find($userId);
        
        return $query->where(function($q) use ($userId, $user) {
            $q->where('to_user_id', $userId)
              ->orWhere('to_division_id', $user->division_id)
              ->orWhereNull('to_user_id')->whereNull('to_division_id');
        });
    }

    public function scopeUnreadBy($query, $userId)
    {
        return $query->whereDoesntHave('readByUsers', function($q) use ($userId) {
            $q->where('user_id', $userId);
        });
    }

    public static function getUnreadForUser($userId)
    {
        return self::forUser($userId)
                   ->unreadBy($userId)
                   ->with(['fromUser', 'toDivision'])
                   ->orderBy('created_at', 'desc')
                   ->get();
    }

    public static function getUnreadCountForUser($userId)
    {
        return self::forUser($userId)
                   ->unreadBy($userId)
                   ->count();
    }
}
