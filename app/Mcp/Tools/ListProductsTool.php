<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_products')]
#[Description('Lists ERP products (read-only). Requires the view products permission. Look up by id, exact name, exact sku_code, or q prefix; filter by brand, category, formulation, status, and deletion state. Attachment paths are replaced with has_* flags.')]
#[IsReadOnly]
class ListProductsTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'products';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->products($user);
    }

    protected function baseQuery(): Builder
    {
        return Product::query()
            ->select([
                'id',
                'brand_id',
                'category_id',
                'formulation_id',
                'sku_code',
                'name',
                'status',
                'no_bpom',
                'no_halal',
                'no_kemenkes',
                'bpom_start_date',
                'bpom_end_date',
                'halal_start_date',
                'halal_end_date',
                'kemenkes_start_date',
                'kemenkes_end_date',
                'bpom_attachment',
                'halal_attachment',
                'kemenkes_attachment',
                'created_at',
                'updated_at',
                'deleted_at',
            ])
            ->with([
                'brand:id,brand_name,brand_code,customer_id',
                'brand.customer:id,nama_customer,greeting',
                'category:id,category_name,code_cat',
                'formulation:id,formula_no,product_name,status',
            ])
            ->withCount('variants');
    }

    protected function nameColumn(): string
    {
        return 'name';
    }

    protected function codeColumn(): ?string
    {
        return 'sku_code';
    }

    protected function orderByColumn(): string
    {
        return 'name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'brand_id', 'brand_id');
        $this->lookup->equal($query, $request, 'category_id', 'category_id');
        $this->lookup->equal($query, $request, 'formulation_id', 'formulation_id');
        $this->lookup->equal($query, $request, 'status', 'status');

        $state = $this->lookup->text($request->get('state'));

        if ($state === 'trashed') {
            $query->onlyTrashed();
        } elseif ($state === 'all') {
            $query->withTrashed();
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'name' => $row->name,
            'sku_code' => $row->sku_code,
            'status' => $row->status,
            'brand_id' => $row->brand_id,
            'brand_name' => $row->brand?->brand_name,
            'brand_code' => $row->brand?->brand_code,
            'customer_id' => $row->brand?->customer_id,
            'customer_name' => $row->brand?->customer?->full_name,
            'category_id' => $row->category_id,
            'category_name' => $row->category?->category_name,
            'category_code' => $row->category?->code_cat,
            'formulation_id' => $row->formulation_id,
            'formula_no' => $row->formulation?->formula_no,
            'formula_product_name' => $row->formulation?->product_name,
            'formula_status' => $row->formulation?->status,
            'no_bpom' => $row->no_bpom,
            'no_halal' => $row->no_halal,
            'no_kemenkes' => $row->no_kemenkes,
            'bpom_period' => $this->period($row->bpom_start_date, $row->bpom_end_date),
            'halal_period' => $this->period($row->halal_start_date, $row->halal_end_date),
            'kemenkes_period' => $this->period($row->kemenkes_start_date, $row->kemenkes_end_date),
            'has_bpom_attachment' => $row->bpom_attachment !== null,
            'has_halal_attachment' => $row->halal_attachment !== null,
            'has_kemenkes_attachment' => $row->kemenkes_attachment !== null,
            'variants_count' => (int) ($row->variants_count ?? 0),
            'is_trashed' => $row->deleted_at !== null,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{start: ?string, end: ?string}|null
     */
    private function period(mixed $start, mixed $end): ?array
    {
        if ($start === null && $end === null) {
            return null;
        }

        return [
            'start' => $start?->format('Y-m-d'),
            'end' => $end?->format('Y-m-d'),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'brand' => ['column' => 'brand_id', 'label_table' => 'm_brand', 'label_column' => 'brand_name'],
            'category' => ['column' => 'category_id', 'label_table' => 'm_product_category', 'label_column' => 'category_name'],
            'status' => ['column' => 'status'],
            'formula_status' => [
                'column' => 'f.status',
                'joins' => [['t_formula as f', 'f.id', '=', 'm_products.formulation_id']],
            ],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'brand_id' => $schema->integer()
                ->description('Filter by brand ID (from list_brands).'),
            'category_id' => $schema->integer()
                ->description('Filter by product category ID (from list_product_categories).'),
            'formulation_id' => $schema->integer()
                ->description('Filter by formula ID (t_formula).'),
            'status' => $schema->string()
                ->description('Filter by exact product status, for example active.'),
            'state' => $schema->string()
                ->enum(['active', 'trashed', 'all'])
                ->default('active')
                ->description('Deletion state: active (default), trashed, or all.'),
        ];
    }
}
