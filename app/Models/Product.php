<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use LogsActivity;

    protected $fillable = ['sku', 'name', 'specification', 'origin_type', 'unit', 'moq', 'last_hpp', 'image_path', 'qty_per_carton'];

    protected $casts = ['moq' => 'integer', 'last_hpp' => 'decimal:2'];

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : null;
    }

    // Path file untuk disisipkan ke PDF; null jika tidak ada gambarnya.
    public function imageFile(): ?string
    {
        $path = $this->image_path ? storage_path('app/public/'.$this->image_path) : null;

        return $path && is_file($path) ? $path : null;
    }

    public function quotationItems(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function poCustomerItems(): HasMany
    {
        return $this->hasMany(PoCustomerItem::class);
    }

    public function poSupplierItems(): HasMany
    {
        return $this->hasMany(PoSupplierItem::class);
    }

    public function isImport(): bool
    {
        return $this->origin_type === 'IMPORT';
    }
}
