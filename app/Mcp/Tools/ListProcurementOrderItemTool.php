<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ProcurementOrderItem;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_procurement_order_items')]
#[Description('Lists ERP procurement order items (read-only). Requires the view procurement orders permission. Look up by id; filter by procurement order, item type, ingredient, and packaging.')]
#[IsReadOnly]
class ListProcurementOrderItemTool extends MasterDataListTool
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
                'converter_id',
                'currency_code',
                'kurs',
                'price_foreign',
                'price_idr',
                'idr_result',
                'discount_percent',
                'total_price',
                'note',
                'created_at',
                'updated_at',
            ])
            ->with([
                'procurementOrder:id,po_number',
                'purchaseRequestItem:id,item_name',
                'uom:id,name,symbol',
                'converter:id,rate',
                'ingredientTechnical:id,ingredient_name',
                'ingredientMaster:id,name',
                'packagingType:id,package_name',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'item_name';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'id';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'procurement_order_id', 'procurement_order_id');
        $this->lookup->equal($query, $request, 'item_type', 'item_type');
        $this->lookup->equal($query, $request, 'currency_code', 'currency_code');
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
            'purchase_request_item_id' => $row->purchase_request_item_id,
            'item_type' => $row->item_type,
            'item_id' => $row->item_id,
            'item_name' => $row->item_name,
            'quantity' => $row->quantity,
            'qty_received' => $row->qty_received,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'converter_id' => $row->converter_id,
            'currency_code' => $row->currency_code,
            'kurs' => $row->kurs,
            'price_foreign' => $row->price_foreign,
            'price_idr' => $row->price_idr,
            'idr_result' => $row->idr_result,
            'discount_percent' => $row->discount_percent,
            'total_price' => $row->total_price,
            'note' => $row->note,
            'ingredient_name' => $row->ingredientTechnical?->ingredient_name ?? $row->ingredientMaster?->name,
            'package_name' => $row->packagingType?->package_name,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'item_type' => ['column' => 'item_type'],
            'currency_code' => ['column' => 'currency_code'],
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
            'item_type' => $schema->string()
                ->description('Filter by exact item type.'),
            'currency_code' => $schema->string()
                ->description('Filter by exact currency code.'),
        ];
    }
}
