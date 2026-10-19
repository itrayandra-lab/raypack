<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SekunderBox extends Model
{
    protected $table = 't_sekunder_boxes';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    protected $fillable = [
        'uuid',
        'sekunder_job_id',
        'production_item_id',
        'stock_id',
        'id_dus',
        'no_batch',
        'nama_produk',
        'qty_dus',
        'qty_keluar',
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

    // Stok GPJ tempat dus masuk (terisi saat diterima).
    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getQtySisaAttribute(): float
    {
        return (float) $this->qty_dus - (float) $this->qty_keluar;
    }

    public function getIsLunasAttribute(): bool
    {
        return $this->qty_sisa <= 0;
    }
}
