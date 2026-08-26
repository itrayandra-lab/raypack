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
        'order_number',
        'po_type_id',
        'type', // in / out
        'po_date',
        'customer_id',
        'po_source',
        'brand_id',
        'supplier_id',
        'po_category',
        'status_order_id',
        'is_locked',
        'active_request_id',
        'subtotal',
        'tax_status',
        'tax', 
        'grand_total',
        'currency_id',
        'created_by',
        'note',
        'is_import',
    ];

    protected $casts = [
        'po_date' => 'date:Y-m-d',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'is_locked' => 'boolean',
        'is_import' => 'boolean',
        'tax_status' => 'integer',
    ];

    // Relationships
    public function signoffs()
    {
        return $this->hasMany(PoSignoff::class, 'purchase_order_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function poSource()
    {
        return $this->belongsTo(Company::class, 'po_source');
    }

    public function poType()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'po_type_id');
    }

    public function category()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'po_category');
    }

    public function statusOrder()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'status_order_id');
    }

    public function currency()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'currency_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function activeRequest()
    {
        return $this->belongsTo(PurchaseOrderRequest::class, 'active_request_id');
    }

    public function requests()
    {
        return $this->hasMany(PurchaseOrderRequest::class, 'purchase_order_id');
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class, 'purchase_orders_id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'po_id');
    }

    public function latestInvoice()
    {
        return $this->hasOne(Invoice::class, 'po_id')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');
    }

    public function poChangeRequests()
    {
        return $this->hasMany(PoChangeRequest::class, 'purchase_order_id');
    }

    public function materialChecks()
    {
        return $this->hasMany(\App\Models\PpicMaterialCheck::class, 'po_id');
    }

    public function packagingChecks()
    {
        return $this->hasMany(\App\Models\PpicPackagingCheck::class, 'po_id');
    }

    
}