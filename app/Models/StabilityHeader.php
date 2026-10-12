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
        'packaging_note',
        'completion_date',
    ];

    protected $casts = [
        'dev_date' => 'date',
        'completion_date' => 'date',
    ];

    public static function generateDataNo()
    {
        $companyCode = 'LCA';
        $year = date('y');
        $prefix = "{$companyCode}{$year}-";

        $lastNo = self::where('data_no', 'like', $prefix . '%')
            ->orderByDesc('data_no')
            ->value('data_no');

        $next = 1;
        if ($lastNo && preg_match('/-(\d+)$/', $lastNo, $m)) {
            $next = (int) $m[1] + 1;
        }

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

    public function files()
    {
        return $this->hasMany(StabilityDetailFile::class, 'stability_header_id')->whereNotNull('file_path');
    }
}
