<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceRequestItem extends Model
{
    protected $table = 't_price_request_items';

    protected $fillable = ['price_request_id', 'formula_id', 'description'];

    public function priceRequest(): BelongsTo
    {
        return $this->belongsTo(PriceRequest::class, 'price_request_id');
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }
}
