<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_stocks')]
#[Description('Lists ERP stocks (read-only). Requires the view stock permission. Look up by id, exact batch_number, or q prefix; filter by warehouse, item type, item category, QC status, and soft-delete state.')]
#[IsReadOnly]
class ListStockTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'stocks';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stocks($user);
    }

    protected function baseQuery(): Builder
    {
        return Stock::query()
            ->select([
                'id',
                'batch_number',
                'item_type',
                'item_id',
                'supplier_id',
                'warehouse_id',
                'warehouses_category',
                'item_category',
                'uom_id',
                'original_uom_id',
                'converted_uom_id',
                'original_qty',
                'converted_qty',
                'date_in',
                'expiry_date',
                'qty_total',
                'qty_available',
                'qty_reserved',
                'status_qc',
                'coa_id',
                'po_reference',
                'note',
                'last_updated',
                'created_by',
                'deleted_at',
                'created_at',
                'updated_at',
            ])
            ->with([
                'supplier:id,supplier_name',
                'warehouse:id,wh_name',
                'uom:id,name,symbol',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'batch_number';
    }

    protected function codeColumn(): ?string
    {
        return 'batch_number';
    }

    protected function orderByColumn(): string
    {
        return 'batch_number';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'warehouse_id', 'warehouse_id');
        $this->lookup->equal($query, $request, 'item_type', 'item_type');
        $this->lookup->equal($query, $request, 'item_category', 'item_category');
        $this->lookup->equal($query, $request, 'status_qc', 'status_qc');
        $this->lookup->equal($query, $request, 'supplier_id', 'supplier_id');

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
            'batch_number' => $row->batch_number,
            'item_type' => $row->item_type,
            'item_id' => $row->item_id,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'warehouse_id' => $row->warehouse_id,
            'warehouse_name' => $row->warehouse?->wh_name,
            'warehouses_category' => $row->warehouses_category,
            'item_category' => $row->item_category,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'original_uom_id' => $row->original_uom_id,
            'converted_uom_id' => $row->converted_uom_id,
            'original_qty' => $row->original_qty,
            'converted_qty' => $row->converted_qty,
            'date_in' => $row->date_in?->format('Y-m-d'),
            'expiry_date' => $row->expiry_date?->format('Y-m-d'),
            'qty_total' => $row->qty_total,
            'qty_available' => $row->qty_available,
            'qty_reserved' => $row->qty_reserved,
            'status_qc' => $row->status_qc,
            'coa_id' => $row->coa_id,
            'po_reference' => $row->po_reference,
            'note' => $row->note,
            'last_updated' => $row->last_updated?->toIso8601String(),
            'created_by' => $row->created_by,
            'is_trashed' => $row->deleted_at !== null,
            'qc_status_display' => $row->getQcStatusDisplayAttribute(),
            'produk_label' => $row->getProdukLabelAttribute(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'item_type' => ['column' => 'item_type'],
            'item_category' => ['column' => 'item_category'],
            'status_qc' => ['column' => 'status_qc'],
            'warehouse' => ['column' => 'warehouse_id', 'label_table' => 'm_warehouse', 'label_column' => 'wh_name'],
            'supplier' => ['column' => 'supplier_id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name'],
            'warehouses_category' => ['column' => 'warehouses_category'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'warehouse_id' => $schema->integer()
                ->description('Filter by warehouse ID (from list_warehouses).'),
            'item_type' => $schema->string()
                ->description('Filter by exact item type.'),
            'item_category' => $schema->string()
                ->description('Filter by exact item category.'),
            'status_qc' => $schema->string()
                ->description('Filter by exact QC status.'),
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (from list_suppliers).'),
            'state' => $schema->string()
                ->enum(['active', 'trashed', 'all'])
                ->default('active')
                ->description('Deletion state: active (default), trashed, or all.'),
        ];
    }
}
