<?php

namespace App\Traits;

use App\Models\CashFlow;

trait HasCashFlows
{
    public function cashFlows()
    {
        return $this->morphMany(CashFlow::class, 'cashflowable');
    }
}
