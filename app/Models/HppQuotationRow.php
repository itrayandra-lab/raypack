<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HppQuotationRow extends Model
{
    protected $table = 't_hpp_quotation_rows';

    protected $fillable = [
        'hpp_calculation_id',
        'moq',
        'netto_ml',
        'loss_value',
        'keterangan',
        'hpp_per_gram',
        'jumlah_netto',
        'costs',
        'harga',
        'sort_order',
        'price_id',
        'extra_total',
        'total_price',
        'offer_price',
        'vat_amount',
        'offer_price_with_vat',
    ];

    protected $casts = [
        'moq' => 'decimal:4',
        'netto_ml' => 'decimal:4',
        'loss_value' => 'decimal:4',
        'hpp_per_gram' => 'decimal:4',
        'jumlah_netto' => 'decimal:4',
        'harga' => 'decimal:4',
        'costs' => 'array',
    ];

    public function calculation(): BelongsTo
    {
        return $this->belongsTo(HppCalculation::class, 'hpp_calculation_id');
    }
}
