<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingQcItemRecord extends Model
{
    protected $table = 't_quality_check_item_record';

    protected $fillable = [
        'mixing_qc_record_id',
        'point_pengecekan',
        'standar',
        'hasil',
        'status',
    ];

    public function mixingQcRecord()
    {
        return $this->belongsTo(MixingQcRecord::class, 'mixing_qc_record_id');
    }
}
