<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionItem extends Model
{
    protected $table = 't_production_items';

    protected $fillable = [
        'production_id',
        'batch_no',
        'lot_total',
        'qty',
        'qty_produced',
        'qty_rejected',
        'uom_id',
        'production_date',
        'expired_date',
        'machine_id',
        'status',
        'notes',
    ];

    protected $casts = [];

    public function production()
    {
        return $this->belongsTo(Production::class, 'production_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function machine()
    {
        return $this->belongsTo(ResourceMachine::class, 'machine_id');
    }

    public function penimbangan()
    {
        return $this->hasOne(Penimbangan::class, 'production_item_id');
    }

    public function penimbanganItems()
    {
        return $this->hasMany(PenimbanganItem::class, 'production_item_id');
    }

    public function mixing()
    {
        return $this->hasOne(Mixing::class, 'production_item_id');
    }

    public function filling()
    {
        return $this->hasOne(Filling::class, 'production_item_id');
    }

    public function sekunderJob()
    {
        return $this->hasOne(SekunderJob::class, 'production_item_id');
    }

    public function qcFinishGoods()
    {
        // QC produk jadi kini di t_quality_check (type FINISHED_GOOD, context ProductionItem).
        return $this->hasOne(MixingQc::class, 'context_id')
            ->where('context_type', MixingQc::CONTEXT_PRODUCTION_ITEM)
            ->where('type', MixingQc::TYPE_FINISHED_GOOD);
    }

    public function kopBatchRecords()
    {
        return $this->hasOne(ProductionKopBatchRecord::class, 'production_item_id');
    }
}
