<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingTambahanProsedur extends Model
{
    protected $table = 't_mixing_tambahan_prosedur';

    protected $fillable = [
        'mixing_id',
        'original_procedure_id',
        'type',
        'step_no',
        'description',
        'temp',
        'waktu',
        'speed',
    ];

    public function mixing()
    {
        return $this->belongsTo(Mixing::class, 'mixing_id');
    }

    public function originalProcedure()
    {
        return $this->belongsTo(FormulaProcedure::class, 'original_procedure_id');
    }
}
