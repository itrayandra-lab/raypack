<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockReserve extends Model
{
    protected $table = 't_stock_reserve';

    protected $fillable = [
        'stock_id',
        'qty_number',
        'original_uom_id',
        'converted_uom_id',
        'original_qty',
        'converted_qty',
        'requester_id',
        'status',
        'reference_no',
        'keterangan',
        'referensi_product',
        'product_id',
        'ppic_material_check_id',
        'ppic_packaging_check_id',
        'ppic_packaging_check_detail_id',
    ];

    protected $casts = [
        'qty_number'    => 'decimal:3',
        'original_qty'  => 'decimal:3',
        'converted_qty' => 'decimal:3',
        'status'        => 'string',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }

    public function requester()
    {
        return $this->belongsTo(\App\Models\User::class, 'requester_id');
    }

    public function originalUom()
    {
        return $this->belongsTo(Uom::class, 'original_uom_id');
    }

    public function convertedUom()
    {
        return $this->belongsTo(Uom::class, 'converted_uom_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function ppicPackagingCheck()
    {
        return $this->belongsTo(\App\Models\PpicPackagingCheck::class, 'ppic_packaging_check_id');
    }

    public function ppicPackagingCheckDetail()
    {
        return $this->belongsTo(\App\Models\PpicPackagingCheckDetail::class, 'ppic_packaging_check_detail_id');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'Pending');
    }

    public function scopeByRequester($query, $userId)
    {
        return $query->where('requester_id', $userId);
    }
}
