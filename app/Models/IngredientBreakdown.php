<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IngredientBreakdown extends Model
{
    use HasFactory;

    protected $table = 'm_ingredient_breakdowns';

    protected $fillable = [
        'parent_ingredient_id',
        'child_ingredient_id',
        'percentage',
    ];

    protected $casts = [
        'percentage' => 'float',
    ];

    public function parentIngredient()
    {
        return $this->belongsTo(IngredientsTechnical::class, 'parent_ingredient_id');
    }

    public function childIngredient()
    {
        return $this->belongsTo(IngredientsTechnical::class, 'child_ingredient_id');
    }

    public function supplier()
    {
        return $this->hasOneThrough(
            Supplier::class,
            IngredientsTechnical::class,
            'id',
            'id',
            'child_ingredient_id',
            'supplier_id'
        );
    }
}
