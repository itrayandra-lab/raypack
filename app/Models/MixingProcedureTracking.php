<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingProcedureTracking extends Model
{
    protected $table = 't_mixing_procedure_tracking';

    protected $fillable = [
        'mixing_id',
        'procedure_id',
        'procedure_status',
        'temp',
        'waktu',
        'speed',
        'is_done',
        'done_at',
    ];

    protected $casts = [
        'temp' => 'float',
        'waktu' => 'float',
        'speed' => 'float',
        'is_done' => 'boolean',
        'done_at' => 'datetime',
    ];

    public function mixing()
    {
        return $this->belongsTo(Mixing::class, 'mixing_id');
    }

    public function procedure()
    {
        return $this->belongsTo(FormulaProcedure::class, 'procedure_id');
    }
}
