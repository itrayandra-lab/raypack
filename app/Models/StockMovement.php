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
        'reference_no',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'qty_change'       => 'decimal:3',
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
}
