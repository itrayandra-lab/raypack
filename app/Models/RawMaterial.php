<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RawMaterial extends Model
{
    use HasFactory;

    protected $table = 'raw_materials';

    protected $fillable = [
        'name',
        'code',
        'percentage',
    ];

    protected $attributes = [
        'percentage' => 100,
    ];

    protected $casts = [
        'percentage' => 'integer',
    ];

    public function mixes()
    {
        return $this->hasMany(MaterialMix::class, 'parent_material_id');
    }

    public function usedInMixes()
    {
        return $this->hasMany(MaterialMix::class, 'child_material_id');
    }
}