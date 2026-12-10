<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PriceRequest extends Model
{
    protected $table = 't_price_requests';

    protected $fillable = ['request_no', 'customer_id', 'quotation_id', 'status', 'requested_by'];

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
    public static function nextNumber(): string
    {
        $today = now()->startOfDay();
        $count = self::where('created_at', '>=', $today)->count() + 1;

        return 'RP/' . $today->format('ymd') . '/' . str_pad((string) $count, 3, '0', STR_PAD_LEFT);
    }
}
