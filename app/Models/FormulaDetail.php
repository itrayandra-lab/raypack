<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormulaDetail extends Model
{
    protected $table = 't_formula_detail';
    
    protected $fillable = [
        'formula_id',
        'phase',
        'ingredient_master_id',
        'ingredient_inci_map_id',
        'supplier_id',
        'function_id',
        'percentage',
        'quantity_weighted',
        'note_change',
        'logged_at'
    ];

    protected $casts = [
        'percentage' => 'decimal:3',
        'quantity_weighted' => 'decimal:3',
        'logged_at' => 'datetime'
    ];

    public function formula()
    {
        return $this->belongsTo(Formula::class);
    }

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class);
    }

    public function ingredientInciMap()
    {
        return $this->belongsTo(IngredientInciMap::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function ingredientFunction()
    {
        return $this->belongsTo(IngredientFunction::class, 'function_id');
    }

    // Alias untuk backward compatibility
    public function function()
    {
        return $this->belongsTo(IngredientFunction::class, 'function_id');
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->logged_at = now();
        });

        static::saved(function ($model) {
            $model->formula->updateTotalPercentage();
        });

        static::deleted(function ($model) {
            $model->formula->updateTotalPercentage();
        });
    }

    public function calculateQuantityWeighted()
    {
        if ($this->formula && $this->percentage) {
            $this->quantity_weighted = ($this->percentage / 100) * $this->formula->netto;
            return $this->quantity_weighted;
        }
        return 0;
    }
}