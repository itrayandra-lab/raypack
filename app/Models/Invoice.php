<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number', 'po_customer_id', 'invoice_date', 'due_date', 'subtotal', 'tax_amount',
        'dp_amount', 'total_amount', 'paid_amount', 'jis_amount', 'payment_status',
        'verified_by', 'verified_at', 'jis_disbursed', 'jis_disbursed_at',
    ];

    protected $casts = [
        'invoice_date' => 'date', 'due_date' => 'date', 'verified_at' => 'datetime',
        'jis_disbursed' => 'boolean', 'jis_disbursed_at' => 'datetime',
    ];

    public function poCustomer(): BelongsTo
    {
        return $this->belongsTo(PoCustomer::class);
    }

    public function deliveryOrders(): BelongsToMany
    {
        return $this->belongsToMany(DeliveryOrder::class, 'invoice_delivery_order');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Status pembayaran dihitung dari jumlah bayar; OVERDUE jika lewat jatuh tempo.
    public function refreshPaymentStatus(): void
    {
        if ($this->paid_amount >= $this->total_amount && $this->total_amount > 0) {
            $this->payment_status = 'PAID';
        } elseif ($this->paid_amount > 0) {
            $this->payment_status = 'PARTIAL';
        } else {
            $this->payment_status = now()->toDateString() > $this->due_date->toDateString() ? 'OVERDUE' : 'UNPAID';
        }
        $this->save();
    }
}
