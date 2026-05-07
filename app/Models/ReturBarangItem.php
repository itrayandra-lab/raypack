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
}
