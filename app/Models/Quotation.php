<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quotation extends Model
{
    protected $fillable = [
        'quote_number', 'customer_id', 'quote_date', 'valid_until', 'revision_number',
        'parent_quote_id', 'status', 'notes', 'created_by',
    ];

    protected $casts = ['quote_date' => 'date', 'valid_until' => 'date'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'parent_quote_id');
    }

    public function poCustomers(): HasMany
    {
        return $this->hasMany(PoCustomer::class);
    }
}
