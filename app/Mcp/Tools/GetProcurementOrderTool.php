<?php

namespace App\Mcp\Tools;

use Carbon\Carbon;
use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\ProcurementOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_procurement_order')]
#[Description('Returns one ERP procurement order by ID (read-only). Requires the view procurement orders permission. Includes supplier, items, and additional costs info.')]
#[IsReadOnly]
class GetProcurementOrderTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'procurement_order';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->procurementOrders($user);
    }

    protected function idParameter(): string
    {
        return 'procurement_order_id';
    }

    protected function requestQuery(): Builder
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
            ->with([
                'supplier:id,supplier_name',
                'createdBy:id,name',
                'items',
                'additionalCosts',
            ]);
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
            'items' => $row->items->map(fn ($item) => [
                'id' => $item->id,
                'item_name' => $item->item_name,
                'quantity' => $item->quantity,
                'qty_received' => $item->qty_received,
                'price_idr' => $item->price_idr,
                'total_price' => $item->total_price,
            ])->values()->all(),
            'additional_costs' => $row->additionalCosts->map(fn ($cost) => [
                'id' => $cost->id,
                'description' => $cost->description,
                'type' => $cost->type,
                'amount' => $cost->amount,
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
