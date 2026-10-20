<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotificationEvent extends Model
{
    protected $table = 'notification_events';

    protected $fillable = [
        'event_key',
        'event_name',
        'module',
        'description',
        'source_division_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function sourceDivision(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'source_division_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(NotificationEventTarget::class, 'notification_event_id');
    }

    public function divisions(): BelongsToMany
    {
        return $this->belongsToMany(
            Division::class,
            'notification_event_targets',
            'notification_event_id',
            'division_id'
        )->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForModule($query, ?string $module)
    {
        return $module ? $query->where('module', $module) : $query;
    }
}
