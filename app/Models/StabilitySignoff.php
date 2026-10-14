<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class StabilitySignoff extends Model
{
    protected $table = 't_stability_signoffs';

    protected $fillable = [
        'stability_header_id',
        'role',
        'title',
        'sign_status',
        'employee_id',
        'signed_name',
        'verification_code',
        'signed_at',
        'note',
        'order',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    const ROLES = [
        'prepared'     => 1,
        'reviewed'     => 2,
        'acknowledged' => 3,
    ];

    const TITLES = [
        'prepared'     => 'Analis RnD Stabilitas',
        'reviewed'     => 'Head RnD',
        'acknowledged' => 'Penanggung Jawab Teknis',
    ];

    const LABELS = [
        'prepared'     => 'Disusun Oleh',
        'reviewed'     => 'Diperiksa Oleh',
        'acknowledged' => 'Diketahui',
    ];

    public function header()
    {
        return $this->belongsTo(StabilityHeader::class, 'stability_header_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function isApproved(): bool
    {
        return $this->sign_status === 'approved';
    }

    public function displayName(): string
    {
        return $this->employee?->name ?? $this->signed_name ?? '-';
    }

    public static function ensureFor(int $stabilityHeaderId): void
    {
        foreach (self::ROLES as $role => $order) {
            static::firstOrCreate(
                ['stability_header_id' => $stabilityHeaderId, 'role' => $role],
                [
                    'title'             => self::TITLES[$role],
                    'sign_status'       => 'pending',
                    'verification_code' => (string) Str::uuid(),
                    'order'             => $order,
                ]
            );
        }
    }
}
