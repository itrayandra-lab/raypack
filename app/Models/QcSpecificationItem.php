<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QcSpecificationItem extends Model
{
    protected $table = 't_qc_specification_item';

    protected $fillable = [
        'qc_specification_id',
        'specification_point',
        'specification',
        'method',
    ];

    public function qcSpecification()
    {
        return $this->belongsTo(QcSpecification::class, 'qc_specification_id');
    }
}
