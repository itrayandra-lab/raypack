<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PoSignoff extends Model
{
    protected $table = 't_po_signoffs';

    protected $fillable = [
        'purchase_order_id',
        'role',
        'sign_status',
        'signed_by',
        'signed_name',
        'verification_code',
        'signed_at',
        'note',
        'order',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function signedBy()
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public static function generateVerificationCode(): string
    {
        return strtoupper(Str::random(8) . '-' . date('ymd') . '-' . substr(md5(time()), 0, 6));
    }

    public function sign($userId, $note = null): bool
    {
        $this->update([
            'sign_status'       => 'approved',
            'signed_by'         => $userId,
            'signed_at'         => now(),
            'verification_code' => self::generateVerificationCode(),
            'note'              => $note,
        ]);
        return true;
    }

    public function signAsCustomer($customerName, $note = null): bool
    {
        $this->update([
            'sign_status'       => 'approved',
            'signed_name'       => $customerName,
            'signed_at'         => now(),
            'verification_code' => self::generateVerificationCode(),
            'note'              => $note,
        ]);
        return true;
    }

    public function reject($note): bool
    {
        $this->update([
            'sign_status' => 'rejected',
            'signed_at'   => now(),
            'note'        => $note,
        ]);
        return true;
    }
}
