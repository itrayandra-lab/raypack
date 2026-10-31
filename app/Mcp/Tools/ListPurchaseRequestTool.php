<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_purchase_requests')]
#[Description('Lists ERP purchase requests (read-only). Requires the view purchase requests permission. Look up by id, exact request_number, or q prefix; filter by requester and stage.')]
#[IsReadOnly]
class ListPurchaseRequestTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'purchase_requests';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseRequests($user);
    }

    protected function baseQuery(): Builder
    {
        return PurchaseRequest::query()
            ->select([
                'id',
                'request_number',
                'request_date',
                'requester_id',
                'note',
                'stage',
                'created_at',
                'updated_at',
            ])
            ->with(['requester:id,name', 'items:id,purchase_request_id,item_name,quantity,status']);
    }

    protected function nameColumn(): string
    {
        return 'request_number';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'request_number';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'requester_id', 'requester_id');
        $this->lookup->equal($query, $request, 'stage', 'stage');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'request_number' => $row->request_number,
            'request_date' => $row->request_date?->format('Y-m-d'),
            'requester_id' => $row->requester_id,
            'requester_name' => $row->requester?->name,
            'note' => $row->note,
            'stage' => $row->stage,
            'items_count' => (int) ($row->items_count ?? $row->items->count()),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'stage' => ['column' => 'stage'],
            'requester' => ['column' => 'requester_id', 'label_table' => 'users', 'label_column' => 'name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'requester_id' => $schema->integer()
                ->description('Filter by requester user ID (from list_users).'),
            'stage' => $schema->string()
                ->description('Filter by exact purchase request stage.'),
        ];
    }
}
