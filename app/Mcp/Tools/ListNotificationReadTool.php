<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\NotificationRead;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_notification_reads')]
#[Description('Lists ERP notification reads (read-only). Requires the view notifications permission. Look up by id; filter by notification and user.')]
#[IsReadOnly]
class ListNotificationReadTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'notifications';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->notifications($user);
    }

    protected function baseQuery(): Builder
    {
        return NotificationRead::query()
            ->select([
                'id',
                'notification_id',
                'user_id',
                'read_at',
                'created_at',
                'updated_at',
            ])
            ->with([
                'notification:id,title,type',
                'user:id,name',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'id';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'read_at';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'notification_id', 'notification_id');
        $this->lookup->equal($query, $request, 'user_id', 'user_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'notification_id' => $row->notification_id,
            'notification_title' => $row->notification?->title,
            'notification_type' => $row->notification?->type,
            'user_id' => $row->user_id,
            'user_name' => $row->user?->name,
            'read_at' => $row->read_at?->toIso8601String(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'notification' => ['column' => 'notification_id', 'label_table' => 'notifications', 'label_column' => 'title'],
            'user' => ['column' => 'user_id', 'label_table' => 'users', 'label_column' => 'name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'notification_id' => $schema->integer()
                ->description('Filter by notification ID (from list_notifications).'),
            'user_id' => $schema->integer()
                ->description('Filter by user ID (from list_users).'),
        ];
    }
}
