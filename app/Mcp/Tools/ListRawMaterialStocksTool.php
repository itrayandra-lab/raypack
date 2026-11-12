<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\WarehouseStockListTool;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_raw_material_stocks')]
#[Description('Lists raw-material warehouse stock batches (Gudang Bahan Baku), read-only. Requires wh-ing.stock.view. Includes ingredient name, supplier, warehouse, UOM, date in, expiry, quantities, QC status, and PO reference. Filter by item, supplier, QC status, item name prefix, source, stock condition, and date range.')]
#[IsReadOnly]
class ListRawMaterialStocksTool extends WarehouseStockListTool
{
    protected function module(): string
    {
        return 'raw material stocks';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->rawMaterialStocks($user);
    }

    protected function warehouseCategory(): string
    {
        return 'Gudang Bahan Baku';
    }

    protected function itemRelations(): array
    {
        return ['item:id,ingredient_name'];
    }

    protected function itemName(Model $row): ?string
    {
        return $row->item?->ingredient_name;
    }

    protected function applyItemNameFilter(Builder $query, string $prefix): void
    {
        $query->whereHas('item', function (Builder $query) use ($prefix): void {
            $query->where('ingredient_name', 'like', $prefix);
        });
    }

    protected function defaultVisibilityColumn(): string
    {
        return 'qty_total';
    }
}
