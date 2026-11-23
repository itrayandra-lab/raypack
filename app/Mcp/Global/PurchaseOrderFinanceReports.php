<?php

namespace App\Mcp\Global;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;

/**
 * Server-side financial reports for Purchase Order In.
 *
 * All money is derived from t_purchase_orders and t_invoices. A "billable"
 * invoice is FINAL or an OPEN PROFORMA (closed_at IS NULL). Closed proformas
 * are excluded because their DP has already been allocated to the FINAL
 * invoice by InvoiceService.
 */
class PurchaseOrderFinanceReports
{
    public const REPORTS = [
        'summary',
        'without_invoice',
        'without_proforma',
        'proforma_without_invoice',
        'outstanding_billing',
        'partial_invoice',
        'invoice_tracking',
        'invoice_history',
        'po_aging',
        'overdue_po',
        'outstanding_per_supplier',
        'outstanding_per_department',
        'supplier_transaction_summary',
        'department_transaction_summary',
        'financial_report',
        'monthly_comparison',
        'invoice_over_po',
        'duplicate_invoice',
        'invoice_without_po_reference',
        'proforma_vs_invoice',
        'cancelled_po',
        'completed_without_invoice',
        'outstanding_priority',
    ];

    public const ALIASES = [
        'po_summary' => 'summary',
        'po_summary_report' => 'summary',
        'po_belum_invoice' => 'without_invoice',
        'po_without_invoice' => 'without_invoice',
        'po_tanpa_proforma' => 'without_proforma',
        'po_without_proforma' => 'without_proforma',
        'proforma_belum_invoice' => 'proforma_without_invoice',
        'outstanding_billing_report' => 'outstanding_billing',
        'partial_invoice_report' => 'partial_invoice',
        'invoice_tracking_report' => 'invoice_tracking',
        'po_invoice_history' => 'invoice_history',
        'po_aging_report' => 'po_aging',
        'overdue_po_report' => 'overdue_po',
        'outstanding_per_supplier_report' => 'outstanding_per_supplier',
        'outstanding_per_department_report' => 'outstanding_per_department',
        'supplier_summary' => 'supplier_transaction_summary',
        'department_summary' => 'department_transaction_summary',
        'po_financial_report' => 'financial_report',
        'po_monthly_comparison' => 'monthly_comparison',
        'invoice_over_po_detection' => 'invoice_over_po',
        'duplicate_invoice_detection' => 'duplicate_invoice',
        'po_without_invoice_reference' => 'invoice_without_po_reference',
        'proforma_vs_invoice_comparison' => 'proforma_vs_invoice',
        'cancelled_po_monitoring' => 'cancelled_po',
        'completed_po_without_invoice' => 'completed_without_invoice',
        'outstanding_priority_report' => 'outstanding_priority',
    ];

    private const BUCKETS = ['0-7', '8-30', '31-60', '61-90', '90+'];

    private const STATUS_CODES = [
        'draft' => ['DRAFT_PO'],
        'pending' => ['PENDING_PO'],
        'confirmed' => ['CONFIRM_PO'],
        'process' => ['PROCESS_PO', 'SENT_PO'],
        'sent' => ['SENT_PO'],
        'done' => ['DONE_PO'],
        'completed' => ['DONE_PO'],
        'cancel' => ['CANCELED_PO', 'CANCEL_PO'],
        'cancelled' => ['CANCELED_PO', 'CANCEL_PO'],
    ];

    public function __construct(private readonly GlobalPagination $pagination)
    {
        //
    }

    public function resolveReport(mixed $value): ?string
    {
        $report = strtolower(trim((string) $value));

        if ($report === '') {
            return 'summary';
        }

        if (in_array($report, self::REPORTS, true)) {
            return $report;
        }

        return self::ALIASES[$report] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function build(string $report, Request $request): array
    {
        $report = $this->resolveReport($report) ?? 'summary';
        $filters = $this->filters($request);
        $asOf = $filters['as_of_date'];
        $period = $filters['period'];

        $payload = match ($report) {
            'summary' => $this->summary($request, $filters),
            'without_invoice' => $this->poRows($request, $filters, function (Builder $query): void {
                $query->whereRaw('COALESCE(inv.billable_count, 0) = 0');
            }, 'po_date', 'desc'),
            'without_proforma' => $this->poRows($request, $filters, function (Builder $query): void {
                $query->whereRaw('COALESCE(inv.proforma_count, 0) = 0');
            }, 'po_date', 'desc'),
            'proforma_without_invoice' => $this->invoiceRows($request, $filters, function (Builder $query): void {
                $query->where('i.type', 'PROFORMA')->whereNull('i.closed_at');
            }, 'i.created_at', 'desc'),
            'outstanding_billing' => $this->poRows($request, $filters, function (Builder $query): void {
                $query->whereRaw('COALESCE(inv.outstanding_amount, 0) > 0');
            }, 'outstanding_amount', 'desc'),
            'partial_invoice' => $this->poRows($request, $filters, function (Builder $query): void {
                $query->whereRaw('COALESCE(inv.billable_count, 0) > 0')
                    ->whereRaw('COALESCE(inv.billable_amount, 0) < COALESCE(po.grand_total, 0)');
            }, 'unbilled_amount', 'desc'),
            'invoice_tracking' => $this->poRows($request, $filters, null, 'po_date', 'desc'),
            'invoice_history' => $this->invoiceRows($request, $filters, null, 'i.created_at', 'desc'),
            'po_aging' => $this->aging($request, $filters),
            'overdue_po' => $this->poRows($request, $filters, function (Builder $query) use ($filters): void {
                $query->whereRaw($this->ageExpression($filters['as_of_date']).' >= ?', [$filters['overdue_days']]);
            }, 'age_days', 'desc'),
            'outstanding_per_supplier' => $this->grouped($request, $filters, 'supplier', 'outstanding_amount'),
            'outstanding_per_department' => $this->grouped($request, $filters, 'department', 'outstanding_amount'),
            'supplier_transaction_summary' => $this->grouped($request, $filters, 'supplier', 'po_amount'),
            'department_transaction_summary' => $this->grouped($request, $filters, 'department', 'po_amount'),
            'financial_report' => $this->grouped($request, $filters, $period, 'po_date'),
            'monthly_comparison' => $this->grouped($request, $filters, 'month', 'po_date'),
            'invoice_over_po' => $this->poRows($request, $filters, function (Builder $query): void {
                $query->whereRaw('COALESCE(inv.billable_amount, 0) > COALESCE(po.grand_total, 0)');
            }, 'over_invoice_amount', 'desc'),
            'duplicate_invoice' => $this->duplicateInvoice($request, $filters),
            'invoice_without_po_reference' => $this->invoiceRows($request, $filters, function (Builder $query): void {
                $query->whereNull('i.po_id');
            }, 'i.created_at', 'desc'),
            'proforma_vs_invoice' => $this->proformaVsInvoice($request, $filters),
            'cancelled_po' => $this->poRows($request, $filters, function (Builder $query): void {
                $query->whereIn('st.code', ['CANCELED_PO', 'CANCEL_PO'])
                    ->whereRaw('COALESCE(inv.invoice_count_all, 0) > 0');
            }, 'po_date', 'desc'),
            'completed_without_invoice' => $this->poRows($request, $filters, function (Builder $query): void {
                $query->where('st.code', 'DONE_PO')
                    ->whereRaw('COALESCE(inv.billable_count, 0) = 0');
            }, 'po_date', 'desc'),
            'outstanding_priority' => $this->poRows($request, $filters, function (Builder $query): void {
                $query->whereRaw('COALESCE(inv.outstanding_amount, 0) > 0');
            }, 'priority_score', 'desc'),
        };

        if (isset($payload['error'])) {
            return $payload;
        }

        $payload['meta'] = array_merge($payload['meta'] ?? [], [
            'report' => $report,
            'as_of_date' => $asOf,
            'period' => $period,
            'overdue_days' => $filters['overdue_days'],
            'prices_visible' => true,
            'generated_at' => Carbon::now()->toIso8601String(),
            'filters' => $filters,
        ]);

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Request $request, array $filters): array
    {
        $query = $this->basePoQuery($filters);
        $group = strtolower((string) ($filters['group_by'] ?? ''));

        $groups = [
            'supplier' => ['s.id', 's.supplier_name', 'm_supplier', 'supplier_name'],
            'department' => ['src.id', 'src.nama', 'm_company', 'nama'],
            'customer' => ['c.id', 'c.nama_customer', 'm_customer', 'nama_customer'],
            'status' => ['st.id', 'st.name', 'm_attribute', 'name'],
        ];

        if ($group !== '' && ! isset($groups[$group])) {
            return ['error' => 'Unsupported group_by for report=summary. Use supplier, department, customer, or status.'];
        }

        $query->select([]);
        $query->reorder();

        $query->selectRaw('COUNT(*) as po_count')
            ->selectRaw('COALESCE(SUM(po.grand_total), 0) as po_amount')
            ->selectRaw('COALESCE(SUM(inv.billable_amount), 0) as invoice_amount')
            ->selectRaw('COALESCE(SUM(inv.paid_amount), 0) as paid_amount')
            ->selectRaw('COALESCE(SUM(inv.outstanding_amount), 0) as outstanding_amount')
            ->selectRaw('COALESCE(SUM(GREATEST(COALESCE(po.grand_total, 0) - COALESCE(inv.billable_amount, 0), 0)), 0) as unbilled_amount')
            ->selectRaw('COALESCE(SUM(GREATEST(COALESCE(inv.billable_amount, 0) - COALESCE(po.grand_total, 0), 0)), 0) as over_invoice_amount');

        if ($group === '') {
            $row = $query->first();

            return [
                'data' => [$this->formatSummaryRow($row)],
                'meta' => ['total' => 1, 'returned' => 1],
            ];
        }

        [$keyColumn, , $labelTable, $labelColumn] = $groups[$group];
        $rows = $query
            ->addSelect(DB::raw($keyColumn.' as group_key'))
            ->groupBy($keyColumn)
            ->orderByDesc('outstanding_amount')
            ->limit($this->maxRows())
            ->get();

        $labels = $this->labels($labelTable, $labelColumn, $rows->pluck('group_key')->all());

        return $this->groupedPayload($rows, $labels, $request, $group);
    }

    /**
     * @param  callable(Builder): void|null  $extra
     * @return array<string, mixed>
     */
    private function poRows(Request $request, array $filters, ?callable $extra, string $orderColumn, string $orderDirection): array
    {
        $query = $this->basePoQuery($filters);

        if ($extra !== null) {
            $extra($query);
        }

        if ($orderColumn === 'priority_score') {
            $query->orderByDesc('outstanding_amount')
                ->orderByDesc('age_days');
        } else {
            $query->orderBy($orderColumn, $orderDirection);
        }

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return ['error' => $window['error']];
        }

        $paginator = $query->paginate($window['per_page'], ['*'], 'page', $window['page']);

        return [
            'data' => collect($paginator->items())->map(fn ($row) => $this->formatPoRow($row, $filters))->all(),
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]),
        ];
    }

    /**
     * @param  callable(Builder): void|null  $extra
     * @return array<string, mixed>
     */
    private function invoiceRows(Request $request, array $filters, ?callable $extra, string $orderColumn, string $orderDirection): array
    {
        $query = $this->invoiceQuery($filters);

        if ($extra !== null) {
            $extra($query);
        }

        $query->orderBy($orderColumn, $orderDirection);

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return ['error' => $window['error']];
        }

        $paginator = $query->paginate($window['per_page'], ['*'], 'page', $window['page']);

        return [
            'data' => collect($paginator->items())->map(fn ($row) => $this->formatInvoiceRow($row))->all(),
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aging(Request $request, array $filters): array
    {
        $age = $this->ageExpression($filters['as_of_date']);
        $bucket = "CASE WHEN {$age} <= 7 THEN '0-7' WHEN {$age} <= 30 THEN '8-30' WHEN {$age} <= 60 THEN '31-60' WHEN {$age} <= 90 THEN '61-90' ELSE '90+' END";

        $query = $this->basePoQuery($filters);
        $query->select([]);
        $query->reorder();

        $rows = $query
            ->selectRaw($bucket.' as group_key')
            ->selectRaw('COUNT(*) as po_count')
            ->selectRaw('COALESCE(SUM(po.grand_total), 0) as po_amount')
            ->selectRaw('COALESCE(SUM(inv.outstanding_amount), 0) as outstanding_amount')
            ->selectRaw('COALESCE(SUM(GREATEST(COALESCE(po.grand_total, 0) - COALESCE(inv.billable_amount, 0), 0)), 0) as unbilled_amount')
            ->groupBy('group_key')
            ->get()
            ->keyBy('group_key');

        $data = [];

        foreach (self::BUCKETS as $bucketName) {
            $row = $rows->get($bucketName);

            $data[] = [
                'key' => $bucketName,
                'label' => $bucketName === '90+' ? '> 90 hari' : $bucketName.' hari',
                'po_count' => (int) ($row->po_count ?? 0),
                'po_amount' => $this->money($row->po_amount ?? 0),
                'outstanding_amount' => $this->money($row->outstanding_amount ?? 0),
                'unbilled_amount' => $this->money($row->unbilled_amount ?? 0),
            ];
        }

        return [
            'data' => $data,
            'meta' => ['total' => count($data), 'returned' => count($data), 'buckets' => self::BUCKETS],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function grouped(Request $request, array $filters, string $group, string $order): array
    {
        $groups = [
            'supplier' => [
                'expression' => 's.id',
                'label_table' => 'm_supplier',
                'label_column' => 'supplier_name',
                'sort' => 'outstanding_amount',
            ],
            'department' => [
                'expression' => 'src.id',
                'label_table' => 'm_company',
                'label_column' => 'nama',
                'sort' => 'outstanding_amount',
            ],
            'status' => [
                'expression' => 'st.code',
                'label_table' => 'm_attribute',
                'label_column' => 'name',
                'label_key' => 'code',
                'sort' => 'po_amount',
            ],
            'customer' => [
                'expression' => 'c.id',
                'label_table' => 'm_customer',
                'label_column' => 'nama_customer',
                'sort' => 'po_amount',
            ],
            'day' => ['expression' => "DATE_FORMAT(po.po_date, '%Y-%m-%d')", 'sort' => 'group_key'],
            'week' => ['expression' => "DATE_FORMAT(po.po_date, '%x-W%v')", 'sort' => 'group_key'],
            'month' => ['expression' => "DATE_FORMAT(po.po_date, '%Y-%m')", 'sort' => 'group_key'],
            'year' => ['expression' => 'YEAR(po.po_date)', 'sort' => 'group_key'],
        ];

        if (! isset($groups[$group])) {
            return ['error' => 'Unsupported period or group_by value.'];
        }

        $spec = $groups[$group];
        $sort = $spec['sort'] ?? 'group_key';
        $expression = $spec['expression'];
        $query = $this->basePoQuery($filters);
        $query->select([]);
        $query->reorder();

        $rows = $query
            ->selectRaw($expression.' as group_key')
            ->selectRaw('COUNT(*) as po_count')
            ->selectRaw('COALESCE(SUM(po.grand_total), 0) as po_amount')
            ->selectRaw('COALESCE(SUM(inv.billable_amount), 0) as invoice_amount')
            ->selectRaw('COALESCE(SUM(inv.paid_amount), 0) as paid_amount')
            ->selectRaw('COALESCE(SUM(inv.outstanding_amount), 0) as outstanding_amount')
            ->selectRaw('COALESCE(SUM(GREATEST(COALESCE(po.grand_total, 0) - COALESCE(inv.billable_amount, 0), 0)), 0) as unbilled_amount')
            ->groupBy('group_key')
            ->orderBy($sort, $sort === 'group_key' ? 'asc' : 'desc')
            ->limit($this->maxRows())
            ->get();

        $labels = isset($spec['label_table'])
            ? $this->labels($spec['label_table'], $spec['label_column'], $rows->pluck('group_key')->all(), $spec['label_key'] ?? 'id')
            : [];

        return $this->groupedPayload($rows, $labels, $request, $group);
    }

    /**
     * @return array<string, mixed>
     */
    private function duplicateInvoice(Request $request, array $filters): array
    {
        $query = DB::table('t_invoices as i')
            ->leftJoin('t_purchase_orders as po', 'po.id', '=', 'i.po_id')
            ->leftJoin('m_supplier as s', 's.id', '=', 'po.supplier_id')
            ->select([
                'i.invoice_no',
                DB::raw('COUNT(*) as duplicate_count'),
                DB::raw('GROUP_CONCAT(i.id ORDER BY i.id) as invoice_ids'),
                DB::raw('GROUP_CONCAT(DISTINCT po.po_number) as po_numbers'),
                DB::raw('GROUP_CONCAT(DISTINCT i.type) as invoice_types'),
                DB::raw('COALESCE(SUM(i.grand_total), 0) as total_amount'),
            ])
            ->whereNotNull('i.invoice_no')
            ->where('i.invoice_no', '!=', '')
            ->groupBy('i.invoice_no')
            ->having('duplicate_count', '>', 1)
            ->orderByDesc('duplicate_count');

        $this->applyDateFilter($query, 'i.created_at', $filters);
        $this->applySimpleInvoiceFilters($query, $filters);

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return ['error' => $window['error']];
        }

        $paginator = $query->paginate($window['per_page'], ['*'], 'page', $window['page']);

        return [
            'data' => collect($paginator->items())->map(fn ($row) => [
                'invoice_no' => $row->invoice_no,
                'duplicate_count' => (int) $row->duplicate_count,
                'invoice_ids' => array_values(array_filter(explode(',', (string) $row->invoice_ids))),
                'po_numbers' => array_values(array_filter(explode(',', (string) $row->po_numbers))),
                'invoice_types' => array_values(array_filter(explode(',', (string) $row->invoice_types))),
                'total_amount' => $this->money($row->total_amount),
            ])->all(),
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function proformaVsInvoice(Request $request, array $filters): array
    {
        $query = DB::table('t_invoices as pi')
            ->join('t_invoices as final', 'final.id', '=', 'pi.final_invoice_id')
            ->leftJoin('t_purchase_orders as po', 'po.id', '=', 'pi.po_id')
            ->leftJoin('m_supplier as s', 's.id', '=', 'po.supplier_id')
            ->leftJoin('m_company as src', 'src.id', '=', 'po.po_source')
            ->select([
                'pi.id as proforma_id',
                'pi.invoice_no as proforma_no',
                'pi.grand_total as proforma_amount',
                'pi.dp_amount',
                'final.id as final_id',
                'final.invoice_no as final_no',
                'final.grand_total as final_amount',
                'final.total_paid as final_paid',
                'final.unpaid_balance as final_outstanding',
                'po.id as po_id',
                'po.po_number',
                'po.po_date',
                's.supplier_name',
                'src.nama as department_name',
                DB::raw('COALESCE(final.grand_total, 0) - COALESCE(pi.grand_total, 0) as amount_difference'),
            ])
            ->where('pi.type', 'PROFORMA')
            ->whereNotNull('pi.final_invoice_id')
            ->orderByDesc('pi.created_at');

        $this->applyPoFilterColumns($query, $filters);
        $this->applyDateFilter($query, 'po.po_date', $filters);

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return ['error' => $window['error']];
        }

        $paginator = $query->paginate($window['per_page'], ['*'], 'page', $window['page']);

        return [
            'data' => collect($paginator->items())->map(fn ($row) => [
                'proforma_id' => $row->proforma_id,
                'proforma_no' => $row->proforma_no,
                'proforma_amount' => $this->money($row->proforma_amount),
                'dp_amount' => $this->money($row->dp_amount),
                'final_id' => $row->final_id,
                'final_no' => $row->final_no,
                'final_amount' => $this->money($row->final_amount),
                'final_paid' => $this->money($row->final_paid),
                'final_outstanding' => $this->money($row->final_outstanding),
                'amount_difference' => $this->money($row->amount_difference),
                'po_id' => $row->po_id,
                'po_number' => $row->po_number,
                'po_date' => $this->date($row->po_date),
                'supplier_name' => $row->supplier_name,
                'department_name' => $row->department_name,
            ])->all(),
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'note' => 'Proforma amount is the DP; difference vs final is informational, not an error by itself.',
            ]),
        ];
    }

    private function basePoQuery(array $filters): Builder
    {
        $age = $this->ageExpression($filters['as_of_date']);
        $bucket = "CASE WHEN {$age} <= 7 THEN '0-7' WHEN {$age} <= 30 THEN '8-30' WHEN {$age} <= 60 THEN '31-60' WHEN {$age} <= 90 THEN '61-90' ELSE '90+' END";

        $query = DB::table('t_purchase_orders as po')
            ->leftJoin('m_customer as c', 'c.id', '=', 'po.customer_id')
            ->leftJoin('m_supplier as s', 's.id', '=', 'po.supplier_id')
            ->leftJoin('m_company as src', 'src.id', '=', 'po.po_source')
            ->leftJoin('m_attribute as st', 'st.id', '=', 'po.status_order_id')
            ->leftJoinSub($this->invoiceAggregate(), 'inv', fn (Builder $join) => $join->on('inv.po_id', '=', 'po.id'))
            ->where('po.type', 'in')
            ->select([
                'po.id',
                'po.po_number',
                'po.order_number',
                'po.po_date',
                'po.grand_total as po_amount',
                'po.customer_id',
                'c.nama_customer as customer_name',
                'po.supplier_id',
                's.supplier_name',
                's.supplier_code',
                'po.po_source as department_id',
                'src.nama as department_name',
                'po.status_order_id',
                'st.name as status_name',
                'st.code as status_code',
                DB::raw('COALESCE(inv.invoice_count_all, 0) as invoice_count_all'),
                DB::raw('COALESCE(inv.billable_count, 0) as billable_count'),
                DB::raw('COALESCE(inv.final_count, 0) as final_count'),
                DB::raw('COALESCE(inv.proforma_count, 0) as proforma_count'),
                DB::raw('COALESCE(inv.open_proforma_count, 0) as open_proforma_count'),
                DB::raw('COALESCE(inv.billable_amount, 0) as billable_amount'),
                DB::raw('COALESCE(inv.paid_amount, 0) as paid_amount'),
                DB::raw('COALESCE(inv.outstanding_amount, 0) as outstanding_amount'),
                DB::raw('GREATEST(COALESCE(po.grand_total, 0) - COALESCE(inv.billable_amount, 0), 0) as unbilled_amount'),
                DB::raw('GREATEST(COALESCE(inv.billable_amount, 0) - COALESCE(po.grand_total, 0), 0) as over_invoice_amount'),
                'inv.earliest_unpaid_due_date',
                DB::raw($age.' as age_days'),
                DB::raw($bucket.' as aging_bucket'),
                DB::raw($this->billingStatusExpression().' as billing_status'),
                DB::raw("(SELECT i2.invoice_no FROM t_invoices i2 WHERE i2.po_id = po.id ORDER BY i2.created_at DESC, i2.id DESC LIMIT 1) as latest_invoice_no"),
                DB::raw("(SELECT i2.type FROM t_invoices i2 WHERE i2.po_id = po.id ORDER BY i2.created_at DESC, i2.id DESC LIMIT 1) as latest_invoice_type"),
                DB::raw("(SELECT i2.due_date FROM t_invoices i2 WHERE i2.po_id = po.id ORDER BY i2.created_at DESC, i2.id DESC LIMIT 1) as latest_due_date"),
                DB::raw("(SELECT CASE WHEN i2.type = 'PROFORMA' AND i2.closed_at IS NOT NULL THEN 'converted' WHEN COALESCE(i2.unpaid_balance, 0) <= 0 THEN 'paid' WHEN COALESCE(i2.total_paid, 0) > 0 THEN 'partial' ELSE 'unpaid' END FROM t_invoices i2 WHERE i2.po_id = po.id ORDER BY i2.created_at DESC, i2.id DESC LIMIT 1) as latest_invoice_status"),
                DB::raw('GREATEST(COALESCE(inv.outstanding_amount, 0), 0) + GREATEST(COALESCE(po.grand_total, 0) - COALESCE(inv.billable_amount, 0), 0) as priority_score'),
            ]);

        $this->applyPoFilterColumns($query, $filters);
        $this->applyDateFilter($query, 'po.po_date', $filters);
        $this->applyStatusFilter($query, $filters['status']);

        return $query;
    }

    private function invoiceAggregate(): Builder
    {
        return DB::table('t_invoices')
            ->select([
                'po_id',
                DB::raw('COUNT(*) as invoice_count_all'),
                DB::raw("SUM(CASE WHEN type = 'FINAL' OR (type = 'PROFORMA' AND closed_at IS NULL) THEN 1 ELSE 0 END) as billable_count"),
                DB::raw("SUM(CASE WHEN type = 'FINAL' THEN 1 ELSE 0 END) as final_count"),
                DB::raw("SUM(CASE WHEN type = 'PROFORMA' THEN 1 ELSE 0 END) as proforma_count"),
                DB::raw("SUM(CASE WHEN type = 'PROFORMA' AND closed_at IS NULL THEN 1 ELSE 0 END) as open_proforma_count"),
                DB::raw("SUM(CASE WHEN type = 'FINAL' OR (type = 'PROFORMA' AND closed_at IS NULL) THEN COALESCE(grand_total, 0) ELSE 0 END) as billable_amount"),
                DB::raw("SUM(CASE WHEN type = 'FINAL' OR (type = 'PROFORMA' AND closed_at IS NULL) THEN COALESCE(total_paid, 0) ELSE 0 END) as paid_amount"),
                DB::raw("SUM(CASE WHEN type = 'FINAL' OR (type = 'PROFORMA' AND closed_at IS NULL) THEN COALESCE(unpaid_balance, 0) ELSE 0 END) as outstanding_amount"),
                DB::raw("MIN(CASE WHEN (type = 'FINAL' OR (type = 'PROFORMA' AND closed_at IS NULL)) AND COALESCE(unpaid_balance, 0) > 0 THEN due_date END) as earliest_unpaid_due_date"),
            ])
            ->groupBy('po_id');
    }

    private function invoiceQuery(array $filters): Builder
    {
        $query = DB::table('t_invoices as i')
            ->leftJoin('t_purchase_orders as po', 'po.id', '=', 'i.po_id')
            ->leftJoin('m_supplier as s', 's.id', '=', 'po.supplier_id')
            ->leftJoin('m_company as src', 'src.id', '=', 'po.po_source')
            ->leftJoin('t_invoices as final', 'final.id', '=', 'i.final_invoice_id')
            ->select([
                'i.id',
                'i.po_id',
                'po.po_number',
                'po.po_date',
                'i.invoice_no',
                'i.type as invoice_type',
                'i.grand_total',
                'i.total_paid',
                'i.unpaid_balance',
                'i.due_date',
                'i.closed_at',
                'i.final_invoice_id',
                'final.invoice_no as final_invoice_no',
                's.supplier_name',
                'src.nama as department_name',
                DB::raw("CASE WHEN i.type = 'PROFORMA' AND i.closed_at IS NOT NULL THEN 'converted' WHEN COALESCE(i.unpaid_balance, 0) <= 0 THEN 'paid' WHEN COALESCE(i.total_paid, 0) > 0 THEN 'partial' ELSE 'unpaid' END as invoice_status"),
            ])
            ->where(function (Builder $query): void {
                $query->whereNull('po.id')->orWhere('po.type', 'in');
            });

        $this->applyPoFilterColumns($query, $filters);
        $this->applyDateFilter($query, 'po.po_date', $filters);
        $this->applyStatusFilter($query, $filters['status']);

        return $query;
    }

    private function applyPoFilterColumns(Builder $query, array $filters): void
    {
        foreach ([
            'supplier_id' => 'po.supplier_id',
            'customer_id' => 'po.customer_id',
            'department_id' => 'po.po_source',
            'brand_id' => 'po.brand_id',
        ] as $parameter => $column) {
            if ($filters[$parameter] !== null) {
                $query->where($column, $filters[$parameter]);
            }
        }

        if ($filters['po_number'] !== null) {
            $query->where('po.po_number', 'like', $filters['po_number'].'%');
        }
    }

    private function applySimpleInvoiceFilters(Builder $query, array $filters): void
    {
        if ($filters['supplier_id'] !== null) {
            $query->where('s.id', $filters['supplier_id']);
        }

        if ($filters['department_id'] !== null) {
            $query->where('po.po_source', $filters['department_id']);
        }
    }

    private function applyStatusFilter(Builder $query, ?string $status): void
    {
        if ($status === null) {
            return;
        }

        $codes = self::STATUS_CODES[$status] ?? [$status];
        $query->whereIn('st.code', $codes);
    }

    private function applyDateFilter(Builder $query, string $column, array $filters): void
    {
        if ($filters['date_from'] !== null) {
            $query->whereDate($column, '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== null) {
            $query->whereDate($column, '<=', $filters['date_to']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return [
            'date_from' => $this->dateValue($request->get('date_from')),
            'date_to' => $this->dateValue($request->get('date_to')),
            'as_of_date' => $this->dateValue($request->get('as_of_date')) ?? Carbon::today()->toDateString(),
            'period' => $this->enum($request->get('period'), ['day', 'week', 'month', 'year'], 'month'),
            'group_by' => $this->text($request->get('group_by')),
            'supplier_id' => $this->integer($request->get('supplier_id')),
            'customer_id' => $this->integer($request->get('customer_id')),
            'brand_id' => $this->integer($request->get('brand_id')),
            'department_id' => $this->integer($request->get('department_id') ?? $request->get('po_source')),
            'status' => $this->text($request->get('status')),
            'po_number' => $this->text($request->get('po_number')),
            'overdue_days' => max(1, min(3650, (int) ($request->get('overdue_days') ?: 30))),
        ];
    }

    private function billingStatusExpression(): string
    {
        return "CASE WHEN COALESCE(inv.billable_count, 0) = 0 THEN 'no_invoice' "
            ."WHEN COALESCE(inv.billable_amount, 0) < COALESCE(po.grand_total, 0) THEN 'partial' "
            ."WHEN COALESCE(inv.outstanding_amount, 0) > 0 THEN 'billed_unpaid' "
            ."ELSE 'billed_paid' END";
    }

    private function ageExpression(string $asOf): string
    {
        $date = $this->quoteDate($asOf);

        return "CASE WHEN COALESCE(inv.billable_count, 0) = 0 THEN DATEDIFF({$date}, po.po_date) "
            ."WHEN inv.earliest_unpaid_due_date IS NOT NULL THEN DATEDIFF({$date}, inv.earliest_unpaid_due_date) "
            .'ELSE 0 END';
    }

    /**
     * @param  iterable<object>  $rows
     * @param  array<string|int, string>  $labels
     * @return array<string, mixed>
     */
    private function groupedPayload(iterable $rows, array $labels, Request $request, string $group): array
    {
        $all = collect($rows)->values();
        $total = $all->count();
        $page = max(1, (int) $request->get('page', 1));
        $perPage = max(1, (int) $request->get('per_page', 10));
        $slice = $all->slice(($page - 1) * $perPage, $perPage)->values();

        return [
            'data' => $slice->map(function ($row) use ($labels): array {
                $key = $row->group_key;

                return [
                    'key' => $key,
                    'label' => $labels[$key] ?? ($key === null || $key === '' ? '(empty)' : (string) $key),
                    'po_count' => (int) $row->po_count,
                    'invoice_amount' => $this->money($row->invoice_amount),
                    'paid_amount' => $this->money($row->paid_amount ?? 0),
                    'outstanding_amount' => $this->money($row->outstanding_amount),
                    'unbilled_amount' => $this->money($row->unbilled_amount),
                ];
            })->all(),
            'meta' => [
                'total' => $total,
                'returned' => $slice->count(),
                'page' => $page,
                'per_page' => $perPage,
                'last_page' => (int) ceil($total / $perPage),
                'group' => $group,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSummaryRow(?object $row): array
    {
        return [
            'po_count' => (int) ($row->po_count ?? 0),
            'po_amount' => $this->money($row->po_amount ?? 0),
            'invoice_amount' => $this->money($row->invoice_amount ?? 0),
            'paid_amount' => $this->money($row->paid_amount ?? 0),
            'outstanding_amount' => $this->money($row->outstanding_amount ?? 0),
            'unbilled_amount' => $this->money($row->unbilled_amount ?? 0),
            'over_invoice_amount' => $this->money($row->over_invoice_amount ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPoRow(object $row, array $filters): array
    {
        return [
            'id' => (int) $row->id,
            'po_number' => $row->po_number,
            'po_date' => $this->date($row->po_date),
            'customer_name' => $row->customer_name,
            'supplier_name' => $row->supplier_name,
            'department_id' => $row->department_id,
            'department_name' => $row->department_name,
            'status_code' => $row->status_code,
            'status_name' => $row->status_name,
            'po_amount' => $this->money($row->po_amount),
            'invoice_count' => (int) $row->invoice_count_all,
            'billable_invoice_count' => (int) $row->billable_count,
            'final_invoice_count' => (int) $row->final_count,
            'proforma_count' => (int) $row->proforma_count,
            'open_proforma_count' => (int) $row->open_proforma_count,
            'invoice_amount' => $this->money($row->billable_amount),
            'paid_amount' => $this->money($row->paid_amount),
            'outstanding_amount' => $this->money($row->outstanding_amount),
            'unbilled_amount' => $this->money($row->unbilled_amount),
            'over_invoice_amount' => $this->money($row->over_invoice_amount),
            'age_days' => (int) $row->age_days,
            'aging_bucket' => $row->aging_bucket,
            'billing_status' => $row->billing_status,
            'latest_invoice_no' => $row->latest_invoice_no,
            'latest_invoice_type' => $row->latest_invoice_type,
            'latest_invoice_status' => $row->latest_invoice_status,
            'latest_due_date' => $this->date($row->latest_due_date),
            'earliest_unpaid_due_date' => $this->date($row->earliest_unpaid_due_date),
            'is_overdue' => (int) $row->age_days >= $filters['overdue_days'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatInvoiceRow(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'po_id' => $row->po_id === null ? null : (int) $row->po_id,
            'po_number' => $row->po_number,
            'po_date' => $this->date($row->po_date),
            'invoice_no' => $row->invoice_no,
            'invoice_type' => $row->invoice_type,
            'invoice_status' => $row->invoice_status,
            'grand_total' => $this->money($row->grand_total),
            'total_paid' => $this->money($row->total_paid),
            'unpaid_balance' => $this->money($row->unpaid_balance),
            'due_date' => $this->date($row->due_date),
            'closed_at' => $this->dateTime($row->closed_at),
            'final_invoice_id' => $row->final_invoice_id === null ? null : (int) $row->final_invoice_id,
            'final_invoice_no' => $row->final_invoice_no,
            'supplier_name' => $row->supplier_name,
            'department_name' => $row->department_name,
        ];
    }

    /**
     * @param  array<int, mixed>  $keys
     * @return array<string|int, string>
     */
    private function labels(string $table, string $column, array $keys, string $keyColumn = 'id'): array
    {
        $keys = array_values(array_filter($keys, fn ($key) => $key !== null && $key !== ''));

        if ($keys === []) {
            return [];
        }

        return DB::table($table)
            ->whereIn($keyColumn, $keys)
            ->pluck($column, $keyColumn)
            ->all();
    }

    private function money(mixed $value): float
    {
        return round((float) $value, 2);
    }

    private function date(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->toDateString();
    }

    private function dateTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->toIso8601String();
    }

    private function dateValue(mixed $value): ?string
    {
        $text = $this->text($value);

        if ($text === null || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $text)) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $text)->toDateString();
    }

    private function quoteDate(string $value): string
    {
        return "'".preg_replace('/[^0-9-]/', '', $value)."'";
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function integer(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private function enum(mixed $value, array $allowed, string $default): string
    {
        $value = strtolower((string) $this->text($value));

        return in_array($value, $allowed, true) ? $value : $default;
    }

    private function maxRows(): int
    {
        return max(1, (int) config('mcp.limits.max_rows', 250));
    }
}
