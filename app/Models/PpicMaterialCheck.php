<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpicMaterialCheck extends Model
{
    protected $table = 't_ppic_material_check';

    protected $fillable = [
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
    ];

    protected $casts = [
        'qty_produksi'   => 'decimal:3',
        'netto_produk'   => 'decimal:3',
        'overhead_value' => 'decimal:3',
        'total_produksi' => 'decimal:3',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function poItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'po_item_id');
    }

    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function details()
    {
        return $this->hasMany(PpicMaterialCheckDetail::class, 'check_id');
    }

    public function productions()
    {
        return $this->hasMany(Production::class, 'check_id');
    }

    public function formulaRevisions()
    {
        return $this->hasMany(PpicFormulaRevision::class, 'check_id');
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /**
     * Status booking sesi: 'Hanya Cek', 'Ada Booking Aktif', 'Selesai'
     *
     * - 'Hanya Cek'       : tidak ada detail yang memiliki stock_reserve_id
     * - 'Ada Booking Aktif': ada detail dengan StockReserve berstatus 'Pending'
     * - 'Selesai'          : semua reserve sudah selesai (tidak ada yang Pending)
     */
    public function getBookingStatusAttribute(): string
    {
        $details = $this->details;
        $withReserve = $details->filter(function ($detail) {
            return $detail->stock_reserve_id && optional($detail->stockReserve)->status !== 'Cancelled';
        });

        if ($withReserve->isEmpty()) {
            return 'Hanya Cek';
        }

        $pendingExists = $withReserve->contains(function ($detail) {
            return optional($detail->stockReserve)->status === 'Pending';
        });

        return $pendingExists ? 'Ada Booking Aktif' : 'Selesai';
    }
}
