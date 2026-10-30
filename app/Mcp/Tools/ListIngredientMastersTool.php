<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\IngredientMaster;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_ingredient_masters')]
#[Description('Lists ERP ingredient master data (read-only). Requires the view ingredient master permission. Look up by id, exact name, exact CAS number, or q prefix; filter by INCI function. Returns counts only, not the full INCI composition.')]
#[IsReadOnly]
class ListIngredientMastersTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'ingredient masters';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->ingredientMasters($user);
    }

    protected function baseQuery(): Builder
    {
        return IngredientMaster::query()
            ->select(['id', 'name', 'cas_number', 'usage_percentage', 'dosage_form'])
            ->withCount(['functions', 'inciMaps', 'technicalIngredients']);
    }

    protected function nameColumn(): string
    {
        return 'name';
    }

    protected function codeColumn(): ?string
    {
        return 'cas_number';
    }

    protected function orderByColumn(): string
    {
        return 'name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $functionId = $request->get('function_id');

        if (is_numeric($functionId)) {
            $query->whereHas('functions', fn (Builder $functions) => $functions->where('id', (int) $functionId));
        }

        $this->lookup->equal($query, $request, 'dosage_form', 'dosage_form');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'name' => $row->name,
            'cas_number' => $row->cas_number,
            'usage_percentage' => $row->usage_percentage !== null ? (float) $row->usage_percentage : null,
            'dosage_form' => $row->dosage_form,
            'functions_count' => (int) ($row->functions_count ?? 0),
            'inci_count' => (int) ($row->inci_maps_count ?? 0),
            'technical_count' => (int) ($row->technical_ingredients_count ?? 0),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'dosage_form' => ['column' => 'dosage_form'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'function_id' => $schema->integer()
                ->description('Filter by INCI function ID (from list_ingredient_functions).'),
            'dosage_form' => $schema->string()
                ->description('Filter by exact dosage form.'),
        ];
    }
}
