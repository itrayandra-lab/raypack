<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\IngredientsTechnical;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_ingredients_technical')]
#[Description('Lists ERP technical ingredients (read-only). Requires the view ingredients technical permission. Look up by id, exact name, exact ingredient_code, or q prefix; filter by supplier, ingredient master, halal status, stock type, and status. File paths are not returned.')]
#[IsReadOnly]
class ListIngredientsTechnicalTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'technical ingredients';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->ingredientsTechnical($user);
    }

    protected function baseQuery(): Builder
    {
        return IngredientsTechnical::query()
            ->select([
                'id',
                'ingredient_code',
                'noi',
                'ingredient_master_id',
                'ingredient_name',
                'supplier_id',
                'appearance',
                'odor',
                'ph_range',
                'shelf_life_months',
                'halal_status',
                'halal_certification_body',
                'halal_certificate_number',
                'halal_certificate_start_date',
                'halal_certificate_expired_date',
                'producer_country',
                'manufacturer',
                'type_stock',
                'status',
                'is_unlimited',
            ])
            ->with([
                'ingredientMaster:id,name',
                'supplier:id,prefix,supplier_name,supplier_code',
            ])
            ->withCount('breakdowns');
    }

    protected function nameColumn(): string
    {
        return 'ingredient_name';
    }

    protected function codeColumn(): ?string
    {
        return 'ingredient_code';
    }

    protected function orderByColumn(): string
    {
        return 'ingredient_name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'supplier_id', 'supplier_id');
        $this->lookup->equal($query, $request, 'ingredient_master_id', 'ingredient_master_id');
        $this->lookup->equal($query, $request, 'halal_status', 'halal_status');
        $this->lookup->equal($query, $request, 'type_stock', 'type_stock');
        $this->lookup->equal($query, $request, 'status', 'status');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'ingredient_code' => $row->ingredient_code,
            'name' => $row->ingredient_name,
            'noi' => $row->noi,
            'ingredient_master_id' => $row->ingredient_master_id,
            'ingredient_master_name' => $row->ingredientMaster?->name,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'appearance' => $row->appearance,
            'odor' => $row->odor,
            'ph_range' => $row->ph_range,
            'shelf_life_months' => $row->shelf_life_months !== null ? (int) $row->shelf_life_months : null,
            'halal_status' => $row->halal_status,
            'halal_certification_body' => $row->halal_certification_body,
            'halal_certificate_number' => $row->halal_certificate_number,
            'halal_certificate_start_date' => $row->halal_certificate_start_date?->format('Y-m-d'),
            'halal_certificate_expired_date' => $row->halal_certificate_expired_date?->format('Y-m-d'),
            'producer_country' => $row->producer_country,
            'manufacturer' => $row->manufacturer,
            'type_stock' => $row->type_stock,
            'status' => $row->status,
            'is_unlimited' => (bool) $row->is_unlimited,
            'breakdowns_count' => (int) ($row->breakdowns_count ?? 0),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'supplier' => ['column' => 'supplier_id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name'],
            'ingredient_master' => ['column' => 'ingredient_master_id', 'label_table' => 'm_ingredient_master', 'label_column' => 'name'],
            'halal_status' => ['column' => 'halal_status'],
            'type_stock' => ['column' => 'type_stock'],
            'status' => ['column' => 'status'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (from list_suppliers).'),
            'ingredient_master_id' => $schema->integer()
                ->description('Filter by ingredient master ID (from list_ingredient_masters).'),
            'halal_status' => $schema->string()
                ->description('Filter by exact halal status, for example Halal.'),
            'type_stock' => $schema->string()
                ->description('Filter by exact stock type.'),
            'status' => $schema->string()
                ->description('Filter by exact item status.'),
        ];
    }
}
