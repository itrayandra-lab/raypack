<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RawMaterialDetail extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'halal_certificate_expiry' => 'date:Y-m-d',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function rawMaterial()
    {
        return $this->belongsTo(RawMaterial::class, 'raw_material_id');
    }

    public function functionMaterial()
    {
        return $this->belongsTo(FunctionMaterial::class, 'function_materials_id');
    }

    public function files()
    {
        return $this->hasMany(File::class);
    }
}
