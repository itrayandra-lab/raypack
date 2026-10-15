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
        'point_type',
        'actual_date',
        'point_type_weeks',
        'week',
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
        'print_visible',
    ];

    protected $casts = [
        'meta' => 'array',
        'size' => 'integer',
        'order' => 'integer',
        'point_type_weeks' => 'integer',
        'week' => 'integer',
        'actual_date' => 'date',
        'print_visible' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function stabilityHeader(): BelongsTo
    {
        return $this->belongsTo(StabilityHeader::class, 'stability_header_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }

    public function getIsImageAttribute(): bool
    {
        return $this->mime_type && str_starts_with($this->mime_type, 'image/');
    }

    public function getUploadedDisplayNameAttribute(): ?string
    {
        return ($this->uploaded_by && $this->uploadedBy ? $this->uploadedBy->name : null)
            ?: $this->uploaded_name;
    }

    public function getExtAttribute(): string
    {
        return strtoupper(pathinfo((string) $this->file_name, PATHINFO_EXTENSION)) ?: 'FILE';
    }

    public function getSizeHumanAttribute(): string
    {
        $bytes = (int) $this->size;
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $i = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return round($bytes / (1024 ** $i), $i > 0 ? 1 : 0) . ' ' . $units[$i];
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
