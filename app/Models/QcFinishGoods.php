<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QcFinishGoods extends Model
{
    protected $table = 't_qc_finish_goods';

    protected $fillable = [
        'production_item_id',
        'product_id',
        'batch_number',
        'product_name',
        'conclusion',
        'deviation_file',
        'deviation_note',
        'checked_by',
        'checked_at',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
    ];

    public function productionItem()
    {
        return $this->belongsTo(ProductionItem::class, 'production_item_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function items()
    {
        return $this->hasMany(QcFinishGoodsItem::class, 'qc_finish_goods_id');
    }

    public function checkedBy()
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function getConclusionLabelAttribute()
    {
        return $this->conclusion === 'diluluskan' ? 'Diluluskan' : 'Ditolak';
    }
}
