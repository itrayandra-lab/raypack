<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $table = 't_stock_movement';

    protected $fillable = [
        'stock_id',
        'transaction_date',
        'batch_number',
        'movement_type',
        'qty_change',
        'original_uom_id',
        'converted_uom_id',
        'original_qty',
        'converted_qty',
        'reference_no',
        'referensi_product',
        'product_id',
        'notes',
        'created_by',
        'stock_reserve_id',
        'surat_jalan_id',
    ];

    protected $casts = [
        'qty_change'       => 'decimal:3',
        'original_qty'     => 'decimal:3',
        'converted_qty'    => 'decimal:3',
        'transaction_date' => 'date',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function originalUom()
    {
        return $this->belongsTo(Uom::class, 'original_uom_id');
    }

    public function convertedUom()
    {
        return $this->belongsTo(Uom::class, 'converted_uom_id');
    }

    public function reserve()
    {
        return $this->belongsTo(StockReserve::class, 'stock_reserve_id');
    }

    public function deliveryNote()
    {
        return $this->belongsTo(DeliveryNote::class, 'surat_jalan_id');
    }
}
