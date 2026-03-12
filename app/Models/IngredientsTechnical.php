<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IngredientsTechnical extends Model
{
    use HasFactory;

    protected $table = 'm_ingredients_technical';

    protected $fillable = [
        'ingredient_code',
        'ingredient_master_id',
        'ingredient_name',
        'supplier_id',
        'appearance',
        'odor',
        'ph_range',
        'shelf_life_months',
        'halal_status',
        'halal_certification_body',
        'msds_file_path',
        'coa_sample_path',
        'specification_file_path',
        'producer_country',
        'technical_note'
    ];

    protected $casts = [
        'shelf_life_months' => 'integer'
    ];

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'ingredient_master_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function getHalalStatusLabelAttribute()
    {
        return $this->halal_status === 'Halal' ? 'Halal' : 'Belum Halal';
    }

    public function getHalalStatusBadgeAttribute()
    {
        return $this->halal_status === 'Halal' ? 'badge-success' : 'badge-warning';
    }
}