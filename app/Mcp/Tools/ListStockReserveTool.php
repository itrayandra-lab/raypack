<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\StockReserve;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_stock_reserves')]
#[Description('Lists ERP stock reserves (read-only). Requires the view stock permission. Look up by id; filter by stock, requester, status, PPIC checks.')]
#[IsReadOnly]
class ListStockReserveTool extends MasterDataListTool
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
        return StockReserve::query()
            ->select([
                'id',
                'stock_id',
                'qty_number',
                'original_uom_id',
                'converted_uom_id',
                'original_qty',
                'converted_qty',
                'requester_id',
                'status',
                'reference_no',
                'keterangan',
                'referensi_product',
                'product_id',
                'ppic_material_check_id',
                'ppic_packaging_check_id',
                'created_at',
                'updated_at',
            ])
            ->with([
                'stock:id,batch_number,item_type',
                'requester:id,name',
                'originalUom:id,name,symbol',
                'convertedUom:id,name,symbol',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'reference_no';
    }

    protected function codeColumn(): ?string
    {
        return 'reference_no';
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
        $this->lookup->equal($query, $request, 'stock_id', 'stock_id');
        $this->lookup->equal($query, $request, 'requester_id', 'requester_id');
        $this->lookup->equal($query, $request, 'status', 'status');
        $this->lookup->equal($query, $request, 'ppic_material_check_id', 'ppic_material_check_id');
        $this->lookup->equal($query, $request, 'ppic_packaging_check_id', 'ppic_packaging_check_id');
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
            'qty_number' => $row->qty_number,
            'original_uom_id' => $row->original_uom_id,
            'original_uom_name' => $row->originalUom?->name,
            'converted_uom_id' => $row->converted_uom_id,
            'converted_uom_name' => $row->convertedUom?->name,
            'original_qty' => $row->original_qty,
            'converted_qty' => $row->converted_qty,
            'requester_id' => $row->requester_id,
            'requester_name' => $row->requester?->name,
            'status' => $row->status,
            'reference_no' => $row->reference_no,
            'keterangan' => $row->keterangan,
            'referensi_product' => $row->referensi_product,
            'product_id' => $row->product_id,
            'ppic_material_check_id' => $row->ppic_material_check_id,
            'ppic_packaging_check_id' => $row->ppic_packaging_check_id,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
            'requester' => ['column' => 'requester_id', 'label_table' => 'users', 'label_column' => 'name'],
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
            'requester_id' => $schema->integer()
                ->description('Filter by requester user ID (from list_users).'),
            'status' => $schema->string()
                ->description('Filter by exact reserve status.'),
            'ppic_material_check_id' => $schema->integer()
                ->description('Filter by PPIC material check ID.'),
            'ppic_packaging_check_id' => $schema->integer()
                ->description('Filter by PPIC packaging check ID.'),
        ];
    }
}
