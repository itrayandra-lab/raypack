<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\GoodsReceipt;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_goods_receipts')]
#[Description('Lists ERP goods receipts (read-only). Requires the view penerimaan barang permission. Look up by id, exact receipt_number, or q prefix; filter by destination, warehouse, supplier, and status. Attachment path is replaced with has_attachment flag.')]
#[IsReadOnly]
class ListGoodsReceiptTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'penerimaan_barang';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->goodsReceipts($user);
    }

    protected function baseQuery(): Builder
    {
        return GoodsReceipt::query()
            ->select([
                'id',
                'procurement_order_id',
                'receipt_number',
                'destination',
                'received_date',
                'delivery_note',
                'supplier_id',
                'warehouse_id',
                'customer_id',
                'attachment_file',
                'sender_name',
                'notes',
                'status',
                'created_by_id',
                'updated_by_id',
                'created_at',
                'updated_at',
            ])
            ->with([
                'supplier:id,supplier_name',
                'customer:id,nama_customer',
                'procurementOrder:id,po_number',
                'warehouse:id,wh_name',
                'creator:id,name',
                'updater:id,name',
            ])
            ->withCount('items');
    }

    protected function nameColumn(): string
    {
        return 'receipt_number';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'receipt_number';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'destination', 'destination');
        $this->lookup->equal($query, $request, 'warehouse_id', 'warehouse_id');
        $this->lookup->equal($query, $request, 'supplier_id', 'supplier_id');
        $this->lookup->equal($query, $request, 'customer_id', 'customer_id');
        $this->lookup->equal($query, $request, 'status', 'status');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'procurement_order_id' => $row->procurement_order_id,
            'po_number' => $row->procurementOrder?->po_number,
            'receipt_number' => $row->receipt_number,
            'destination' => $row->destination,
            'received_date' => $row->received_date?->format('Y-m-d'),
            'delivery_note' => $row->delivery_note,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'warehouse_id' => $row->warehouse_id,
            'warehouse_name' => $row->warehouse?->wh_name,
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->nama_customer,
            'has_attachment' => $row->attachment_file !== null,
            'sender_name' => $row->sender_name,
            'notes' => $row->notes,
            'status' => $row->status,
            'created_by_id' => $row->created_by_id,
            'creator_name' => $row->creator?->name,
            'updated_by_id' => $row->updated_by_id,
            'updater_name' => $row->updater?->name,
            'items_count' => (int) ($row->items_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'destination' => ['column' => 'destination'],
            'status' => ['column' => 'status'],
            'supplier' => ['column' => 'supplier_id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name'],
            'warehouse' => ['column' => 'warehouse_id', 'label_table' => 'm_warehouse', 'label_column' => 'wh_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'destination' => $schema->string()
                ->description('Filter by exact destination.'),
            'warehouse_id' => $schema->integer()
                ->description('Filter by warehouse ID (from list_warehouses).'),
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (from list_suppliers).'),
            'customer_id' => $schema->integer()
                ->description('Filter by customer ID (from list_customers).'),
            'status' => $schema->string()
                ->description('Filter by exact goods receipt status.'),
        ];
    }
}
