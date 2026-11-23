<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Global\InvoiceFinanceReports;
use App\Mcp\Global\MasterDataAggregate;
use App\Mcp\Global\MasterDataQuery;
use App\Models\Invoice;
use App\Models\InvoiceItem;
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

#[Name('invoices')]
#[Description('Single read-only tool for ERP invoices. section=header lists invoice headers with PO, customer, supplier, company, bank, items and payment logs; section=item lists invoice items; section=finance exposes 20 server-side invoice reports via report=<name> (summary, list_detail, status_monitoring, outstanding, unpaid, partial_payment, overdue, aging, payment_history, ppn_analysis, pph23_analysis, discount_analysis, dp_analysis, item_analysis, proforma_final_tracking, vs_po_comparison, by_customer_supplier, by_company_bank, validation, financial_report). Indonesian aliases such as ringkasan_invoice, sisa_tagihan, belum_bayar, jatuh_tempo, and riwayat_pembayaran are accepted. Requires view purchase order price invoice. Replaces list_invoices, get_invoice, list_invoice_items, and get_invoice_item.')]
#[IsReadOnly]
class InvoicesTool extends Tool
{
    private const SECTIONS = ['header', 'item', 'finance'];

    /** @var array<string, array<string, mixed>> */
    private const HEADER_GROUPS = [
        'type' => ['column' => 't_invoices.type'],
        'is_ppn' => ['column' => 't_invoices.is_ppn'],
        'is_pph23' => ['column' => 't_invoices.is_pph23'],
        'company' => ['column' => 't_invoices.company_id', 'label_table' => 'm_company', 'label_column' => 'nama'],
        'bank' => ['column' => 't_invoices.bank_account_id', 'label_table' => 'm_bank_account', 'label_column' => 'account_name'],
        'po' => ['column' => 't_invoices.po_id', 'label_table' => 't_purchase_orders', 'label_column' => 'po_number'],
    ];

    /** @var array<string, array<string, mixed>> */
    private const ITEM_GROUPS = [
        'invoice' => ['column' => 't_invoice_items.invoice_id', 'label_table' => 't_invoices', 'label_column' => 'invoice_no'],
        'description' => ['column' => 't_invoice_items.description'],
    ];

    /** Order matters: the first matching hint selects the section. */
    private const HINT_SECTIONS = [
        'report' => 'finance',
        'as_of_date' => 'finance',
        'overdue_days' => 'finance',
        'period' => 'finance',
        'invoice_item_id' => 'item',
        'invoice_id' => 'header',
        'invoice_no' => 'header',
        'po_id' => 'header',
        'po_number' => 'header',
        'company_id' => 'header',
        'bank_account_id' => 'header',
        'customer_id' => 'header',
        'supplier_id' => 'header',
        'type' => 'header',
        'is_ppn' => 'header',
        'is_pph23' => 'header',
        'due_date_from' => 'header',
        'due_date_to' => 'header',
    ];

    private const STATUS_LABELS = [
        'paid' => 'LUNAS',
        'partial' => 'SEBAGIAN',
        'unpaid' => 'BELUM BAYAR',
        'converted' => 'PROFORMA -> FINAL',
    ];

    public function __construct(
        private readonly GlobalAccess $access,
        private readonly GlobalPagination $pagination,
        private readonly MasterDataQuery $lookup,
        private readonly MasterDataAggregate $aggregate,
        private readonly InvoiceFinanceReports $finance,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->access->purchaseOrderInvoicePrices($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if ($user === null) {
            return Response::error('Unauthenticated.');
        }

        if (! $this->access->purchaseOrderInvoicePrices($user)) {
            return Response::error('You do not have permission to view invoice prices.');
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
                ->description('Section to query: header (default, invoices with PO/customer/supplier/bank/items/payments), item (invoice items), or finance (20 reports selected by report). An ID/filter unique to a section selects that section automatically.'),

            'report' => $schema->string()
                ->enum([...InvoiceFinanceReports::REPORTS, ...array_keys(InvoiceFinanceReports::ALIASES)])
                ->default('summary')
                ->description('finance section only: '.implode(', ', InvoiceFinanceReports::REPORTS).'. Indonesian aliases such as sisa_tagihan, belum_bayar, and riwayat_pembayaran are accepted.'),
            'as_of_date' => $schema->string()
                ->description('finance section: aging/overdue reference date (Y-m-d). Defaults to today.'),
            'date_from' => $schema->string()
                ->description('Invoice date (created_at) on or after this date (Y-m-d).'),
            'date_to' => $schema->string()
                ->description('Invoice date (created_at) on or before this date (Y-m-d).'),
            'period' => $schema->string()
                ->enum(['day', 'week', 'month', 'year'])
                ->default('month')
                ->description('finance section: grouping period for financial_report (default month).'),
            'overdue_days' => $schema->integer()
                ->default(30)
                ->description('finance section: optional minimum days overdue for report=overdue.'),
            'check' => $schema->string()
                ->enum(['all', 'duplicate', 'over_invoice', 'tax_mismatch'])
                ->default('all')
                ->description('finance section: validation check to run.'),
            'status' => $schema->string()
                ->description('Filter derived payment status: paid/LUNAS, partial/SEBAGIAN, unpaid/BELUM BAYAR, converted, final, proforma, or open.'),

            'invoice_id' => $schema->integer()
                ->description('header section: returns one invoice with PO, company, bank, items, and payment logs. Also accepted by finance.'),
            'invoice_no' => $schema->string()
                ->description('Exact invoice number (header) or prefix (finance).'),
            'po_id' => $schema->integer()
                ->description('Filter by purchase order ID.'),
            'po_number' => $schema->string()
                ->description('Filter by PO number (prefix in finance).'),
            'customer_id' => $schema->integer()
                ->description('Filter by customer ID, derived from the invoice PO.'),
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID, derived from the invoice PO.'),
            'department_id' => $schema->integer()
                ->description('Filter by source company (PO po_source), used as department.'),
            'company_id' => $schema->integer()
                ->description('Filter by invoice company ID.'),
            'bank_account_id' => $schema->integer()
                ->description('Filter by invoice bank account ID.'),
            'type' => $schema->string()
                ->enum(['PROFORMA', 'FINAL'])
                ->description('Filter by invoice document type.'),
            'is_ppn' => $schema->boolean()
                ->description('Filter by PPN flag.'),
            'is_pph23' => $schema->boolean()
                ->description('Filter by PPh 23 flag.'),
            'due_date_from' => $schema->string()
                ->description('header section: due date on or after this date (Y-m-d).'),
            'due_date_to' => $schema->string()
                ->description('header section: due date on or before this date (Y-m-d).'),

            'invoice_item_id' => $schema->integer()
                ->description('item section: returns one invoice item with invoice info.'),
            'description' => $schema->string()
                ->description('item section: exact item description.'),

            'q' => $schema->string()
                ->description('Prefix search: header = invoice_no, item = description.'),
            'search' => $schema->string()
                ->description('Broader search across invoice number, notes, PO, customer, supplier, company, and bank.'),

            'group_by' => $schema->string()
                ->enum(['total', 'both', 'customer', 'supplier', 'company', 'bank', 'type', 'status', 'day', 'week', 'month', 'year', ...array_unique(array_merge(
                    array_keys(self::HEADER_GROUPS),
                    array_keys(self::ITEM_GROUPS),
                ))])
                ->default('total')
                ->description('Aggregation. header/item: total plus their section groups. finance summary: type/status/customer/supplier/company/bank/day/week/month/year; by_* reports: both/customer/supplier/company/bank.'),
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
        $report = $this->finance->resolveReport($request->get('report'));

        if ($report === null) {
            return Response::error('Unsupported report value. Use one of: '.implode(', ', InvoiceFinanceReports::REPORTS).'.');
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
        $headerId = $this->numericId($request, 'invoice_id');

        if ($headerId === false) {
            return Response::error('A numeric invoice_id is required.');
        }

        $query = $this->headerQuery();
        $this->applyHeaderFilters($query, $request);
        $filters = $this->headerFilters($request);

        if ($headerId !== null && ! $this->wantsCount($request)) {
            $invoice = $query->find($headerId);

            if ($invoice === null) {
                return Response::error('Invoice not found.');
            }

            return Response::structured([
                'data' => $this->formatInvoice($invoice, true),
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
            ->orderBy('t_invoices.id', 'desc')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        $data = collect($paginator->items())
            ->map(fn (Invoice $invoice) => $this->formatInvoice($invoice, false))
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
        $itemId = $this->numericId($request, 'invoice_item_id');

        if ($itemId === false) {
            return Response::error('A numeric invoice_item_id is required.');
        }

        $query = $this->itemQuery();
        $this->applyItemFilters($query, $request);
        $filters = $this->itemFilters($request);

        if ($itemId !== null && ! $this->wantsCount($request)) {
            $item = $query->find($itemId);

            if ($item === null) {
                return Response::error('Invoice item not found.');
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
            ->orderBy('t_invoice_items.id', 'desc')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        $data = collect($paginator->items())
            ->map(fn (InvoiceItem $item) => $this->formatItem($item))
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
        return Invoice::query()
            ->select([
                't_invoices.id',
                't_invoices.po_id',
                't_invoices.company_id',
                't_invoices.bank_account_id',
                't_invoices.tax_attribute_id',
                't_invoices.invoice_no',
                't_invoices.type',
                't_invoices.dp_percentage',
                't_invoices.dp_amount',
                't_invoices.discount_amount',
                't_invoices.discount_percentage',
                't_invoices.due_date',
                't_invoices.notes',
                't_invoices.is_ppn',
                't_invoices.tax_rate_value',
                't_invoices.is_pph23',
                't_invoices.pph23_rate',
                't_invoices.pph23_amount',
                't_invoices.grand_total',
                't_invoices.total_paid',
                't_invoices.unpaid_balance',
                't_invoices.upload_token',
                't_invoices.sign_token',
                't_invoices.signed_by',
                't_invoices.signed_at',
                't_invoices.closed_at',
                't_invoices.final_invoice_id',
                't_invoices.created_at',
                't_invoices.updated_at',
            ])
            ->with([
                'po:id,po_number,po_date,customer_id,supplier_id,po_source,brand_id',
                'po.customer:id,nama_customer,greeting',
                'po.supplier:id,supplier_name,supplier_code',
                'po.poSource:id,nama',
                'company:id,nama',
                'bankAccount:id,account_name,account_number,bank_id',
                'finalInvoice:id,invoice_no,type,grand_total',
            ])
            ->withCount(['items', 'paymentLogs']);
    }

    private function itemQuery(): Builder
    {
        return InvoiceItem::query()
            ->select([
                't_invoice_items.id',
                't_invoice_items.invoice_id',
                't_invoice_items.description',
                't_invoice_items.netto',
                't_invoice_items.qty',
                't_invoice_items.price',
                't_invoice_items.subtotal',
                't_invoice_items.created_at',
                't_invoice_items.updated_at',
            ])
            ->with([
                'invoice:id,invoice_no,type,po_id,company_id,grand_total,total_paid,unpaid_balance,due_date,created_at',
                'invoice.po:id,po_number,po_date,po_category',
                'invoice.po.category:id,name,code',
                'invoice.company:id,nama',
            ]);
    }

    private function applyHeaderFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'invoice_id', 't_invoices.id');
        $this->lookup->equal($query, $request, 'invoice_no', 't_invoices.invoice_no');
        $this->lookup->equal($query, $request, 'po_id', 't_invoices.po_id');
        $this->lookup->equal($query, $request, 'company_id', 't_invoices.company_id');
        $this->lookup->equal($query, $request, 'bank_account_id', 't_invoices.bank_account_id');
        $this->lookup->equal($query, $request, 'type', 't_invoices.type');
        $this->lookup->boolean($query, $request, 'is_ppn', 't_invoices.is_ppn');
        $this->lookup->boolean($query, $request, 'is_pph23', 't_invoices.is_pph23');

        $poNumber = $this->lookup->text($request->get('po_number'));

        if ($poNumber !== null) {
            $query->whereHas('po', fn (Builder $po) => $po->where('po_number', $poNumber));
        }

        $status = strtolower((string) $this->lookup->text($request->get('status')));
        $statusMap = [
            'lunas' => 'paid',
            'paid' => 'paid',
            'sebagian' => 'partial',
            'partial' => 'partial',
            'belum_bayar' => 'unpaid',
            'belum bayar' => 'unpaid',
            'unpaid' => 'unpaid',
            'konversi' => 'converted',
            'converted' => 'converted',
        ];

        if (isset($statusMap[$status])) {
            $query->whereRaw($this->statusExpression().' = ?', [$statusMap[$status]]);
        }

        $customerId = $request->get('customer_id');

        if ($customerId !== null && $customerId !== '') {
            $query->whereHas('po', fn (Builder $po) => $po->where('customer_id', $customerId));
        }

        $supplierId = $request->get('supplier_id');

        if ($supplierId !== null && $supplierId !== '') {
            $query->whereHas('po', fn (Builder $po) => $po->where('supplier_id', $supplierId));
        }

        $departmentId = $request->get('department_id');

        if ($departmentId !== null && $departmentId !== '') {
            $query->whereHas('po', fn (Builder $po) => $po->where('po_source', $departmentId));
        }

        $prefix = $this->lookup->prefix($request->get('q'));

        if ($prefix !== null) {
            $query->where('t_invoices.invoice_no', 'like', $prefix);
        }

        $search = $this->lookup->text($request->get('search'));

        if ($search !== null) {
            $pattern = '%'.$search.'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->where('t_invoices.invoice_no', 'like', $pattern)
                    ->orWhere('t_invoices.notes', 'like', $pattern)
                    ->orWhereHas('po', fn (Builder $po) => $po->where('po_number', 'like', $pattern)
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->where('nama_customer', 'like', $pattern))
                        ->orWhereHas('supplier', fn (Builder $supplier) => $supplier->where('supplier_name', 'like', $pattern)))
                    ->orWhereHas('company', fn (Builder $company) => $company->where('nama', 'like', $pattern))
                    ->orWhereHas('bankAccount', fn (Builder $bank) => $bank->where('account_name', 'like', $pattern));
            });
        }

        $dateFrom = $this->lookup->text($request->get('date_from'));

        if ($dateFrom !== null) {
            $query->whereDate('t_invoices.created_at', '>=', $dateFrom);
        }

        $dateTo = $this->lookup->text($request->get('date_to'));

        if ($dateTo !== null) {
            $query->whereDate('t_invoices.created_at', '<=', $dateTo);
        }

        $dueFrom = $this->lookup->text($request->get('due_date_from'));

        if ($dueFrom !== null) {
            $query->whereDate('t_invoices.due_date', '>=', $dueFrom);
        }

        $dueTo = $this->lookup->text($request->get('due_date_to'));

        if ($dueTo !== null) {
            $query->whereDate('t_invoices.due_date', '<=', $dueTo);
        }
    }

    private function applyItemFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'invoice_item_id', 't_invoice_items.id');
        $this->lookup->equal($query, $request, 'invoice_id', 't_invoice_items.invoice_id');
        $this->lookup->equal($query, $request, 'description', 't_invoice_items.description');

        $prefix = $this->lookup->prefix($request->get('q'));

        if ($prefix !== null) {
            $query->where('t_invoice_items.description', 'like', $prefix);
        }

        $search = $this->lookup->text($request->get('search'));

        if ($search !== null) {
            $pattern = '%'.$search.'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->where('t_invoice_items.description', 'like', $pattern)
                    ->orWhereHas('invoice', fn (Builder $invoice) => $invoice->where('invoice_no', 'like', $pattern));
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
            'invoice_id' => $request->get('invoice_id'),
            'invoice_no' => $this->lookup->text($request->get('invoice_no')),
            'po_id' => $request->get('po_id'),
            'po_number' => $this->lookup->text($request->get('po_number')),
            'customer_id' => $request->get('customer_id'),
            'supplier_id' => $request->get('supplier_id'),
            'department_id' => $request->get('department_id'),
            'company_id' => $request->get('company_id'),
            'bank_account_id' => $request->get('bank_account_id'),
            'type' => $this->lookup->text($request->get('type')),
            'is_ppn' => $request->get('is_ppn'),
            'is_pph23' => $request->get('is_pph23'),
            'date_from' => $this->lookup->text($request->get('date_from')),
            'date_to' => $this->lookup->text($request->get('date_to')),
            'due_date_from' => $this->lookup->text($request->get('due_date_from')),
            'due_date_to' => $this->lookup->text($request->get('due_date_to')),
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
            'invoice_item_id' => $request->get('invoice_item_id'),
            'invoice_id' => $request->get('invoice_id'),
            'description' => $this->lookup->text($request->get('description')),
            'q' => $this->lookup->text($request->get('q')),
            'search' => $this->lookup->text($request->get('search')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatInvoice(Invoice $invoice, bool $includeRelations): array
    {
        $status = $this->paymentStatus($invoice);
        $ppnAmount = $this->ppnAmount($invoice);

        $data = [
            'id' => $invoice->id,
            'po_id' => $invoice->po_id,
            'po_number' => $invoice->po?->po_number,
            'po_date' => $invoice->po?->po_date?->format('Y-m-d'),
            'customer_id' => $invoice->po?->customer_id,
            'customer_name' => $invoice->po?->customer?->nama_customer,
            'supplier_id' => $invoice->po?->supplier_id,
            'supplier_name' => $invoice->po?->supplier?->supplier_name,
            'department_id' => $invoice->po?->po_source,
            'department_name' => $invoice->po?->poSource?->nama,
            'company_id' => $invoice->company_id,
            'company_name' => $invoice->company?->nama,
            'bank_account_id' => $invoice->bank_account_id,
            'bank_account_name' => $invoice->bankAccount?->account_name,
            'bank_account_number' => $invoice->bankAccount?->account_number,
            'tax_attribute_id' => $invoice->tax_attribute_id,
            'invoice_no' => $invoice->invoice_no,
            'type' => $invoice->type,
            'dp_percentage' => $invoice->dp_percentage,
            'dp_amount' => $invoice->dp_amount,
            'discount_amount' => $invoice->discount_amount,
            'discount_percentage' => $invoice->discount_percentage,
            'due_date' => $invoice->due_date?->format('Y-m-d'),
            'invoice_date' => $invoice->created_at?->toDateString(),
            'notes' => $invoice->notes,
            'is_ppn' => (bool) $invoice->is_ppn,
            'tax_rate_value' => $invoice->tax_rate_value,
            'ppn_amount' => $ppnAmount,
            'is_pph23' => (bool) $invoice->is_pph23,
            'pph23_rate' => $invoice->pph23_rate,
            'pph23_amount' => $invoice->pph23_amount,
            'grand_total' => $invoice->grand_total,
            'total_paid' => $invoice->total_paid,
            'unpaid_balance' => $invoice->unpaid_balance,
            'payment_status' => $status,
            'payment_status_label' => self::STATUS_LABELS[$status] ?? $status,
            'is_overdue' => $invoice->due_date !== null
                && $invoice->due_date->isPast()
                && (float) $invoice->unpaid_balance > 0,
            'upload_token' => $invoice->upload_token,
            'sign_token' => $invoice->sign_token,
            'signed_by' => $invoice->signed_by,
            'signed_at' => $invoice->signed_at?->toIso8601String(),
            'closed_at' => $invoice->closed_at?->toIso8601String(),
            'final_invoice_id' => $invoice->final_invoice_id,
            'final_invoice_no' => $invoice->finalInvoice?->invoice_no,
            'items_count' => $invoice->items_count !== null ? (int) $invoice->items_count : null,
            'payment_logs_count' => $invoice->payment_logs_count !== null ? (int) $invoice->payment_logs_count : null,
            'created_at' => $invoice->created_at?->toIso8601String(),
            'updated_at' => $invoice->updated_at?->toIso8601String(),
        ];

        if ($includeRelations) {
            $data['items'] = $invoice->items->map(fn (Model $item) => [
                'id' => $item->id,
                'description' => $item->description,
                'netto' => $item->netto,
                'qty' => $item->qty,
                'price' => $item->price,
                'subtotal' => $item->subtotal,
            ])->values()->all();

            $data['payment_logs'] = $invoice->paymentLogs->map(fn (Model $log) => [
                'id' => $log->id,
                'amount_paid' => $log->amount_paid,
                'evidence_file' => $log->evidence_file !== null,
                'notes' => $log->notes,
                'verified' => $log->verified_at !== null,
                'verified_at' => $log->verified_at?->toIso8601String(),
                'created_at' => $log->created_at?->toIso8601String(),
            ])->values()->all();
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatItem(InvoiceItem $item): array
    {
        return [
            'id' => $item->id,
            'invoice_id' => $item->invoice_id,
            'invoice_no' => $item->invoice?->invoice_no,
            'invoice_type' => $item->invoice?->type,
            'po_id' => $item->invoice?->po_id,
            'po_number' => $item->invoice?->po?->po_number,
            'company_id' => $item->invoice?->company_id,
            'company_name' => $item->invoice?->company?->nama,
            'invoice_grand_total' => $item->invoice?->grand_total,
            'invoice_unpaid_balance' => $item->invoice?->unpaid_balance,
            'description' => $item->description,
            'display_description' => $item->getDisplayDescriptionAttribute(),
            'netto' => $item->netto,
            'qty' => $item->qty,
            'price' => $item->price,
            'subtotal' => $item->subtotal,
            'created_at' => $item->created_at?->toIso8601String(),
            'updated_at' => $item->updated_at?->toIso8601String(),
        ];
    }

    private function paymentStatus(Invoice $invoice): string
    {
        if ($invoice->type === 'PROFORMA' && $invoice->closed_at !== null) {
            return 'converted';
        }

        if ((float) $invoice->unpaid_balance <= 0 && (float) $invoice->grand_total > 0) {
            return 'paid';
        }

        if ((float) $invoice->total_paid > 0) {
            return 'partial';
        }

        return 'unpaid';
    }

    private function statusExpression(): string
    {
        return "CASE WHEN t_invoices.type = 'PROFORMA' AND t_invoices.closed_at IS NOT NULL THEN 'converted' "
            ."WHEN COALESCE(t_invoices.unpaid_balance, 0) <= 0 AND COALESCE(t_invoices.grand_total, 0) > 0 THEN 'paid' "
            ."WHEN COALESCE(t_invoices.total_paid, 0) > 0 THEN 'partial' ELSE 'unpaid' END";
    }

    private function ppnAmount(Invoice $invoice): float
    {
        $rate = (float) $invoice->tax_rate_value;

        if (! $invoice->is_ppn || $rate <= 0) {
            return 0.0;
        }

        return round(((float) $invoice->grand_total + (float) $invoice->pph23_amount) * $rate / (100 + $rate), 2);
    }
}
