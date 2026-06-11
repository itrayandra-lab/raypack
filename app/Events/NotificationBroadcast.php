<?php

namespace App\Events;

use App\Models\Notification;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationBroadcast implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public Notification $notification;

    public function __construct(Notification $notification)
    {
        $this->notification = $notification;
    }

    public function broadcastOn(): array
    {
        $channels = [];

        if ($this->notification->to_user_id) {
            $channels[] = new PrivateChannel('notifications.user.' . $this->notification->to_user_id);
        }

        if ($this->notification->to_division_id) {
            $channels[] = new PrivateChannel('notifications.division.' . $this->notification->to_division_id);
        }

        if (!$this->notification->to_user_id && !$this->notification->to_division_id) {
            $channels[] = new Channel('notifications.global');
        }

        return $channels;
    }

    public function broadcastWith(): array
    {
        $n = $this->notification->load('fromUser');
        return [
            'id'           => $n->id,
            'title'        => $n->title,
            'message'      => $n->message,
            'type'         => $n->type,
            'redirect_url' => $n->redirect_url,
            'from_user'    => $n->fromUser?->name ?? 'System',
            'created_at'   => $n->created_at?->diffForHumans(),
        ];
    }
}
