<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $table = 't_purchase_orders';

    protected $fillable = [
        'po_number',
        'po_date',
        'customer_id',
        'po_category',
        'status_order_id',
        'subtotal',
        'tax_amount',
        'grand_total',
        'is_locked',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'po_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'is_locked' => 'boolean',
    ];

    // Relationships
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function category()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'po_category');
    }

    public function statusOrder()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'status_order_id');
    }

    // Alias for compatibility
    public function status()
    {
        return $this->statusOrder();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class, 'purchase_order_id');
    }
}
