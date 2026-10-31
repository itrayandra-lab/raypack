<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_notifications')]
#[Description('Lists ERP notifications (read-only). Requires the view notifications permission. Look up by id; filter by type, from user, to user, and to division. Includes read count.')]
#[IsReadOnly]
class ListNotificationTool extends MasterDataListTool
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
            ])
            ->withCount('reads');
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
        $this->lookup->equal($query, $request, 'type', 'type');
        $this->lookup->equal($query, $request, 'from_user_id', 'from_user_id');
        $this->lookup->equal($query, $request, 'to_user_id', 'to_user_id');
        $this->lookup->equal($query, $request, 'to_division_id', 'to_division_id');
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
            'reads_count' => (int) ($row->reads_count ?? 0),
            'time_ago' => $row->getTimeAgoAttribute(),
            'badge_class' => $row->getBadgeClassAttribute(),
            'initials' => $row->getInitialsAttribute(),
            'avatar_color' => $row->getAvatarColorAttribute(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'type' => ['column' => 'type'],
            'from_user' => ['column' => 'from_user_id', 'label_table' => 'users', 'label_column' => 'name'],
            'to_division' => ['column' => 'to_division_id', 'label_table' => 'm_division', 'label_column' => 'division_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()
                ->description('Filter by exact notification type.'),
            'from_user_id' => $schema->integer()
                ->description('Filter by from user ID (from list_users).'),
            'to_user_id' => $schema->integer()
                ->description('Filter by to user ID (from list_users).'),
            'to_division_id' => $schema->integer()
                ->description('Filter by to division ID (from list_divisions).'),
        ];
    }
}
