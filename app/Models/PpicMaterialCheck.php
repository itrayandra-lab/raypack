<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PpicMaterialCheck extends Model
{
    use HasFactory;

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

    public function reserves()
    {
        return $this->hasMany(StockReserve::class, 'ppic_material_check_id');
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
     * Status booking sesi: 'Belum Booking', 'Ada Booking Aktif', 'Selesai'
     *
     * - 'Belum Booking'     : tidak ada StockReserve untuk check ini
     * - 'Ada Booking Aktif' : ada StockReserve berstatus 'Pending'
     * - 'Selesai'           : semua StockReserve berstatus 'Consumed' (none Pending)
     */
    public function getBookingStatusAttribute(): string
    {
        $reserves = $this->reserves()->where('status', '!=', 'Cancelled')->get();

        if ($reserves->isEmpty()) {
            return 'Belum Booking';
        }

        $pendingExists = $reserves->contains(function ($r) {
            return $r->status === 'Pending';
        });

        return $pendingExists ? 'Ada Booking Aktif' : 'Selesai';
    }
}
