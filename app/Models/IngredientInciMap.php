<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IngredientInciMap extends Model
{
    use HasFactory;

    protected $table = 'm_ingredient_inci_map';

    protected $fillable = [
        'ingredient_master_id',
        'inci_name',
        'percentage_breakdown',
        'function_id'
    ];

    protected $casts = [
        'percentage_breakdown' => 'decimal:12'
    ];

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'ingredient_master_id');
    }

    public function ingredientFunction()
    {
        return $this->belongsTo(IngredientFunction::class, 'function_id');
    }
}