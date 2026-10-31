<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\FormulaVerificationLog;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_formula_verification_logs')]
#[Description('Lists ERP formula verification logs (read-only). Requires the view formulas permission. Look up by id; filter by purchase order item, formula, product, action, and verification status.')]
#[IsReadOnly]
class ListFormulaVerificationLogTool extends MasterDataListTool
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
        return FormulaVerificationLog::query()
            ->select([
                'id',
                'purchase_order_item_id',
                'old_formula_id',
                'new_formula_id',
                'product_id',
                'old_product_formulation_id',
                'new_product_formulation_id',
                'action',
                'status_verif',
                'notes',
                'changed_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'purchaseOrderItem:id',
                'oldFormula:id,formula_no',
                'newFormula:id,formula_no',
                'product:id,name,sku_code',
                'changedBy:id,name',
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
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'purchase_order_item_id', 'purchase_order_item_id');
        $this->lookup->equal($query, $request, 'old_formula_id', 'old_formula_id');
        $this->lookup->equal($query, $request, 'new_formula_id', 'new_formula_id');
        $this->lookup->equal($query, $request, 'product_id', 'product_id');
        $this->lookup->equal($query, $request, 'action', 'action');
        $this->lookup->equal($query, $request, 'status_verif', 'status_verif');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'purchase_order_item_id' => $row->purchase_order_item_id,
            'old_formula_id' => $row->old_formula_id,
            'old_formula_no' => $row->oldFormula?->formula_no,
            'new_formula_id' => $row->new_formula_id,
            'new_formula_no' => $row->newFormula?->formula_no,
            'product_id' => $row->product_id,
            'product_name' => $row->product?->name,
            'old_product_formulation_id' => $row->old_product_formulation_id,
            'new_product_formulation_id' => $row->new_product_formulation_id,
            'action' => $row->action,
            'status_verif' => $row->status_verif,
            'notes' => $row->notes,
            'changed_by' => $row->changed_by,
            'changed_by_name' => $row->changedBy?->name,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'action' => ['column' => 'action'],
            'status_verif' => ['column' => 'status_verif'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'purchase_order_item_id' => $schema->integer()
                ->description('Filter by purchase order item ID.'),
            'old_formula_id' => $schema->integer()
                ->description('Filter by old formula ID (from list_formulas).'),
            'new_formula_id' => $schema->integer()
                ->description('Filter by new formula ID (from list_formulas).'),
            'product_id' => $schema->integer()
                ->description('Filter by product ID (from list_products).'),
            'action' => $schema->string()
                ->description('Filter by exact verification action.'),
            'status_verif' => $schema->string()
                ->description('Filter by exact verification status.'),
        ];
    }
}
