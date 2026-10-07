<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DeliveryNoteSignoff extends Model
{
    protected $table = 't_delivery_note_signoffs';

    protected $fillable = [
        'delivery_note_id',
        'role',
        'sign_status',
        'signed_by',
        'signed_name',
        'employee_no',
        'verification_code',
        'signed_at',
        'photo',
        'sign_method',
        'note',
        'order',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    public function deliveryNote()
    {
        return $this->belongsTo(DeliveryNote::class, 'delivery_note_id');
    }

    public function signedBy()
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function isApproved(): bool
    {
        return $this->sign_status === 'approved';
    }

    public function displayName(): string
    {
        return $this->signedBy?->name ?? $this->signed_name ?? '-';
    }

    public static function ensureFor(int $deliveryNoteId): void
    {
        $roles = ['pengirim' => 1, 'gudang' => 2, 'qc' => 3, 'driver' => 4, 'penerima' => 5];
        foreach ($roles as $role => $order) {
            static::firstOrCreate(
                ['delivery_note_id' => $deliveryNoteId, 'role' => $role],
                [
                    'sign_status'       => 'pending',
                    'verification_code' => (string) Str::uuid(),
                    'order'             => $order,
                ]
            );
        }
    }
}
