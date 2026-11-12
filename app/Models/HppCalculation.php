<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HppCalculation extends Model
{
    protected $table = 't_hpp_calculations';

    protected $fillable = [
        'formula_id',
        'formula_number',
        'quotation_no',
        'customer_id',
        'quotation_vat_status',
        'quotation_vat_percentage',
        'revision_no',
        'vat_status',
        'vat_percentage',
        'addition_input',
        'total_materials_cost',
        'total_vat_amount',
        'addition_amount',
        'final_price_per_gram',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'vat_percentage' => 'decimal:2',
        'total_materials_cost' => 'decimal:4',
        'total_vat_amount' => 'decimal:4',
        'addition_amount' => 'decimal:4',
        'final_price_per_gram' => 'decimal:4',
        'approved_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(HppCalculationItem::class, 'hpp_calculation_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function quotationExtraCosts(): HasMany
    {
        return $this->hasMany(HppQuotationExtraCost::class, 'hpp_calculation_id')->orderBy('sort_order');
    }

    public function quotationRows(): HasMany
    {
        return $this->hasMany(HppQuotationRow::class, 'hpp_calculation_id')->orderBy('sort_order');
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
