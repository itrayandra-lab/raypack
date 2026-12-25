<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['sku', 'name', 'specification', 'origin_type', 'unit', 'moq', 'last_hpp'];

    protected $casts = ['moq' => 'integer', 'last_hpp' => 'decimal:2'];

    public function quotationItems(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function poCustomerItems(): HasMany
    {
        return $this->hasMany(PoCustomerItem::class);
    }

    public function isImport(): bool
    {
        return $this->origin_type === 'IMPORT';
    }
}
