<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\FormulaDetail;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_formula_details')]
#[Description('Lists ERP formula details (read-only). Requires the view formulas permission. Look up by id; filter by formula, ingredient, supplier, and function.')]
#[IsReadOnly]
class ListFormulaDetailTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'formulas';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->formulaSpecifications($user);
    }

    protected function baseQuery(): Builder
    {
        return FormulaDetail::query()
            ->select([
                'id',
                'formula_id',
                'phase',
                'ingredient_master_id',
                'ingredient_inci_map_id',
                'supplier_id',
                'function_id',
                'percentage',
                'quantity_weighted',
                'note_change',
                'logged_at',
                'created_at',
                'updated_at',
            ])
            ->with([
                'formula:id,formula_no,product_name,status',
                'ingredientMaster:id,name',
                'ingredientInciMap:id,inci_name',
                'supplier:id,supplier_name',
                'ingredientFunction:id,name',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'id';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'id';
    }

    protected function orderDirection(): string
    {
        return 'asc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'formula_id', 'formula_id');
        $this->lookup->equal($query, $request, 'ingredient_master_id', 'ingredient_master_id');
        $this->lookup->equal($query, $request, 'supplier_id', 'supplier_id');
        $this->lookup->equal($query, $request, 'function_id', 'function_id');
        $this->lookup->equal($query, $request, 'phase', 'phase');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'formula_id' => $row->formula_id,
            'formula_no' => $row->formula?->formula_no,
            'formula_product_name' => $row->formula?->product_name,
            'phase' => $row->phase,
            'ingredient_master_id' => $row->ingredient_master_id,
            'ingredient_name' => $row->ingredientMaster?->name,
            'ingredient_inci_map_id' => $row->ingredient_inci_map_id,
            'inci_name' => $row->ingredientInciMap?->inci_name,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'function_id' => $row->function_id,
            'function_name' => $row->ingredientFunction?->name,
            'percentage' => $row->percentage,
            'quantity_weighted' => $row->quantity_weighted,
            'note_change' => $row->note_change,
            'logged_at' => $row->logged_at?->toIso8601String(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'formula' => ['column' => 'formula_id', 'label_table' => 't_formula', 'label_column' => 'formula_no'],
            'phase' => ['column' => 'phase'],
            'supplier' => ['column' => 'supplier_id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'formula_id' => $schema->integer()
                ->description('Filter by formula ID (from list_formulas).'),
            'ingredient_master_id' => $schema->integer()
                ->description('Filter by ingredient master ID (from list_ingredient_masters).'),
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (from list_suppliers).'),
            'function_id' => $schema->integer()
                ->description('Filter by ingredient function ID (from list_ingredient_functions).'),
            'phase' => $schema->string()
                ->description('Filter by exact formula phase.'),
        ];
    }
}
