<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InciIngredient extends Model
{
    use HasFactory;

    protected $table = 'm_inci_ingredient';

    protected $fillable = [
        'id_m_ingredient_inci_map',
        'id_m_ingredient_master'
    ];

    public function inciMap()
    {
        return $this->belongsTo(IngredientInciMap::class, 'id_m_ingredient_inci_map');
    }

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'id_m_ingredient_master');
    }
}