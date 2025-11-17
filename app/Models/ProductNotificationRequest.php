<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductNotificationRequest extends Model
{
    use HasFactory;

    protected $table = 'product_notification_requests';

    protected $fillable = [
        'request_sample_id',
        'formulation_id',
        'product_id',
        'notes',
        'status',
    ];

    protected $casts = [
        'notes' => 'string',
        'status' => 'string',
    ];

    const STATUS_DRAFT       = 'draft';
    const STATUS_SUBMITTED   = 'submitted';
    const STATUS_REVIEW      = 'review';
    const STATUS_APPROVED    = 'approved';
    const STATUS_REJECTED    = 'rejected';
    const STATUS_REVISION    = 'revision';


    public function requestSample(): BelongsTo
    {
        return $this->belongsTo(RequestSample::class, 'request_sample_id');
    }

    public function formulation(): BelongsTo
    {
        return $this->belongsTo(Formulation::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(File::class, 'product_notification_request_id');
    }


    // ==================== SCOPE ====================

    public function scopeDraft($query)
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeSubmitted($query)
    {
        return $query->where('status', self::STATUS_SUBMITTED);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            self::STATUS_DRAFT,
            self::STATUS_SUBMITTED,
            self::STATUS_REVIEW,
            self::STATUS_REVISION,
        ]);
    }

    // ==================== HELPER METHOD ====================

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isSubmitted(): bool
    {
        return $this->status === self::STATUS_SUBMITTED;
    }

    public function canEdit(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_REVISION]);
    }

    public function markAsSubmitted(): bool
    {
        return $this->update(['status' => self::STATUS_SUBMITTED]);
    }
}