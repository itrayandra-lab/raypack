<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockReserve extends Model
{
    protected $table = 't_stock_reserve';

    protected $fillable = [
        'stock_id',
        'qty_number',
        'requester_id',
        'status',
        'reference_no',
        'keterangan',
    ];

    protected $casts = [
        'qty_number' => 'decimal:3',
        'status'     => 'string',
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

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', 'Pending');
    }

    public function scopeByRequester($query, $userId)
    {
        return $query->where('requester_id', $userId);
    }
}
