<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penimbangan extends Model
{
    protected $table = 't_penimbangan';

    protected $fillable = [
        'production_item_id',
        'operator_id',
        'status',
        'status_qc',
        'started_at',
        'completed_at',
        'durasi_menit',
        'notes',
    ];

    protected $casts = [
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function productionItem()
    {
        return $this->belongsTo(ProductionItem::class, 'production_item_id');
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function items()
    {
        return $this->hasMany(PenimbanganItem::class, 'penimbangan_id');
    }

    public function activities()
    {
        return $this->morphMany(OperationActivity::class, 'context');
    }
}
