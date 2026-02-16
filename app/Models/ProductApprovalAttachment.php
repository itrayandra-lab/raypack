<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductApprovalAttachment extends Model
{
    use HasFactory;

    protected $table = 't_product_approval_attachments';

    protected $fillable = [
        'product_approval_id',
        'type',
        'title',
        'description',
        'file_path',
        'file_name',
        'mime_type',
        'size',
        'width',
        'height',
        'meta',
        'order',
    ];

    protected $casts = [
        'meta' => 'array',
        'size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'order' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function productApproval(): BelongsTo
    {
        return $this->belongsTo(ProductApproval::class, 'product_approval_id');
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->file_path);
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($attachment) {
            if (Storage::disk('public')->exists($attachment->file_path)) {
                Storage::disk('public')->delete($attachment->file_path);
            }
        });
    }
}
