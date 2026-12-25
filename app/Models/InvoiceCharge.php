<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class InvoiceCharge extends Model
{
    use LogsActivity;

    protected $fillable = ['invoice_id', 'charged_at', 'description', 'amount'];

    protected $casts = ['charged_at' => 'date'];
}
