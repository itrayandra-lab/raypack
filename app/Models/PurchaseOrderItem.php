<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    use HasFactory;

    protected $table = 't_purchase_orders_items';

    protected $fillable = [
        'purchase_orders_id',
        'product_id',
        'netto',
        'uom_id',
        'formula_id',
        'description',
        'qty',
        'price_per_qty',
        'currency_rate',
        'notes',
        'status_notif',
        'status_verif',
        'na_number'
    ];

    protected $casts = [
        'qty' => 'integer',
        'price_per_qty' => 'decimal:2'
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class , 'purchase_orders_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class);
    }

    public function formula()
    {
        return $this->belongsTo(Formula::class);
    }

    public function statusNotifAttribute()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'status_notif', 'code');
    }

    public function statusVerifAttribute()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'status_verif', 'code');
    }
}
