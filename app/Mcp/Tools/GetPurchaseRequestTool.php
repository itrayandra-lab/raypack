<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_purchase_request')]
#[Description('Returns one ERP purchase request by ID (read-only). Requires the view purchase requests permission. Includes requester and items info.')]
#[IsReadOnly]
class GetPurchaseRequestTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'purchase_request';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseRequests($user);
    }

    protected function idParameter(): string
    {
        return 'purchase_request_id';
    }

    protected function requestQuery(): Builder
    {
        return PurchaseRequest::query()
            ->select([
                'id',
                'request_number',
                'request_date',
                'requester_id',
                'note',
                'stage',
                'created_at',
                'updated_at',
            ])
            ->with(['requester:id,name', 'items']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'request_number' => $row->request_number,
            'request_date' => $row->request_date?->format('Y-m-d'),
            'requester_id' => $row->requester_id,
            'requester_name' => $row->requester?->name,
            'note' => $row->note,
            'stage' => $row->stage,
            'items' => $row->items->map(fn ($item) => [
                'id' => $item->id,
                'item_name' => $item->item_name,
                'item_type' => $item->item_type,
                'item_status' => $item->item_status,
                'quantity' => $item->quantity,
                'qty_approved' => $item->qty_approved,
                'uom_name' => $item->uom?->name,
                'supplier_name' => $item->supplier?->supplier_name,
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
