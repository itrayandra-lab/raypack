<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\WarehouseIssueListTool;
use App\Models\PackagingType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_packaging_issues')]
#[Description('Lists packaging warehouse issues/outgoing movements (Gudang Bahan Pengemas - Pengeluaran), read-only. Requires wh-bk.stock.release. Shows batch, packaging display name, supplier, quantity out, UOM, reference number, transaction date, related product, operator, and notes. Filter by stock batch, supplier, creator, item name prefix, related product, and transaction date range.')]
#[IsReadOnly]
class ListPackagingIssuesTool extends WarehouseIssueListTool
{
    protected function module(): string
    {
        return 'packaging issues';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->packagingIssues($user);
    }

    protected function warehouseCategory(): string
    {
        return 'Gudang Bahan Pengemas';
    }

    protected function itemRelations(): array
    {
        return [
            'stock.packagingType:id,package_name,product_id,netto,uom_id,supplier_id',
            'stock.packagingType.product:id,name,brand_id',
            'stock.packagingType.product.brand:id,brand_name',
            'stock.packagingType.uom:id,name,symbol',
        ];
    }

    protected function itemName(Model $row): ?string
    {
        return $row->stock?->packagingType
            ? PackagingType::formatDisplayName($row->stock->packagingType)
            : null;
    }

    protected function applyItemNameFilter(Builder $query, string $prefix): void
    {
        $query->whereHas('stock.packagingType', function (Builder $query) use ($prefix): void {
            $query->where(function (Builder $query) use ($prefix): void {
                $query->where('package_name', 'like', $prefix)
                    ->orWhereHas('product', fn (Builder $query) => $query->where('name', 'like', $prefix))
                    ->orWhereHas('product.brand', fn (Builder $query) => $query->where('brand_name', 'like', $prefix))
                    ->orWhereHas('supplier', fn (Builder $query) => $query->where('supplier_name', 'like', $prefix));
            });
        });
    }
}
