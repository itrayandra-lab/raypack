<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ReturBarang;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_retur_barangs')]
#[Description('Lists ERP return goods (retur barang) (read-only). Requires the view purchase orders permission. Look up by id, exact nomor_retur, or q prefix; filter by procurement order, supplier, and status.')]
#[IsReadOnly]
class ListReturBarangTool extends MasterDataListTool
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
            ])
            ->withCount('items');
    }

    protected function nameColumn(): string
    {
        return 'nomor_retur';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'nomor_retur';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'procurement_order_id', 'procurement_order_id');
        $this->lookup->equal($query, $request, 'supplier_id', 'supplier_id');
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
            'items_count' => (int) ($row->items_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'supplier' => ['column' => 'supplier_id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'procurement_order_id' => $schema->integer()
                ->description('Filter by procurement order ID (from list_procurement_orders).'),
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (from list_suppliers).'),
        ];
    }
}
