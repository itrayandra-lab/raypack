<?php

namespace App\Models;

use App\Models\MasterData\Attribute;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesOrder extends Model
{
    protected $table = 't_sales_orders';

    protected $fillable = [
        'so_number', 'order_number', 'so_type_id', 'so_date', 'customer_id',
        'so_source', 'brand_id', 'supplier_id', 'so_category', 'status_order_id',
        'is_locked', 'active_request_id', 'subtotal', 'tax_status', 'tax',
        'grand_total', 'currency_id', 'created_by'
    ];

    // Relasi ke Item (One to Many)
    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class, 'sales_order_id');
    }

    // Relasi ke Request (One to Many)
    public function requests(): HasMany
    {
        return $this->hasMany(SalesOrderRequest::class, 'sales_order_id');
    }

    // Relasi ke Request yang sedang aktif saat ini
    public function activeRequest(): BelongsTo
    {
        return $this->belongsTo(SalesOrderRequest::class, 'active_request_id');
    }

    // Relasi ke Master Data
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Relasi ke Attribute (Contoh: Status & Tipe)
    public function status(): BelongsTo
    {
        return $this->belongsTo(Attribute::class, 'status_order_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Attribute::class, 'currency_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Attribute::class, 'so_category');
    }
}