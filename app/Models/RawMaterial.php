<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RawMaterial extends Model
{
    use HasFactory;

    protected $table = 'raw_materials';

    protected $fillable = [
        'name',
        'code',
        'percentage',
        'function_materials_id',
        'cas_number',
        'dosage_form',
        'percentage_usage',
        'security_statement'
    ];

    protected $attributes = [
        'percentage' => 100,
    ];

    protected $casts = [
        'percentage' => 'integer',
    ];

    public function mixes(): HasMany
    {
        return $this->hasMany(MaterialMix::class, 'parent_material_id');
    }

    public function usedInMixes(): HasMany
    {
        return $this->hasMany(MaterialMix::class, 'child_material_id');
    }

    public function functionMaterial(): BelongsTo
    {
        return $this->belongsTo(FunctionMaterial::class, 'function_materials_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(File::class, 'raw_material_id');
    }
}