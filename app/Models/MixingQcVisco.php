<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingQcVisco extends Model
{
    protected $table = 't_quality_check_visco';

    protected $fillable = [
        'quality_check_item_id',
        'quality_check_id',
        'qc_round',
        'rotor',
        'revs',
        'angle',
        'visko',
    ];

    public function item()
    {
        return $this->belongsTo(MixingQcItem::class, 'quality_check_item_id');
    }

    public function qc()
    {
        return $this->belongsTo(MixingQc::class, 'quality_check_id');
    }
}
