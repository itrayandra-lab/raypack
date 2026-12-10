<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    protected $table = 't_feedback';

    public const TYPE_FORMULA_REVIEW = 'formula_review';
    public const TYPE_QUOTATION_ITEM = 'quotation_item';

    public const DECISION_PENDING = 'pending';
    public const DECISION_ACCEPTED = 'accepted';
    public const DECISION_REVISION = 'revision';

    protected $fillable = [
        'type',
        'formula_id',
        'quotation_id',
        'quotation_item_id',
        'decision',
        'note',
        'reviewer_name',
        'requested_by',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
