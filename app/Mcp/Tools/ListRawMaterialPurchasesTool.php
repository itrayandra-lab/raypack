<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\WarehousePurchaseListTool;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_raw_material_purchases')]
#[Description('Lists raw-material purchase order items for the warehouse (Gudang Bahan Baku), read-only. Requires wh-ing.purchase.view. Shows PO number/date/status/supplier, ingredient name, quantity ordered, received, remaining, UOM, and derived receive status. Excludes Draft/Cancelled POs. Filter by PO number prefix, PO status, supplier, item name prefix, receive status, and PO date range.')]
#[IsReadOnly]
class ListRawMaterialPurchasesTool extends WarehousePurchaseListTool
{
    protected function module(): string
    {
        return 'raw material purchases';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->rawMaterialPurchases($user);
    }

    protected function itemType(): string
    {
        return 'INGREDIENT';
    }

    protected function itemRelations(): array
    {
        return [
            'ingredientMaster:id,name',
            'ingredientTechnical:id,ingredient_name',
        ];
    }

    protected function itemName(Model $row): ?string
    {
        return $row->item_name
            ?: $row->ingredientMaster?->name
            ?: $row->ingredientTechnical?->ingredient_name;
    }

    protected function applyItemNameFilter(Builder $query, string $prefix): void
    {
        $query->where(function (Builder $query) use ($prefix): void {
            $query->where('item_name', 'like', $prefix)
                ->orWhereHas('ingredientMaster', fn (Builder $query) => $query->where('name', 'like', $prefix))
                ->orWhereHas('ingredientTechnical', fn (Builder $query) => $query->where('ingredient_name', 'like', $prefix));
        });
    }
}
