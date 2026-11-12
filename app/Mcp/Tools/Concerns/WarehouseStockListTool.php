<?php

namespace App\Mcp\Tools\Concerns;

use App\Models\Stock;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;

/**
 * Base class for the warehouse stock pages (Gudang Bahan Baku / Bahan Pengemas).
 *
 * The pages show one row per stock batch and share the same filters: supplier,
 * QC status, date-in range, PO/manual source, and stock condition. Subclasses
 * only provide the warehouse category, the item relation/name, and the item
 * search columns.
 */
abstract class WarehouseStockListTool extends MasterDataListTool
{
    abstract protected function warehouseCategory(): string;

    /**
     * Item-specific eager loads (for example `item` or `packagingType.product.brand`).
     *
     * @return array<int|string, mixed>
     */
    abstract protected function itemRelations(): array;

    abstract protected function itemName(Model $row): ?string;

    abstract protected function applyItemNameFilter(Builder $query, string $prefix): void;

    protected function defaultVisibilityColumn(): string
    {
        return 'qty_available';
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
                'created_at',
                'updated_at',
            ])
            ->byWarehouseCategory($this->warehouseCategory())
            ->with([
                'supplier:id,supplier_name,prefix',
                'warehouse:id,wh_name',
                'uom:id,name,symbol',
                ...$this->itemRelations(),
            ]);
    }

    protected function nameColumn(): string
    {
        return 'batch_number';
    }

    protected function orderByColumn(): string
    {
        return 'date_in';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'item_id', 'item_id');
        $this->lookup->equal($query, $request, 'supplier_id', 'supplier_id');
        $this->lookup->equal($query, $request, 'status_qc', 'status_qc');
        $this->lookup->equal($query, $request, 'item_category', 'item_category');

        $itemName = $this->lookup->prefix($request->get('item_name'));

        if ($itemName !== null) {
            $this->applyItemNameFilter($query, $itemName);
        }

        $source = $this->lookup->text($request->get('source'));

        if ($source === 'po') {
            $query->whereNotNull('po_reference');
        } elseif ($source === 'manual') {
            $query->whereNull('po_reference');
        }

        $dateFrom = $this->lookup->text($request->get('date_from'));
        $dateTo = $this->lookup->text($request->get('date_to'));

        if ($dateFrom !== null) {
            $query->whereDate('date_in', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->whereDate('date_in', '<=', $dateTo);
        }

        $condition = $this->lookup->text($request->get('stock_condition'));
        $includeExhausted = filter_var($request->get('include_exhausted'), FILTER_VALIDATE_BOOLEAN);

        if ($condition === null && ! $includeExhausted) {
            $query->where(function (Builder $query): void {
                $query->where($this->defaultVisibilityColumn(), '>', 0)
                    ->orWhere('qty_reserved', '>', 0);
            });
        }

        $threshold = is_numeric($request->get('stock_threshold'))
            ? (float) $request->get('stock_threshold')
            : 10.0;

        match ($condition) {
            'habis' => $query->where('qty_available', '<=', 0)->where('qty_reserved', '<=', 0),
            'ready' => $query->where('qty_available', '>', 0),
            'reserved' => $query->where('qty_reserved', '>', 0),
            'menipis' => $query->where('qty_available', '>', 0)->where('qty_available', '<', $threshold),
            'expired' => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '<', now()->toDateString()),
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        $daysToExpiry = $row->expiry_date !== null
            ? (int) now()->startOfDay()->diffInDays($row->expiry_date, false)
            : null;

        return [
            'id' => $row->id,
            'batch_number' => $row->batch_number,
            'item_type' => $row->item_type,
            'item_id' => $row->item_id,
            'item_name' => $this->itemName($row),
            'item_category' => $row->item_category,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'warehouse_id' => $row->warehouse_id,
            'warehouse_name' => $row->warehouse?->wh_name,
            'warehouses_category' => $row->warehouses_category,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'original_uom_id' => $row->original_uom_id,
            'converted_uom_id' => $row->converted_uom_id,
            'original_qty' => $row->original_qty,
            'converted_qty' => $row->converted_qty,
            'date_in' => $row->date_in?->format('Y-m-d'),
            'expiry_date' => $row->expiry_date?->format('Y-m-d'),
            'days_to_expiry' => $daysToExpiry,
            'is_expired' => $daysToExpiry !== null && $daysToExpiry < 0,
            'qty_total' => $row->qty_total,
            'qty_available' => $row->qty_available,
            'qty_reserved' => $row->qty_reserved,
            'stock_status' => $this->stockStatus($row),
            'status_qc' => $row->status_qc,
            'qc_status_display' => $row->getQcStatusDisplayAttribute(),
            'coa_id' => $row->coa_id,
            'po_reference' => $row->po_reference,
            'source' => $row->po_reference ? 'PO' : 'Manual',
            'note' => $row->note,
            'last_updated' => $row->last_updated?->toIso8601String(),
            'created_by' => $row->created_by,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function stockStatus(Model $row): string
    {
        $available = (float) $row->qty_available;
        $reserved = (float) $row->qty_reserved;

        if ($available <= 0 && $reserved <= 0) {
            return 'Habis';
        }

        if ($available > 0 && $reserved > 0) {
            return 'Ada Booking';
        }

        if ($available > 0) {
            return 'Ready';
        }

        return '-';
    }

    protected function aggregateGroups(): array
    {
        return [
            'item_category' => ['column' => 'item_category'],
            'status_qc' => ['column' => 'status_qc'],
            'warehouses_category' => ['column' => 'warehouses_category'],
            'supplier' => ['column' => 'supplier_id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name'],
            'stock_status' => [
                'expression' => "CASE
                    WHEN qty_available <= 0 AND qty_reserved <= 0 THEN 'Habis'
                    WHEN qty_available > 0 AND qty_reserved > 0 THEN 'Ada Booking'
                    WHEN qty_available > 0 THEN 'Ready'
                    ELSE '-'
                END",
            ],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'item_id' => $schema->integer()
                ->description('Filter by item ID (ingredient technical ID or packaging type ID).'),
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (from list_suppliers).'),
            'status_qc' => $schema->string()
                ->description('Filter by exact QC status, for example Release, Check QC, Karantina, or Tolak.'),
            'item_category' => $schema->string()
                ->description('Filter by exact item category.'),
            'item_name' => $schema->string()
                ->description('Prefix search on the item name (ingredient name or packaging display name).'),
            'source' => $schema->string()
                ->enum(['po', 'manual'])
                ->description('Filter by stock source: po (has po_reference) or manual (no po_reference).'),
            'stock_condition' => $schema->string()
                ->enum(['habis', 'ready', 'reserved', 'menipis', 'expired'])
                ->description('Stock condition per batch: habis, ready, reserved (has qty_reserved), menipis (0 < qty_available < stock_threshold), or expired.'),
            'stock_threshold' => $schema->number()
                ->default(10)
                ->description('Upper bound for stock_condition=menipis (default 10).'),
            'date_from' => $schema->string()
                ->description('Minimum date_in (YYYY-MM-DD).'),
            'date_to' => $schema->string()
                ->description('Maximum date_in (YYYY-MM-DD).'),
            'include_exhausted' => $schema->boolean()
                ->default(false)
                ->description('Include exhausted batches by default. When false, rows with no available and no reserved quantity are hidden unless stock_condition is set.'),
        ];
    }
}
