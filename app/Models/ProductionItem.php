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
}
