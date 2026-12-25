<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoCustomerItem extends Model
{
    protected $fillable = [
        'po_customer_id', 'product_id', 'qty', 'delivered_qty', 'hpp', 'jis_amount', 'margin', 'selling_price', 'specification',
    ];

    public function poCustomer(): BelongsTo
    {
        return $this->belongsTo(PoCustomer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function remainingQty(): int
    {
        return max(0, $this->qty - $this->delivered_qty);
    }
}
