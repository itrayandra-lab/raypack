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
        'type',
        'reason',
        'status_id',
        'requested_by',
        'reviewed_by',
        'reviewed_at',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class , 'purchase_order_id');
    }

    public function statusAttribute()
    {
        return $this->belongsTo(Attribute::class , 'status_id');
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
