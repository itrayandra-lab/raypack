<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QcFinishGoodsItem extends Model
{
    protected $table = 't_qc_finish_goods_items';

    protected $fillable = [
        'qc_finish_goods_id',
        'point_pengecekan',
        'standar',
        'hasil',
        'ket',
    ];

    public function qcFinishGoods()
    {
        return $this->belongsTo(QcFinishGoods::class, 'qc_finish_goods_id');
    }
}
