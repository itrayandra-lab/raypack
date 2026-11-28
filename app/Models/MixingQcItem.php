<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingQcItem extends Model
{
    protected $table = 't_quality_check_item';

    protected $fillable = [
        'quality_check_id',
        'check_point',
        'standard',
        'result',
        'status',
    ];

    /** Nilai kosong: null, string kosong, atau "-" dianggap sama (null). */
    public static function clean($value): ?string
    {
        $v = trim((string) $value);

        return ($v === '' || $v === '-') ? null : $v;
    }

    /** Baris poin tanpa isi sama sekali (standar, hasil, status semuanya kosong) tidak disimpan. */
    public static function isBlank($standar, $hasil, $status): bool
    {
        return self::clean($standar) === null && self::clean($hasil) === null && self::clean($status) === null;
    }

    public function mixingQc()
    {
        return $this->belongsTo(MixingQc::class, 'quality_check_id');
    }

    public function viscoSamples()
    {
        return $this->hasMany(MixingQcVisco::class, 'quality_check_item_id');
    }
}
