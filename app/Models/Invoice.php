<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    protected $table = 't_invoices';

    protected $fillable = [
        'po_id',
        'company_id',
        'bank_account_id',
        'tax_attribute_id',
        'invoice_no',
        'type',
        'dp_percentage',
        'dp_amount',
        'discount_amount',
        'discount_percentage',
        'due_date',
        'notes',
        'is_ppn',
        'tax_rate_value',
        'is_pph23',
        'pph23_rate',
        'pph23_amount',
        'grand_total',
        'total_paid',
        'unpaid_balance',
        'upload_token',
        'sign_token',
        'signed_by',
        'signed_at',
        'closed_at',
        'final_invoice_id',
    ];

    protected $casts = [
        'is_ppn' => 'boolean',
        'is_pph23' => 'boolean',
        'dp_percentage' => 'decimal:2',
        'dp_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'tax_rate_value' => 'decimal:2',
        'pph23_rate' => 'decimal:2',
        'pph23_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'total_paid' => 'decimal:2',
        'unpaid_balance' => 'decimal:2',
        'due_date' => 'date',
        'signed_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function po()
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function taxAttribute()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'tax_attribute_id');
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id');
    }

    public function paymentLogs()
    {
        return $this->hasMany(PaymentLog::class, 'invoice_id');
    }

    public function finalInvoice()
    {
        return $this->belongsTo(Invoice::class, 'final_invoice_id');
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class, 'invoice_id');
    }
}
