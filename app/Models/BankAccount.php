<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    protected $table = 'm_bank_account';

    protected $fillable = [
        'bank_id',
        'accountable_type',
        'accountable_id',
        'account_number',
        'account_name',
        'branch',
        'is_primary',
        'notes',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    /**
     * Polymorphic relation ke Customer, Supplier, Company, Employee
     */
    public function accountable()
    {
        return $this->morphTo();
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }
}
