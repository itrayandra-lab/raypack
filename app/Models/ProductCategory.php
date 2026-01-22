<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductCategory extends Model
{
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

    public function allChildren()
    {
        return $this->children()->with('allChildren');
    }

    public function getFullNameAttribute()
    {
        if ($this->parent) {
            return $this->parent->category_name . ' - ' . $this->category_name;
        }
        return $this->category_name;
    }

    public function getHierarchyAttribute()
    {
        $hierarchy = collect([$this->category_name]);
        $parent = $this->parent;
        
        while ($parent) {
            $hierarchy->prepend($parent->category_name);
            $parent = $parent->parent;
        }
        
        return $hierarchy->implode(' > ');
    }

    public static function getMainCategories()
    {
        return self::whereNull('parent_id')->get();
    }

    public static function getSubCategories($parentId)
    {
        return self::where('parent_id', $parentId)->get();
    }
}
