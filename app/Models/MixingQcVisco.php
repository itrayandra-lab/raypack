<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingQcVisco extends Model
{
    protected $table = 't_mixing_qc_visco';

    protected $fillable = [
        'mixing_qc_item_id',
        'rotor',
        'revs',
        'angle',
        'visko',
    ];

    public function item()
    {
        return $this->belongsTo(MixingQcItem::class, 'mixing_qc_item_id');
    }
}
