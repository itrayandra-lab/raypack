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
        'function_materials_id', 
        'raw_material_id',
        'supplier_id',
    ];

    
    public function formulation(): BelongsTo
    {
        return $this->belongsTo(Formulation::class, 'formulations_id');
    }

    
    public function rawMaterialDetail(): BelongsTo
    {
        return $this->belongsTo(RawMaterialDetail::class, 'raw_material_detail_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function rawMaterial()
    {
        return $this->belongsTo(RawMaterial::class, 'raw_material_id');
    }

    public function functionMaterial()
    {
        return $this->belongsTo(FunctionMaterial::class, 'function_materials_id');
    }
}
