<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SekunderBox extends Model
{
    protected $table = 't_sekunder_boxes';

    protected $fillable = [
        'uuid',
        'sekunder_job_id',
        'production_item_id',
        'id_dus',
        'no_batch',
        'nama_produk',
        'qty_dus',
        'no_dus',
        'keterangan',
        'status_qc',
        'status_gudang',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'uuid' => 'string',
    ];

    public function sekunderJob()
    {
        return $this->belongsTo(SekunderJob::class, 'sekunder_job_id');
    }

    public function productionItem()
    {
        return $this->belongsTo(ProductionItem::class, 'production_item_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
