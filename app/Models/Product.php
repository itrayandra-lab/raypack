<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'brand_id',
        'name',
        'notification_number',
        'formulation_id',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brands::class);
    }

    public function formulation(): BelongsTo
    {
        return $this->belongsTo(Formulation::class);
    }

    public function netWeights(): HasMany
    {
        return $this->hasMany(ProductNetWeight::class);
    }
}