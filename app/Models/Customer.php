<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use LogsActivity;

    protected $fillable = ['code', 'name', 'address', 'pic_name', 'phone', 'npwp', 'top_days', 'is_pkp'];

    protected $casts = ['is_pkp' => 'boolean', 'top_days' => 'integer'];

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function poCustomers(): HasMany
    {
        return $this->hasMany(PoCustomer::class);
    }
}
