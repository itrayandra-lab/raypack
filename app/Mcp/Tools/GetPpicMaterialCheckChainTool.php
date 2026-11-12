<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\PpicMaterialCheck;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_ppic_material_check_chain')]
#[Description('Returns the complete end-to-end PPIC material check chain (read-only). Requires the view ppic material check permission. Traces: check → PO → customer → product → brand → formula → ingredients (with stock availability, shortage, booking status, reserves, and stock movements) → productions (with batch numbers, quantities, and production status). Use this to answer "who is the customer, what are the ingredients, is there stock, is it lacking, is it booked by PPIC, is it produced, what is the batch number".')]
#[IsReadOnly]
class GetPpicMaterialCheckChainTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'ppic_material_check_chain';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->ppicMaterialChecks($user);
    }

    protected function idParameter(): string
    {
        return 'ppic_material_check_id';
    }

    protected function requestQuery(): Builder
    {
        return PpicMaterialCheck::query()
            ->select([
                'id',
                'po_id',
                'po_item_id',
                'formula_id',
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
                'purchaseOrder:id,po_number,po_date,customer_id,supplier_id,brand_id,status_order_id',
                'purchaseOrder.customer:id,nama_customer',
                'purchaseOrder.supplier:id,supplier_name',
                'purchaseOrder.brand:id,brand_name',
                'poItem:id,product_id,formula_id,netto,uom_id,qty,status_po_ingredient,status_verif',
                'poItem.product:id,name,sku_code,brand_id',
                'poItem.product.brand:id,brand_name',
                'formula:id,formula_no',
                'formula.details:id,formula_id,ingredient_master_id,percentage,supplier_id',
                'formula.details.ingredientMaster:id,name',
                'formula.details.supplier:id,supplier_name',
                'uom:id,name,symbol',
                'creator:id,name',
                'details:id,check_id,ingredient_master_id,original_ingredient_master_id,supplier_id,formula_detail_id,percentage,qty_kebutuhan,status_ketersediaan,selisih_kekurangan,stock_reserve_id,pr_item_id,rnd_approval_status',
                'details.ingredientMaster:id,name',
                'details.supplier:id,supplier_name',
                'details.stockReserve:id,stock_id,status,reference_no,keterangan,referensi_product,product_id,converted_qty',
                'details.stockReserve.stock:id,batch_number,item_type,item_id,uom_id,warehouses_category,qty_total,qty_available,qty_reserved,status_qc,expiry_date,po_reference',
                'details.stockReserve.stock.uom:id,name,symbol',
                'details.prItem:id,item_name',
                'reserves:id,stock_id,status,reference_no,keterangan,referensi_product,product_id,ppic_material_check_id,converted_qty',
                'reserves.stock:id,batch_number,item_type,item_id,uom_id,qty_available,qty_reserved,status_qc,expiry_date',
                'reserves.stock.uom:id,name,symbol',
                'productions:id,check_id,production_no,po_id,po_item_id,product_id,formula_id,category,netto,uom_id,qty_po,qty_production,total_production,total_lot,machine_id,warehouse_id,notes,created_by,created_at',
                'productions.purchaseOrder:id,po_number',
                'productions.product:id,name,sku_code,brand_id',
                'productions.product.brand:id,brand_name',
                'productions.uom:id,name,symbol',
                'productions.machine:id,machine_name,code_mc',
                'productions.warehouse:id,wh_name',
                'productions.creator:id,name',
                'productions.items:id,production_id,batch_no,lot_total,qty,qty_produced,qty_rejected,uom_id,production_date,expired_date,machine_id,status,notes',
                'productions.items.uom:id,name,symbol',
                'productions.items.machine:id,machine_name,code_mc',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        $po = $row->purchaseOrder;
        $poItem = $row->poItem;
        $product = $poItem?->product;
        $formula = $row->formula;

        $ingredients = [];
        foreach ($row->details as $d) {
            $reserve = $d->stockReserve;
            $stock = $reserve?->stock;

            $qtyAvailable = (float) ($stock?->qty_available ?? 0);
            $qtyReserved = (float) ($stock?->qty_reserved ?? 0);
            $qtyKebutuhan = (float) ($d->qty_kebutuhan ?? 0);
            $isEnough = $qtyAvailable >= $qtyKebutuhan;
            $shortage = max(0, $qtyKebutuhan - $qtyAvailable);

            if ($qtyAvailable <= 0 && $qtyReserved <= 0) {
                $stockStatus = 'Habis';
            } elseif ($qtyAvailable > 0 && $qtyReserved > 0) {
                $stockStatus = 'Ada Booking';
            } elseif ($qtyAvailable > 0) {
                $stockStatus = 'Ready';
            } else {
                $stockStatus = '-';
            }

            if ($reserve) {
                $bookingStatus = match ($reserve->status) {
                    'Pending' => 'Ada Booking Aktif',
                    'Consumed' => 'Sudah Diambil (Consumed)',
                    'Cancelled' => 'Dibatalkan',
                    default => $reserve->status,
                };
            } else {
                $bookingStatus = 'Belum Booking';
            }

            $ingredients[] = [
                'id' => $d->id,
                'ingredient_master_id' => $d->ingredient_master_id,
                'ingredient_name' => $d->ingredientMaster?->name,
                'original_ingredient_master_id' => $d->original_ingredient_master_id,
                'supplier_id' => $d->supplier_id,
                'supplier_name' => $d->supplier?->supplier_name,
                'formula_detail_id' => $d->formula_detail_id,
                'percentage' => $d->percentage,
                'qty_kebutuhan' => $d->qty_kebutuhan,
                'status_ketersediaan' => $d->status_ketersediaan,
                'selisih_kekurangan' => $d->selisih_kekurangan,
                'rnd_approval_status' => $d->rnd_approval_status,
                'stock' => [
                    'status' => $stockStatus,
                    'qty_available' => $qtyAvailable,
                    'qty_reserved' => $qtyReserved,
                    'qty_total' => $stock?->qty_total,
                    'is_enough_for_production' => $isEnough,
                    'shortage' => $shortage,
                    'uom_name' => $stock?->uom?->name,
                    'uom_symbol' => $stock?->uom?->symbol,
                    'status_qc' => $stock?->status_qc,
                    'expiry_date' => $stock?->expiry_date?->format('Y-m-d'),
                    'po_reference' => $stock?->po_reference,
                ],
                'booking' => [
                    'stock_reserve_id' => $d->stock_reserve_id,
                    'status' => $bookingStatus,
                    'reserve_status' => $reserve?->status,
                    'reference_no' => $reserve?->reference_no,
                    'keterangan' => $reserve?->keterangan,
                    'referensi_product' => $reserve?->referensi_product,
                    'stock_batch_number' => $stock?->batch_number,
                    'stock_id' => $stock?->id,
                    'converted_qty' => $reserve?->converted_qty,
                ],
                'produksi' => [
                    'status' => 'Belum Di Produksi',
                    'batch_no' => null,
                    'qty' => null,
                ],
                'pr_item_id' => $d->pr_item_id,
                'pr_item_name' => $d->prItem?->item_name,
            ];
        }

        $productions = [];
        foreach ($row->productions as $p) {
            $items = [];
            foreach ($p->items as $item) {
                $items[] = [
                    'id' => $item->id,
                    'batch_no' => $item->batch_no,
                    'lot_total' => $item->lot_total,
                    'qty' => $item->qty,
                    'qty_produced' => $item->qty_produced,
                    'qty_rejected' => $item->qty_rejected,
                    'uom_name' => $item->uom?->name,
                    'uom_symbol' => $item->uom?->symbol,
                    'production_date' => $item->production_date?->format('Y-m-d'),
                    'expired_date' => $item->expired_date?->format('Y-m-d'),
                    'machine_name' => $item->machine?->machine_name,
                    'machine_code' => $item->machine?->code_mc,
                    'status' => $item->status,
                    'notes' => $item->notes,
                ];
            }

            $productions[] = [
                'id' => $p->id,
                'production_no' => $p->production_no,
                'category' => $p->category,
                'po_number' => $p->purchaseOrder?->po_number,
                'product_name' => $p->product?->name,
                'product_sku_code' => $p->product?->sku_code,
                'brand_name' => $p->product?->brand?->brand_name,
                'formula_no' => $p->formula?->formula_no,
                'netto' => $p->netto,
                'uom_name' => $p->uom?->name,
                'uom_symbol' => $p->uom?->symbol,
                'qty_po' => $p->qty_po,
                'qty_production' => $p->qty_production,
                'total_production' => $p->total_production,
                'total_lot' => $p->total_lot,
                'machine_name' => $p->machine?->machine_name,
                'machine_code' => $p->machine?->code_mc,
                'warehouse_name' => $p->warehouse?->wh_name,
                'notes' => $p->notes,
                'created_by' => $p->creator?->name,
                'created_at' => $p->created_at?->toIso8601String(),
                'items' => $items,
            ];
        }

        return [
            'check' => [
                'id' => $row->id,
                'qty_produksi' => $row->qty_produksi,
                'netto_produk' => $row->netto_produk,
                'total_produksi' => $row->total_produksi,
                'overhead_type' => $row->overhead_type,
                'overhead_value' => $row->overhead_value,
                'uom_name' => $row->uom?->name,
                'uom_symbol' => $row->uom?->symbol,
                'notes' => $row->notes,
                'booking_status' => $row->getBookingStatusAttribute(),
                'created_by' => $row->creator?->name,
                'created_at' => $row->created_at?->toIso8601String(),
            ],
            'purchase_order' => [
                'id' => $po?->id,
                'po_number' => $po?->po_number,
                'po_date' => $po?->po_date?->format('Y-m-d'),
                'status_order_id' => $po?->status_order_id,
                'brand_name' => $po?->brand?->brand_name,
            ],
            'customer' => [
                'id' => $po?->customer_id,
                'nama_customer' => $po?->customer?->nama_customer,
            ],
            'supplier' => [
                'id' => $po?->supplier_id,
                'supplier_name' => $po?->supplier?->supplier_name,
            ],
            'product' => [
                'id' => $poItem?->product_id,
                'name' => $product?->name,
                'sku_code' => $product?->sku_code,
                'brand_name' => $product?->brand?->brand_name,
            ],
            'po_item' => [
                'id' => $poItem?->id,
                'item_name' => $poItem?->item_name,
                'qty' => $poItem?->qty,
                'netto' => $poItem?->netto,
                'status_po_ingredient' => $poItem?->status_po_ingredient,
                'status_verif' => $poItem?->status_verif,
            ],
            'formula' => [
                'id' => $formula?->id,
                'formula_no' => $formula?->formula_no,
            ],
            'ingredients' => $ingredients,
            'productions' => $productions,
            'reserves_summary' => [
                'total_reserves' => $row->reserves->count(),
                'pending_reserves' => $row->reserves->where('status', 'Pending')->count(),
                'consumed_reserves' => $row->reserves->where('status', 'Consumed')->count(),
                'cancelled_reserves' => $row->reserves->where('status', 'Cancelled')->count(),
            ],
            'productions_count' => $row->productions->count(),
            'details_count' => $row->details->count(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
