<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpicPackagingCheck extends Model
{
    protected $table = 't_ppic_packaging_check';

    protected $fillable = [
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
    ];

    protected $casts = [
        'qty_produksi'   => 'decimal:3',
        'netto_produk'   => 'decimal:3',
        'overhead_value' => 'decimal:3',
        'total_produksi' => 'decimal:3',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function poItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'po_item_id');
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
        return $this->hasMany(PpicPackagingCheckDetail::class, 'check_id');
    }

    public function reserves()
    {
        return $this->hasMany(StockReserve::class, 'ppic_packaging_check_id');
    }

    public function getBookingStatusAttribute(): string
    {
        $reserves = $this->reserves;

        if ($reserves->isEmpty()) {
            return 'Hanya Cek';
        }

        $pendingExists = $reserves->contains(function ($r) {
            return $r->status === 'Pending';
        });

        return $pendingExists ? 'Ada Booking Aktif' : 'Selesai';
    }
}
