<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PackagingType extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'm_packaging_type';

    protected $fillable = [
        'package_name',
        'material',
        'material_id',
        'product_id',
        'item',
        'image',
        'supplier_id',
        'netto',
        'uom_id',
        'type',
        'is_active',
    ];

    public function setPackageNameAttribute($value)
    {
        $this->attributes['package_name'] = ucwords(strtolower($value));
    }

    public function materialRelation()
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }
}
