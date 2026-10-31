<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\StockReserve;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_stock_reserve')]
#[Description('Returns one ERP stock reserve by ID (read-only). Requires the view stock permission. Includes stock, requester, uoms info.')]
#[IsReadOnly]
class GetStockReserveTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'stock_reserve';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stocks($user);
    }

    protected function idParameter(): string
    {
        return 'stock_reserve_id';
    }

    protected function requestQuery(): Builder
    {
        return StockReserve::query()
            ->select([
                'id',
                'stock_id',
                'qty_number',
                'original_uom_id',
                'converted_uom_id',
                'original_qty',
                'converted_qty',
                'requester_id',
                'status',
                'reference_no',
                'keterangan',
                'referensi_product',
                'product_id',
                'ppic_material_check_id',
                'ppic_packaging_check_id',
                'created_at',
                'updated_at',
            ])
            ->with([
                'stock:id,batch_number,item_type',
                'requester:id,name',
                'originalUom:id,name,symbol',
                'convertedUom:id,name,symbol',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'stock_id' => $row->stock_id,
            'stock_batch_number' => $row->stock?->batch_number,
            'qty_number' => $row->qty_number,
            'original_uom_id' => $row->original_uom_id,
            'original_uom_name' => $row->originalUom?->name,
            'converted_uom_id' => $row->converted_uom_id,
            'converted_uom_name' => $row->convertedUom?->name,
            'original_qty' => $row->original_qty,
            'converted_qty' => $row->converted_qty,
            'requester_id' => $row->requester_id,
            'requester_name' => $row->requester?->name,
            'status' => $row->status,
            'reference_no' => $row->reference_no,
            'keterangan' => $row->keterangan,
            'referensi_product' => $row->referensi_product,
            'product_id' => $row->product_id,
            'ppic_material_check_id' => $row->ppic_material_check_id,
            'ppic_packaging_check_id' => $row->ppic_packaging_check_id,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
