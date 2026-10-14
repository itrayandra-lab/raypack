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
        'point_type',
        'point_type_weeks',
        'week',
        'color',
        'odor',
        'texture',
        'ph_result',
        'physical_test_result',
        'temperature',
        'visual_observation_status',
        'homogeneity',
        'remarks_status',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'actual_date' => 'date',
        'point_type_weeks' => 'integer',
        'week' => 'integer',
    ];

    public function stability()
    {
        return $this->belongsTo(StabilityHeader::class, 'stability_id');
    }

    public function files()
    {
        return $this->hasMany(StabilityDetailFile::class, 'stability_detail_id')->whereNotNull('file_path');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function calculateWeek($actualDate, $devDate): int
    {
        $actual = Carbon::parse($actualDate)->startOfDay();
        $dev = Carbon::parse($devDate)->startOfDay();

        return max(1, (int) floor($actual->diffInDays($dev) / 7) + 1);
    }

    public static function pointTypeWeeks(string $label): int
    {
        $map = [
            '1 minggu' => 1,
            '2 minggu' => 2,
            '3 minggu' => 3,
            '4 minggu' => 4,
            '5 minggu' => 5,
            '6 minggu' => 6,
            '7 minggu' => 7,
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
