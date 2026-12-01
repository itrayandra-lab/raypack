<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormulaDetailHistory extends Model
{
    protected $table = 't_formula_detail_history';

    public $timestamps = false;

    protected $fillable = [
        'formula_id',
        'formula_detail_id',
        'ingredient_master_id',
        'action',
        'field_changed',
        'old_value',
        'new_value',
        'created_by',
        'operation_id',
        'created_at',
    ];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
        'created_at' => 'datetime',
    ];

    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function formulaDetail()
    {
        return $this->belongsTo(FormulaDetail::class, 'formula_detail_id');
    }

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'ingredient_master_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Riwayat dibuat oleh sistem; jangan diduplikasi ke creation.log / Log System Global.
    public function shouldLogCreation(): bool
    {
        return false;
    }
}
