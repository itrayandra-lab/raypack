<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class StabilityDetailFile extends Model
{
    use HasFactory;

    protected $table = 't_stability_detail_files';

    protected $fillable = [
        'stability_header_id',
        'stability_detail_id',
        'share_token',
        'file_path',
        'file_name',
        'mime_type',
        'size',
        'meta',
        'order',
        'uploaded_by',
        'uploaded_name',
        'uploaded_ip',
    ];

    protected $casts = [
        'meta' => 'array',
        'size' => 'integer',
        'order' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function stabilityHeader(): BelongsTo
    {
        return $this->belongsTo(StabilityHeader::class, 'stability_header_id');
    }

    public function stabilityDetail(): BelongsTo
    {
        return $this->belongsTo(StabilityDetail::class, 'stability_detail_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($file) {
            if ($file->file_path && Storage::disk('public')->exists($file->file_path)) {
                Storage::disk('public')->delete($file->file_path);
            }
        });
    }
}
