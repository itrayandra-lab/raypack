<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpicMaterialCheckDetailHistory extends Model
{
    protected $table = 't_ppic_material_check_detail_history';

    public $timestamps = false;

    protected $casts = [
        'created_at' => 'datetime',
    ];

    protected $fillable = [
        'check_detail_id',
        'check_id',
        'ingredient_master_id',
        'action',
        'field_changed',
        'old_value',
        'new_value',
        'created_by',
        'created_at',
    ];

    public function checkDetail()
    {
        return $this->belongsTo(PpicMaterialCheckDetail::class, 'check_detail_id');
    }

    public function check()
    {
        return $this->belongsTo(PpicMaterialCheck::class, 'check_id');
    }

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'ingredient_master_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
