<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\PoChangeRequest;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_po_change_requests')]
#[Description('Lists ERP PO change requests (read-only). Requires the view purchase orders permission. Look up by id; filter by purchase order and status.')]
#[IsReadOnly]
class ListPoChangeRequestTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'purchase_orders';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseOrders($user);
    }

    protected function baseQuery(): Builder
    {
        return PoChangeRequest::query()
            ->select([
                'id',
                'purchase_order_id',
                'scope',
                'status',
                'status_before_lock',
                'requested_by',
                'reviewed_by',
                'reviewed_at',
                'reviewer_notes',
                'created_at',
                'updated_at',
            ])
            ->with([
                'purchaseOrder:id,po_number',
                'requester:id,name',
                'reviewer:id,name',
            ])
            ->withCount('details');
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
        return 'id';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'purchase_order_id', 'purchase_order_id');
        $this->lookup->equal($query, $request, 'status', 'status');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'purchase_order_id' => $row->purchase_order_id,
            'po_number' => $row->purchaseOrder?->po_number,
            'scope' => $row->scope,
            'status' => $row->status,
            'status_before_lock' => $row->status_before_lock,
            'requested_by' => $row->requested_by,
            'requester_name' => $row->requester?->name,
            'reviewed_by' => $row->reviewed_by,
            'reviewer_name' => $row->reviewer?->name,
            'reviewed_at' => $row->reviewed_at?->toIso8601String(),
            'reviewer_notes' => $row->reviewer_notes,
            'is_pending' => $row->isPending(),
            'details_count' => (int) ($row->details_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
            'scope' => ['column' => 'scope'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'purchase_order_id' => $schema->integer()
                ->description('Filter by purchase order ID (from list_purchase_orders).'),
            'status' => $schema->string()
                ->description('Filter by exact change request status.'),
        ];
    }
}
