<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaterialMix extends Model
{
    use HasFactory;

    protected $table = 'material_mixes';

    protected $fillable = [
        'parent_material_id',
        'child_material_id',
        'percentage',
    ];

    public function parentMaterial()
    {
        return $this->belongsTo(RawMaterial::class, 'parent_material_id');
    }

    public function childMaterial()
    {
        return $this->belongsTo(RawMaterial::class, 'child_material_id');
    }
}