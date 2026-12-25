<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quotation extends Model
{
    use LogsActivity;

    protected $fillable = [
        'quote_number', 'customer_id', 'quote_date', 'valid_until', 'revision_number',
        'parent_quote_id', 'status', 'notes', 'created_by', 'subject', 'terms', 'payment_schedule',
    ];

    protected $casts = ['quote_date' => 'date', 'valid_until' => 'date', 'payment_schedule' => 'array'];

    // Item opsi (alternatif) ditampilkan tetapi tidak dijumlahkan dan tidak masuk PO.
    // Belum digantikan revisi yang lebih baru.
    public function scopeNotSuperseded($query): void
    {
        $query->whereNotIn('id', static::query()->whereNotNull('parent_quote_id')->select('parent_quote_id'));
    }

    public function total(): float
    {
        return (float) $this->items->where('is_option', false)->sum(fn ($i) => $i->qty * (float) $i->selling_price);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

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
