<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\PpicPackagingCheck;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_ppic_packaging_check')]
#[Description('Returns one ERP PPIC packaging check by ID (read-only). Requires the view ppic packaging check permission. Includes PO, customer, product, brand, formula, uom, details (packaging types, stock, reserves), and booking status.')]
#[IsReadOnly]
class GetPpicPackagingCheckTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'ppic_packaging_check';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->ppicPackagingChecks($user);
    }

    protected function idParameter(): string
    {
        return 'ppic_packaging_check_id';
    }

    protected function requestQuery(): Builder
    {
        return PpicPackagingCheck::query()
            ->select([
                'id',
                'po_id',
                'po_item_id',
                'qty_produksi',
                'netto_produk',
                'overhead_type',
                'overhead_value',
                'total_produksi',
                'uom_id',
                'notes',
                'created_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'purchaseOrder:id,po_number,po_date,customer_id,supplier_id,brand_id',
                'purchaseOrder.customer:id,nama_customer',
                'purchaseOrder.supplier:id,supplier_name',
                'purchaseOrder.brand:id,brand_name',
                'poItem:id,product_id,formula_id,netto,uom_id',
                'poItem.product:id,name,sku_code,brand_id',
                'poItem.product.brand:id,brand_name',
                'uom:id,name,symbol',
                'creator:id,name',
                'details:id,check_id,packaging_type_id,supplier_id,qty_kebutuhan,status_ketersediaan,selisih_kekurangan,stock_reserve_id,pr_item_id',
                'details.packagingType:id,package_name,type,netto,uom_id,supplier_id',
                'details.packagingType.uom:id,name,symbol',
                'details.packagingType.supplier:id,supplier_name',
                'details.packagingType.product:id,name,brand_id',
                'details.packagingType.product.brand:id,brand_name',
                'details.supplier:id,supplier_name',
                'details.stockReserve:id,stock_id,status,reference_no,keterangan,referensi_product,product_id',
                'details.stockReserve.stock:id,batch_number,item_type,item_id,uom_id,warehouses_category,qty_available,qty_reserved',
                'details.prItem:id,item_name',
                'reserves:id,stock_id,status,reference_no,keterangan,referensi_product,product_id',
                'reserves.stock:id,batch_number,item_type,item_id,uom_id,qty_available,qty_reserved',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'po_id' => $row->po_id,
            'po_number' => $row->purchaseOrder?->po_number,
            'po_date' => $row->purchaseOrder?->po_date?->format('Y-m-d'),
            'po_item_id' => $row->po_item_id,
            'po_item_name' => $row->poItem?->item_name,
            'formula_id' => $row->formula_id,
            'formula_no' => $row->formula?->formula_no,
            'qty_produksi' => $row->qty_produksi,
            'netto_produk' => $row->netto_produk,
            'overhead_type' => $row->overhead_type,
            'overhead_value' => $row->overhead_value,
            'total_produksi' => $row->total_produksi,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'customer_id' => $row->purchaseOrder?->customer_id,
            'customer_name' => $row->purchaseOrder?->customer?->nama_customer,
            'supplier_id' => $row->purchaseOrder?->supplier_id,
            'supplier_name' => $row->purchaseOrder?->supplier?->supplier_name,
            'brand_name' => $row->purchaseOrder?->brand?->brand_name,
            'product_id' => $row->poItem?->product_id,
            'product_name' => $row->poItem?->product?->name,
            'product_sku_code' => $row->poItem?->product?->sku_code,
            'product_brand_name' => $row->poItem?->product?->brand?->brand_name,
            'notes' => $row->notes,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'booking_status' => $row->getBookingStatusAttribute(),
            'details' => $row->details->map(fn ($d) => [
                'id' => $d->id,
                'packaging_type_id' => $d->packaging_type_id,
                'package_name' => $d->packagingType?->package_name,
                'package_type' => $d->packagingType?->type,
                'package_netto' => $d->packagingType?->netto,
                'package_uom_name' => $d->packagingType?->uom?->name,
                'package_uom_symbol' => $d->packagingType?->uom?->symbol,
                'package_supplier_name' => $d->packagingType?->supplier?->supplier_name,
                'detail_supplier_id' => $d->supplier_id,
                'detail_supplier_name' => $d->supplier?->supplier_name,
                'qty_kebutuhan' => $d->qty_kebutuhan,
                'status_ketersediaan' => $d->status_ketersediaan,
                'selisih_kekurangan' => $d->selisih_kekurangan,
                'product_name' => $d->packagingType?->product?->name,
                'product_brand_name' => $d->packagingType?->product?->brand?->brand_name,
                'stock_reserve_id' => $d->stock_reserve_id,
                'reserve_status' => $d->stockReserve?->status,
                'reserve_reference_no' => $d->stockReserve?->reference_no,
                'reserve_keterangan' => $d->stockReserve?->keterangan,
                'stock_batch_number' => $d->stockReserve?->stock?->batch_number,
                'stock_qty_available' => $d->stockReserve?->stock?->qty_available,
                'stock_qty_reserved' => $d->stockReserve?->stock?->qty_reserved,
                'pr_item_id' => $d->pr_item_id,
                'pr_item_name' => $d->prItem?->item_name,
            ])->values()->all(),
            'reserves' => $row->reserves->map(fn ($r) => [
                'id' => $r->id,
                'stock_id' => $r->stock_id,
                'stock_batch_number' => $r->stock?->batch_number,
                'status' => $r->status,
                'reference_no' => $r->reference_no,
                'keterangan' => $r->keterangan,
                'referensi_product' => $r->referensi_product,
                'product_id' => $r->product_id,
                'qty_available' => $r->stock?->qty_available,
                'qty_reserved' => $r->stock?->qty_reserved,
            ])->values()->all(),
            'details_count' => $row->details->count(),
            'reserves_count' => $row->reserves->count(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
