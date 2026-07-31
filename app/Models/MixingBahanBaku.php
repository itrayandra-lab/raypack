<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingBahanBaku extends Model
{
    protected $table = 't_mixing_bahan_baku';

    protected $fillable = [
        'mixing_id',
        'check_detail_id',
        'ingredient_master_id',
        'is_checked',
        'checked_at',
    ];

    protected $casts = [
        'is_checked' => 'boolean',
        'checked_at' => 'datetime',
    ];

    public function mixing()
    {
        return $this->belongsTo(Mixing::class, 'mixing_id');
    }

    public function checkDetail()
    {
        return $this->belongsTo(PpicMaterialCheckDetail::class, 'check_detail_id');
    }

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'ingredient_master_id');
    }
}
