<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryNoteDetail extends Model
{
    use HasFactory;

    protected $table = 'delivery_note_details';

    protected $fillable = [
        'id',
        'delivery_note_id',
        'formulations_id',
        'netto',
        'unit',
        'quantity',
        'description',
        'sample_status',
        'revision_note',
        'rnd_checked',
        'packaging_availability',
        'rnd_note',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function deliveryNote(): BelongsTo
    {
        return $this->belongsTo(DeliveryNote::class);
    }

    public function formulation(): BelongsTo
    {
        return $this->belongsTo(Formulation::class, 'formulations_id');
    }
}