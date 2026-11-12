<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\WarehouseStockConditionTool;
use App\Models\User;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_packaging_stock_conditions')]
#[Description('Lists packaging stock conditions per packaging type (Gudang Bahan Pengemas), read-only. Requires wh-bk.stock.view. Aggregates every batch with SUM(qty_available), SUM(qty_reserved), COUNT(DISTINCT batch_number), and a condition badge (Habis/Ada Booking/Ready). Returns brand, product, package name, netto, UOM, and supplier. Filter by item, item name prefix, aggregated condition, and menipis threshold.')]
#[IsReadOnly]
class ListPackagingStockConditionsTool extends WarehouseStockConditionTool
{
    protected function module(): string
    {
        return 'packaging stock conditions';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->packagingStocks($user);
    }

    protected function aggregateQuery(): QueryBuilder
    {
        return DB::table('t_stock')
            ->select([
                't_stock.item_id',
                DB::raw('COALESCE(SUM(t_stock.qty_available), 0) as total_available'),
                DB::raw('COALESCE(SUM(t_stock.qty_reserved), 0) as total_reserved'),
                DB::raw('COUNT(DISTINCT t_stock.batch_number) as batch_count'),
                'pt.package_name',
                'pt.netto',
                'u.symbol as uom_symbol',
                's.supplier_name',
                'p.name as product_name',
                'b.brand_name',
            ])
            ->leftJoin('m_packaging_type as pt', 't_stock.item_id', '=', 'pt.id')
            ->leftJoin('m_products as p', 'pt.product_id', '=', 'p.id')
            ->leftJoin('m_brand as b', 'p.brand_id', '=', 'b.id')
            ->leftJoin('m_uom as u', 'pt.uom_id', '=', 'u.id')
            ->leftJoin('m_supplier as s', 'pt.supplier_id', '=', 's.id')
            ->where('t_stock.warehouses_category', 'Gudang Bahan Pengemas')
            ->whereNull('t_stock.deleted_at')
            ->groupBy(
                't_stock.item_id',
                'pt.package_name',
                'pt.netto',
                'u.symbol',
                's.supplier_name',
                'p.name',
                'b.brand_name',
            );
    }

    protected function applyItemNameFilter(QueryBuilder $query, string $prefix): void
    {
        $query->where(function (QueryBuilder $query) use ($prefix): void {
            $query->where('pt.package_name', 'like', $prefix)
                ->orWhere('p.name', 'like', $prefix)
                ->orWhere('b.brand_name', 'like', $prefix)
                ->orWhere('s.supplier_name', 'like', $prefix);
        });
    }

    protected function displayNameColumn(): string
    {
        return 'pt.package_name';
    }

    protected function formatRow(object $row): array
    {
        $parts = [];

        if ($row->brand_name) {
            $parts[] = strtolower($row->brand_name);
        }

        if ($row->package_name) {
            $parts[] = strtolower($row->package_name);
        }

        if ($row->product_name) {
            $parts[] = strtolower($row->product_name);
        }

        if ($row->netto && $row->uom_symbol) {
            $netto = $row->netto;

            if (floor((float) $netto) === (float) $netto) {
                $netto = (int) $netto;
            }

            $parts[] = $netto.' '.$row->uom_symbol;
        }

        if ($row->supplier_name) {
            $parts[] = strtolower($row->supplier_name);
        }

        return [
            'item_id' => (int) $row->item_id,
            'item_name' => $parts === [] ? '-' : implode(' ', $parts),
            'package_name' => $row->package_name,
            'product_name' => $row->product_name,
            'brand_name' => $row->brand_name,
            'netto' => $row->netto,
            'uom_symbol' => $row->uom_symbol,
            'supplier_name' => $row->supplier_name,
            'total_available' => (float) $row->total_available,
            'total_reserved' => (float) $row->total_reserved,
            'batch_count' => (int) $row->batch_count,
            'condition' => $this->stockStatus($row),
        ];
    }
}
