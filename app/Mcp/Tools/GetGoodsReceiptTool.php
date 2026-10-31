<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\GoodsReceipt;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_goods_receipt')]
#[Description('Returns one ERP goods receipt by ID (read-only). Requires the view penerimaan barang permission. Includes supplier, customer, PO, warehouse, items, creator, and updater info. Attachment path is replaced with has_attachment flag.')]
#[IsReadOnly]
class GetGoodsReceiptTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'goods_receipt';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->goodsReceipts($user);
    }

    protected function idParameter(): string
    {
        return 'goods_receipt_id';
    }

    protected function requestQuery(): Builder
    {
        return GoodsReceipt::query()
            ->select([
                'id',
                'procurement_order_id',
                'receipt_number',
                'destination',
                'received_date',
                'delivery_note',
                'supplier_id',
                'warehouse_id',
                'customer_id',
                'attachment_file',
                'sender_name',
                'notes',
                'status',
                'created_by_id',
                'updated_by_id',
                'created_at',
                'updated_at',
            ])
            ->with([
                'supplier:id,supplier_name',
                'customer:id,nama_customer',
                'procurementOrder:id,po_number',
                'warehouse:id,wh_name',
                'creator:id,name',
                'updater:id,name',
                'items',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'procurement_order_id' => $row->procurement_order_id,
            'po_number' => $row->procurementOrder?->po_number,
            'receipt_number' => $row->receipt_number,
            'destination' => $row->destination,
            'received_date' => $row->received_date?->format('Y-m-d'),
            'delivery_note' => $row->delivery_note,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'warehouse_id' => $row->warehouse_id,
            'warehouse_name' => $row->warehouse?->wh_name,
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->nama_customer,
            'has_attachment' => $row->attachment_file !== null,
            'sender_name' => $row->sender_name,
            'notes' => $row->notes,
            'status' => $row->status,
            'created_by_id' => $row->created_by_id,
            'creator_name' => $row->creator?->name,
            'updated_by_id' => $row->updated_by_id,
            'updater_name' => $row->updater?->name,
            'items' => $row->items->map(fn ($item) => [
                'id' => $item->id,
                'procurement_order_item_id' => $item->procurement_order_item_id,
                'batch_number' => $item->batch_number,
                'expired_date' => $item->expired_date?->format('Y-m-d'),
                'description' => $item->description,
                'netto' => $item->netto,
                'qty' => $item->qty,
                'unit_id' => $item->unit_id,
                'unit_name' => $item->unit?->name,
                'unit_symbol' => $item->unit?->symbol,
                'notes' => $item->notes,
                'has_attachment' => $item->attachment !== null,
                'has_coa_file' => $item->coa_file !== null,
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
