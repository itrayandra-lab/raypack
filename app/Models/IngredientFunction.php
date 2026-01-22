<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IngredientFunction extends Model
{
    protected $table = 'm_ingredient_function';
    
    protected $fillable = [
        'function_name',
        'function_code',
        'description'
    ];

    public function rawMaterials()
    {
        return $this->hasMany(RawMaterial::class, 'function_id');
    }

    public function ingredientMasters()
    {
        return $this->belongsToMany(IngredientMaster::class, 'm_ingredient_function_map', 'function_id', 'ingredient_master_id');
    }
}
