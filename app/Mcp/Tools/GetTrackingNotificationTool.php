<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\TrackingNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_tracking_notification')]
#[Description('Returns one ERP tracking notification by ID (read-only). Requires the view tracking notifications permission.')]
#[IsReadOnly]
class GetTrackingNotificationTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'tracking_notification';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->trackingNotifications($user);
    }

    protected function idParameter(): string
    {
        return 'tracking_notification_id';
    }

    protected function requestQuery(): Builder
    {
        return TrackingNotification::query()
            ->select([
                'id',
                'title',
                'message',
                'type',
                'status',
                'created_at',
                'updated_at',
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
            'status' => $row->status,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
