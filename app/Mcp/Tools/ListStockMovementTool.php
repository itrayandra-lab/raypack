<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_stock_movements')]
#[Description('Lists ERP stock movements (read-only). Requires the view stock permission. Look up by id; filter by stock, movement type, product, delivery note, and reserve.')]
#[IsReadOnly]
class ListStockMovementTool extends MasterDataListTool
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
        return StockMovement::query()
            ->select([
                'id',
                'stock_id',
                'transaction_date',
                'batch_number',
                'movement_type',
                'qty_change',
                'original_uom_id',
                'converted_uom_id',
                'original_qty',
                'converted_qty',
                'reference_no',
                'referensi_product',
                'product_id',
                'notes',
                'created_by',
                'stock_reserve_id',
                'surat_jalan_id',
                'created_at',
                'updated_at',
            ])
            ->with([
                'stock:id,batch_number,item_type,item_id',
                'originalUom:id,name,symbol',
                'convertedUom:id,name,symbol',
                'creator:id,name',
                'reserve:id,stock_id,status,reference_no',
                'deliveryNote:id,sj_no,status',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'id';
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
        $this->lookup->equal($query, $request, 'movement_type', 'movement_type');
        $this->lookup->equal($query, $request, 'product_id', 'product_id');
        $this->lookup->equal($query, $request, 'surat_jalan_id', 'surat_jalan_id');
        $this->lookup->equal($query, $request, 'stock_reserve_id', 'stock_reserve_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'stock_id' => $row->stock_id,
            'stock_batch_number' => $row->stock?->batch_number,
            'transaction_date' => $row->transaction_date?->format('Y-m-d'),
            'batch_number' => $row->batch_number,
            'movement_type' => $row->movement_type,
            'qty_change' => $row->qty_change,
            'original_uom_id' => $row->original_uom_id,
            'original_uom_name' => $row->originalUom?->name,
            'converted_uom_id' => $row->converted_uom_id,
            'converted_uom_name' => $row->convertedUom?->name,
            'original_qty' => $row->original_qty,
            'converted_qty' => $row->converted_qty,
            'reference_no' => $row->reference_no,
            'referensi_product' => $row->referensi_product,
            'product_id' => $row->product_id,
            'notes' => $row->notes,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'stock_reserve_id' => $row->stock_reserve_id,
            'reserve_status' => $row->reserve?->status,
            'surat_jalan_id' => $row->surat_jalan_id,
            'delivery_note_no' => $row->deliveryNote?->sj_no,
            'delivery_note_status' => $row->deliveryNote?->status,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'movement_type' => ['column' => 'movement_type'],
            'stock' => ['column' => 'stock_id', 'label_table' => 't_stock', 'label_column' => 'batch_number'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'stock_id' => $schema->integer()
                ->description('Filter by stock ID (from list_stocks).'),
            'movement_type' => $schema->string()
                ->description('Filter by exact movement type.'),
            'product_id' => $schema->integer()
                ->description('Filter by product ID (from list_products).'),
            'surat_jalan_id' => $schema->integer()
                ->description('Filter by delivery note ID (from list_delivery_notes).'),
            'stock_reserve_id' => $schema->integer()
                ->description('Filter by stock reserve ID (from list_stock_reserves).'),
        ];
    }
}
