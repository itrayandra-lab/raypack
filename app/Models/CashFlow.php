<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashFlow extends Model
{
    use HasFactory;

    protected $table = 't_cash_flows';

    protected $fillable = [
        'cashflowable_type', 'cashflowable_id',
        'division_id', 'flow_type', 'category',
        'payment_method', 'bank_account_id',
        'amount', 'evidence_file', 'description',
        'transaction_date', 'status',
        'verified_at', 'verified_by',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'amount'           => 'decimal:2',
        'transaction_date' => 'date',
        'verified_at'      => 'datetime',
    ];

    public function cashflowable()
    {
        return $this->morphTo();
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
