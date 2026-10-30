<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_product_categories')]
#[Description('Lists ERP product categories (read-only). Requires the view product categories permission. Look up by id, exact category name, exact code_cat, or q prefix; filter by parent category. Returns counts only, not the full product list.')]
#[IsReadOnly]
class ListProductCategoriesTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'product categories';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->productCategories($user);
    }

    protected function baseQuery(): Builder
    {
        return ProductCategory::query()
            ->select(['id', 'category_name', 'parent_id', 'code_cat', 'bpom_category', 'description', 'created_at', 'updated_at'])
            ->with('parent:id,category_name')
            ->withCount(['products', 'children']);
    }

    protected function nameColumn(): string
    {
        return 'category_name';
    }

    protected function codeColumn(): ?string
    {
        return 'code_cat';
    }

    protected function orderByColumn(): string
    {
        return 'category_name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'parent_id', 'parent_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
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
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'parent' => ['column' => 'parent_id', 'label_table' => 'm_product_category', 'label_column' => 'category_name'],
            'bpom_category' => ['column' => 'bpom_category'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'parent_id' => $schema->integer()
                ->description('Filter by parent category ID. Use 0 or omit for any parent.'),
        ];
    }
}
