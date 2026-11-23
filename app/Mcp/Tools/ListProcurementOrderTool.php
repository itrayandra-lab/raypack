<?php

namespace App\Mcp\Tools;

use Carbon\Carbon;
use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ProcurementOrder;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_procurement_orders')]
#[Description('Lists ERP procurement orders (read-only). Requires the view procurement orders permission. Look up by id, exact po_number, or q prefix; filter by supplier and status.')]
#[IsReadOnly]
class ListProcurementOrderTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'procurement_orders';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->procurementOrders($user);
    }

    protected function baseQuery(): Builder
    {
        return ProcurementOrder::query()
            ->select([
                'id',
                'po_number',
                'po_date',
                'supplier_id',
                'subtotal',
                'discount_mode',
                'discount_percentage',
                'discount_amount',
                'tax_amount',
                'grand_total',
                'is_ppn',
                'tax_rate',
                'status',
                'payment_terms',
                'delivery_address',
                'note',
                'created_by',
                'received_date',
                'delivery_note',
                'sender_name',
                'sent_date',
                'created_at',
                'updated_at',
            ])
            ->with(['supplier:id,supplier_name', 'createdBy:id,name'])
            ->withCount(['items', 'additionalCosts']);
    }

    protected function nameColumn(): string
    {
        return 'po_number';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'po_number';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'supplier_id', 'supplier_id');
        $this->lookup->equal($query, $request, 'status', 'status');
        $this->lookup->boolean($query, $request, 'is_ppn', 'is_ppn');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'po_number' => $row->po_number,
            'po_date' => $row->po_date?->format('Y-m-d'),
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'subtotal' => $row->subtotal,
            'discount_mode' => $row->discount_mode,
            'discount_percentage' => $row->discount_percentage,
            'discount_amount' => $row->discount_amount,
            'tax_amount' => $row->tax_amount,
            'grand_total' => $row->grand_total,
            'is_ppn' => (bool) $row->is_ppn,
            'tax_rate' => $row->tax_rate,
            'status' => $row->status,
            'payment_terms' => $row->payment_terms,
            'delivery_address' => $row->delivery_address,
            'note' => $row->note,
            'created_by' => $row->created_by,
            'created_by_name' => $row->createdBy?->name,
            // ProcurementOrder does not cast received_date, so DB returns a plain string.
            'received_date' => $row->received_date ? Carbon::parse($row->received_date)->toDateString() : null,
            'delivery_note' => $row->delivery_note,
            'sender_name' => $row->sender_name,
            'sent_date' => $row->sent_date?->format('Y-m-d'),
            'items_count' => (int) ($row->items_count ?? 0),
            'additional_costs_count' => (int) ($row->additional_costs_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
            'supplier' => ['column' => 'supplier_id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name'],
            'is_ppn' => ['column' => 'is_ppn'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (from list_suppliers).'),
            'status' => $schema->string()
                ->description('Filter by exact procurement order status.'),
            'is_ppn' => $schema->boolean()
                ->description('Filter by PPN flag.'),
        ];
    }
}
