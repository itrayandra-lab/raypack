<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\PurchaseRequestItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_purchase_request_item')]
#[Description('Returns one ERP purchase request item by ID (read-only). Requires the view purchase requests permission. Includes linked item, uom, supplier, and checker info.')]
#[IsReadOnly]
class GetPurchaseRequestItemTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'purchase_request_item';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseRequests($user);
    }

    protected function idParameter(): string
    {
        return 'purchase_request_item_id';
    }

    protected function requestQuery(): Builder
    {
        return PurchaseRequestItem::query()
            ->select([
                'id',
                'purchase_request_id',
                'item_type',
                'item_model',
                'item_status',
                'warehouse_status',
                'warehouse_note',
                'warehouse_checked_by',
                'warehouse_checked_at',
                'item_id',
                'item_name',
                'supplier_id',
                'quantity',
                'qty_approved',
                'approval_note',
                'approved_by',
                'approved_at',
                'uom_id',
                'required_date',
                'note',
                'created_at',
                'updated_at',
            ])
            ->with([
                'purchaseRequest:id,request_number',
                'uom:id,name,symbol',
                'supplier:id,supplier_name',
                'ingredientTechnical:id,ingredient_name',
                'packagingType:id,package_name',
                'approvedBy:id,name',
                'warehouseChecker:id,name',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'purchase_request_id' => $row->purchase_request_id,
            'request_number' => $row->purchaseRequest?->request_number,
            'item_type' => $row->item_type,
            'item_model' => $row->item_model,
            'item_status' => $row->item_status,
            'warehouse_status' => $row->warehouse_status,
            'warehouse_note' => $row->warehouse_note,
            'item_id' => $row->item_id,
            'item_name' => $row->item_name,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'quantity' => $row->quantity,
            'qty_approved' => $row->qty_approved,
            'approval_note' => $row->approval_note,
            'approved_by' => $row->approved_by,
            'approved_by_name' => $row->approvedBy?->name,
            'approved_at' => $row->approved_at?->toIso8601String(),
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'required_date' => $row->required_date?->format('Y-m-d'),
            'note' => $row->note,
            'warehouse_checked_by' => $row->warehouse_checked_by,
            'warehouse_checker_name' => $row->warehouseChecker?->name,
            'warehouse_checked_at' => $row->warehouse_checked_at?->toIso8601String(),
            'linked_item' => $row->getLinkedItemAttribute() ? [
                'id' => $row->getLinkedItemAttribute()->id,
                'name' => $row->getLinkedItemAttribute()->name ?? $row->getLinkedItemAttribute()->ingredient_name ?? $row->getLinkedItemAttribute()->package_name,
            ] : null,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
