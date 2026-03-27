<?php

namespace App\Traits;

use App\Models\BankAccount;

trait HasBankAccounts
{
    public function bankAccounts()
    {
        return $this->morphMany(BankAccount::class, 'accountable');
    }

    public function primaryBankAccount()
    {
        return $this->morphOne(BankAccount::class, 'accountable')->where('is_primary', true);
    }
}
