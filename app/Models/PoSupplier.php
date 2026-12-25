<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PoSupplier extends Model
{
    protected $fillable = [
        'po_supplier_number', 'po_customer_id', 'supplier_id', 'po_date', 'eta_date',
        'exchange_rate', 'freight_cost', 'import_duty', 'total_amount', 'status',
    ];

    protected $casts = ['po_date' => 'date', 'eta_date' => 'date'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function poCustomer(): BelongsTo
    {
        return $this->belongsTo(PoCustomer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PoSupplierItem::class);
    }
}
