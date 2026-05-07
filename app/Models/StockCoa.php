<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockCoa extends Model
{
    protected $table = 't_stock_coa';

    protected $fillable = [
        'stock_id',
        'expired_date',
        'file_path',
        'created_by',
    ];

    protected $casts = [
        'expired_date'  => 'date',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }
}
