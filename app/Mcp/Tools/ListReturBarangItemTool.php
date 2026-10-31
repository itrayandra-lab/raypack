<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ReturBarangItem;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_retur_barang_items')]
#[Description('Lists ERP return goods items (read-only). Requires the view purchase orders permission. Look up by id; filter by retur barang, procurement order item, and stock.')]
#[IsReadOnly]
class ListReturBarangItemTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'purchase_orders';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseOrders($user);
    }

    protected function baseQuery(): Builder
    {
        return ReturBarangItem::query()
            ->select([
                'id',
                'retur_barang_id',
                'procurement_order_item_id',
                'stock_id',
                'qty_retur',
                'alasan_item',
                'created_at',
                'updated_at',
            ])
            ->with([
                'returBarang:id,nomor_retur',
                'procurementOrderItem:id,item_name',
                'stock:id,batch_number',
            ])
            ->withCount('resolutions');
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
        $this->lookup->equal($query, $request, 'retur_barang_id', 'retur_barang_id');
        $this->lookup->equal($query, $request, 'procurement_order_item_id', 'procurement_order_item_id');
        $this->lookup->equal($query, $request, 'stock_id', 'stock_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'retur_barang_id' => $row->retur_barang_id,
            'nomor_retur' => $row->returBarang?->nomor_retur,
            'procurement_order_item_id' => $row->procurement_order_item_id,
            'item_name' => $row->procurementOrderItem?->item_name,
            'stock_id' => $row->stock_id,
            'stock_batch_number' => $row->stock?->batch_number,
            'qty_retur' => $row->qty_retur,
            'alasan_item' => $row->alasan_item,
            'sisa_belum_selesai' => $row->sisaBelumSelesai(),
            'resolutions_count' => (int) ($row->resolutions_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'retur_barang_id' => $schema->integer()
                ->description('Filter by retur barang ID (from list_retur_barangs).'),
            'procurement_order_item_id' => $schema->integer()
                ->description('Filter by procurement order item ID (from list_procurement_order_items).'),
            'stock_id' => $schema->integer()
                ->description('Filter by stock ID (from list_stocks).'),
        ];
    }
}
