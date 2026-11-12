<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CostingParameter extends Model
{
    protected $table = 't_costing_parameters';

    protected $fillable = [
        'code',
        'name',
        'parameter_type',
        'application_stage',
        'calculation_type',
        'value',
        'value_text',
        'currency_code',
        'target_currency_code',
        'calculation_basis',
        'basis_quantity',
        'effective_from',
        'effective_to',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:4',
        'basis_quantity' => 'decimal:4',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_active' => 'boolean',
    ];
}
