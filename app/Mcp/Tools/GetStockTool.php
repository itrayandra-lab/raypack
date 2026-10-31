<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_stock')]
#[Description('Returns one ERP stock by ID (read-only). Requires the view stock permission. Includes supplier, warehouse, uom, movements, reserves, COA, and sekunder boxes info.')]
#[IsReadOnly]
class GetStockTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'stock';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stocks($user);
    }

    protected function idParameter(): string
    {
        return 'stock_id';
    }

    protected function requestQuery(): Builder
    {
        return Stock::query()
            ->select([
                'id',
                'batch_number',
                'item_type',
                'item_id',
                'supplier_id',
                'warehouse_id',
                'warehouses_category',
                'item_category',
                'uom_id',
                'original_uom_id',
                'converted_uom_id',
                'original_qty',
                'converted_qty',
                'date_in',
                'expiry_date',
                'qty_total',
                'qty_available',
                'qty_reserved',
                'status_qc',
                'coa_id',
                'po_reference',
                'note',
                'last_updated',
                'created_by',
                'deleted_at',
                'created_at',
                'updated_at',
            ])
            ->with([
                'supplier:id,supplier_name',
                'warehouse:id,wh_name',
                'uom:id,name,symbol',
                'originalUom:id,name,symbol',
                'convertedUom:id,name,symbol',
                'movements',
                'reserves',
                'coa',
                'sekunderBoxes',
                'qcFinishGoods',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'batch_number' => $row->batch_number,
            'item_type' => $row->item_type,
            'item_id' => $row->item_id,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'warehouse_id' => $row->warehouse_id,
            'warehouse_name' => $row->warehouse?->wh_name,
            'warehouses_category' => $row->warehouses_category,
            'item_category' => $row->item_category,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'original_uom_id' => $row->original_uom_id,
            'converted_uom_id' => $row->converted_uom_id,
            'original_qty' => $row->original_qty,
            'converted_qty' => $row->converted_qty,
            'date_in' => $row->date_in?->format('Y-m-d'),
            'expiry_date' => $row->expiry_date?->format('Y-m-d'),
            'qty_total' => $row->qty_total,
            'qty_available' => $row->qty_available,
            'qty_reserved' => $row->qty_reserved,
            'status_qc' => $row->status_qc,
            'coa_id' => $row->coa_id,
            'po_reference' => $row->po_reference,
            'note' => $row->note,
            'last_updated' => $row->last_updated?->toIso8601String(),
            'created_by' => $row->created_by,
            'is_trashed' => $row->deleted_at !== null,
            'qc_status_display' => $row->getQcStatusDisplayAttribute(),
            'produk_label' => $row->getProdukLabelAttribute(),
            'is_from_sekunder' => $row->isFromSekunder(),
            'can_release_manually' => $row->canReleaseManually(),
            'movements_count' => $row->movements->count(),
            'reserves_count' => $row->reserves->count(),
            'has_coa' => $row->coa !== null,
            'sekunder_boxes_count' => $row->sekunderBoxes->count(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
