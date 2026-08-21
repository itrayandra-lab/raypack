<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StabilityDetail extends Model
{
    use HasFactory;

    protected $table = 't_stability_details';

    protected $fillable = [
        'stability_id',
        'actual_date',
        'tipe_point',
        'tipe_point_weeks',
        'minggu',
        'color',
        'odor',
        'texture',
        'ph_result',
        'physical_test_result',
        'suhu',
        'visual_observation_status',
        'homogeneity',
        'remarks_status',
        'remarks',
    ];

    protected $casts = [
        'actual_date' => 'date',
        'tipe_point_weeks' => 'integer',
        'minggu' => 'integer',
    ];

    public function stability()
    {
        return $this->belongsTo(StabilityHeader::class, 'stability_id');
    }

    public static function calculateWeek($actualDate, $devDate): int
    {
        $actual = Carbon::parse($actualDate)->startOfDay();
        $dev = Carbon::parse($devDate)->startOfDay();

        return max(1, (int) floor($actual->diffInDays($dev) / 7) + 1);
    }

    public static function tipePointWeeks(string $label): int
    {
        $map = [
            '1 minggu' => 1,
            '2 minggu' => 2,
            '4 minggu' => 4,
            '6 minggu' => 6,
            '8 minggu' => 8,
            '3 bulan'  => 12,
            '6 bulan'  => 24,
            '9 bulan'  => 36,
            '12 bulan' => 48,
            '18 bulan' => 72,
            '24 bulan' => 96,
            '36 bulan' => 144,
        ];

        return $map[$label] ?? 0;
    }
}
