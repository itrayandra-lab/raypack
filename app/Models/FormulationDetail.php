<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormulationDetail extends Model
{
    protected $table = 'formulations_details';

    protected $fillable = [
        'formulations_id',
        'phase',
        'raw_material_detail_id',
        'weighing_qty',
        'raw_material_percentage',
        'netto',
        'unit',
        'actual_weighing_qty',
    ];

    
    public function formulation(): BelongsTo
    {
        return $this->belongsTo(Formulation::class, 'formulations_id');
    }

    
    public function rawMaterialDetail(): BelongsTo
    {
        return $this->belongsTo(RawMaterialDetail::class, 'raw_material_detail_id');
    }
}
