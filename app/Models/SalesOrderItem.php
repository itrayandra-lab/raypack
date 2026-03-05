<?php

namespace App\Models;

use App\Models\Product;
use App\Models\Uom;
use App\Models\Formula;
use App\Models\MasterData\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderItem extends Model
{
    protected $table = 't_sales_order_items';

    protected $fillable = [
        'sales_order_id', 'product_id', 'netto', 'uom_id', 'formula_id',
        'description', 'qty', 'price_per_qty', 'currency_rate', 'notes',
        'status_notif', 'status_verif', 'na_number'
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function statusVerifAttribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class, 'status_verif');
    }

    public function statusNotifAttribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class, 'status_notif');
    }
}