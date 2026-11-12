<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HppCalculationItem extends Model
{
    public $timestamps = false;

    protected $table = 't_hpp_calculation_items';

    protected $fillable = [
        'hpp_calculation_id',
        'raw_material_id',
        'supplier_id',
        'raw_material_name',
        'supplier_name',
        'percentage',
        'price_per_kg',
        'price_per_gram',
        'total_price',
    ];

    protected $casts = [
        'percentage' => 'decimal:4',
        'price_per_kg' => 'decimal:4',
        'price_per_gram' => 'decimal:4',
        'total_price' => 'decimal:4',
    ];

    public function calculation(): BelongsTo
    {
        return $this->belongsTo(HppCalculation::class, 'hpp_calculation_id');
    }
}
