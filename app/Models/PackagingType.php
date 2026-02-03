<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackagingType extends Model
{
    use HasFactory;

    protected $table = 'm_packaging_type';

    protected $fillable = [
        'package_name',
        'material',
        'material_id',
        'capacity',
        'capacity_value',
        'uom_id',
        'type'
    ];

    public function setPackageNameAttribute($value)
    {
        $this->attributes['package_name'] = ucwords(strtolower($value));
    }

    public function material()
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }
}