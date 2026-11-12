<?php

namespace App\Mcp\Tools\Concerns;

use App\Models\ProcurementOrderItem;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;

/**
 * Base class for the warehouse purchase pages (pembelian bahan baku/pengemas).
 *
 * Only procurement order items of one item type are returned. The warehouse
 * pages ignore draft/cancelled POs, so those statuses are excluded here too.
 */
abstract class WarehousePurchaseListTool extends MasterDataListTool
{
    abstract protected function itemType(): string;

    /**
     * Item-specific eager loads.
     *
     * @return array<int|string, mixed>
     */
    abstract protected function itemRelations(): array;

    abstract protected function itemName(Model $row): ?string;

    abstract protected function applyItemNameFilter(Builder $query, string $prefix): void;

    protected function baseQuery(): Builder
    {
        return ProcurementOrderItem::query()
            ->select([
                'id',
                'procurement_order_id',
                'purchase_request_item_id',
                'item_type',
                'item_id',
                'item_name',
                'quantity',
                'qty_received',
                'uom_id',
                'note',
            ])
            ->where('item_type', $this->itemType())
            ->whereHas('procurementOrder', function (Builder $query): void {
                $query->whereIn('status', ['Sent', 'InDelivery', 'Partial', 'Received', 'Return']);
            })
            ->with([
                'procurementOrder:id,po_number,po_date,supplier_id,status',
                'procurementOrder.supplier:id,supplier_name,prefix',
                'uom:id,name,symbol',
                ...$this->itemRelations(),
            ]);
    }

    protected function nameColumn(): string
    {
        return 'item_name';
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
        $this->lookup->equal($query, $request, 'procurement_order_id', 'procurement_order_id');

        $poNumber = $this->lookup->prefix($request->get('po_number'));

        if ($poNumber !== null) {
            $query->whereHas('procurementOrder', function (Builder $query) use ($poNumber): void {
                $query->where('po_number', 'like', $poNumber);
            });
        }

        $poStatus = $this->lookup->text($request->get('po_status'));

        if ($poStatus !== null) {
            $query->whereHas('procurementOrder', function (Builder $query) use ($poStatus): void {
                $query->where('status', $poStatus);
            });
        }

        $supplierId = $request->get('supplier_id');

        if ($supplierId !== null && $supplierId !== '') {
            $query->whereHas('procurementOrder', function (Builder $query) use ($supplierId): void {
                $query->where('supplier_id', $supplierId);
            });
        }

        $dateFrom = $this->lookup->text($request->get('date_from'));
        $dateTo = $this->lookup->text($request->get('date_to'));

        if ($dateFrom !== null || $dateTo !== null) {
            $query->whereHas('procurementOrder', function (Builder $query) use ($dateFrom, $dateTo): void {
                if ($dateFrom !== null) {
                    $query->whereDate('po_date', '>=', $dateFrom);
                }

                if ($dateTo !== null) {
                    $query->whereDate('po_date', '<=', $dateTo);
                }
            });
        }

        $itemName = $this->lookup->prefix($request->get('item_name'));

        if ($itemName !== null) {
            $this->applyItemNameFilter($query, $itemName);
        }

        $receiveStatus = $this->lookup->text($request->get('receive_status'));

        match ($receiveStatus) {
            'Received' => $query->whereColumn('qty_received', '>=', 'quantity'),
            'Partial' => $query->whereColumn('qty_received', '<', 'quantity')->where('qty_received', '>', 0),
            'Sent' => $query->where('qty_received', '<=', 0),
            'Return' => $query->whereHas('procurementOrder', fn (Builder $query) => $query->where('status', 'Return')),
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        $ordered = (float) $row->quantity;
        $received = (float) $row->qty_received;
        $remaining = max(0, $ordered - $received);
        $poStatus = $row->procurementOrder?->status;

        return [
            'id' => $row->id,
            'procurement_order_id' => $row->procurement_order_id,
            'po_number' => $row->procurementOrder?->po_number,
            'po_date' => $row->procurementOrder?->po_date?->format('Y-m-d'),
            'po_status' => $poStatus,
            'po_status_label' => $this->poStatusLabel($poStatus),
            'supplier_id' => $row->procurementOrder?->supplier_id,
            'supplier_name' => $row->procurementOrder?->supplier?->supplier_name,
            'supplier_full_name' => $row->procurementOrder?->supplier?->full_name,
            'item_type' => $row->item_type,
            'item_id' => $row->item_id,
            'item_name' => $this->itemName($row),
            'quantity' => $row->quantity,
            'qty_received' => $row->qty_received,
            'qty_remaining' => $remaining,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'receive_status' => $this->receiveStatus($row),
            'is_fully_received' => $remaining <= 0,
            'note' => $row->note,
        ];
    }

    protected function receiveStatus(Model $row): string
    {
        if ($row->procurementOrder?->status === 'Return') {
            return 'Return';
        }

        $ordered = (float) $row->quantity;
        $received = (float) $row->qty_received;

        if ($received >= $ordered) {
            return 'Received';
        }

        if ($received > 0) {
            return 'Partial';
        }

        return 'Sent';
    }

    protected function poStatusLabel(?string $status): ?string
    {
        return match ($status) {
            'Sent' => 'Dalam Pengiriman',
            'InDelivery' => 'Sedang Dikirim',
            'Partial' => 'Diterima Sebagian',
            'Received' => 'Diterima',
            'Return' => 'Retur',
            default => $status,
        };
    }

    protected function aggregateGroups(): array
    {
        return [
            'item_type' => ['column' => 'item_type'],
            'receive_status' => [
                'expression' => "CASE
                    WHEN qty_received >= quantity THEN 'Received'
                    WHEN qty_received > 0 THEN 'Partial'
                    ELSE 'Sent'
                END",
            ],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'procurement_order_id' => $schema->integer()
                ->description('Filter by procurement order ID.'),
            'po_number' => $schema->string()
                ->description('Prefix search on the PO number.'),
            'po_status' => $schema->string()
                ->enum(['Sent', 'InDelivery', 'Partial', 'Received', 'Return'])
                ->description('Filter by exact procurement order status.'),
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (from list_suppliers).'),
            'item_name' => $schema->string()
                ->description('Prefix search on the item name (ingredient name or packaging display name).'),
            'receive_status' => $schema->string()
                ->enum(['Sent', 'Partial', 'Received', 'Return'])
                ->description('Derived item receive status: Sent (nothing received), Partial, Received (fully received), or Return (PO status Return).'),
            'date_from' => $schema->string()
                ->description('Minimum PO date (YYYY-MM-DD).'),
            'date_to' => $schema->string()
                ->description('Maximum PO date (YYYY-MM-DD).'),
        ];
    }
}
