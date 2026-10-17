<?php

namespace App\Services;

use App\Models\SekunderBox;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Uom;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;

class SekunderBoxStockService
{
    /**
     * Buat/tambah Stock FinishGoodItem di Gudang Produk Jadi dari 1 dus sekunder.
     * Stok FG langsung Release (tanpa QC gudang) + catat StockMovement 'Masuk'.
     * Dipakai saat dus diterima gudang (halaman receiving GPJ maupun scan QR).
     */
    public function createStockFromBox(SekunderBox $box, ?int $userId = null): Stock
    {
        $userId ??= Auth::id();

        $warehouse = Warehouse::where('type', 'Finished Goods')->first();
        if (!$warehouse) {
            throw new \Exception('Warehouse Gudang Produk Jadi belum dikonfigurasi.');
        }

        $uomPcs = Uom::where('symbol', 'pcs')->orWhere('name', 'PCS')->first();
        if (!$uomPcs) {
            throw new \Exception('Satuan pcs belum dikonfigurasi.');
        }

        $item = $box->productionItem;

        $existing = Stock::where('item_type', 'FinishGoodItem')
            ->where('item_id', $item->id)
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->where('warehouse_id', $warehouse->id)
            ->where('uom_id', $uomPcs->id)
            ->first();

        $qty = (float) $box->qty_dus;

        if ($existing) {
            $existing->increment('qty_total', $qty);
            $existing->increment('qty_available', $qty);
            $existing->increment('original_qty', $qty);
            $existing->increment('converted_qty', $qty);
            $existing->update(['updated_by' => $userId]);
            $stock = $existing;
        } else {
            $stock = Stock::create([
                'batch_number'        => $item->batch_no,
                'item_type'           => 'FinishGoodItem',
                'item_id'             => $item->id,
                'warehouse_id'        => $warehouse->id,
                'warehouses_category' => 'Gudang Produk Jadi',
                'uom_id'              => $uomPcs->id,
                'original_uom_id'     => $uomPcs->id,
                'original_qty'        => $qty,
                'converted_uom_id'    => $uomPcs->id,
                'converted_qty'       => $qty,
                'date_in'             => now()->toDateString(),
                'expiry_date'         => $item->expired_date,
                'qty_total'           => $qty,
                'qty_available'       => $qty,
                'qty_reserved'        => 0,
                'status_qc'           => 'Release',
                'note'                => $item->batch_no,
                'created_by'          => $userId,
            ]);
        }

        StockMovement::create([
            'stock_id'         => $stock->id,
            'transaction_date' => now()->toDateString(),
            'batch_number'     => $item->batch_no,
            'movement_type'    => 'Masuk',
            'qty_change'       => $qty,
            'original_uom_id'  => $uomPcs->id,
            'converted_uom_id' => $uomPcs->id,
            'original_qty'     => $qty,
            'converted_qty'    => $qty,
            'reference_no'     => 'SEKUNDER-' . $item->id,
            'notes'            => 'Box: ' . ($box->id_dus ?? $box->no_dus) . ' | ' . $item->batch_no,
            'created_by'       => $userId,
        ]);

        return $stock;
    }
}
