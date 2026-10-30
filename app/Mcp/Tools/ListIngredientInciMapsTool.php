<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\IngredientInciMap;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_ingredient_inci_maps')]
#[Description('Lists ERP INCI name mappings (read-only). Requires the view ingredient master permission. Look up by id, exact INCI name, or q prefix; filter by ingredient master or INCI function.')]
#[IsReadOnly]
class ListIngredientInciMapsTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'ingredient INCI maps';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->ingredientInciMaps($user);
    }

    protected function baseQuery(): Builder
    {
        return IngredientInciMap::query()
            ->select(['id', 'ingredient_master_id', 'inci_name', 'percentage_breakdown', 'function_id'])
            ->with([
                'ingredientMaster:id,name',
                'ingredientFunction:id,function_name',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'inci_name';
    }

    protected function orderByColumn(): string
    {
        return 'inci_name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'ingredient_master_id', 'ingredient_master_id');
        $this->lookup->equal($query, $request, 'function_id', 'function_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'ingredient_master_id' => $row->ingredient_master_id,
            'ingredient_master_name' => $row->ingredientMaster?->name,
            'inci_name' => $row->inci_name,
            'percentage' => $row->percentage_breakdown !== null ? (float) $row->percentage_breakdown : null,
            'function_id' => $row->function_id,
            'function_name' => $row->ingredientFunction?->function_name,
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'ingredient_master' => ['column' => 'ingredient_master_id', 'label_table' => 'm_ingredient_master', 'label_column' => 'name'],
            'function' => ['column' => 'function_id', 'label_table' => 'm_ingredient_function', 'label_column' => 'function_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'ingredient_master_id' => $schema->integer()
                ->description('Filter by ingredient master ID (from list_ingredient_masters).'),
            'function_id' => $schema->integer()
                ->description('Filter by INCI function ID (from list_ingredient_functions).'),
        ];
    }
}
