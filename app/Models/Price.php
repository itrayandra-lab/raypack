<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Price extends Model
{
    protected $table = 'm_prices';

    protected $fillable = [
        'context_type',
        'context_id',
        'start_qty',
        'end_qty',
        'price',
        'currency_code',
        'status',
        'parent_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'start_qty' => 'decimal:2',
        'end_qty'   => 'decimal:2',
        'price'     => 'decimal:3',
    ];

    public function context()
    {
        return $this->morphTo();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeForContext($query, string $contextType, int $contextId)
    {
        return $query->where('context_type', $contextType)
                     ->where('context_id', $contextId);
    }
}
