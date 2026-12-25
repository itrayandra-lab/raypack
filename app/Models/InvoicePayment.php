<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class InvoicePayment extends Model
{
    use LogsActivity;

    protected $fillable = ['invoice_id', 'paid_at', 'label', 'amount', 'recorded_by', 'voided_at', 'voided_by', 'void_reason'];

    protected $casts = ['paid_at' => 'date', 'voided_at' => 'datetime'];
}
