<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SampleAccBpomRequestNetto extends Model
{
    use HasFactory;

    protected $table = 't_sample_acc_bpom_request_netto';

    protected $fillable = [
        'bpom_request_id',
        'netto_value',
        'netto_uom_id'
    ];

    protected $casts = [
        'netto_value' => 'decimal:2'
    ];

    // Relationships
    public function bpomRequest()
    {
        return $this->belongsTo(SampleAccBpomRequest::class, 'bpom_request_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'netto_uom_id');
    }

    // Accessors
    public function getFormattedNettoAttribute()
    {
        if ($this->netto_value && $this->uom) {
            return number_format($this->netto_value, 0) . $this->uom->symbol;
        }
        return '-';
    }

    // Scopes
    public function scopeByBpomRequest($query, $bpomRequestId)
    {
        return $query->where('bpom_request_id', $bpomRequestId);
    }

    public function scopeWithUom($query)
    {
        return $query->with('uom');
    }
}