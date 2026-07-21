<?php

namespace App\Events;

use App\Models\Notification;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationBroadcast implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Notification $notification;

    public function __construct(Notification $notification)
    {
        $this->notification = $notification;
    }

    public function broadcastOn(): array
    {
        $channels = [];

        if ($this->notification->to_user_id) {
            $channels[] = new PrivateChannel('notification.user.' . $this->notification->to_user_id);
        }

        if ($this->notification->to_division_id) {
            $channels[] = new PrivateChannel('notification.division.' . $this->notification->to_division_id);
        }

        if (!$this->notification->to_user_id && !$this->notification->to_division_id) {
            $channels[] = new PrivateChannel('notification.global');
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'notification.created';
    }

    public function broadcastWith(): array
    {
        $this->notification->loadMissing('fromUser.employee');

        $avatar = null;
        if ($this->notification->fromUser?->employee?->avatar) {
            $path = $this->notification->fromUser->employee->avatar;
            if (\Illuminate\Support\Str::startsWith($path, 'http')) {
                $avatar = $path;
            } else {
                $diskPath = preg_replace('#^storage/#', '', $path);
                if (\Storage::disk('public')->exists($diskPath)) {
                    $avatar = asset($path);
                }
            }
        } elseif ($this->notification->fromUser?->avatar) {
            $path = 'storage/' . $this->notification->fromUser->avatar;
            $diskPath = preg_replace('#^storage/#', '', $path);
            if (\Storage::disk('public')->exists($diskPath)) {
                $avatar = asset($path);
            }
        }

        return [
            'id'              => $this->notification->id,
            'title'           => $this->notification->title,
            'message'         => $this->notification->message,
            'type'            => $this->notification->type,
            'redirect_url'    => $this->notification->redirect_url,
            'from_user_id'    => $this->notification->from_user_id,
            'from_user_name'  => $this->notification->fromUser?->name,
            'from_user_avatar' => $avatar,
            'created_at'      => $this->notification->created_at?->toDateTimeString(),
            'time_ago'        => $this->notification->time_ago,
        ];
    }
}
