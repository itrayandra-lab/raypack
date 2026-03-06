<?php

namespace App\Models;

use App\Models\MasterData\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderRequest extends Model
{
    use HasFactory;

    protected $table = 't_purchase_order_requests';

    protected $fillable = [
        'purchase_order_id',
        'request_type',
        'request_status',
        'reason',
        'requested_by',
        'reviewed_by',
        'reviewed_at',
        'approved_by_finance',
        'approved_at_finance',
        'approved_by_ppic',
        'approved_at_ppic',
        'approved_by_regis',
        'approved_at_regis',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'approved_at_finance' => 'datetime',
        'approved_at_ppic' => 'datetime',
        'approved_at_regis' => 'datetime',
    ];

    /**
     * Relasi ke Header Purchase Order.
     */
    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    /**
     * Relasi ke Atribut Tipe Request (e.g., Revisi, Pembatalan).
     */
    public function typeAttribute()
    {
        return $this->belongsTo(Attribute::class, 'request_type');
    }

    /**
     * Relasi ke Atribut Status Request (e.g., Pending, Approved).
     */
    public function statusAttribute()
    {
        return $this->belongsTo(Attribute::class, 'request_status');
    }

    /**
     * User yang mengajukan request.
     */
    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * User yang melakukan review awal.
     */
    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Approver dari departemen Finance.
     */
    public function financeApprover()
    {
        return $this->belongsTo(User::class, 'approved_by_finance');
    }

    /**
     * Approver dari departemen PPIC.
     */
    public function ppicApprover()
    {
        return $this->belongsTo(User::class, 'approved_by_ppic');
    }

    /**
     * Approver dari bagian Registrasi/Admin.
     */
    public function regisApprover()
    {
        return $this->belongsTo(User::class, 'approved_by_regis');
    }
}