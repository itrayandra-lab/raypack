<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Production;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_productions')]
#[Description('Lists ERP productions (read-only). Requires the view production permission. Look up by id, exact production_no, or q prefix; filter by check, PO, product, formula, category, machine, and warehouse.')]
#[IsReadOnly]
class ListProductionTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'produksi';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->produksi($user);
    }

    protected function baseQuery(): Builder
    {
        return Production::query()
            ->select([
                'id',
                'production_no',
                'check_id',
                'po_id',
                'po_item_id',
                'product_id',
                'formula_id',
                'category',
                'netto',
                'uom_id',
                'qty_po',
                'qty_production',
                'total_production',
                'total_lot',
                'machine_id',
                'warehouse_id',
                'notes',
                'created_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'check:id,po_id',
                'purchaseOrder:id,po_number',
                'product:id,name,sku_code',
                'formula:id,formula_no',
                'uom:id,name,symbol',
                'machine:id,machine_name,code_mc',
                'warehouse:id,wh_name',
                'creator:id,name',
            ])
            ->withCount('items');
    }

    protected function nameColumn(): string
    {
        return 'production_no';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'production_no';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'check_id', 'check_id');
        $this->lookup->equal($query, $request, 'po_id', 'po_id');
        $this->lookup->equal($query, $request, 'product_id', 'product_id');
        $this->lookup->equal($query, $request, 'formula_id', 'formula_id');
        $this->lookup->equal($query, $request, 'machine_id', 'machine_id');
        $this->lookup->equal($query, $request, 'warehouse_id', 'warehouse_id');
        $this->lookup->equal($query, $request, 'category', 'category');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'production_no' => $row->production_no,
            'check_id' => $row->check_id,
            'po_id' => $row->po_id,
            'po_number' => $row->purchaseOrder?->po_number,
            'po_item_id' => $row->po_item_id,
            'product_id' => $row->product_id,
            'product_name' => $row->product?->name,
            'product_sku_code' => $row->product?->sku_code,
            'formula_id' => $row->formula_id,
            'formula_no' => $row->formula?->formula_no,
            'category' => $row->category,
            'netto' => $row->netto,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'qty_po' => $row->qty_po,
            'qty_production' => $row->qty_production,
            'total_production' => $row->total_production,
            'total_lot' => $row->total_lot,
            'machine_id' => $row->machine_id,
            'machine_name' => $row->machine?->machine_name,
            'warehouse_id' => $row->warehouse_id,
            'warehouse_name' => $row->warehouse?->wh_name,
            'notes' => $row->notes,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'items_count' => (int) ($row->items_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'category' => ['column' => 'category'],
            'product' => ['column' => 'product_id', 'label_table' => 'm_products', 'label_column' => 'name'],
            'machine' => ['column' => 'machine_id', 'label_table' => 'm_resource_machine', 'label_column' => 'machine_name'],
            'warehouse' => ['column' => 'warehouse_id', 'label_table' => 'm_warehouse', 'label_column' => 'wh_name'],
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
            'po_id' => $schema->integer()
                ->description('Filter by purchase order ID (from list_purchase_orders).'),
            'product_id' => $schema->integer()
                ->description('Filter by product ID (from list_products).'),
            'formula_id' => $schema->integer()
                ->description('Filter by formula ID (from list_formulas).'),
            'machine_id' => $schema->integer()
                ->description('Filter by machine ID (from list_resource_machines).'),
            'warehouse_id' => $schema->integer()
                ->description('Filter by warehouse ID (from list_warehouses).'),
            'category' => $schema->string()
                ->description('Filter by exact production category.'),
        ];
    }
}
