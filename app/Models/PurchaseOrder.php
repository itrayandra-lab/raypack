<?php

namespace App\Models;

use App\Models\MasterData\Attribute;
use App\Models\Supplier;
use App\Models\Company;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $table = 't_purchase_orders';

    protected $fillable = [
        'po_number',
        'order_number',
        'po_date',
        'po_type_id',
        'customer_id',
        'po_source',
        'brand_id',
        'supplier_id',
        'po_category',
        'status_order_id', // Renamed from status
        'is_locked',
        'active_request_id',
        'subtotal',
        'currency_id',
        'tax_status',
        'tax',
        'grand_total',
        'created_by'
    ];

    protected $casts = [
        'po_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'tax_status' => 'boolean',
        'is_locked' => 'boolean'
    ];

    public function type()
    {
        return $this->belongsTo(Attribute::class , 'po_type_id');
    }

    public function currency()
    {
        return $this->belongsTo(Attribute::class , 'currency_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function source()
    {
        return $this->belongsTo(Company::class , 'po_source');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class , 'brand_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class , 'supplier_id');
    }

    public function category()
    {
        return $this->belongsTo(Attribute::class , 'po_category');
    }

    public function statusAttribute()
    {
        return $this->belongsTo(Attribute::class , 'status_order_id');
    }

    // Alias for clearer usage as per refactor
    public function statusOrder()
    {
        return $this->belongsTo(Attribute::class , 'status_order_id');
    }

    public function activeRequest()
    {
        return $this->belongsTo(PurchaseOrderRequest::class , 'active_request_id');
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class , 'purchase_orders_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class , 'created_by');
    }

    public function requests()
    {
        return $this->hasMany(PurchaseOrderRequest::class , 'purchase_order_id');
    }
}
