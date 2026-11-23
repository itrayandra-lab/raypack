<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SampleDeliveryItem extends Model
{
    use HasFactory;

    protected $table = 't_sample_delivery_item';

    protected $fillable = [
        'delivery_id',
        'formula_id',
        'unit_id',
        'date',
        'netto_custom',
        'qty_send',
        'remark_item',
        'status_item',
        'feedback_notes',
        'feedback_date',
        'feedback_by',
        'is_approved'
    ];

    protected $casts = [
        'netto_custom' => 'decimal:2',
        'qty_send' => 'integer',
        'date' => 'date',
        'feedback_date' => 'datetime',
        'is_approved' => 'boolean'
    ];

    // Relationships
    public function delivery()
    {
        return $this->belongsTo(SampleDelivery::class, 'delivery_id');
    }

    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function unit()
    {
        return $this->belongsTo(Uom::class, 'unit_id');
    }

    public function feedbackBy()
    {
        return $this->belongsTo(User::class, 'feedback_by');
    }

    public function feedbackRevisions()
    {
        return $this->hasMany(FeedbackRevision::class, 'feedback_item_id');
    }

    public function getStatusLabelAttribute()
    {
        $labels = [
            'pending' => 'Menunggu',
            'received' => 'Diterima',
            'revision' => 'Revisi',
            'cancelled' => 'Dibatalkan'
        ];

        return $labels[$this->status_item] ?? $this->status_item;
    }

    public function getStatusColorAttribute()
    {
        $colors = [
            'pending' => 'badge-secondary',
            'received' => 'badge-success',
            'revision' => 'badge-warning',
            'cancelled' => 'badge-danger'
        ];

        return $colors[$this->status_item] ?? 'badge-secondary';
    }

    // Accessors
    public function getFormattedNettoAttribute()
    {
        $unitSymbol = $this->unit ? ($this->unit->symbol ?: $this->unit->name) : 'unit';
        return number_format($this->netto_custom, 2, ',', '.') . ' ' . $unitSymbol;
    }

    public function getFormattedQtyAttribute()
    {
        return $this->qty_send . ' pcs';
    }

    // Get formula info for display
    public function getFormulaInfoAttribute()
    {
        if (!$this->formula) return null;
        
        return [
            'formula_no' => $this->formula->formula_no,
            'product_name' => $this->formula->product_name,
            'request_date' => $this->formula->sampleRequest ? $this->formula->sampleRequest->created_at->format('d/m/Y') : '-',
            'unit' => $this->unit ? ($this->unit->symbol ?: $this->unit->name) : 'unit'
        ];
    }
}