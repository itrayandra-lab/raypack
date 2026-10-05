<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturBarangItem extends Model
{
    protected $table = 't_retur_barang_item';

    protected $fillable = [
        'retur_barang_id', 'procurement_order_item_id', 'stock_id',
        'qty_retur', 'alasan_item',
    ];

    protected $casts = [
        'qty_retur' => 'decimal:4',
    ];

    public function returBarang()
    {
        return $this->belongsTo(ReturBarang::class, 'retur_barang_id');
    }

    public function procurementOrderItem()
    {
        return $this->belongsTo(ProcurementOrderItem::class, 'procurement_order_item_id');
    }

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }

    // ─── Resolusi Supplier ───

    public function resolutions()
    {
        return $this->hasMany(ReturnResolution::class, 'retur_barang_item_id');
    }

    /**
     * Sisa qty (satuan batch stok, mis. gr) yang belum ada keputusan finalnya.
     */
    public function sisaBelumSelesai(): float
    {
        $used = (float) $this->resolutions()->sum('qty');
        return max(0, (float) $this->qty_retur - $used);
    }

    /**
     * Konversi qty dari satuan batch stok (mis. gr) ke satuan item PO (mis. kg)
     * memakai rasio konversi yang tersimpan pada record stok.
     */
    public function konversiKeSatuanPo(float $qtyStockUnit): float
    {
        $stock = $this->stock;
        if (!$stock) {
            return $qtyStockUnit;
        }

        if (
            $stock->original_uom_id !== $stock->converted_uom_id
            && (float) $stock->converted_qty > 0
            && (float) $stock->original_qty > 0
        ) {
            return round($qtyStockUnit * ((float) $stock->original_qty / (float) $stock->converted_qty), 4);
        }

        return $qtyStockUnit;
    }
}
