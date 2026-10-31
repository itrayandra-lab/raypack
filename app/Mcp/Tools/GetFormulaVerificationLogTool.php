<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\FormulaVerificationLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_formula_verification_log')]
#[Description('Returns one ERP formula verification log by ID (read-only). Requires the view formulas permission. Includes formula, product, and changer info.')]
#[IsReadOnly]
class GetFormulaVerificationLogTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'formula_verification_log';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->formulaSpecifications($user);
    }

    protected function idParameter(): string
    {
        return 'formula_verification_log_id';
    }

    protected function requestQuery(): Builder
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
}
