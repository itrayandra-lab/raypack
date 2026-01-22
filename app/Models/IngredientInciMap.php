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
        'supplier_id',
        'inci_name',
        'percentage_breakdown',
        'function_id'
    ];

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'ingredient_master_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function ingredientFunction()
    {
        return $this->belongsTo(IngredientFunction::class, 'function_id');
    }

    // Alias untuk kemudahan akses
    public function function()
    {
        return $this->ingredientFunction();
    }
}
