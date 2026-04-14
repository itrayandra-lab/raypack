<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProcurementOrderItem extends Model
{
    use HasFactory;

    protected $table = 't_procurement_order_item';

    protected $fillable = [
        'procurement_order_id', 'purchase_request_item_id',
        'item_type', 'item_id', 'item_name',
        'quantity', 'qty_received', 'uom_id',
        'unit_price', 'discount_percent', 'tax_percent', 'total_price', 'note',
    ];

    protected $casts = [
        'quantity'         => 'decimal:4',
        'qty_received'     => 'decimal:4',
        'unit_price'       => 'decimal:4',
        'discount_percent' => 'decimal:2',
        'tax_percent'      => 'decimal:2',
        'total_price'      => 'decimal:2',
    ];

    public function procurementOrder()
    {
        return $this->belongsTo(ProcurementOrder::class, 'procurement_order_id');
    }

    public function purchaseRequestItem()
    {
        return $this->belongsTo(PurchaseRequestItem::class, 'purchase_request_item_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function calculateTotal(): float
    {
        $base     = $this->quantity * $this->unit_price;
        $discount = $base * ($this->discount_percent / 100);
        $tax      = ($base - $discount) * ($this->tax_percent / 100);
        return round($base - $discount + $tax, 2);
    }
}
