<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PriceRequest extends Model
{
    protected $table = 't_price_requests';

    protected $fillable = ['request_no', 'customer_id', 'quotation_id', 'status', 'requested_by', 'company_id'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PriceRequestItem::class, 'price_request_id');
    }

    /** Nomor RP/yymmdd/nnn (Request Price), urut per hari. shortcut: hitung dari COUNT, bentrok dijaga unique index request_no, naik ke sequence bila sering bentrok */
    /**
     * Nomor RP{mm}{yy}-{nnn}: urut reset setiap bulan. Bulan ada di nomor supaya tidak bentrok antar bulan (request_no unik).
     * shortcut: urut dihitung dari nomor terakhir tanpa kunci, bentrok dijaga unique index request_no
     */
    public static function nextNumber(): string
    {
        $prefix = 'RP' . now()->format('my') . '-';
        $last = self::where('request_no', 'like', $prefix . '%')->orderByDesc('request_no')->value('request_no');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
