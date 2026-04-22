<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpicFormulaRevisionItem extends Model
{
    protected $table = 't_ppic_formula_revision_item';

    protected $fillable = [
        'revision_id',
        'type',
        'old_ingredient_master_id',
        'new_ingredient_master_id',
        'check_detail_id',
        'alasan_item',
    ];

    public function revision()
    {
        return $this->belongsTo(PpicFormulaRevision::class, 'revision_id');
    }

    public function oldIngredient()
    {
        return $this->belongsTo(IngredientMaster::class, 'old_ingredient_master_id');
    }

    public function newIngredient()
    {
        return $this->belongsTo(IngredientMaster::class, 'new_ingredient_master_id');
    }

    public function checkDetail()
    {
        return $this->belongsTo(PpicMaterialCheckDetail::class, 'check_detail_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'replace' ? 'Ganti' : 'Tambah';
    }

    public function getTypeColorAttribute(): string
    {
        return $this->type === 'replace' ? 'warning' : 'info';
    }
}
