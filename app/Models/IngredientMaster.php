<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IngredientMaster extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'm_ingredient_master';

    protected $fillable = [
        'name',
        'cas_number',
        'usage_percentage',
        'security_statement',
        'cir_file_path',
        'dosage_form'
    ];

    public function functions()
    {
        return $this->belongsToMany(
            IngredientFunction::class, 
            'm_ingredient_function_map', 
            'ingredient_master_id', 
            'function_id'
        );
    }

    public function inciMaps()
    {
        return $this->hasMany(IngredientInciMap::class, 'ingredient_master_id');
    }

    public function technicalIngredients()
    {
        return $this->hasMany(IngredientsTechnical::class, 'ingredient_master_id');
    }
}