<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class RequestSample extends Model
{
    protected $table = 'request_samples';

    protected $fillable = [
        'code',
        'customer_id',
        'brand_id',
        'product_name',
        'type_of_product',
        'product_purpose',
        'product_application',
        'category_id',
        'distribution_channel',
        'launch_schedule',
        'benchmark',
        'target_price',
        'claim',
        'how_to_use',
        'skin_type',
        'formulation',
        'active_ingredients',
        'color',
        'fragrance',
        'netto',
        'unit',
        'primary_packaging_id',
        'secondary_packaging_id',
        'note',
        'note_rnd',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'launch_schedule' => 'date',
        'target_price'    => 'decimal:2',
        'status'          => 'string',
    ];

    // ===================================================================
    // RELATIONSHIPS
    // ===================================================================

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brands::class, 'brand_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CategoryProduct::class, 'category_id');
    }

    public function primaryPackaging(): BelongsTo
    {
        return $this->belongsTo(Packagings::class, 'primary_packaging_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // ===================================================================
    // SCOPES
    // ===================================================================

    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }


    // ===================================================================
    // MUTATORS & ACCESSORS
    // ===================================================================

    public function getTargetPriceAttribute($value)
    {
        return $value !== null ? number_format($value, 2, '.', ',') : null;
    }

    public function setTargetPriceAttribute($value)
    {
        $this->attributes['target_price'] = $value !== null ? (float) str_replace(',', '', $value) : null;
    }

    // ===================================================================
    // GENERATE CODE: {SALES_CODE}{YY}-S{NNN}
    // ===================================================================

    public static function generateCode(string $salesCode): string
    {
        $salesCode = trim($salesCode);
        if (empty($salesCode)) {
            throw new \Exception("Sales code cannot be empty.");
        }

        $prefix   = strtoupper($salesCode);
        $year     = now()->format('y');
        $yearCode = $prefix . $year;

        $lastRecord = self::where('code', 'like', "{$yearCode}-S%")
            ->orderBy('code', 'desc')
            ->first();

        $nextNumber = 1;
        if ($lastRecord) {
            preg_match('/-S(\d+)$/', $lastRecord->code, $matches);
            $lastSeq = (int) ($matches[1] ?? 0);
            $nextNumber = $lastSeq + 1;
        }

        $sequence = str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        return "{$yearCode}-S{$sequence}";
    }
}