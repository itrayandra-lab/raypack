<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryOrder extends Model
{
    use LogsActivity;

    protected $fillable = [
        'do_number', 'po_customer_id', 'delivery_date', 'expedition_name', 'driver_name',
        'vehicle_number', 'recipient_name', 'shipping_address', 'status', 'notes',
    ];

    protected $casts = ['delivery_date' => 'date'];

    public function poCustomer(): BelongsTo
    {
        return $this->belongsTo(PoCustomer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryOrderItem::class);
    }

    public function extras(): HasMany
    {
        return $this->hasMany(DeliveryOrderExtra::class);
    }

    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(Invoice::class, 'invoice_delivery_order');
    }
}
