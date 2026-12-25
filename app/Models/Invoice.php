<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use LogsActivity;

    protected $fillable = [
        'invoice_number', 'po_customer_id', 'invoice_date', 'due_date', 'subtotal', 'tax_amount',
        'dp_amount', 'total_amount', 'paid_amount', 'jis_amount', 'payment_status',
        'verified_by', 'verified_at', 'jis_disbursed', 'jis_disbursed_at', 'basis', 'charges_amount',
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

    public function charges(): HasMany
    {
        return $this->hasMany(InvoiceCharge::class)->orderBy('charged_at')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class)->orderBy('paid_at')->orderBy('id');
    }

    // Baris barang yang ditagih, sama untuk invoice per Surat Jalan maupun seluruh PO.
    public function lines(): Collection
    {
        if ($this->basis === 'PO') {
            return $this->poCustomer->items->map(fn ($i) => ['item' => $i, 'qty' => $i->qty, 'do' => null])->values();
        }

        return $this->deliveryOrders->flatMap(fn ($do) => $do->items->map(fn ($row) => [
            'item' => $row->poCustomerItem, 'qty' => $row->qty_shipped, 'do' => $do->do_number,
        ]))->values();
    }

    public function recalculateTotal(): void
    {
        $this->charges_amount = (float) $this->charges()->sum('amount');
        $this->total_amount = round((float) $this->subtotal + (float) $this->tax_amount + (float) $this->charges_amount - (float) $this->dp_amount, 2);
        $this->refreshPaymentStatus();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Belum lunas dan sudah lewat jatuh tempo (termasuk yang baru dibayar sebagian).
    public function scopePastDue(Builder $query): void
    {
        $query->where('payment_status', '!=', 'PAID')->where('due_date', '<', today());
    }

    // Tandai OVERDUE sekaligus, supaya angka di dashboard dan daftar selalu mutakhir.
    public static function syncOverdue(): void
    {
        static::query()->where('payment_status', 'UNPAID')->where('due_date', '<', today())->update(['payment_status' => 'OVERDUE']);
    }

    public function remainingAmount(): float
    {
        return max(0, round((float) $this->total_amount - (float) $this->paid_amount, 2));
    }

    // Status pembayaran dihitung dari jumlah bayar; OVERDUE jika lewat jatuh tempo.
    // Total 0 (tertutup DP seluruhnya) dianggap lunas.
    public function refreshPaymentStatus(): void
    {
        if ($this->paid_amount >= $this->total_amount) {
            $this->payment_status = 'PAID';
        } elseif ($this->paid_amount > 0) {
            $this->payment_status = 'PARTIAL';
        } else {
            $this->payment_status = now()->toDateString() > $this->due_date->toDateString() ? 'OVERDUE' : 'UNPAID';
        }
        $this->save();
    }
}
