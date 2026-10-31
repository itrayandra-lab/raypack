<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_notification')]
#[Description('Returns one ERP notification by ID (read-only). Requires the view notifications permission. Includes from user, to user, to division, and reads info.')]
#[IsReadOnly]
class GetNotificationTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'notification';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->notifications($user);
    }

    protected function idParameter(): string
    {
        return 'notification_id';
    }

    protected function requestQuery(): Builder
    {
        return Notification::query()
            ->select([
                'id',
                'title',
                'message',
                'type',
                'redirect_url',
                'from_user_id',
                'to_user_id',
                'to_division_id',
                'created_at',
                'updated_at',
            ])
            ->with([
                'fromUser:id,name',
                'toUser:id,name',
                'toDivision:id,division_name',
                'reads:id,notification_id,user_id,read_at',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'title' => $row->title,
            'message' => $row->message,
            'type' => $row->type,
            'redirect_url' => $row->redirect_url,
            'from_user_id' => $row->from_user_id,
            'from_user_name' => $row->fromUser?->name,
            'to_user_id' => $row->to_user_id,
            'to_user_name' => $row->toUser?->name,
            'to_division_id' => $row->to_division_id,
            'to_division_name' => $row->toDivision?->division_name,
            'reads' => $row->reads->map(fn ($r) => [
                'id' => $r->id,
                'user_id' => $r->user_id,
                'read_at' => $r->read_at?->toIso8601String(),
            ])->values()->all(),
            'time_ago' => $row->getTimeAgoAttribute(),
            'badge_class' => $row->getBadgeClassAttribute(),
            'initials' => $row->getInitialsAttribute(),
            'avatar_color' => $row->getAvatarColorAttribute(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
