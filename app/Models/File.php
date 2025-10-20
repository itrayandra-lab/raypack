<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class File extends Model
{
    use HasFactory;

    protected $table = 'files';

    protected $fillable = [
        'name',
        'type',
        'file_path',
        'raw_material_detail_id',
    ];

    /**
     * Get the raw material detail that owns the file.
     */
    public function rawMaterialDetail(): BelongsTo
    {
        return $this->belongsTo(RawMaterialDetail::class, 'raw_material_detail_id');
    }
}