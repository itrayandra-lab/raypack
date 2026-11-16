<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingQc extends Model
{
    protected $table = 't_mixing_qc';

    protected $fillable = [
        'mixing_id',
        'qc_round',
        'qc_no',
        'batch_no',
        'product_name',
        'quantity_sample',
        'uom',
        'kondisi',
        'aging',
        'treatment',
        'note',
        'catatan',
        'tanggal',
        'status',
        'checked_by',
        'checked_at',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
        'tanggal'    => 'date:Y-m-d',
        'qc_round'   => 'integer',
    ];

    public function mixing()
    {
        return $this->belongsTo(Mixing::class, 'mixing_id');
    }

    public function checker()
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function items()
    {
        return $this->hasMany(MixingQcItem::class, 'mixing_qc_id');
    }

    public function viscoSamples()
    {
        return $this->hasMany(MixingQcVisco::class, 'mixing_qc_id');
    }
}
