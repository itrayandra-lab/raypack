<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\ReturBarang;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_retur_barang')]
#[Description('Returns one ERP return goods (retur barang) by ID (read-only). Requires the view purchase orders permission. Includes PO, supplier, creator, items, resolutions, and replacement POs info.')]
#[IsReadOnly]
class GetReturBarangTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'retur_barang';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseOrders($user);
    }

    protected function idParameter(): string
    {
        return 'retur_barang_id';
    }

    protected function requestQuery(): Builder
    {
        return ReturBarang::query()
            ->select([
                'id',
                'nomor_retur',
                'procurement_order_id',
                'supplier_id',
                'tanggal_retur',
                'no_invoice_retur',
                'alasan',
                'catatan',
                'dibuat_oleh',
                'created_at',
                'updated_at',
            ])
            ->with([
                'procurementOrder:id,po_number',
                'supplier:id,supplier_name',
                'dibuatOleh:id,name',
                'items',
                'resolutions:id,retur_barang_id,retur_barang_item_id,decision,qty,notes,created_at',
                'replacementPos',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'nomor_retur' => $row->nomor_retur,
            'procurement_order_id' => $row->procurement_order_id,
            'po_number' => $row->procurementOrder?->po_number,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'tanggal_retur' => $row->tanggal_retur?->format('Y-m-d'),
            'no_invoice_retur' => $row->no_invoice_retur,
            'alasan' => $row->alasan,
            'catatan' => $row->catatan,
            'dibuat_oleh' => $row->dibuat_oleh,
            'dibuat_oleh_name' => $row->dibuatOleh?->name,
            'items' => $row->items->map(fn ($item) => [
                'id' => $item->id,
                'procurement_order_item_id' => $item->procurement_order_item_id,
                'stock_id' => $item->stock_id,
                'qty_retur' => $item->qty_retur,
                'alasan_item' => $item->alasan_item,
                'sisa_belum_selesai' => $item->sisaBelumSelesai(),
            ])->values()->all(),
            'resolutions' => $row->resolutions->map(fn ($r) => [
                'id' => $r->id,
                'decision' => $r->decision,
                'qty' => $r->qty,
                'notes' => $r->notes,
                'created_at' => $r->created_at?->toIso8601String(),
            ])->values()->all(),
            'replacement_po_count' => $row->replacementPos->count(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
