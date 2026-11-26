<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_REVISI = 'revisi';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_DISETUJUI => 'Disetujui',
        self::STATUS_REVISI => 'Revisi',
    ];

    protected $table = 't_quotation_items';

    protected $fillable = [
        'quotation_id',
        'item_name',
        'price',
        'hpp_calculation_id',
        'item_code',
        'keterangan',
        'sort_order',
        'status',
        'feedback_name',
        'feedback_note',
        'feedback_at',
    ];

    protected $casts = [
        'feedback_at' => 'datetime',
        'price' => 'decimal:2',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function hpp(): BelongsTo
    {
        return $this->belongsTo(HppCalculation::class, 'hpp_calculation_id');
    }

    /** Item quotation jasa: nama, harga, dan keterangan disimpan langsung di item (tanpa HPP). */
    public function isManual(): bool
    {
        return $this->hpp_calculation_id === null;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Draft';
    }
}
