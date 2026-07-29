<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSentBroadcast implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Message $message;
    public array $extra;

    public function __construct(Message $message, array $extra = [])
    {
        $this->message = $message;
        $this->extra = $extra;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('conversation.' . $this->message->conversation_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        $this->message->loadMissing(['sender:id,name', 'sender.employee:user_id,avatar', 'replyTo:id,body,sender_id', 'replyTo.sender:id,name']);

        $avatar = null;
        if ($this->message->sender?->employee?->avatar) {
            if (\Illuminate\Support\Str::startsWith($this->message->sender->employee->avatar, 'http')) {
                $avatar = $this->message->sender->employee->avatar;
            } else {
                $diskPath = preg_replace('#^storage/#', '', $this->message->sender->employee->avatar);
                $fullPath = storage_path('app/public/' . $diskPath);
                if (file_exists($fullPath)) {
                    $avatar = asset('storage/' . $diskPath);
                }
            }
        }

        $data = [
            'id'              => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'sender_id'       => $this->message->sender_id,
            'sender_name'     => $this->message->sender?->name ?? '-',
            'sender_avatar'   => $avatar,
            'body'            => $this->message->body,
            'type'            => $this->message->type,
            'color'           => $this->message->color,
            'reply_to_id'     => $this->message->reply_to_id,
            'created_at'      => $this->message->created_at->format('d/m/Y H:i'),
        ];

        if ($this->message->replyTo) {
            $data['reply_to'] = [
                'id'     => $this->message->replyTo->id,
                'body'   => $this->message->replyTo->body,
                'sender' => [
                    'id'   => $this->message->replyTo->sender_id,
                    'name' => $this->message->replyTo->sender?->name ?? '-',
                ],
            ];
        }

        return array_merge($data, $this->extra);
    }
}
