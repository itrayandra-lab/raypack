<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentLog extends Model
{
    use HasFactory;

    protected $table = 't_payment_logs';

    protected $fillable = [
        'invoice_id',
        'amount_paid',
        'evidence_file',
        'notes',
        'verified_at',
        'created_at',
    ];

    protected $casts = [
        'amount_paid' => 'decimal:2',
        'verified_at' => 'datetime',
        'created_at'  => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function receipt()
    {
        return $this->hasOne(Receipt::class, 'payment_log_id');
    }
}
