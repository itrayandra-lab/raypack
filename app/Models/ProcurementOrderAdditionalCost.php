<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcurementOrderAdditionalCost extends Model
{
    protected $table = 't_procurement_order_additional_costs';

    protected $fillable = [
        'procurement_order_id',
        'description',
        'type',
        'amount',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function procurementOrder()
    {
        return $this->belongsTo(ProcurementOrder::class, 'procurement_order_id');
    }
}
