<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PoCustomer extends Model
{
    protected $fillable = [
        'po_number', 'customer_po_ref', 'quotation_id', 'customer_id', 'po_date',
        'expected_delivery_date', 'attachment_path', 'status',
    ];

    protected $casts = ['po_date' => 'date', 'expected_delivery_date' => 'date'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PoCustomerItem::class);
    }

    public function poSuppliers(): HasMany
    {
        return $this->hasMany(PoSupplier::class);
    }

    public function deliveryOrders(): HasMany
    {
        return $this->hasMany(DeliveryOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    // Dihitung ulang dari qty terkirim setiap item.
    public function refreshStatus(): void
    {
        if ($this->status === 'CANCELLED') {
            return;
        }
        $items = $this->items()->get();
        $delivered = $items->sum('delivered_qty');
        $this->status = $delivered === 0
            ? 'OPEN'
            : ($items->every(fn ($i) => $i->delivered_qty >= $i->qty) ? 'COMPLETED' : 'PARTIAL_DELIVERED');
        $this->save();
    }
}
