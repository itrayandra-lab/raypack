<?php

namespace App\Models;

use App\Events\NotificationBroadcast;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Notification extends Model
{
    protected $table = 'notifications';
    
    protected $fillable = [
        'title',
        'message',
        'type',
        'redirect_url',
        'from_user_id',
        'to_user_id',
        'to_division_id'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    protected static function booted()
    {
        static::created(function ($notification) {
            broadcast(new NotificationBroadcast($notification));
        });
    }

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

    public function reads()
    {
        return $this->hasMany(NotificationRead::class, 'notification_id');
    }

    public function isReadBy($userId)
    {
        return $this->reads()->where('user_id', $userId)->exists();
    }

    public function markAsReadBy($userId)
    {
        return NotificationRead::firstOrCreate([
            'notification_id' => $this->id,
            'user_id' => $userId,
        ], [
            'read_at' => now()
        ]);
    }

    public function scopeForUser($query, $userId, $divisionId = null)
    {
        return $query->where(function($q) use ($userId, $divisionId) {
            $q->where('to_user_id', $userId);
            
            if ($divisionId) {
                $q->orWhere('to_division_id', $divisionId);
            }
            
            $q->orWhereNull('to_user_id')
              ->whereNull('to_division_id');
        });
    }

    public function scopeRecent($query)
    {
        return $query->orderBy('id', 'desc');
    }

    public static function getUnreadForUser($userId)
    {
        $user = User::find($userId);
        $divisionId = $user && $user->employee ? $user->employee->division_id : null;
        
        return self::forUser($userId, $divisionId)
            ->whereDoesntHave('reads', function($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->recent()
            ->limit(10)
            ->get();
    }

    public static function markAllAsReadForUser($userId)
    {
        $user = User::find($userId);
        $divisionId = $user && $user->employee ? $user->employee->division_id : null;
        
        $notifications = self::forUser($userId, $divisionId)
            ->whereDoesntHave('reads', function($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->get();
        
        foreach ($notifications as $notification) {
            $notification->markAsReadBy($userId);
        }
        
        return $notifications->count();
    }

    public function getTimeAgoAttribute()
    {
        $diff = Carbon::now()->diffInMinutes($this->created_at);
        
        if ($diff < 1) {
            return 'Baru saja';
        } elseif ($diff < 60) {
            return $diff . ' menit lalu';
        } elseif ($diff < 1440) {
            $hours = floor($diff / 60);
            return $hours . ' jam lalu';
        } elseif ($diff < 2880) {
            return 'Kemarin';
        } else {
            $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $tgl = $this->created_at->format('d');
            $bln = $bulan[$this->created_at->format('n') - 1];
            $thn = $this->created_at->format('Y');
            return "$tgl $bln $thn";
        }
    }

    public function getInitialsAttribute()
    {
        if ($this->fromUser) {
            $words = explode(' ', $this->fromUser->name);
            if (count($words) >= 2) {
                return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
            }
            return strtoupper(substr($this->fromUser->name, 0, 2));
        }
        
        return 'SY';
    }

    public function getAvatarColorAttribute()
    {
        $colors = [
            'info' => '#5bc0de',
            'success' => '#5cb85c',
            'warning' => '#f0ad4e',
            'danger' => '#d9534f',
            'primary' => '#4472C4'
        ];
        
        return $colors[$this->type] ?? '#777';
    }

    public function getBadgeClassAttribute()
    {
        $classes = [
            'info' => 'bg-info',
            'success' => 'bg-success',
            'warning' => 'bg-warning',
            'danger' => 'bg-danger',
            'primary' => 'bg-primary'
        ];
        
        return $classes[$this->type] ?? 'bg-default';
    }
}
