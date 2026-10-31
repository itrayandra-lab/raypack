<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\ReturBarangItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_retur_barang_item')]
#[Description('Returns one ERP return goods item by ID (read-only). Requires the view purchase orders permission. Includes retur barang, procurement order item, stock, and resolutions info.')]
#[IsReadOnly]
class GetReturBarangItemTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'retur_barang_item';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseOrders($user);
    }

    protected function idParameter(): string
    {
        return 'retur_barang_item_id';
    }

    protected function requestQuery(): Builder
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
                'resolutions:id,retur_barang_id,retur_barang_item_id,decision,qty,notes,created_at',
            ]);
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
            'resolutions' => $row->resolutions->map(fn ($r) => [
                'id' => $r->id,
                'decision' => $r->decision,
                'qty' => $r->qty,
                'notes' => $r->notes,
                'created_at' => $r->created_at?->toIso8601String(),
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
