<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FillingQc extends Model
{
    protected $table = 't_filling_qc';

    protected $fillable = [
        'filling_id',
        'qc_round',
        'status',
        'catatan',
        'checklist_data',
        'checked_by',
        'checked_at',
        'cl_tutup_kemasan',
        'cl_hitung_jumlah_produk',
        'cl_hitung_bahan_pengemas_pakai',
        'cl_hitung_bahan_pengemas_rusak',
        'cl_berat_rata_rata',
        'cl_hitung_produk_ruahan_sisa',
        'cl_kembalikan_sisa_bahan_pengemas',
        'cl_sampling_netto_aktual',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
        'qc_round'   => 'integer',
        'checklist_data' => 'array',
    ];

    public function filling()
    {
        return $this->belongsTo(Filling::class, 'filling_id');
    }

    public function checker()
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}