<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Global\MasterDataAggregate;
use App\Mcp\Global\MasterDataQuery;
use App\Mcp\Global\PurchaseOrderFinanceReports;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('purchase_orders')]
#[Description('Single read-only tool for Purchase Order Internal (PO In). section=header lists PO headers with customer, supplier, brand, status, item count, and invoices; section=item lists PO items; section=finance exposes 23 server-side billing reports via report=<name> (summary, without_invoice, without_proforma, proforma_without_invoice, outstanding_billing, partial_invoice, invoice_tracking, invoice_history, po_aging, overdue_po, outstanding_per_supplier, outstanding_per_department, supplier_transaction_summary, department_transaction_summary, financial_report, monthly_comparison, invoice_over_po, duplicate_invoice, invoice_without_po_reference, proforma_vs_invoice, cancelled_po, completed_without_invoice, outstanding_priority). Finance section requires view purchase order prices. PO Out has been removed, so this tool only reads type=in. Replaces list_purchase_orders, get_purchase_order, list_purchase_order_items, and get_purchase_order_item.')]
#[IsReadOnly]
class PurchaseOrdersTool extends Tool
{
    private const SECTIONS = ['header', 'item', 'finance'];

    /** PO Out was removed; every query is restricted to this value. */
    private const TYPE_IN = 'in';

    private const HEADER_GROUPS = [
        'customer' => [
            'column' => 't_purchase_orders.customer_id',
            'label_table' => 'm_customer',
            'label_column' => 'nama_customer',
        ],
        'supplier' => [
            'column' => 't_purchase_orders.supplier_id',
            'label_table' => 'm_supplier',
            'label_column' => 'supplier_name',
        ],
        'brand' => [
            'column' => 't_purchase_orders.brand_id',
            'label_table' => 'm_brand',
            'label_column' => 'brand_name',
        ],
        'status' => [
            'column' => 't_purchase_orders.status_order_id',
            'label_table' => 'm_attribute',
            'label_column' => 'name',
        ],
        'category' => [
            'column' => 't_purchase_orders.po_category',
            'label_table' => 'm_attribute',
            'label_column' => 'name',
        ],
        'source' => [
            'column' => 't_purchase_orders.po_source',
            'label_table' => 'm_company',
            'label_column' => 'nama',
        ],
        'locked' => ['column' => 't_purchase_orders.is_locked'],
        'import' => ['column' => 't_purchase_orders.is_import'],
    ];

    private const ITEM_GROUPS = [
        'purchase_order' => [
            'column' => 't_purchase_orders_items.purchase_orders_id',
            'label_table' => 't_purchase_orders',
            'label_column' => 'po_number',
        ],
        'product' => [
            'column' => 't_purchase_orders_items.product_id',
            'label_table' => 'm_products',
            'label_column' => 'name',
        ],
        'brand' => [
            'column' => 't_purchase_orders_items.brand_id',
            'label_table' => 'm_brand',
            'label_column' => 'brand_name',
        ],
        'formula' => [
            'column' => 't_purchase_orders_items.formula_id',
            'label_table' => 't_formula',
            'label_column' => 'formula_no',
        ],
        'item_type' => ['column' => 't_purchase_orders_items.item_type'],
        'notification' => ['column' => 't_purchase_orders_items.status_notif'],
        'verification' => ['column' => 't_purchase_orders_items.status_verif'],
        'price_status' => ['column' => 't_purchase_orders_items.status_harga'],
    ];

    /** @var array<string, string> */
    private const HINT_SECTIONS = [
        'report' => 'finance',
        'as_of_date' => 'finance',
        'overdue_days' => 'finance',
        'period' => 'finance',
        'purchase_order_id' => 'header',
        'po_number' => 'header',
        'order_number' => 'header',
        'customer_id' => 'header',
        'supplier_id' => 'header',
        'status_order_id' => 'header',
        'po_category' => 'header',
        'po_source' => 'header',
        'is_locked' => 'header',
        'is_import' => 'header',
        'po_date_from' => 'header',
        'po_date_to' => 'header',
        'purchase_order_item_id' => 'item',
        'purchase_orders_id' => 'item',
        'product_id' => 'item',
        'item_type' => 'item',
        'formula_id' => 'item',
        'status_notif' => 'item',
        'status_verif' => 'item',
        'status_harga' => 'item',
        'status_pembayaran' => 'item',
        'status_po_ingredient' => 'item',
        'status_po_packaging' => 'item',
        'is_scaleup' => 'item',
    ];

    public function __construct(
        private readonly GlobalAccess $access,
        private readonly GlobalPagination $pagination,
        private readonly MasterDataQuery $lookup,
        private readonly MasterDataAggregate $aggregate,
        private readonly PurchaseOrderFinanceReports $finance,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->access->purchaseOrders($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if ($user === null) {
            return Response::error('Unauthenticated.');
        }

        if (! $this->access->purchaseOrders($user)) {
            return Response::error('You do not have permission to view purchase orders in.');
        }

        $section = $this->resolveSection($request);

        if ($section === null) {
            return Response::error('Unsupported section value. Use '.implode(', ', self::SECTIONS).'.');
        }

        return match ($section) {
            'item' => $this->handleItemSection($request),
            'finance' => $this->handleFinanceSection($request),
            default => $this->handleHeaderSection($request),
        };
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'section' => $schema->string()
                ->enum(self::SECTIONS)
                ->default('header')
                ->description('Section to query: header (default, PO In headers), item (PO items), or finance (billing reports selected by report). An ID/filter unique to a section selects that section automatically.'),

            'report' => $schema->string()
                ->enum([...PurchaseOrderFinanceReports::REPORTS, ...array_keys(PurchaseOrderFinanceReports::ALIASES)])
                ->default('summary')
                ->description('finance section only: '.implode(', ', PurchaseOrderFinanceReports::REPORTS).'. Common aliases such as po_summary, po_belum_invoice, and duplicate_invoice_detection are accepted.'),
            'as_of_date' => $schema->string()
                ->description('finance section: aging reference date (Y-m-d). Defaults to today.'),
            'date_from' => $schema->string()
                ->description('finance section: filter PO date on or after this date (Y-m-d).'),
            'date_to' => $schema->string()
                ->description('finance section: filter PO date on or before this date (Y-m-d).'),
            'period' => $schema->string()
                ->enum(['day', 'week', 'month', 'year'])
                ->default('month')
                ->description('finance section: grouping period for financial_report (default month).'),
            'overdue_days' => $schema->integer()
                ->default(30)
                ->description('finance section: minimum age in days for overdue_po and the is_overdue flag.'),
            'department_id' => $schema->integer()
                ->description('finance section: alias of po_source. Groups/filters department by source company.'),

            'purchase_order_id' => $schema->integer()
                ->description('header section: returns one PO In header with items, invoices, and signoffs.'),
            'po_number' => $schema->string()
                ->description('header section: exact PO number.'),
            'order_number' => $schema->string()
                ->description('header section: exact order number.'),
            'customer_id' => $schema->integer()
                ->description('header section: filter by customer ID.'),
            'supplier_id' => $schema->integer()
                ->description('header section: filter by supplier ID.'),
            'brand_id' => $schema->integer()
                ->description('header section: filter by brand ID.'),
            'po_source' => $schema->integer()
                ->description('header section: filter by source company ID.'),
            'po_category' => $schema->integer()
                ->description('header section: filter by PO category attribute ID.'),
            'status_order_id' => $schema->integer()
                ->description('header section: filter by PO status attribute ID.'),
            'is_locked' => $schema->boolean()
                ->description('header section: filter locked/unlocked PO.'),
            'is_import' => $schema->boolean()
                ->description('header section: filter import/local PO.'),
            'po_date_from' => $schema->string()
                ->description('header section: PO date on or after this date (Y-m-d).'),
            'po_date_to' => $schema->string()
                ->description('header section: PO date on or before this date (Y-m-d).'),

            'purchase_order_item_id' => $schema->integer()
                ->description('item section: returns one PO item with product, brand, UOM, formula, ingredient/packaging, and manufacturer info.'),
            'purchase_orders_id' => $schema->integer()
                ->description('item section: filter by PO ID. Alias of purchase_order_id on the item section.'),
            'product_id' => $schema->integer()
                ->description('item section: filter by product ID.'),
            'item_type' => $schema->string()
                ->description('item section: filter by exact item type (INGREDIENT, PACKAGING, etc.).'),
            'formula_id' => $schema->integer()
                ->description('item section: filter by formula ID.'),
            'status_notif' => $schema->string()
                ->description('item section: filter by notification status.'),
            'status_verif' => $schema->string()
                ->description('item section: filter by verification status.'),
            'status_harga' => $schema->string()
                ->description('item section: filter by price status.'),
            'status_pembayaran' => $schema->string()
                ->description('item section: filter by payment status.'),
            'status_po_ingredient' => $schema->string()
                ->description('item section: filter by ingredient PO status.'),
            'status_po_packaging' => $schema->string()
                ->description('item section: filter by packaging PO status.'),
            'is_scaleup' => $schema->boolean()
                ->description('item section: filter scale-up items.'),

            'q' => $schema->string()
                ->description('Prefix search: header = po_number/order_number, item = description/product name.'),
            'search' => $schema->string()
                ->description('Broader search across fields visible in the selected section.'),

            'group_by' => $schema->string()
                ->enum(['total', 'supplier', 'department', 'customer', 'status', 'day', 'week', 'month', 'year', ...array_unique(array_merge(
                    array_keys(self::HEADER_GROUPS),
                    array_keys(self::ITEM_GROUPS),
                ))])
                ->default('total')
                ->description('Aggregation. header/item: total plus their section groups. finance summary: supplier/department/customer/status; finance period reports: day/week/month/year.'),
            'count_only' => $schema->boolean()
                ->default(false)
                ->description('Return only the SQL COUNT for the current section and filters.'),
            'count_limit' => $schema->integer()
                ->default(25)
                ->description('Maximum number of grouped count rows (capped at '.MasterDataAggregate::MAX_GROUPS.').'),
            'page' => $schema->integer()
                ->default(1)
                ->description('Page number, starting at 1. Pages beyond the configured row window are rejected.'),
            'per_page' => $schema->integer()
                ->default(10)
                ->description('Rows per page. Capped at the configured maximum (25 by default).'),
        ];
    }

    private function resolveSection(Request $request): ?string
    {
        $section = strtolower((string) ($request->get('section') ?? ''));

        if ($section !== '') {
            return in_array($section, self::SECTIONS, true) ? $section : null;
        }

        foreach (self::HINT_SECTIONS as $key => $hintSection) {
            $value = $request->get($key);

            if ($value !== null && $value !== '') {
                return $hintSection;
            }
        }

        return 'header';
    }

    private function handleFinanceSection(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if ($user === null) {
            return Response::error('Unauthenticated.');
        }

        if (! $this->access->purchaseOrderPrices($user)) {
            return Response::error('You do not have permission to view purchase order prices.');
        }

        $report = $this->finance->resolveReport($request->get('report'));

        if ($report === null) {
            return Response::error('Unsupported report value. Use one of: '.implode(', ', PurchaseOrderFinanceReports::REPORTS).'.');
        }

        $payload = $this->finance->build($report, $request);

        if (isset($payload['error'])) {
            return Response::error((string) $payload['error']);
        }

        return Response::structured([
            'data' => $payload['data'] ?? [],
            'meta' => array_merge(['section' => 'finance'], $payload['meta'] ?? []),
        ]);
    }

    private function handleHeaderSection(Request $request): Response|ResponseFactory
    {
        $headerId = $this->numericId($request, 'purchase_order_id');

        if ($headerId === false) {
            return Response::error('A numeric purchase_order_id is required.');
        }

        $query = $this->headerQuery();
        $this->applyHeaderFilters($query, $request);
        $filters = $this->headerFilters($request);

        if ($headerId !== null && ! $this->wantsCount($request)) {
            $header = $query
                ->with([
                    'items:id,purchase_orders_id,product_id,brand_id,item_type,item_id,netto,uom_id,formula_id,description,qty,price_per_qty,currency_rate,status_notif,status_verif',
                    'invoices:id,po_id,invoice_no,type,grand_total,total_paid,unpaid_balance',
                    'signoffs:id,purchase_order_id,role,sign_status,signed_by,signed_name,signed_at,note,created_at',
                ])
                ->find($headerId);

            if ($header === null) {
                return Response::error('Purchase order not found.');
            }

            return Response::structured([
                'data' => $this->formatHeader($header, true),
                'meta' => ['section' => 'header', 'filters' => $filters],
            ]);
        }

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        if ($this->wantsCount($request)) {
            return $this->aggregateResponse($request, 'header', $query, self::HEADER_GROUPS, $filters);
        }

        $paginator = $query
            ->orderBy('t_purchase_orders.id', 'desc')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        $data = collect($paginator->items())
            ->map(fn (PurchaseOrder $header) => $this->formatHeader($header, false))
            ->values()
            ->all();

        return Response::structured([
            'data' => $data,
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'section' => 'header',
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]),
        ]);
    }

    private function handleItemSection(Request $request): Response|ResponseFactory
    {
        $itemId = $this->numericId($request, 'purchase_order_item_id');

        if ($itemId === false) {
            return Response::error('A numeric purchase_order_item_id is required.');
        }

        $query = $this->itemQuery();
        $this->applyItemFilters($query, $request);
        $filters = $this->itemFilters($request);

        if ($itemId !== null && ! $this->wantsCount($request)) {
            $item = $query
                ->with([
                    'ingredient:id,ingredient_name',
                    'packaging:id,package_name',
                    'statusVerifAttribute:id,name,code',
                    'statusNotifAttribute:id,name,code',
                ])
                ->find($itemId);

            if ($item === null) {
                return Response::error('Purchase order item not found.');
            }

            return Response::structured([
                'data' => $this->formatItem($item),
                'meta' => ['section' => 'item', 'filters' => $filters],
            ]);
        }

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        if ($this->wantsCount($request)) {
            return $this->aggregateResponse($request, 'item', $query, self::ITEM_GROUPS, $filters);
        }

        $paginator = $query
            ->orderBy('t_purchase_orders_items.id', 'desc')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        $data = collect($paginator->items())
            ->map(fn (PurchaseOrderItem $item) => $this->formatItem($item))
            ->values()
            ->all();

        return Response::structured([
            'data' => $data,
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'section' => 'item',
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]),
        ]);
    }

    private function headerQuery(): Builder
    {
        return PurchaseOrder::query()
            ->select([
                't_purchase_orders.id',
                't_purchase_orders.po_number',
                't_purchase_orders.order_number',
                't_purchase_orders.po_type_id',
                't_purchase_orders.type',
                't_purchase_orders.po_date',
                't_purchase_orders.customer_id',
                't_purchase_orders.po_source',
                't_purchase_orders.brand_id',
                't_purchase_orders.supplier_id',
                't_purchase_orders.po_category',
                't_purchase_orders.status_order_id',
                't_purchase_orders.is_locked',
                't_purchase_orders.active_request_id',
                't_purchase_orders.subtotal',
                't_purchase_orders.tax_status',
                't_purchase_orders.tax',
                't_purchase_orders.grand_total',
                't_purchase_orders.currency_id',
                't_purchase_orders.created_by',
                't_purchase_orders.note',
                't_purchase_orders.is_import',
                't_purchase_orders.created_at',
                't_purchase_orders.updated_at',
            ])
            ->where('t_purchase_orders.type', self::TYPE_IN)
            ->with([
                'customer:id,nama_customer,greeting',
                'supplier:id,supplier_name',
                'brand:id,brand_name,brand_code',
                'creator:id,name',
                'poType:id,name,code',
                'category:id,name,code',
                'statusOrder:id,name,code',
                'poSource:id,nama',
                'currency:id,name,code',
            ])
            ->withCount(['items', 'invoices']);
    }

    private function itemQuery(): Builder
    {
        return PurchaseOrderItem::query()
            ->select([
                't_purchase_orders_items.id',
                't_purchase_orders_items.purchase_orders_id',
                't_purchase_orders_items.product_id',
                't_purchase_orders_items.brand_id',
                't_purchase_orders_items.item_type',
                't_purchase_orders_items.item_id',
                't_purchase_orders_items.netto',
                't_purchase_orders_items.uom_id',
                't_purchase_orders_items.formula_id',
                't_purchase_orders_items.description',
                't_purchase_orders_items.qty',
                't_purchase_orders_items.price_per_qty',
                't_purchase_orders_items.currency_rate',
                't_purchase_orders_items.notes',
                't_purchase_orders_items.status_notif',
                't_purchase_orders_items.status_verif',
                't_purchase_orders_items.na_number',
                't_purchase_orders_items.no_halal',
                't_purchase_orders_items.no_kemenkes',
                't_purchase_orders_items.manufacture_id',
                't_purchase_orders_items.notification_applicant_company',
                't_purchase_orders_items.status_pembayaran',
                't_purchase_orders_items.status_harga',
                't_purchase_orders_items.status_po_ingredient',
                't_purchase_orders_items.status_po_packaging',
                't_purchase_orders_items.is_scaleup',
                't_purchase_orders_items.created_at',
                't_purchase_orders_items.updated_at',
            ])
            ->whereHas('purchaseOrder', function (Builder $purchaseOrder): void {
                $purchaseOrder->where($purchaseOrder->qualifyColumn('type'), self::TYPE_IN);
            })
            ->with([
                'purchaseOrder:id,po_number,po_date,po_category,status_order_id,customer_id,brand_id',
                'purchaseOrder.category:id,name,code',
                'product:id,name,sku_code',
                'brand:id,brand_name,brand_code',
                'uom:id,name,symbol',
                'formula:id,formula_no,product_name',
                'ingredient:id,ingredient_name',
                'packaging:id,package_name',
                'manufacture:id,nama',
            ]);
    }

    private function applyHeaderFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'purchase_order_id', 't_purchase_orders.id');
        $this->lookup->equal($query, $request, 'po_number', 't_purchase_orders.po_number');
        $this->lookup->equal($query, $request, 'order_number', 't_purchase_orders.order_number');
        $this->lookup->equal($query, $request, 'customer_id', 't_purchase_orders.customer_id');
        $this->lookup->equal($query, $request, 'supplier_id', 't_purchase_orders.supplier_id');
        $this->lookup->equal($query, $request, 'brand_id', 't_purchase_orders.brand_id');
        $this->lookup->equal($query, $request, 'po_source', 't_purchase_orders.po_source');
        $this->lookup->equal($query, $request, 'po_category', 't_purchase_orders.po_category');
        $this->lookup->equal($query, $request, 'status_order_id', 't_purchase_orders.status_order_id');
        $this->lookup->boolean($query, $request, 'is_locked', 't_purchase_orders.is_locked');
        $this->lookup->boolean($query, $request, 'is_import', 't_purchase_orders.is_import');

        $prefix = $this->lookup->prefix($request->get('q'));

        if ($prefix !== null) {
            $query->where(function (Builder $query) use ($prefix): void {
                $query->where('t_purchase_orders.po_number', 'like', $prefix)
                    ->orWhere('t_purchase_orders.order_number', 'like', $prefix);
            });
        }

        $search = $this->lookup->text($request->get('search'));

        if ($search !== null) {
            $pattern = '%'.$search.'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->where('t_purchase_orders.po_number', 'like', $pattern)
                    ->orWhere('t_purchase_orders.order_number', 'like', $pattern)
                    ->orWhere('t_purchase_orders.note', 'like', $pattern)
                    ->orWhereHas('customer', fn (Builder $customer) => $customer->where('nama_customer', 'like', $pattern))
                    ->orWhereHas('supplier', fn (Builder $supplier) => $supplier->where('supplier_name', 'like', $pattern))
                    ->orWhereHas('brand', fn (Builder $brand) => $brand->where('brand_name', 'like', $pattern));
            });
        }

        $dateFrom = $this->lookup->text($request->get('po_date_from'));

        if ($dateFrom !== null) {
            $query->whereDate('t_purchase_orders.po_date', '>=', $dateFrom);
        }

        $dateTo = $this->lookup->text($request->get('po_date_to'));

        if ($dateTo !== null) {
            $query->whereDate('t_purchase_orders.po_date', '<=', $dateTo);
        }
    }

    private function applyItemFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'purchase_order_item_id', 't_purchase_orders_items.id');
        $this->lookup->equal($query, $request, 'purchase_orders_id', 't_purchase_orders_items.purchase_orders_id');
        $this->lookup->equal($query, $request, 'product_id', 't_purchase_orders_items.product_id');
        $this->lookup->equal($query, $request, 'brand_id', 't_purchase_orders_items.brand_id');
        $this->lookup->equal($query, $request, 'item_type', 't_purchase_orders_items.item_type');
        $this->lookup->equal($query, $request, 'formula_id', 't_purchase_orders_items.formula_id');
        $this->lookup->equal($query, $request, 'status_notif', 't_purchase_orders_items.status_notif');
        $this->lookup->equal($query, $request, 'status_verif', 't_purchase_orders_items.status_verif');
        $this->lookup->equal($query, $request, 'status_harga', 't_purchase_orders_items.status_harga');
        $this->lookup->equal($query, $request, 'status_pembayaran', 't_purchase_orders_items.status_pembayaran');
        $this->lookup->equal($query, $request, 'status_po_ingredient', 't_purchase_orders_items.status_po_ingredient');
        $this->lookup->equal($query, $request, 'status_po_packaging', 't_purchase_orders_items.status_po_packaging');
        $this->lookup->boolean($query, $request, 'is_scaleup', 't_purchase_orders_items.is_scaleup');

        $poId = $request->get('purchase_order_id');

        if ($poId !== null && $poId !== '') {
            $query->where('t_purchase_orders_items.purchase_orders_id', $poId);
        }

        $prefix = $this->lookup->prefix($request->get('q'));

        if ($prefix !== null) {
            $query->where(function (Builder $query) use ($prefix): void {
                $query->where('t_purchase_orders_items.description', 'like', $prefix)
                    ->orWhereHas('product', fn (Builder $product) => $product->where('name', 'like', $prefix));
            });
        }

        $search = $this->lookup->text($request->get('search'));

        if ($search !== null) {
            $pattern = '%'.$search.'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->where('t_purchase_orders_items.description', 'like', $pattern)
                    ->orWhere('t_purchase_orders_items.notes', 'like', $pattern)
                    ->orWhereHas('product', fn (Builder $product) => $product->where('name', 'like', $pattern))
                    ->orWhereHas('purchaseOrder', fn (Builder $purchaseOrder) => $purchaseOrder->where('po_number', 'like', $pattern));
            });
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $groups
     * @param  array<string, mixed>  $filters
     */
    private function aggregateResponse(
        Request $request,
        string $section,
        Builder $query,
        array $groups,
        array $filters
    ): Response|ResponseFactory {
        $groupBy = strtolower((string) ($this->lookup->text($request->get('group_by')) ?: 'total'));

        if ($groupBy !== 'total' && ! array_key_exists($groupBy, $groups)) {
            return Response::error('Unsupported group_by value for section '.$section.'. Use total, '.implode(', ', array_keys($groups)).'.');
        }

        $countQuery = (clone $query)->withoutEagerLoads();
        $total = $this->aggregate->total($countQuery);
        $limit = (int) ($request->get('count_limit') ?: 25);

        if ($groupBy === 'total') {
            $data = [['key' => 'total', 'label' => 'Total', 'count' => $total]];
            $truncated = false;
        } else {
            $grouped = $this->aggregate->group($countQuery, $groupBy, $groups[$groupBy], $limit);
            $data = $grouped['data'];
            $truncated = $grouped['truncated'];
        }

        return Response::structured([
            'data' => $data,
            'meta' => [
                'count_only' => true,
                'section' => $section,
                'total' => $total,
                'group_by' => $groupBy,
                'returned' => count($data),
                'truncated' => $truncated,
                'count_limit' => $limit,
                'limits' => ['max_groups' => MasterDataAggregate::MAX_GROUPS],
                'filters' => $filters,
            ],
        ]);
    }

    private function wantsCount(Request $request): bool
    {
        return ($request->get('group_by') !== null && $request->get('group_by') !== '')
            || filter_var($request->get('count_only'), FILTER_VALIDATE_BOOLEAN);
    }

    private function numericId(Request $request, string $parameter): int|false|null
    {
        $value = $request->get($parameter);

        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (int) $value : false;
    }

    /**
     * @return array<string, mixed>
     */
    private function headerFilters(Request $request): array
    {
        return [
            'purchase_order_id' => $request->get('purchase_order_id'),
            'po_number' => $this->lookup->text($request->get('po_number')),
            'order_number' => $this->lookup->text($request->get('order_number')),
            'customer_id' => $request->get('customer_id'),
            'supplier_id' => $request->get('supplier_id'),
            'brand_id' => $request->get('brand_id'),
            'po_source' => $request->get('po_source'),
            'po_category' => $request->get('po_category'),
            'status_order_id' => $request->get('status_order_id'),
            'is_locked' => $request->get('is_locked'),
            'is_import' => $request->get('is_import'),
            'po_date_from' => $this->lookup->text($request->get('po_date_from')),
            'po_date_to' => $this->lookup->text($request->get('po_date_to')),
            'q' => $this->lookup->text($request->get('q')),
            'search' => $this->lookup->text($request->get('search')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function itemFilters(Request $request): array
    {
        return [
            'purchase_order_item_id' => $request->get('purchase_order_item_id'),
            'purchase_order_id' => $request->get('purchase_order_id'),
            'purchase_orders_id' => $request->get('purchase_orders_id'),
            'product_id' => $request->get('product_id'),
            'brand_id' => $request->get('brand_id'),
            'item_type' => $this->lookup->text($request->get('item_type')),
            'formula_id' => $request->get('formula_id'),
            'status_notif' => $this->lookup->text($request->get('status_notif')),
            'status_verif' => $this->lookup->text($request->get('status_verif')),
            'status_harga' => $this->lookup->text($request->get('status_harga')),
            'status_pembayaran' => $this->lookup->text($request->get('status_pembayaran')),
            'status_po_ingredient' => $this->lookup->text($request->get('status_po_ingredient')),
            'status_po_packaging' => $this->lookup->text($request->get('status_po_packaging')),
            'is_scaleup' => $request->get('is_scaleup'),
            'q' => $this->lookup->text($request->get('q')),
            'search' => $this->lookup->text($request->get('search')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatHeader(PurchaseOrder $header, bool $includeRelations): array
    {
        $data = [
            'id' => $header->id,
            'po_number' => $header->po_number,
            'order_number' => $header->order_number,
            'type' => $header->type,
            'po_type_id' => $header->po_type_id,
            'po_type_name' => $header->poType?->name,
            'po_date' => $header->po_date?->format('Y-m-d'),
            'customer_id' => $header->customer_id,
            'customer_name' => $header->customer?->nama_customer,
            'customer_greeting' => $header->customer?->greeting,
            'po_source' => $header->po_source,
            'po_source_name' => $header->poSource?->nama,
            'brand_id' => $header->brand_id,
            'brand_name' => $header->brand?->brand_name,
            'brand_code' => $header->brand?->brand_code,
            'supplier_id' => $header->supplier_id,
            'supplier_name' => $header->supplier?->supplier_name,
            'po_category' => $header->po_category,
            'po_category_name' => $header->category?->name,
            'status_order_id' => $header->status_order_id,
            'status_order_name' => $header->statusOrder?->name,
            'status_order_code' => $header->statusOrder?->code,
            'is_locked' => (bool) $header->is_locked,
            'active_request_id' => $header->active_request_id,
            'subtotal' => $header->subtotal !== null ? (float) $header->subtotal : null,
            'tax_status' => $header->tax_status,
            'tax' => $header->tax !== null ? (float) $header->tax : null,
            'grand_total' => $header->grand_total !== null ? (float) $header->grand_total : null,
            'currency_id' => $header->currency_id,
            'currency_name' => $header->currency?->name,
            'currency_code' => $header->currency?->code,
            'created_by' => $header->created_by,
            'created_by_name' => $header->creator?->name,
            'note' => $header->note,
            'is_import' => (bool) $header->is_import,
            'items_count' => $header->items_count !== null ? (int) $header->items_count : null,
            'invoices_count' => $header->invoices_count !== null ? (int) $header->invoices_count : null,
            'created_at' => $header->created_at?->toIso8601String(),
            'updated_at' => $header->updated_at?->toIso8601String(),
        ];

        if ($includeRelations) {
            $data['items'] = $header->items->map(fn (Model $item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'item_type' => $item->item_type,
                'item_id' => $item->item_id,
                'description' => $item->description,
                'qty' => $item->qty,
                'netto' => $item->netto !== null ? (float) $item->netto : null,
                'price_per_qty' => $item->price_per_qty !== null ? (float) $item->price_per_qty : null,
                'currency_rate' => $item->currency_rate !== null ? (float) $item->currency_rate : null,
                'status_notif' => $item->status_notif,
                'status_verif' => $item->status_verif,
            ])->values()->all();

            $data['invoices'] = $header->invoices->map(fn (Model $invoice) => [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'type' => $invoice->type,
                'grand_total' => $invoice->grand_total,
                'total_paid' => $invoice->total_paid,
                'unpaid_balance' => $invoice->unpaid_balance,
            ])->values()->all();

            $data['signoffs'] = $header->signoffs->map(fn (Model $signoff) => [
                'id' => $signoff->id,
                'role' => $signoff->role,
                'sign_status' => $signoff->sign_status,
                'signed_by' => $signoff->signed_by,
                'signed_name' => $signoff->signed_name,
                'signed_at' => $signoff->signed_at?->toIso8601String(),
                'note' => $signoff->note,
                'created_at' => $signoff->created_at?->toIso8601String(),
            ])->values()->all();
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatItem(PurchaseOrderItem $item): array
    {
        $itemModel = $item->getItemModelAttribute();

        return [
            'id' => $item->id,
            'purchase_orders_id' => $item->purchase_orders_id,
            'po_number' => $item->purchaseOrder?->po_number,
            'po_date' => $item->purchaseOrder?->po_date?->format('Y-m-d'),
            'product_id' => $item->product_id,
            'product_name' => $item->product?->name,
            'product_sku_code' => $item->product?->sku_code,
            'brand_id' => $item->brand_id,
            'brand_name' => $item->brand?->brand_name,
            'brand_code' => $item->brand?->brand_code,
            'item_type' => $item->item_type,
            'item_id' => $item->item_id,
            'item_name' => $itemModel?->ingredient_name
                ?? $itemModel?->package_name
                ?? $itemModel?->name
                ?? null,
            'netto' => $item->netto !== null ? (float) $item->netto : null,
            'uom_id' => $item->uom_id,
            'uom_name' => $item->uom?->name,
            'uom_symbol' => $item->uom?->symbol,
            'formula_id' => $item->formula_id,
            'formula_no' => $item->formula?->formula_no,
            'formula_product_name' => $item->formula?->product_name,
            'description' => $item->description,
            'qty' => $item->qty !== null ? (int) $item->qty : null,
            'price_per_qty' => $item->price_per_qty !== null ? (float) $item->price_per_qty : null,
            'currency_rate' => $item->currency_rate !== null ? (float) $item->currency_rate : null,
            'notes' => $item->notes,
            'status_notif' => $item->status_notif,
            'status_notif_name' => $item->statusNotifAttribute?->name,
            'status_verif' => $item->status_verif,
            'status_verif_name' => $item->statusVerifAttribute?->name,
            'na_number' => $item->na_number,
            'no_halal' => $item->no_halal,
            'no_kemenkes' => $item->no_kemenkes,
            'manufacture_id' => $item->manufacture_id,
            'manufacture_name' => $item->manufacture?->nama,
            'notification_applicant_company' => $item->notification_applicant_company,
            'status_pembayaran' => $item->status_pembayaran,
            'status_harga' => $item->status_harga,
            'status_po_ingredient' => $item->status_po_ingredient,
            'status_po_packaging' => $item->status_po_packaging,
            'is_scaleup' => (bool) $item->is_scaleup,
            'display_description' => $item->getDisplayDescriptionAttribute(),
            'created_at' => $item->created_at?->toIso8601String(),
            'updated_at' => $item->updated_at?->toIso8601String(),
        ];
    }
}
