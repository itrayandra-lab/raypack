<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\PpicMaterialCheck;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_ppic_material_checks')]
#[Description('Lists ERP PPIC material checks (read-only). Requires the view ppic material check permission. Look up by id; filter by PO, PO item, formula, and uom. Includes booking status.')]
#[IsReadOnly]
class ListPpicMaterialCheckTool extends MasterDataListTool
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
        return PpicMaterialCheck::query()
            ->select([
                'id',
                'po_id',
                'po_item_id',
                'formula_id',
                'qty_produksi',
                'netto_produk',
                'overhead_type',
                'overhead_value',
                'total_produksi',
                'uom_id',
                'notes',
                'created_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'purchaseOrder:id,po_number',
                'poItem:id,item_name',
                'formula:id,formula_no',
                'uom:id,name,symbol',
                'creator:id,name',
            ])
            ->withCount(['details', 'reserves', 'productions', 'formulaRevisions']);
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
        $this->lookup->equal($query, $request, 'po_id', 'po_id');
        $this->lookup->equal($query, $request, 'po_item_id', 'po_item_id');
        $this->lookup->equal($query, $request, 'formula_id', 'formula_id');
        $this->lookup->equal($query, $request, 'uom_id', 'uom_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'po_id' => $row->po_id,
            'po_number' => $row->purchaseOrder?->po_number,
            'po_item_id' => $row->po_item_id,
            'po_item_name' => $row->poItem?->item_name,
            'formula_id' => $row->formula_id,
            'formula_no' => $row->formula?->formula_no,
            'qty_produksi' => $row->qty_produksi,
            'netto_produk' => $row->netto_produk,
            'overhead_type' => $row->overhead_type,
            'overhead_value' => $row->overhead_value,
            'total_produksi' => $row->total_produksi,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'notes' => $row->notes,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'booking_status' => $row->getBookingStatusAttribute(),
            'details_count' => (int) ($row->details_count ?? 0),
            'reserves_count' => (int) ($row->reserves_count ?? 0),
            'productions_count' => (int) ($row->productions_count ?? 0),
            'formula_revisions_count' => (int) ($row->formula_revisions_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'overhead_type' => ['column' => 'overhead_type'],
            'formula' => ['column' => 'formula_id', 'label_table' => 't_formula', 'label_column' => 'formula_no'],
            'supplier' => ['column' => 'po_item_id', 'label_table' => 't_purchase_orders_items', 'label_column' => 'item_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'po_id' => $schema->integer()
                ->description('Filter by purchase order ID (from list_purchase_orders).'),
            'po_item_id' => $schema->integer()
                ->description('Filter by purchase order item ID (from list_purchase_order_items).'),
            'formula_id' => $schema->integer()
                ->description('Filter by formula ID (from list_formulas).'),
            'uom_id' => $schema->integer()
                ->description('Filter by uom ID (from list_uoms).'),
        ];
    }
}
