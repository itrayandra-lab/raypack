<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\PpicMaterialCheckDetail;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_ppic_material_check_details')]
#[Description('Lists ERP PPIC material check details (read-only). Requires the view ppic material check permission. Look up by id; filter by check, ingredient master, supplier, and R&D approval status.')]
#[IsReadOnly]
class ListPpicMaterialCheckDetailTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'ppic.material-check';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->ppicMaterialChecks($user);
    }

    protected function baseQuery(): Builder
    {
        return PpicMaterialCheckDetail::query()
            ->select([
                'id',
                'check_id',
                'ingredient_master_id',
                'original_ingredient_master_id',
                'supplier_id',
                'formula_detail_id',
                'percentage',
                'qty_kebutuhan',
                'status_ketersediaan',
                'selisih_kekurangan',
                'stock_reserve_id',
                'pr_item_id',
                'rnd_approval_status',
                'rnd_approval_note',
                'rnd_approved_by',
                'rnd_approved_at',
                'created_at',
                'updated_at',
            ])
            ->with([
                'check:id,po_id',
                'ingredientMaster:id,name',
                'originalIngredientMaster:id,name',
                'supplier:id,supplier_name',
                'formulaDetail:id,formula_id',
                'rndApprovedBy:id,name',
                'stockReserve:id,stock_id,status',
                'prItem:id,item_name',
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

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'check_id', 'check_id');
        $this->lookup->equal($query, $request, 'ingredient_master_id', 'ingredient_master_id');
        $this->lookup->equal($query, $request, 'supplier_id', 'supplier_id');
        $this->lookup->equal($query, $request, 'status_ketersediaan', 'status_ketersediaan');
        $this->lookup->equal($query, $request, 'rnd_approval_status', 'rnd_approval_status');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'check_id' => $row->check_id,
            'ingredient_master_id' => $row->ingredient_master_id,
            'ingredient_name' => $row->ingredientMaster?->name,
            'original_ingredient_master_id' => $row->original_ingredient_master_id,
            'original_ingredient_name' => $row->originalIngredientMaster?->name,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'formula_detail_id' => $row->formula_detail_id,
            'percentage' => $row->percentage,
            'qty_kebutuhan' => $row->qty_kebutuhan,
            'status_ketersediaan' => $row->status_ketersediaan,
            'selisih_kekurangan' => $row->selisih_kekurangan,
            'stock_reserve_id' => $row->stock_reserve_id,
            'reserve_status' => $row->stockReserve?->status,
            'pr_item_id' => $row->pr_item_id,
            'pr_item_name' => $row->prItem?->item_name,
            'rnd_approval_status' => $row->rnd_approval_status,
            'rnd_approval_note' => $row->rnd_approval_note,
            'rnd_approved_by' => $row->rnd_approved_by,
            'rnd_approved_by_name' => $row->rndApprovedBy?->name,
            'rnd_approved_at' => $row->rnd_approved_at?->toIso8601String(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status_ketersediaan' => ['column' => 'status_ketersediaan'],
            'rnd_approval_status' => ['column' => 'rnd_approval_status'],
            'supplier' => ['column' => 'supplier_id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'check_id' => $schema->integer()
                ->description('Filter by PPIC material check ID (from list_ppic_material_checks).'),
            'ingredient_master_id' => $schema->integer()
                ->description('Filter by ingredient master ID (from list_ingredient_masters).'),
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (from list_suppliers).'),
            'status_ketersediaan' => $schema->string()
                ->description('Filter by exact availability status.'),
            'rnd_approval_status' => $schema->string()
                ->description('Filter by exact R&D approval status.'),
        ];
    }
}
