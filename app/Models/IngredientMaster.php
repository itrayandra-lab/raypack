<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IngredientMaster extends Model
{
    use HasFactory;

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
        return $this->belongsToMany(
            IngredientInciMap::class, 
            'm_inci_ingredient', 
            'id_m_ingredient_master', 
            'id_m_ingredient_inci_map'
        );
    }

    public function technicalIngredients()
    {
        return $this->hasMany(IngredientsTechnical::class, 'ingredient_master_id');
    }
}