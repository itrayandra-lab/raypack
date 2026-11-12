<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\WarehouseStockListTool;
use App\Models\PackagingType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_packaging_stocks')]
#[Description('Lists packaging warehouse stock batches (Gudang Bahan Pengemas), read-only. Requires wh-bk.stock.view. Includes packaging display name (brand, product, package, netto), supplier, warehouse, UOM, date in, expiry, quantities, QC status, and PO reference. Filter by item, supplier, QC status, item name prefix, source, stock condition, and date range.')]
#[IsReadOnly]
class ListPackagingStocksTool extends WarehouseStockListTool
{
    protected function module(): string
    {
        return 'packaging stocks';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->packagingStocks($user);
    }

    protected function warehouseCategory(): string
    {
        return 'Gudang Bahan Pengemas';
    }

    protected function itemRelations(): array
    {
        return [
            'packagingType:id,package_name,product_id,netto,uom_id,supplier_id',
            'packagingType.product:id,name,brand_id',
            'packagingType.product.brand:id,brand_name',
            'packagingType.uom:id,name,symbol',
        ];
    }

    protected function itemName(Model $row): ?string
    {
        return $row->packagingType ? PackagingType::formatDisplayName($row->packagingType) : null;
    }

    protected function applyItemNameFilter(Builder $query, string $prefix): void
    {
        $query->whereHas('packagingType', function (Builder $query) use ($prefix): void {
            $query->where(function (Builder $query) use ($prefix): void {
                $query->where('package_name', 'like', $prefix)
                    ->orWhereHas('product', fn (Builder $query) => $query->where('name', 'like', $prefix))
                    ->orWhereHas('product.brand', fn (Builder $query) => $query->where('brand_name', 'like', $prefix))
                    ->orWhereHas('supplier', fn (Builder $query) => $query->where('supplier_name', 'like', $prefix));
            });
        });
    }
}
