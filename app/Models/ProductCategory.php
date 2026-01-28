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

    /**
     * Get main categories (categories without parent)
     */
    public static function getMainCategories()
    {
        return self::whereNull('parent_id')->orderBy('category_name')->get();
    }

    /**
     * Get sub categories by parent ID
     */
    public static function getSubCategories($parentId = null)
    {
        if ($parentId) {
            return self::where('parent_id', $parentId)->orderBy('category_name')->get();
        }
        return collect();
    }

    /**
     * Get all categories in hierarchical format
     */
    public static function getHierarchicalCategories()
    {
        $mainCategories = self::whereNull('parent_id')->with('children')->orderBy('category_name')->get();
        $result = [];
        
        foreach ($mainCategories as $main) {
            $result[] = $main;
            foreach ($main->children as $child) {
                $result[] = $child;
            }
        }
        
        return collect($result);
    }
}