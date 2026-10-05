<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionCalculationHistory extends Model
{
    protected $table = 't_production_calculation_history';

    protected $fillable = [
        'formula_id',
        'formula_no',
        'product_name',
        'product_name_rnd',
        'qty_produksi',
        'netto',
        'overhead_type',
        'overhead_value',
        'total_produksi',
        'no_batch',
        'keterangan',
        'created_by',
    ];

    protected $casts = [
        'qty_produksi' => 'decimal:3',
        'netto' => 'decimal:3',
        'overhead_value' => 'decimal:3',
        'total_produksi' => 'decimal:3',
    ];

    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}