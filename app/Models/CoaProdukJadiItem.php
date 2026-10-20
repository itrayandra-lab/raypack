<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoaProdukJadiItem extends Model
{
    protected $table = 't_coa_produk_jadi_items';

    protected $fillable = [
        'coa_produk_jadi_id',
        'section',
        'parameter',
        'specification',
        'result',
        'remarks',
    ];

    public function coaProdukJadi()
    {
        return $this->belongsTo(CoaProdukJadi::class, 'coa_produk_jadi_id');
    }
}
