<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PoCustomer extends Model
{
    use LogsActivity;

    protected $fillable = [
        'po_number', 'customer_po_ref', 'quotation_id', 'customer_id', 'po_date',
        'expected_delivery_date', 'attachment_path', 'status', 'payment_schedule',
    ];

    protected $casts = ['po_date' => 'date', 'expected_delivery_date' => 'date', 'payment_schedule' => 'array'];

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

    public function total(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->qty * (float) $i->selling_price);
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

    /** Masih ada yang bisa ditagih: belum pernah ditagih, atau ada Surat Jalan diterima yang belum masuk invoice. */
    public function canBeBilled(): bool
    {
        if ($this->status === 'CANCELLED') {
            return false;
        }
        $this->loadMissing(['invoices', 'deliveryOrders.items', 'deliveryOrders.invoices']);
        if ($this->invoices->isEmpty()) {
            return true;
        }

        return ! $this->invoices->contains('basis', 'PO')
            && $this->deliveryOrders->contains(fn ($d) => $d->status === 'DELIVERED' && $d->items->isNotEmpty() && $d->invoices->isEmpty());
    }

    /** Masih ada qty pesanan yang belum dibuatkan PO Supplier dan belum selesai dikirim. */
    public function canBeBought(): bool
    {
        if (in_array($this->status, ['CANCELLED', 'COMPLETED'], true)) {
            return false;
        }
        $ordered = DB::table('po_supplier_items as i')->join('po_suppliers as p', 'p.id', '=', 'i.po_supplier_id')
            ->where('p.status', '!=', 'CANCELLED')->whereIn('i.po_customer_item_id', $this->items->pluck('id'))->sum('i.qty');

        return $ordered < $this->items->sum('qty');
    }
}
