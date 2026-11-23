<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingQcVisco extends Model
{
    protected $table = 't_quality_check_visco';

    protected $fillable = [
        'mixing_qc_item_id',
        'mixing_qc_id',
        'qc_round',
        'rotor',
        'revs',
        'angle',
        'visko',
    ];

    public function item()
    {
        return $this->belongsTo(MixingQcItem::class, 'mixing_qc_item_id');
    }

    public function qc()
    {
        return $this->belongsTo(MixingQc::class, 'mixing_qc_id');
    }
}
