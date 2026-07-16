<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mixing extends Model
{
    protected $table = 't_mixing';

    protected $fillable = [
        'production_item_id',
        'operator_id',
        'temp',
        'waktu',
        'speed',
        'berat_ruahan_aktual',
        'status',
        'step',
        'started_at',
        'completed_at',
        'durasi_menit',
    ];

    protected $casts = [
        'step'         => 'integer',
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
        'durasi_menit' => 'integer',
    ];

    public function activities()
    {
        return $this->morphMany(OperationActivity::class, 'context');
    }

    public function productionItem()
    {
        return $this->belongsTo(ProductionItem::class, 'production_item_id');
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function bahanBaku()
    {
        return $this->hasMany(MixingBahanBaku::class, 'mixing_id');
    }

    public function procedureTracking()
    {
        return $this->hasMany(MixingProcedureTracking::class, 'mixing_id');
    }

    public function tambahanBahanBaku()
    {
        return $this->hasMany(MixingTambahanBahanBaku::class, 'mixing_id');
    }

    public function tambahanProsedur()
    {
        return $this->hasMany(MixingTambahanProsedur::class, 'mixing_id');
    }

    public function catatan()
    {
        return $this->hasMany(MixingCatatan::class, 'mixing_id');
    }

    public function qc()
    {
        return $this->hasOne(MixingQc::class, 'mixing_id')->latestOfMany();
    }

    public function qcRecords()
    {
        return $this->hasMany(MixingQcRecord::class, 'mixing_id')->orderBy('qc_round');
    }
}
