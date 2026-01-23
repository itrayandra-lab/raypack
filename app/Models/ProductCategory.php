<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductCategory extends Model
{
    use HasFactory;

    protected $table = 'm_product_category';

    protected $fillable = [
        'category_name',
        'parent_id',
        'code_cat',
        'bpom_category',
        'description'
    ];

    public function parent()
    {
        return $this->belongsTo(ProductCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(ProductCategory::class, 'parent_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    public function getFullNameAttribute()
    {
        if ($this->parent) {
            return $this->parent->category_name . ' > ' . $this->category_name;
        }
        return $this->category_name;
    }
}