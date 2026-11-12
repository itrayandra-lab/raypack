<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\WarehousePurchaseListTool;
use App\Models\PackagingType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_packaging_purchases')]
#[Description('Lists packaging purchase order items for the warehouse (Gudang Bahan Pengemas), read-only. Requires wh-bk.purchase.view. Shows PO number/date/status/supplier, packaging display name (brand, product, package, netto), quantity ordered, received, remaining, UOM, and derived receive status. Excludes Draft/Cancelled POs. Filter by PO number prefix, PO status, supplier, item name prefix, receive status, and PO date range.')]
#[IsReadOnly]
class ListPackagingPurchasesTool extends WarehousePurchaseListTool
{
    protected function module(): string
    {
        return 'packaging purchases';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->packagingPurchases($user);
    }

    protected function itemType(): string
    {
        return 'PACKAGING';
    }

    protected function itemRelations(): array
    {
        return [
            'packagingType:id,package_name,product_id,netto,uom_id,supplier_id',
            'packagingType.product:id,name,brand_id',
            'packagingType.product.brand:id,brand_name',
            'packagingType.uom:id,name,symbol',
            'packagingType.supplier:id,supplier_name',
        ];
    }

    protected function itemName(Model $row): ?string
    {
        if ($row->packagingType) {
            return PackagingType::formatDisplayName($row->packagingType);
        }

        return $row->item_name;
    }

    protected function applyItemNameFilter(Builder $query, string $prefix): void
    {
        $query->where(function (Builder $query) use ($prefix): void {
            $query->where('item_name', 'like', $prefix)
                ->orWhereHas('packagingType', function (Builder $query) use ($prefix): void {
                    $query->where(function (Builder $query) use ($prefix): void {
                        $query->where('package_name', 'like', $prefix)
                            ->orWhereHas('product', fn (Builder $query) => $query->where('name', 'like', $prefix))
                            ->orWhereHas('product.brand', fn (Builder $query) => $query->where('brand_name', 'like', $prefix))
                            ->orWhereHas('supplier', fn (Builder $query) => $query->where('supplier_name', 'like', $prefix));
                    });
                });
        });
    }
}
