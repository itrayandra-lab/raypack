<?php

namespace App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderRequest extends Model
{
    protected $table = 't_sales_order_requests';

    protected $fillable = [
        'sales_order_id', 'request_type', 'request_status', 'reason',
        'requested_by', 'reviewed_by', 'reviewed_at',
        'approved_by_finance', 'approved_at_finance',
        'approved_by_ppic', 'approved_at_ppic',
        'approved_by_regis', 'approved_at_regis'
    ];

    // Dates casting agar otomatis menjadi object Carbon
    protected $casts = [
        'reviewed_at' => 'datetime',
        'approved_at_finance' => 'datetime',
        'approved_at_ppic' => 'datetime',
        'approved_at_regis' => 'datetime',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    // Relasi ke User untuk Approval
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function financeApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_finance');
    }

    public function typeAttribute(): BelongsTo
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'request_type');
    }

    public function statusAttribute(): BelongsTo
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'request_status');
    }
}