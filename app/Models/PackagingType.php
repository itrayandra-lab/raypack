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

    public static function formatDisplayName($pt): string
    {
        $parts = [];
        if ($pt->product && $pt->product->brand) {
            $parts[] = strtolower($pt->product->brand->brand_name);
        }
        $parts[] = strtolower($pt->package_name);
        if ($pt->product) {
            $parts[] = strtolower($pt->product->name);
        }
        if ($pt->netto && $pt->uom) {
            $netto = $pt->netto;
            if (floor($netto) == $netto) $netto = (int) $netto;
            $parts[] = $netto . ' ' . $pt->uom->symbol;
        }
        if ($pt->supplier) {
            $parts[] = strtolower($pt->supplier->supplier_name);
        }
        return implode(' ', $parts);
    }

    public function getFullNameAttribute(): string
    {
        return static::formatDisplayName($this);
    }
}
