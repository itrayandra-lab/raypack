<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequestItem extends Model
{
    use HasFactory;

    protected $table = 't_purchase_request_item';

    protected $fillable = [
        'purchase_request_id',
        'item_type',
        'item_id',
        'item_name',
        'quantity',
        'uom_id',
        'required_date',
        'note',
    ];

    protected $casts = [
        'quantity'      => 'decimal:4',
        'required_date' => 'date',
    ];

    public function purchaseRequest()
    {
        return $this->belongsTo(PurchaseRequest::class, 'purchase_request_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }
}
