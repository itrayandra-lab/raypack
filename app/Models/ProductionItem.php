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
        'penimbangan_status',
        'penimbangan_started_at',
        'penimbangan_completed_at',
        'penimbangan_durasi_menit',
    ];

    protected $casts = [
        'penimbangan_started_at'   => 'datetime',
        'penimbangan_completed_at' => 'datetime',
    ];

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
        return $this->hasMany(Penimbangan::class, 'production_item_id');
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

    public function penimbanganActivities()
    {
        return $this->morphMany(OperationActivity::class, 'context');
    }
}
