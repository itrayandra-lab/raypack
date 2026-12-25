<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryOrderItem extends Model
{
    protected $fillable = ['delivery_order_id', 'po_customer_item_id', 'qty_shipped', 'qty_per_carton'];

    public function deliveryOrder(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrder::class);
    }

    public function poCustomerItem(): BelongsTo
    {
        return $this->belongsTo(PoCustomerItem::class);
    }
}
