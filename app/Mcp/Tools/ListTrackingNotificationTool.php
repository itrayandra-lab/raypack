<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\TrackingNotification;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_tracking_notifications')]
#[Description('Lists ERP tracking notifications (read-only). Requires the view tracking notifications permission. Look up by id; filter by status.')]
#[IsReadOnly]
class ListTrackingNotificationTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'tracking_notifications';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->trackingNotifications($user);
    }

    protected function baseQuery(): Builder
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

    protected function nameColumn(): string
    {
        return 'title';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'id';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'status', 'status');
        $this->lookup->equal($query, $request, 'type', 'type');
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

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
            'type' => ['column' => 'type'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()
                ->description('Filter by exact tracking notification status.'),
            'type' => $schema->string()
                ->description('Filter by exact tracking notification type.'),
        ];
    }
}
