<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bank extends Model
{
    protected $table = 'm_bank';

    protected $fillable = [
        'bank_name',
        'bank_code',
        'swift_code',
        'status',
    ];

    public function bankAccounts()
    {
        return $this->hasMany(BankAccount::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }
}
