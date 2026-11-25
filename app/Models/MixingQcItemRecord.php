<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingQcItemRecord extends Model
{
    protected $table = 't_quality_check_item_record';

    protected $fillable = [
        'mixing_qc_record_id',
        'point_pengecekan',
        'standar',
        'hasil',
        'status',
    ];

    // Tabel riwayat memakai nama kolom lama; accessor ini menyamakan nama dengan t_quality_check_item
    // supaya kode baca (PDF, view, export) dapat dipakai bersama untuk item dan riwayat.
    public function getCheckPointAttribute(): ?string
    {
        return $this->attributes['point_pengecekan'] ?? null;
    }

    public function getStandardAttribute(): ?string
    {
        return $this->attributes['standar'] ?? null;
    }

    public function getResultAttribute(): ?string
    {
        return $this->attributes['hasil'] ?? null;
    }

    public function mixingQcRecord()
    {
        return $this->belongsTo(MixingQcRecord::class, 'mixing_qc_record_id');
    }
}
