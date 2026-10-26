<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SekunderJob extends Model
{
    protected $table = 't_sekunder';

    protected $fillable = [
        'production_item_id',
        'filling_id',
        'status',
        'jenis_dus',
        'qty_per_dus',
        'qty_dikerjakan',
        'qty_produk_packing',
        'tanggal_mulai',
        'tanggal_selesai',
        'operator',
        'sample_pertinggal',
        'keterangan',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal_mulai' => 'datetime',
        'tanggal_selesai' => 'datetime',
    ];

    public function productionItem()
    {
        return $this->belongsTo(ProductionItem::class, 'production_item_id');
    }

    public function filling()
    {
        return $this->belongsTo(Filling::class, 'filling_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function activities()
    {
        return $this->morphMany(OperationActivity::class, 'context');
    }

    public function boxes()
    {
        return $this->hasMany(SekunderBox::class, 'secondary_job_id');
    }
}
