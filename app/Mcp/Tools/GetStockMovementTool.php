<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_stock_movement')]
#[Description('Returns one ERP stock movement by ID (read-only). Requires the view stock permission. Includes stock, uoms, creator, reserve, and delivery note info.')]
#[IsReadOnly]
class GetStockMovementTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'stock_movement';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stocks($user);
    }

    protected function idParameter(): string
    {
        return 'stock_movement_id';
    }

    protected function requestQuery(): Builder
    {
        return StockMovement::query()
            ->select([
                'id',
                'stock_id',
                'transaction_date',
                'batch_number',
                'movement_type',
                'qty_change',
                'original_uom_id',
                'converted_uom_id',
                'original_qty',
                'converted_qty',
                'reference_no',
                'referensi_product',
                'product_id',
                'notes',
                'created_by',
                'stock_reserve_id',
                'surat_jalan_id',
                'created_at',
                'updated_at',
            ])
            ->with([
                'stock:id,batch_number,item_type,item_id',
                'originalUom:id,name,symbol',
                'convertedUom:id,name,symbol',
                'creator:id,name',
                'reserve:id,stock_id,status,reference_no',
                'deliveryNote:id,sj_no,status',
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
            'transaction_date' => $row->transaction_date?->format('Y-m-d'),
            'batch_number' => $row->batch_number,
            'movement_type' => $row->movement_type,
            'qty_change' => $row->qty_change,
            'original_uom_id' => $row->original_uom_id,
            'original_uom_name' => $row->originalUom?->name,
            'converted_uom_id' => $row->converted_uom_id,
            'converted_uom_name' => $row->convertedUom?->name,
            'original_qty' => $row->original_qty,
            'converted_qty' => $row->converted_qty,
            'reference_no' => $row->reference_no,
            'referensi_product' => $row->referensi_product,
            'product_id' => $row->product_id,
            'notes' => $row->notes,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'stock_reserve_id' => $row->stock_reserve_id,
            'reserve_status' => $row->reserve?->status,
            'surat_jalan_id' => $row->surat_jalan_id,
            'delivery_note_no' => $row->deliveryNote?->sj_no,
            'delivery_note_status' => $row->deliveryNote?->status,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
