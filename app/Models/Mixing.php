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

    /**
     * Durasi per siklus kerja (detik), dihitung dari timeline OperationActivity.
     * Siklus 1 = proses awal, siklus berikutnya = perbaikan/revisi.
     * Waktu pending (tunda) tidak dihitung; siklus yang belum FINISH dihitung live sampai sekarang.
     */
    public function durasiPerSiklus(): array
    {
        $activities = $this->activities()->orderBy('started_at')->get();

        $cycles = [];
        $currentStart = null;
        $currentPendingSeconds = 0;
        $pendingStarted = null;

        foreach ($activities as $act) {
            if ($act->activity === 'START') {
                $currentStart = $act->started_at;
                $currentPendingSeconds = 0;
                $pendingStarted = null;
            } elseif ($act->activity === 'PENDING') {
                $pendingStarted = $act->started_at;
            } elseif ($act->activity === 'RESUME' && $pendingStarted) {
                $currentPendingSeconds += $act->started_at->diffInSeconds($pendingStarted, true);
                $pendingStarted = null;
            } elseif ($act->activity === 'FINISH' && $currentStart) {
                $cycles[] = max(0, $act->started_at->diffInSeconds($currentStart, true) - $currentPendingSeconds);
                $currentStart = null;
                $currentPendingSeconds = 0;
                $pendingStarted = null;
            }
        }

        // Siklus yang masih berjalan (belum ada FINISH): hitung sampai sekarang
        if ($currentStart) {
            $cycles[] = max(0, now()->diffInSeconds($currentStart, true) - $currentPendingSeconds);
        }

        return $cycles;
    }

    public function durasiMenitTotal(): int
    {
        return max(0, (int) round(array_sum($this->durasiPerSiklus()) / 60));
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
        return $this->hasOne(MixingQc::class, 'context_id')->where('type', MixingQc::TYPE_MIXING)->latestOfMany();
    }

    public function qcRecords()
    {
        return $this->hasMany(MixingQcRecord::class, 'context_id')->where('type', MixingQc::TYPE_MIXING)->orderBy('qc_round');
    }
}
