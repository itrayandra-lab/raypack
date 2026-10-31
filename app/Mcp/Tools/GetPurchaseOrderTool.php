<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_purchase_order')]
#[Description('Returns one ERP purchase order by ID (read-only). Requires the view purchase orders permission. Includes customer, supplier, brand, items, and invoices info.')]
#[IsReadOnly]
class GetPurchaseOrderTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'purchase_order';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseOrders($user);
    }

    protected function idParameter(): string
    {
        return 'purchase_order_id';
    }

    protected function requestQuery(): Builder
    {
        return PurchaseOrder::query()
            ->select([
                'id',
                'po_number',
                'order_number',
                'po_type_id',
                'type',
                'po_date',
                'customer_id',
                'po_source',
                'brand_id',
                'supplier_id',
                'po_category',
                'status_order_id',
                'is_locked',
                'active_request_id',
                'subtotal',
                'tax_status',
                'tax',
                'grand_total',
                'currency_id',
                'created_by',
                'note',
                'is_import',
                'created_at',
                'updated_at',
            ])
            ->with([
                'customer:id,nama_customer,greeting',
                'supplier:id,supplier_name',
                'brand:id,brand_name,brand_code',
                'creator:id,name',
                'items:id,purchase_orders_id,product_id,item_type,item_name,quantity,netto,price_per_qty,currency_rate',
                'invoices:id,po_id,invoice_no,type,grand_total,total_paid,unpaid_balance',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'po_number' => $row->po_number,
            'order_number' => $row->order_number,
            'po_type_id' => $row->po_type_id,
            'type' => $row->type,
            'po_date' => $row->po_date?->format('Y-m-d'),
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->nama_customer,
            'po_source' => $row->po_source,
            'brand_id' => $row->brand_id,
            'brand_name' => $row->brand?->brand_name,
            'brand_code' => $row->brand?->brand_code,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'po_category' => $row->po_category,
            'status_order_id' => $row->status_order_id,
            'is_locked' => (bool) $row->is_locked,
            'active_request_id' => $row->active_request_id,
            'subtotal' => $row->subtotal,
            'tax_status' => $row->tax_status,
            'tax' => $row->tax,
            'grand_total' => $row->grand_total,
            'currency_id' => $row->currency_id,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'note' => $row->note,
            'is_import' => (bool) $row->is_import,
            'items' => $row->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'item_type' => $item->item_type,
                'item_name' => $item->item_name,
                'quantity' => $item->quantity,
                'netto' => $item->netto,
                'price_per_qty' => $item->price_per_qty,
                'currency_rate' => $item->currency_rate,
            ])->values()->all(),
            'invoices' => $row->invoices->map(fn ($inv) => [
                'id' => $inv->id,
                'invoice_no' => $inv->invoice_no,
                'type' => $inv->type,
                'grand_total' => $inv->grand_total,
                'total_paid' => $inv->total_paid,
                'unpaid_balance' => $inv->unpaid_balance,
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
