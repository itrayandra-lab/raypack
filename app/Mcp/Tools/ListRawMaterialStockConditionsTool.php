<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\WarehouseStockConditionTool;
use App\Models\User;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_raw_material_stock_conditions')]
#[Description('Lists raw-material stock conditions per ingredient (Gudang Bahan Baku), read-only. Requires wh-ing.stock.view. Aggregates every batch with SUM(qty_available), SUM(qty_reserved), COUNT(DISTINCT batch_number), and a condition badge (Habis/Ada Booking/Ready). Filter by item, item name prefix, aggregated condition, and menipis threshold.')]
#[IsReadOnly]
class ListRawMaterialStockConditionsTool extends WarehouseStockConditionTool
{
    protected function module(): string
    {
        return 'raw material stock conditions';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->rawMaterialStocks($user);
    }

    protected function aggregateQuery(): QueryBuilder
    {
        return DB::table('t_stock')
            ->select([
                't_stock.item_id',
                DB::raw('COALESCE(SUM(t_stock.qty_available), 0) as total_available'),
                DB::raw('COALESCE(SUM(t_stock.qty_reserved), 0) as total_reserved'),
                DB::raw('COUNT(DISTINCT t_stock.batch_number) as batch_count'),
                DB::raw("COALESCE(it.ingredient_name, '-') as item_name"),
            ])
            ->leftJoin('m_ingredients_technical as it', 't_stock.item_id', '=', 'it.id')
            ->where('t_stock.warehouses_category', 'Gudang Bahan Baku')
            ->whereNull('t_stock.deleted_at')
            ->groupBy('t_stock.item_id', 'it.ingredient_name');
    }

    protected function applyItemNameFilter(QueryBuilder $query, string $prefix): void
    {
        $query->where('it.ingredient_name', 'like', $prefix);
    }

    protected function displayNameColumn(): string
    {
        return 'it.ingredient_name';
    }

    protected function formatRow(object $row): array
    {
        return [
            'item_id' => (int) $row->item_id,
            'item_name' => $row->item_name ?: '-',
            'total_available' => (float) $row->total_available,
            'total_reserved' => (float) $row->total_reserved,
            'batch_count' => (int) $row->batch_count,
            'condition' => $this->stockStatus($row),
        ];
    }
}
