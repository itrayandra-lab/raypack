<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\PpicPackagingCheck;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_ppic_packaging_checks')]
#[Description('Lists ERP PPIC packaging checks (read-only). Requires the view ppic packaging check permission. Look up by id; filter by PO, PO item, formula, and uom. Includes customer, product, brand, formula, and booking status.')]
#[IsReadOnly]
class ListPpicPackagingCheckTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'ppic.packaging-check';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->ppicPackagingChecks($user);
    }

    protected function baseQuery(): Builder
    {
        return PpicPackagingCheck::query()
            ->select([
                'id',
                'po_id',
                'po_item_id',
                'qty_produksi',
                'netto_produk',
                'overhead_type',
                'overhead_value',
                'total_produksi',
                'uom_id',
                'notes',
                'created_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'purchaseOrder:id,po_number,po_date,customer_id,supplier_id',
                'purchaseOrder.customer:id,nama_customer',
                'purchaseOrder.supplier:id,supplier_name',
                'poItem:id,product_id,formula_id,netto,uom_id',
                'poItem.product:id,name,sku_code,brand_id',
                'poItem.product.brand:id,brand_name',
                'uom:id,name,symbol',
                'creator:id,name',
            ])
            ->withCount(['details', 'reserves']);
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

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'po_id', 'po_id');
        $this->lookup->equal($query, $request, 'po_item_id', 'po_item_id');
        $this->lookup->equal($query, $request, 'formula_id', 'formula_id');
        $this->lookup->equal($query, $request, 'uom_id', 'uom_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'po_id' => $row->po_id,
            'po_number' => $row->purchaseOrder?->po_number,
            'po_date' => $row->purchaseOrder?->po_date?->format('Y-m-d'),
            'po_item_id' => $row->po_item_id,
            'po_item_name' => $row->poItem?->item_name,
            'formula_id' => $row->formula_id,
            'qty_produksi' => $row->qty_produksi,
            'netto_produk' => $row->netto_produk,
            'overhead_type' => $row->overhead_type,
            'overhead_value' => $row->overhead_value,
            'total_produksi' => $row->total_produksi,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'customer_id' => $row->purchaseOrder?->customer_id,
            'customer_name' => $row->purchaseOrder?->customer?->nama_customer,
            'supplier_id' => $row->purchaseOrder?->supplier_id,
            'supplier_name' => $row->purchaseOrder?->supplier?->supplier_name,
            'product_id' => $row->poItem?->product_id,
            'product_name' => $row->poItem?->product?->name,
            'product_sku_code' => $row->poItem?->product?->sku_code,
            'brand_name' => $row->poItem?->product?->brand?->brand_name,
            'notes' => $row->notes,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'booking_status' => $row->getBookingStatusAttribute(),
            'details_count' => (int) ($row->details_count ?? 0),
            'reserves_count' => (int) ($row->reserves_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'overhead_type' => ['column' => 'overhead_type'],
            'booking_status' => ['column' => 'id', 'expression' => "CASE
                WHEN NOT EXISTS (SELECT 1 FROM t_stock_reserve sr WHERE sr.ppic_packaging_check_id = t_ppic_packaging_check.id AND sr.status != 'Cancelled') THEN 'Hanya Cek'
                WHEN EXISTS (SELECT 1 FROM t_stock_reserve sr WHERE sr.ppic_packaging_check_id = t_ppic_packaging_check.id AND sr.status = 'Pending') THEN 'Ada Booking Aktif'
                ELSE 'Selesai'
            END"],
            'customer' => ['column' => 'po_id', 'label_table' => 't_purchase_orders', 'label_column' => 'customer_id'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'po_id' => $schema->integer()
                ->description('Filter by purchase order ID (from list_purchase_orders).'),
            'po_item_id' => $schema->integer()
                ->description('Filter by purchase order item ID (from list_purchase_order_items).'),
            'formula_id' => $schema->integer()
                ->description('Filter by formula ID (from list_formulas).'),
            'uom_id' => $schema->integer()
                ->description('Filter by uom ID (from list_uoms).'),
        ];
    }
}
