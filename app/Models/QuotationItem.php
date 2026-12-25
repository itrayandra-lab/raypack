<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    protected $fillable = [
        'quotation_id', 'product_id', 'qty', 'hpp', 'jis_amount', 'margin',
        'selling_price', 'previous_price', 'previous_quote_date', 'specification', 'note', 'is_option',
    ];

    protected $casts = ['previous_quote_date' => 'date', 'is_option' => 'boolean'];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
