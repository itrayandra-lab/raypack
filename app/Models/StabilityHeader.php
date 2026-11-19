<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StabilityHeader extends Model
{
    use HasFactory;

    protected $table = 't_stability_headers';

    protected $fillable = [
        'formula_id',
        'request_id',
        'data_no',
        'dev_date',
        'day',
        'overall_status',
        'final_conclusion',
        'rnd_note',
        'test_summary',
        'completion_date',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'dev_date' => 'date',
        'completion_date' => 'date',
    ];

    public static function generateDataNo($companyCode = 'LCA', $year = null)
    {
        $year = $year ?: date('y');
        $prefix = strtoupper($companyCode) . $year . '-';

        $max = (int) self::where('data_no', 'like', $prefix . '%')
            ->pluck('data_no')
            ->map(function ($no) use ($prefix) {
                return preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string) $no, $m) ? (int) $m[1] : 0;
            })
            ->max();

        $next = $max + 1;

        do {
            $dataNo = sprintf('%s%04d', $prefix, $next);
            $next++;
        } while (self::where('data_no', $dataNo)->exists());

        return $dataNo;
    }

    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function request()
    {
        return $this->belongsTo(SampleRequest::class, 'request_id');
    }

    public function details()
    {
        return $this->hasMany(StabilityDetail::class, 'stability_id');
    }

    public function latestDetail()
    {
        return $this->hasOne(StabilityDetail::class, 'stability_id')
            ->orderByDesc('point_type_weeks')
            ->orderByDesc('actual_date')
            ->orderByDesc('id');
    }

    public function syncFinalConclusionFromLatestDetail(): void
    {
        $latest = $this->latestDetail;

        if ($latest && filled($latest->remarks_status)) {
            $this->update(['final_conclusion' => $latest->remarks_status]);
        }
    }

    public function files()
    {
        return $this->hasMany(StabilityDetailFile::class, 'stability_header_id')->whereNotNull('file_path');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function signoffs()
    {
        return $this->hasMany(StabilitySignoff::class, 'stability_header_id')->orderBy('order');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
