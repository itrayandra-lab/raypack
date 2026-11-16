<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingQcItem extends Model
{
    protected $table = 't_quality_check_item';

    protected $fillable = [
        'mixing_qc_id',
        'point_pengecekan',
        'standar',
        'hasil',
        'status',
    ];

    public function mixingQc()
    {
        return $this->belongsTo(MixingQc::class, 'mixing_qc_id');
    }

    public function viscoSamples()
    {
        return $this->hasMany(MixingQcVisco::class, 'mixing_qc_item_id');
    }
}
