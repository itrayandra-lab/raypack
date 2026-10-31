<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_purchase_order_items')]
#[Description('Lists ERP purchase order items (read-only). Requires the view purchase orders permission. Look up by id; filter by purchase order, product, brand, item type, formula, and status.')]
#[IsReadOnly]
class ListPurchaseOrderItemTool extends MasterDataListTool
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
        return PurchaseOrderItem::query()
            ->select([
                'id',
                'purchase_orders_id',
                'product_id',
                'brand_id',
                'item_type',
                'item_id',
                'netto',
                'uom_id',
                'formula_id',
                'description',
                'qty',
                'price_per_qty',
                'currency_rate',
                'notes',
                'status_notif',
                'status_verif',
                'na_number',
                'no_halal',
                'no_kemenkes',
                'manufacture_id',
                'notification_applicant_company',
                'status_pembayaran',
                'status_harga',
                'status_po_ingredient',
                'status_po_packaging',
                'is_scaleup',
                'created_at',
                'updated_at',
            ])
            ->with([
                'purchaseOrder:id,po_number',
                'product:id,name,sku_code',
                'brand:id,brand_name,brand_code',
                'uom:id,name,symbol',
                'formula:id,formula_no',
                'manufacture:id,company_name',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'id';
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
        $this->lookup->equal($query, $request, 'purchase_orders_id', 'purchase_orders_id');
        $this->lookup->equal($query, $request, 'product_id', 'product_id');
        $this->lookup->equal($query, $request, 'brand_id', 'brand_id');
        $this->lookup->equal($query, $request, 'item_type', 'item_type');
        $this->lookup->equal($query, $request, 'formula_id', 'formula_id');
        $this->lookup->equal($query, $request, 'status_notif', 'status_notif');
        $this->lookup->equal($query, $request, 'status_verif', 'status_verif');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'purchase_orders_id' => $row->purchase_orders_id,
            'po_number' => $row->purchaseOrder?->po_number,
            'product_id' => $row->product_id,
            'product_name' => $row->product?->name,
            'product_sku_code' => $row->product?->sku_code,
            'brand_id' => $row->brand_id,
            'brand_name' => $row->brand?->brand_name,
            'brand_code' => $row->brand?->brand_code,
            'item_type' => $row->item_type,
            'item_id' => $row->item_id,
            'netto' => $row->netto,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'formula_id' => $row->formula_id,
            'formula_no' => $row->formula?->formula_no,
            'description' => $row->description,
            'qty' => $row->qty,
            'price_per_qty' => $row->price_per_qty,
            'currency_rate' => $row->currency_rate,
            'notes' => $row->notes,
            'status_notif' => $row->status_notif,
            'status_verif' => $row->status_verif,
            'na_number' => $row->na_number,
            'no_halal' => $row->no_halal,
            'no_kemenkes' => $row->no_kemenkes,
            'manufacture_id' => $row->manufacture_id,
            'manufacture_name' => $row->manufacture?->company_name,
            'notification_applicant_company' => $row->notification_applicant_company,
            'status_pembayaran' => $row->status_pembayaran,
            'status_harga' => $row->status_harga,
            'status_po_ingredient' => $row->status_po_ingredient,
            'status_po_packaging' => $row->status_po_packaging,
            'is_scaleup' => (bool) $row->is_scaleup,
            'display_description' => $row->getDisplayDescriptionAttribute(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'item_type' => ['column' => 'item_type'],
            'status_notif' => ['column' => 'status_notif'],
            'status_verif' => ['column' => 'status_verif'],
            'brand' => ['column' => 'brand_id', 'label_table' => 'm_brand', 'label_column' => 'brand_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'purchase_orders_id' => $schema->integer()
                ->description('Filter by purchase order ID (from list_purchase_orders).'),
            'product_id' => $schema->integer()
                ->description('Filter by product ID (from list_products).'),
            'brand_id' => $schema->integer()
                ->description('Filter by brand ID (from list_brands).'),
            'item_type' => $schema->string()
                ->description('Filter by exact item type.'),
            'formula_id' => $schema->integer()
                ->description('Filter by formula ID (from list_formulas).'),
            'status_notif' => $schema->string()
                ->description('Filter by exact notification status.'),
            'status_verif' => $schema->string()
                ->description('Filter by exact verification status.'),
        ];
    }
}
