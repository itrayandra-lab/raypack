<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoaProdukJadiItem extends Model
{
    protected $table = 't_coa_finished_goods_items';

    protected $fillable = [
        'coa_finished_good_id',
        'section',
        'parameter',
        'specification',
        'result',
        'remarks',
    ];

    public function coaProdukJadi()
    {
        return $this->belongsTo(CoaProdukJadi::class, 'coa_finished_good_id');
    }
}
