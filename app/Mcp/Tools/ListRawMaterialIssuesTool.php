<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\WarehouseIssueListTool;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_raw_material_issues')]
#[Description('Lists raw-material warehouse issues/outgoing movements (Gudang Bahan Baku - Pengeluaran), read-only. Requires wh-ing.stock.release. Shows batch, ingredient name, supplier, quantity out, UOM, reference number, transaction date, related product, operator, and notes. Filter by stock batch, supplier, creator, item name prefix, related product, and transaction date range.')]
#[IsReadOnly]
class ListRawMaterialIssuesTool extends WarehouseIssueListTool
{
    protected function module(): string
    {
        return 'raw material issues';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->rawMaterialIssues($user);
    }

    protected function warehouseCategory(): string
    {
        return 'Gudang Bahan Baku';
    }

    protected function itemRelations(): array
    {
        return ['stock.item:id,ingredient_name'];
    }

    protected function itemName(Model $row): ?string
    {
        return $row->stock?->item?->ingredient_name;
    }

    protected function applyItemNameFilter(Builder $query, string $prefix): void
    {
        $query->whereHas('stock.item', function (Builder $query) use ($prefix): void {
            $query->where('ingredient_name', 'like', $prefix);
        });
    }
}
