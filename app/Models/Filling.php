<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Filling extends Model
{
    protected $table = 't_filling';

    protected $fillable = [
        'production_item_id',
        'status',
        'step',
        'qty_target',
        'berat_ruahan',
        'batch_ruahan',
        'tanggal_terima',
        'kemasan_masuk',
        'uom',
        'netto_label',
        'netto_target',
        'toleransi',
        'metode_ukur',
        'output_pcs',
        'filling_output_qty',
        'sisa_ruahan',
        'reject_ruahan',
        'keterangan_ruahan',
        'sisa_kemasan',
        'losses',
        'mesin_filling',
        'metode_transfer',
        'jenis_kemasan',
        'batch_kemasan',
        'batch_tutup',
        'batch_label',
        'operators_text',
        'catatan',
        'checklist_data',
        'cl_line_clearance',
        'cl_cek_bahan_pengemas',
        'cl_cek_peralatan_kemas',
        'cl_cek_produk_ruahan',
        'cl_isi_dan_timbang',
        'cl_tutup_kemasan',
        'cl_hitung_jumlah_produk',
        'cl_hitung_bahan_pengemas_pakai',
        'cl_hitung_bahan_pengemas_rusak',
        'cl_berat_rata_rata',
        'cl_hitung_produk_ruahan_sisa',
        'cl_kembalikan_sisa_bahan_pengemas',
        'cl_checked_at',
        'cl_checked_by',
        'started_at',
        'completed_at',
        'durasi_menit',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'step'           => 'integer',
        'started_at'     => 'datetime',
        'completed_at'   => 'datetime',
        'tanggal_terima' => 'datetime',
        'berat_ruahan'   => 'decimal:3',
        'sisa_ruahan'    => 'decimal:3',
        'losses'         => 'decimal:3',
        'netto_label'    => 'decimal:3',
        'netto_target'   => 'decimal:3',
        'toleransi'      => 'decimal:3',
        'checklist_data' => 'array',
    ];

    public function productionItem()
    {
        return $this->belongsTo(ProductionItem::class, 'production_item_id');
    }

    public function rejects()
    {
        return $this->hasMany(FillingReject::class, 'filling_id');
    }

    public function kemasanItems()
    {
        return $this->hasMany(FillingPackaging::class, 'filling_id');
    }

    public function qc()
    {
        return $this->hasOne(FillingQc::class, 'filling_id');
    }

    public function qcChecks()
    {
        return $this->hasMany(FillingQc::class, 'filling_id')->orderBy('qc_round');
    }

    public function samples()
    {
        return $this->hasMany(FillingSampling::class, 'filling_id')->orderBy('sample_no');
    }

    public function qcRecords()
    {
        return $this->hasMany(FillingQcRecord::class, 'filling_id');
    }

    public function handovers()
    {
        return $this->hasMany(FillingHandover::class, 'filling_id');
    }

    public function activities()
    {
        return $this->morphMany(OperationActivity::class, 'context');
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
