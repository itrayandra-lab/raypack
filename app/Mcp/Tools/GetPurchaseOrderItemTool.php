<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_purchase_order_item')]
#[Description('Returns one ERP purchase order item by ID (read-only). Requires the view purchase orders permission. Includes product, brand, uom, formula, and manufacture info.')]
#[IsReadOnly]
class GetPurchaseOrderItemTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'purchase_order_item';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseOrders($user);
    }

    protected function idParameter(): string
    {
        return 'purchase_order_item_id';
    }

    protected function requestQuery(): Builder
    {
        return PurchaseOrderItem::query()
            ->select([
                'id',
                'purchase_orders_id',
                'product_id',
                'brand_id',
                'item_type',
                'item_id',
                'netto',
                'uom_id',
                'formula_id',
                'description',
                'qty',
                'price_per_qty',
                'currency_rate',
                'notes',
                'status_notif',
                'status_verif',
                'na_number',
                'no_halal',
                'no_kemenkes',
                'manufacture_id',
                'notification_applicant_company',
                'status_pembayaran',
                'status_harga',
                'status_po_ingredient',
                'status_po_packaging',
                'is_scaleup',
                'created_at',
                'updated_at',
            ])
            ->with([
                'purchaseOrder:id,po_number',
                'product:id,name,sku_code',
                'brand:id,brand_name,brand_code',
                'uom:id,name,symbol',
                'formula:id,formula_no',
                'ingredient:id',
                'packaging:id',
                'manufacture:id,company_name',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'purchase_orders_id' => $row->purchase_orders_id,
            'po_number' => $row->purchaseOrder?->po_number,
            'product_id' => $row->product_id,
            'product_name' => $row->product?->name,
            'product_sku_code' => $row->product?->sku_code,
            'brand_id' => $row->brand_id,
            'brand_name' => $row->brand?->brand_name,
            'brand_code' => $row->brand?->brand_code,
            'item_type' => $row->item_type,
            'item_id' => $row->item_id,
            'netto' => $row->netto,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'formula_id' => $row->formula_id,
            'formula_no' => $row->formula?->formula_no,
            'description' => $row->description,
            'qty' => $row->qty,
            'price_per_qty' => $row->price_per_qty,
            'currency_rate' => $row->currency_rate,
            'notes' => $row->notes,
            'status_notif' => $row->status_notif,
            'status_verif' => $row->status_verif,
            'na_number' => $row->na_number,
            'no_halal' => $row->no_halal,
            'no_kemenkes' => $row->no_kemenkes,
            'manufacture_id' => $row->manufacture_id,
            'manufacture_name' => $row->manufacture?->company_name,
            'notification_applicant_company' => $row->notification_applicant_company,
            'status_pembayaran' => $row->status_pembayaran,
            'status_harga' => $row->status_harga,
            'status_po_ingredient' => $row->status_po_ingredient,
            'status_po_packaging' => $row->status_po_packaging,
            'is_scaleup' => (bool) $row->is_scaleup,
            'display_description' => $row->getDisplayDescriptionAttribute(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
