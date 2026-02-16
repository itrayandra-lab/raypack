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
        'request_type', // Replaces 'type'
        'request_status', // Replaces 'status_id'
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

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class , 'purchase_order_id');
    }

    public function typeAttribute()
    {
        return $this->belongsTo(Attribute::class , 'request_type');
    }

    public function statusAttribute()
    {
        return $this->belongsTo(Attribute::class , 'request_status');
    }

    public function requester()
    {
        return $this->belongsTo(User::class , 'requested_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class , 'reviewed_by');
    }
}
