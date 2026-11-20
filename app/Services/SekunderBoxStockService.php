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
     * Cari stok GPJ yang menjadi asal sebuah dus.
     *
     * stock_id adalah sumber utama. Untuk dus lama / dus yang dikirim sebelum
     * kolom stock_id ada, fallback ke kombinasi produk + batch + gudang + pcs.
     * Jika $minQty diisi, stok dengan qty tersedia cukup diprioritaskan; stok
     * yang sudah tertaut langsung ke dus tetap dipakai agar tidak berpindah stok.
     */
    public function findStockForBox(SekunderBox $box, ?int $preferredStockId = null, ?float $minQty = null): ?Stock
    {
        $item = $box->productionItem;
        $productId = optional(optional($item)->production)->product_id;
        if (!$productId) {
            return null;
        }

        $warehouse = Warehouse::where('type', 'Finished Goods')->first();
        $uomPcs = Uom::where('symbol', 'pcs')->orWhere('name', 'PCS')->first();
        $batchNumber = $box->batch_number ?: optional($item)->batch_no;

        $baseQuery = function () use ($productId, $batchNumber, $warehouse, $uomPcs) {
            return Stock::query()
                ->where('item_type', 'FinishGoodItem')
                ->where('item_id', $productId)
                ->where('batch_number', $batchNumber)
                ->where('warehouses_category', 'Gudang Produk Jadi')
                ->when($warehouse, fn($q) => $q->where('warehouse_id', $warehouse->id))
                ->when($uomPcs, fn($q) => $q->where('uom_id', $uomPcs->id));
        };

        // stock_id pada dus adalah sumber paling kuat. Jangan pindah ke stok
        // lain hanya karena qty-nya kebetulan lebih besar.
        if ($box->stock_id) {
            $linked = $baseQuery()->whereKey($box->stock_id)->first();
            if ($linked) {
                return $linked;
            }
        }

        $preferredIds = $preferredStockId ? [(int) $preferredStockId] : [];

        foreach ($preferredIds as $stockId) {
            $stock = $baseQuery()->whereKey($stockId)->first();
            if ($stock && ($minQty === null || (float) $stock->qty_available >= $minQty)) {
                return $stock;
            }
        }

        $query = $baseQuery();
        if ($minQty !== null) {
            $query->where('qty_available', '>=', $minQty);
        }

        $stock = $query->orderBy('id')->first();
        if ($stock) {
            return $stock;
        }

        // Kembalikan stok yang paling relevan meskipun qty tidak cukup,
        // supaya pemanggil bisa menampilkan pesan stok tersedia.
        foreach ($preferredIds as $stockId) {
            $stock = $baseQuery()->whereKey($stockId)->first();
            if ($stock) {
                return $stock;
            }
        }

        return $baseQuery()->orderBy('id')->first();
    }

    /**
     * Buat/tambah Stock FinishGoodItem di Gudang Produk Jadi dari 1 dus sekunder.
     * Stok FG langsung Release (tanpa QC gudang) + catat StockMovement 'Masuk'.
     * QC produk jadi dicatat per batch produksi di t_quality_check (QcProdukJadiController).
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

        $productId = optional(optional($item)->production)->product_id;
        if (!$productId) {
            throw new \Exception('Produk untuk batch ' . ($item->batch_no ?? '-') . ' tidak ditemukan.');
        }

        // Dus yang sudah tertaut ke stok GPJ tidak boleh diterima ulang.
        // Jika statusnya masih dikirim, retur harus lewat halaman GPJ.
        if ($box->stock_id) {
            throw new \Exception(
                'Dus ' . ($box->box_code ?? $box->box_number) .
                ' sudah tercatat di stok GPJ. Gunakan Retur dari Gudang Produk Jadi, bukan terima ulang.'
            );
        }

        // Ambil no PO dari production (lewat t_production_po_items; bisa NULL)
        $poNumber = null;
        if ($item && $item->production) {
            $poNumber = optional(optional($item->production->poItems->first())->purchaseOrder)->po_number;
        }

        $existing = Stock::where('item_type', 'FinishGoodItem')
            ->where('item_id', $productId)
            ->where('batch_number', $item->batch_no)
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->where('warehouse_id', $warehouse->id)
            ->where('uom_id', $uomPcs->id)
            ->first();

        $qty = (float) $box->total_units;

        if ($existing) {
            $existing->increment('qty_total', $qty);
            $existing->increment('qty_available', $qty);
            $existing->increment('original_qty', $qty);
            $existing->increment('converted_qty', $qty);
            $existing->update([
                'updated_by' => $userId,
                'po_reference' => $existing->po_reference ?: $poNumber,
            ]);
            $stock = $existing;
        } else {
            $stock = Stock::create([
                'batch_number'        => $item->batch_no,
                'item_type'           => 'FinishGoodItem',
                'item_id'             => $productId,
                'po_reference'        => $poNumber,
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
                // Stok langsung Release; QC produk jadi berjalan terpisah dari batch produksi.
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
            'notes'            => 'Box: ' . ($box->box_code ?? $box->box_number) . ' | ' . $item->batch_no,
            'created_by'       => $userId,
        ]);

        // Tautkan dus ke stok GPJ tempat masuknya
        $box->update(['stock_id' => $stock->id]);

        return $stock;
    }
}
