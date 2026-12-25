<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoSupplierItem extends Model
{
    protected $fillable = ['po_supplier_id', 'po_customer_item_id', 'product_id', 'qty', 'unit_cost', 'subtotal'];

    public function poSupplier(): BelongsTo
    {
        return $this->belongsTo(PoSupplier::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function poCustomerItem(): BelongsTo
    {
        return $this->belongsTo(PoCustomerItem::class);
    }
}
