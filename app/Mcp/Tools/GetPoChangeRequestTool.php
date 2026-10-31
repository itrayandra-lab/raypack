<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\PoChangeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_po_change_request')]
#[Description('Returns one ERP PO change request by ID (read-only). Requires the view purchase orders permission. Includes PO, requester, reviewer, and details info.')]
#[IsReadOnly]
class GetPoChangeRequestTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'po_change_request';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseOrders($user);
    }

    protected function idParameter(): string
    {
        return 'po_change_request_id';
    }

    protected function requestQuery(): Builder
    {
        return PoChangeRequest::query()
            ->select([
                'id',
                'purchase_order_id',
                'scope',
                'status',
                'status_before_lock',
                'requested_by',
                'reviewed_by',
                'reviewed_at',
                'reviewer_notes',
                'created_at',
                'updated_at',
            ])
            ->with([
                'purchaseOrder:id,po_number',
                'requester:id,name',
                'reviewer:id,name',
                'details:id,change_request_id,scope,item_id,field_name,model_class,old_value,new_value',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'purchase_order_id' => $row->purchase_order_id,
            'po_number' => $row->purchaseOrder?->po_number,
            'scope' => $row->scope,
            'status' => $row->status,
            'status_before_lock' => $row->status_before_lock,
            'requested_by' => $row->requested_by,
            'requester_name' => $row->requester?->name,
            'reviewed_by' => $row->reviewed_by,
            'reviewer_name' => $row->reviewer?->name,
            'reviewed_at' => $row->reviewed_at?->toIso8601String(),
            'reviewer_notes' => $row->reviewer_notes,
            'is_pending' => $row->isPending(),
            'details' => $row->details->map(fn ($detail) => [
                'id' => $detail->id,
                'scope' => $detail->scope,
                'item_id' => $detail->item_id,
                'field_name' => $detail->field_name,
                'model_class' => $detail->model_class,
                'old_value' => $detail->old_value,
                'new_value' => $detail->new_value,
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
