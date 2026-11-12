<?php

namespace App\Mcp\Tools\Concerns;

use App\Models\StockMovement;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;

/**
 * Base class for the warehouse issue pages (pengeluaran bahan baku/pengemas).
 *
 * Only outgoing movements (`movement_type = Keluar`) of stocks in the selected
 * warehouse category are returned, mirroring the portal pages.
 */
abstract class WarehouseIssueListTool extends MasterDataListTool
{
    abstract protected function warehouseCategory(): string;

    /**
     * Item-specific eager loads on the stock relation.
     *
     * @return array<int|string, mixed>
     */
    abstract protected function itemRelations(): array;

    abstract protected function itemName(Model $row): ?string;

    abstract protected function applyItemNameFilter(Builder $query, string $prefix): void;

    protected function baseQuery(): Builder
    {
        return StockMovement::query()
            ->select([
                'id',
                'transaction_date',
                'batch_number',
                'stock_id',
                'movement_type',
                'qty_change',
                'original_uom_id',
                'converted_uom_id',
                'original_qty',
                'converted_qty',
                'reference_no',
                'referensi_product',
                'product_id',
                'stock_reserve_id',
                'surat_jalan_id',
                'notes',
                'created_by',
                'created_at',
                'updated_at',
            ])
            ->where('movement_type', 'Keluar')
            ->whereHas('stock', function (Builder $query): void {
                $query->byWarehouseCategory($this->warehouseCategory());
            })
            ->with([
                'stock:id,batch_number,item_type,item_id,supplier_id,uom_id,warehouses_category',
                'stock.supplier:id,supplier_name,prefix',
                'stock.uom:id,name,symbol',
                'convertedUom:id,name,symbol',
                'creator:id,name',
                ...$this->itemRelations(),
            ]);
    }

    protected function nameColumn(): string
    {
        return 'batch_number';
    }

    protected function codeColumn(): ?string
    {
        return 'reference_no';
    }

    protected function orderByColumn(): string
    {
        return 'transaction_date';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'stock_id', 'stock_id');
        $this->lookup->equal($query, $request, 'creator_id', 'created_by');
        $this->lookup->equal($query, $request, 'product_id', 'product_id');

        $supplierId = $request->get('supplier_id');

        if ($supplierId !== null && $supplierId !== '') {
            $query->whereHas('stock', function (Builder $query) use ($supplierId): void {
                $query->where('supplier_id', $supplierId);
            });
        }

        $dateFrom = $this->lookup->text($request->get('date_from'));
        $dateTo = $this->lookup->text($request->get('date_to'));

        if ($dateFrom !== null) {
            $query->whereDate('transaction_date', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->whereDate('transaction_date', '<=', $dateTo);
        }

        $itemName = $this->lookup->prefix($request->get('item_name'));

        if ($itemName !== null) {
            $this->applyItemNameFilter($query, $itemName);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        $qtyOut = abs((float) ($row->converted_qty ?: $row->qty_change));

        return [
            'id' => $row->id,
            'transaction_date' => $row->transaction_date?->format('Y-m-d'),
            'batch_number' => $row->batch_number,
            'stock_id' => $row->stock_id,
            'movement_type' => $row->movement_type,
            'item_name' => $this->itemName($row),
            'supplier_id' => $row->stock?->supplier_id,
            'supplier_name' => $row->stock?->supplier?->supplier_name,
            'warehouses_category' => $row->stock?->warehouses_category,
            'qty_out' => $qtyOut,
            'qty_change' => $row->qty_change,
            'original_uom_id' => $row->original_uom_id,
            'converted_uom_id' => $row->converted_uom_id,
            'original_qty' => $row->original_qty,
            'converted_qty' => $row->converted_qty,
            'converted_uom_name' => $row->convertedUom?->name,
            'converted_uom_symbol' => $row->convertedUom?->symbol,
            'stock_uom_symbol' => $row->stock?->uom?->symbol,
            'reference_no' => $row->reference_no,
            'referensi_product' => $row->referensi_product,
            'product_id' => $row->product_id,
            'stock_reserve_id' => $row->stock_reserve_id,
            'surat_jalan_id' => $row->surat_jalan_id,
            'notes' => $row->notes,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'creator' => ['column' => 'created_by', 'label_table' => 'users', 'label_column' => 'name'],
            'product' => ['column' => 'product_id', 'label_table' => 'm_products', 'label_column' => 'name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'stock_id' => $schema->integer()
                ->description('Filter by stock batch ID.'),
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (from list_suppliers).'),
            'creator_id' => $schema->integer()
                ->description('Filter by the user ID that processed the issue.'),
            'item_name' => $schema->string()
                ->description('Prefix search on the item name (ingredient name or packaging display name).'),
            'product_id' => $schema->integer()
                ->description('Filter by related product ID, when the issue references a product.'),
            'date_from' => $schema->string()
                ->description('Minimum transaction date (YYYY-MM-DD).'),
            'date_to' => $schema->string()
                ->description('Maximum transaction date (YYYY-MM-DD).'),
        ];
    }
}
