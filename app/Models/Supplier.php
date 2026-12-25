<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use LogsActivity;

    protected $fillable = ['code', 'name', 'origin_type', 'currency', 'exchange_rate', 'country', 'address', 'pic_name', 'phone'];

    protected $casts = ['exchange_rate' => 'decimal:4'];

    public function poSuppliers(): HasMany
    {
        return $this->hasMany(PoSupplier::class);
    }

    public function isImport(): bool
    {
        return $this->origin_type === 'IMPORT';
    }
}
