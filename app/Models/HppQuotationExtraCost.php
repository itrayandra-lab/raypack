<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HppQuotationExtraCost extends Model
{
    protected $table = 't_hpp_quotation_extra_costs';

    protected $fillable = [
        'hpp_calculation_id',
        'name',
        'price',
        'qty',
        'netto_ml',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:4',
        'qty' => 'decimal:4',
        'netto_ml' => 'decimal:4',
    ];

    public function calculation(): BelongsTo
    {
        return $this->belongsTo(HppCalculation::class, 'hpp_calculation_id');
    }
}
