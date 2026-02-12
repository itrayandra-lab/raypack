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
        'description',
        'qty',
        'price_per_qty',
        'notes'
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
}
