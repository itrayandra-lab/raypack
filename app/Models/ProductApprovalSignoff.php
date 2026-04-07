<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ProductApprovalSignoff extends Model
{
    use HasFactory;

    protected $table = 't_product_approval_signoffs';

    protected $fillable = [
        'product_approval_id',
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
        'order' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function productApproval(): BelongsTo
    {
        return $this->belongsTo(ProductApproval::class, 'product_approval_id');
    }

    public function signedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public static function generateVerificationCode(): string
    {
        return strtoupper(Str::random(8) . '-' . date('ymd') . '-' . substr(md5(time()), 0, 6));
    }

    public function canUserSign($userId): bool
    {
        $user = User::find($userId);
        
        if (!$user) {
            return false;
        }

        // Permission-based access control for signing
        $permissionMapping = [
            'rnd' => 'sign rnd approval',
            'marketing' => 'sign marketing approval',
        ];

        if (!isset($permissionMapping[$this->role])) {
            return false;
        }

        $requiredPermission = $permissionMapping[$this->role];
        
        // Check if user has the specific permission to sign for this role
        return $user->can($requiredPermission);
    }

    public function sign($userId, $note = null): bool
    {
        if (!$this->canUserSign($userId)) {
            return false;
        }

        $this->update([
            'sign_status' => 'approved',
            'signed_by' => $userId,
            'signed_at' => now(),
            'verification_code' => self::generateVerificationCode(),
            'note' => $note,
        ]);

        $this->load('productApproval');
        $this->productApproval->checkAndApprove();

        return true;
    }

    public function signAsCustomer($userId, $customerName, $note = null): bool
    {
        if ($this->role !== 'customer') {
            return false;
        }

        $this->update([
            'sign_status' => 'approved',
            'signed_by' => $userId,
            'signed_name' => $customerName,
            'signed_at' => now(),
            'verification_code' => self::generateVerificationCode(),
            'note' => $note,
        ]);

        $this->load('productApproval');
        $this->productApproval->checkAndApprove();

        return true;
    }

    public function reject($userId, $note): bool
    {
        if (!$this->canUserSign($userId) && $this->role !== 'customer') {
            return false;
        }

        $this->update([
            'sign_status' => 'rejected',
            'signed_by' => $this->role !== 'customer' ? $userId : null,
            'signed_at' => now(),
            'note' => $note,
        ]);

        return true;
    }

    public function getQrCodeDataAttribute(): string
    {
        if (!$this->verification_code) {
            return '';
        }

        return json_encode([
            'approval_no' => $this->productApproval->approval_no ?? '',
            'role' => $this->role,
            'verification_code' => $this->verification_code,
            'signed_by' => $this->signedBy->name ?? $this->signed_name ?? '',
            'signed_at' => $this->signed_at?->format('Y-m-d H:i:s'),
        ]);
    }
}
