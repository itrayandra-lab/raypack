<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpicFormulaRevision extends Model
{
    protected $table = 't_ppic_formula_revision';

    protected $fillable = [
        'check_id',
        'check_detail_id',
        'formula_id',
        'old_ingredient_master_id',
        'new_ingredient_master_id',
        'alasan',
        'status',
        'rnd_note',
        'new_formula_id',
        'requested_by',
        'processed_by',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
    ];

    public function check()
    {
        return $this->belongsTo(PpicMaterialCheck::class, 'check_id');
    }

    public function checkDetail()
    {
        return $this->belongsTo(PpicMaterialCheckDetail::class, 'check_detail_id');
    }

    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function oldIngredient()
    {
        return $this->belongsTo(IngredientMaster::class, 'old_ingredient_master_id');
    }

    public function newIngredient()
    {
        return $this->belongsTo(IngredientMaster::class, 'new_ingredient_master_id');
    }

    public function newFormula()
    {
        return $this->belongsTo(Formula::class, 'new_formula_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending'     => 'Menunggu R&D',
            'in_progress' => 'Sedang Diproses',
            'selesai'     => 'Selesai',
            'ditolak'     => 'Ditolak',
            default       => $this->status,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending'     => 'warning',
            'in_progress' => 'info',
            'selesai'     => 'success',
            'ditolak'     => 'danger',
            default       => 'default',
        };
    }
}
