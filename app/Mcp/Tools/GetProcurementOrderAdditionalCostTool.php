<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\ProcurementOrderAdditionalCost;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_procurement_order_additional_cost')]
#[Description('Returns one ERP procurement order additional cost by ID (read-only). Requires the view procurement orders permission.')]
#[IsReadOnly]
class GetProcurementOrderAdditionalCostTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'procurement_order_additional_cost';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->procurementOrders($user);
    }

    protected function idParameter(): string
    {
        return 'procurement_order_additional_cost_id';
    }

    protected function requestQuery(): Builder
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
}
