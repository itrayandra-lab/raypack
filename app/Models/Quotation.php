<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quotation extends Model
{
    protected $table = 't_quotations';

    protected $fillable = [
        'quotation_no',
        'revision_no',
        'customer_id',
        'company_id',
        'status',
        'approved_at',
        'approved_by',
        'created_by',
        'share_token',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'revision_no' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /** Keterangan yang dicentang (parameter jenis Quotation) untuk ditampilkan ke customer dan di surat. */
    public function notes(): BelongsToMany
    {
        return $this->belongsToMany(CostingParameter::class, 't_quotation_parameters', 'quotation_id', 'costing_parameter_id')
            ->orderBy('t_costing_parameters.name');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class, 'quotation_id')->orderBy('sort_order')->orderBy('id');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function label(): string
    {
        return $this->quotation_no . ($this->revision_no > 1 ? '-R' . $this->revision_no : '');
    }
}
