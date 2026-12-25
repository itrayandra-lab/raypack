<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PoSupplier extends Model
{
    use LogsActivity;

    protected $fillable = [
        'po_supplier_number', 'po_customer_id', 'supplier_id', 'po_date', 'eta_date',
        'exchange_rate', 'freight_cost', 'import_duty', 'total_amount', 'status', 'received_at', 'currency',
    ];

    protected $casts = ['po_date' => 'date', 'eta_date' => 'date', 'received_at' => 'date'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function poCustomer(): BelongsTo
    {
        return $this->belongsTo(PoCustomer::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class)->orderBy('paid_at')->orderBy('id');
    }

    // Hutang ke supplier = harga barang saja (mata uang supplier); ongkir dan bea dibayar ke pihak lain.
    public function goodsTotal(): float
    {
        return (float) $this->items->sum('subtotal');
    }

    public function paidTotal(): float
    {
        return (float) $this->payments->whereNull('voided_at')->sum('amount');
    }

    public function outstanding(): float
    {
        return max(0, round($this->goodsTotal() - $this->paidTotal(), 2));
    }

    public function items(): HasMany
    {
        return $this->hasMany(PoSupplierItem::class);
    }
}
