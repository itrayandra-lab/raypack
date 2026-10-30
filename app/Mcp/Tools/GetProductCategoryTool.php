<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_product_category')]
#[Description('Returns one ERP product category by ID (read-only). Requires the view product categories permission. Includes parent, direct children, and product count.')]
#[IsReadOnly]
class GetProductCategoryTool extends MasterDataShowTool
{
    private const CHILD_LIMIT = 25;

    protected function module(): string
    {
        return 'product category';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->productCategories($user);
    }

    protected function idParameter(): string
    {
        return 'product_category_id';
    }

    protected function requestQuery(): Builder
    {
        return ProductCategory::query()
            ->select(['id', 'category_name', 'parent_id', 'code_cat', 'bpom_category', 'description', 'created_at', 'updated_at'])
            ->with('parent:id,category_name')
            ->withCount(['products', 'children']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        $children = $row->children()
            ->select(['id', 'category_name', 'code_cat', 'parent_id'])
            ->orderBy('category_name')
            ->limit(self::CHILD_LIMIT)
            ->get();

        return [
            'id' => $row->id,
            'category_name' => $row->category_name,
            'full_name' => $row->full_name,
            'code_cat' => $row->code_cat,
            'bpom_category' => $row->bpom_category,
            'description' => $row->description,
            'parent_id' => $row->parent_id,
            'parent_name' => $row->parent?->category_name,
            'products_count' => (int) ($row->products_count ?? 0),
            'children_count' => (int) ($row->children_count ?? 0),
            'children' => $children->map(fn (ProductCategory $child) => [
                'id' => $child->id,
                'category_name' => $child->category_name,
                'code_cat' => $child->code_cat,
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
