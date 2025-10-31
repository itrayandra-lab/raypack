<?php

namespace App\Models;

use App\Models\RawMaterialDetail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'supplier_type',
        'prefix',
        'name',
        'type',
        'phone',
        'email',
        'address',
        'code',
    ];

    protected $casts = [
        'supplier_type' => 'string',
        'type' => 'string',
    ];

    public function rawMaterialDetails(): HasMany
    {
        return $this->hasMany(RawMaterialDetail::class, 'supplier_id');
    }

    public function picDetails()
    {
        return $this->hasMany(PicDetail::class);
    }

    public function bankAccounts()
    {
        return $this->hasMany(BankAccount::class);
    }
}