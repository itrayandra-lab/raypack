<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class SupplierPayment extends Model
{
    use LogsActivity;

    protected $fillable = ['po_supplier_id', 'paid_at', 'label', 'amount', 'exchange_rate', 'amount_idr', 'recorded_by', 'voided_at', 'voided_by', 'void_reason'];

    protected $casts = ['paid_at' => 'date', 'voided_at' => 'datetime'];
}
