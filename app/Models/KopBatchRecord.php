<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KopBatchRecord extends Model
{
    protected $table = 'kop_batch_records';

    protected $fillable = [
        'number',
        'type',
        'effective_date',
        'replaces_id',
        'prepared_by_id',
        'prepared_at',
        'reviewed_by_id',
        'reviewed_at',
        'approved_by_id',
        'approved_at',
        'is_active',
        'created_by',
        'updated_by',
    ];

    const TYPES = [
        'packaging'                    => 'Catatan Pengemasan Batch',
        'raw_material'                 => 'Catatan Pengolahan Batch',
        'facility_readiness_checklist' => 'Daftar Pemeriksaan Kesiapan Sarana',
        'packaging_line_inspection'    => 'Catatan Inspeksi Jalur Pengemasan',
        'batch_review_record'          => 'Catatan Pengkajian Batch',
        'batch_weighing_record'        => 'Catatan Penimbangan Batch',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'prepared_at'    => 'date',
            'reviewed_at'    => 'date',
            'approved_at'    => 'date',
            'is_active'      => 'boolean',
        ];
    }

    public function replaces()
    {
        return $this->belongsTo(self::class, 'replaces_id');
    }

    public function preparedBy()
    {
        return $this->belongsTo(User::class, 'prepared_by_id');
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by_id');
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
