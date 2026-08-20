<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalHistory extends Model
{
    protected $table = 't_legal_histories';

    protected $fillable = [
        'purchase_order_item_id',
        'product_id',
        'no_bpom',
        'no_halal',
        'no_kemenkes',
        'status_notif',
        'manufacture_id',
        'manufacture_name',
        'notification_applicant_company',
        'notes',
        'changed_by',
    ];

    public function purchaseOrderItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function manufacture()
    {
        return $this->belongsTo(Company::class, 'manufacture_id');
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
