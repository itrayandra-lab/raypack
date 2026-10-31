<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_purchase_orders')]
#[Description('Lists ERP purchase orders (read-only). Requires the view purchase orders permission. Look up by id, exact po_number/order_number, or q prefix; filter by customer, supplier, brand, type, and status.')]
#[IsReadOnly]
class ListPurchaseOrderTool extends MasterDataListTool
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
        return PurchaseOrder::query()
            ->select([
                'id',
                'po_number',
                'order_number',
                'po_type_id',
                'type',
                'po_date',
                'customer_id',
                'po_source',
                'brand_id',
                'supplier_id',
                'po_category',
                'status_order_id',
                'is_locked',
                'active_request_id',
                'subtotal',
                'tax_status',
                'tax',
                'grand_total',
                'currency_id',
                'created_by',
                'note',
                'is_import',
                'created_at',
                'updated_at',
            ])
            ->with([
                'customer:id,nama_customer,greeting',
                'supplier:id,supplier_name',
                'brand:id,brand_name,brand_code',
                'creator:id,name',
            ])
            ->withCount('items');
    }

    protected function nameColumn(): string
    {
        return 'po_number';
    }

    protected function codeColumn(): ?string
    {
        return 'order_number';
    }

    protected function orderByColumn(): string
    {
        return 'po_number';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'customer_id', 'customer_id');
        $this->lookup->equal($query, $request, 'supplier_id', 'supplier_id');
        $this->lookup->equal($query, $request, 'brand_id', 'brand_id');
        $this->lookup->equal($query, $request, 'type', 'type');
        $this->lookup->boolean($query, $request, 'is_locked', 'is_locked');
        $this->lookup->boolean($query, $request, 'is_import', 'is_import');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'po_number' => $row->po_number,
            'order_number' => $row->order_number,
            'po_type_id' => $row->po_type_id,
            'type' => $row->type,
            'po_date' => $row->po_date?->format('Y-m-d'),
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->nama_customer,
            'po_source' => $row->po_source,
            'brand_id' => $row->brand_id,
            'brand_name' => $row->brand?->brand_name,
            'brand_code' => $row->brand?->brand_code,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'po_category' => $row->po_category,
            'status_order_id' => $row->status_order_id,
            'is_locked' => (bool) $row->is_locked,
            'active_request_id' => $row->active_request_id,
            'subtotal' => $row->subtotal,
            'tax_status' => $row->tax_status,
            'tax' => $row->tax,
            'grand_total' => $row->grand_total,
            'currency_id' => $row->currency_id,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'note' => $row->note,
            'is_import' => (bool) $row->is_import,
            'items_count' => (int) ($row->items_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'type' => ['column' => 'type'],
            'status_order' => ['column' => 'status_order_id', 'label_table' => 'm_attribute', 'label_column' => 'name'],
            'supplier' => ['column' => 'supplier_id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name'],
            'is_import' => ['column' => 'is_import'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'customer_id' => $schema->integer()
                ->description('Filter by customer ID (from list_customers).'),
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (from list_suppliers).'),
            'brand_id' => $schema->integer()
                ->description('Filter by brand ID (from list_brands).'),
            'type' => $schema->string()
                ->description('Filter by exact PO type, for example in or out.'),
            'is_locked' => $schema->boolean()
                ->description('Filter by locked flag.'),
            'is_import' => $schema->boolean()
                ->description('Filter by import flag.'),
        ];
    }
}
