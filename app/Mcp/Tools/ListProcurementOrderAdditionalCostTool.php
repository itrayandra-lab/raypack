<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ProcurementOrderAdditionalCost;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_procurement_order_additional_costs')]
#[Description('Lists ERP procurement order additional costs (read-only). Requires the view procurement orders permission. Look up by id; filter by procurement order and cost type.')]
#[IsReadOnly]
class ListProcurementOrderAdditionalCostTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'procurement_orders';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->procurementOrders($user);
    }

    protected function baseQuery(): Builder
    {
        return ProcurementOrderAdditionalCost::query()
            ->select([
                'id',
                'procurement_order_id',
                'description',
                'type',
                'amount',
                'created_at',
                'updated_at',
            ])
            ->with(['procurementOrder:id,po_number']);
    }

    protected function nameColumn(): string
    {
        return 'description';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'id';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'procurement_order_id', 'procurement_order_id');
        $this->lookup->equal($query, $request, 'type', 'type');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'procurement_order_id' => $row->procurement_order_id,
            'po_number' => $row->procurementOrder?->po_number,
            'description' => $row->description,
            'type' => $row->type,
            'amount' => $row->amount,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'type' => ['column' => 'type'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'procurement_order_id' => $schema->integer()
                ->description('Filter by procurement order ID (from list_procurement_orders).'),
            'type' => $schema->string()
                ->description('Filter by exact cost type.'),
        ];
    }
}
