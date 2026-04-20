<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcurementOrderItemPrice extends Model
{
    protected $table = 't_procurement_order_item_price';

    protected $fillable = [
        'item_id', 'converter_id', 'currency_code',
        'kurs_snapshot', 'amount', 'amount_idr',
    ];

    protected $casts = [
        'kurs_snapshot' => 'decimal:4',
        'amount'        => 'decimal:4',
        'amount_idr'    => 'decimal:2',
    ];

    public function item()
    {
        return $this->belongsTo(ProcurementOrderItem::class, 'item_id');
    }

    public function converter()
    {
        return $this->belongsTo(Converter::class, 'converter_id');
    }
}
