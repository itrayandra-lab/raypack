<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FillingSampling extends Model
{
    protected $table = 't_filling_sampling';

    protected $fillable = [
        'filling_id',
        'sample_no',
        'netto_aktual',
        'keterangan',
    ];

    public function filling()
    {
        return $this->belongsTo(Filling::class, 'filling_id');
    }
}
