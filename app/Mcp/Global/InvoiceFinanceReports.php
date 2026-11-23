<?php

namespace App\Mcp\Global;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;

/**
 * Server-side finance/reporting for invoices.
 *
 * t_invoices has no status, customer/supplier, PPn amount, or invoice date
 * column, so every one of those values is derived here in SQL:
 * - invoice date = t_invoices.created_at
 * - customer/supplier = t_invoices.po_id -> t_purchase_orders
 * - PPn amount = (grand_total + pph23_amount) * rate / (100 + rate)
 * - status = document type (PROFORMA/FINAL) + derived payment status
 *
 * A "billable" invoice is FINAL or an OPEN proforma (closed_at IS NULL).
 * Closed proformas are excluded from money totals because their DP has
 * already been allocated to the FINAL invoice by InvoiceService.
 */
class InvoiceFinanceReports
{
    public const REPORTS = [
        'summary',
        'list_detail',
        'status_monitoring',
        'outstanding',
        'unpaid',
        'partial_payment',
        'overdue',
        'aging',
        'payment_history',
        'ppn_analysis',
        'pph23_analysis',
        'discount_analysis',
        'dp_analysis',
        'item_analysis',
        'proforma_final_tracking',
        'vs_po_comparison',
        'by_customer_supplier',
        'by_company_bank',
        'validation',
        'financial_report',
    ];

    public const ALIASES = [
        'invoice_summary' => 'summary',
        'ringkasan_invoice' => 'summary',
        'invoice_list' => 'list_detail',
        'invoice_detail' => 'list_detail',
        'daftar_invoice' => 'list_detail',
        'status_invoice' => 'status_monitoring',
        'invoice_status' => 'status_monitoring',
        'monitoring_invoice' => 'status_monitoring',
        'outstanding_invoice' => 'outstanding',
        'sisa_tagihan' => 'outstanding',
        'tagihan_belum_dibayar' => 'outstanding',
        'unpaid_invoice' => 'unpaid',
        'invoice_belum_bayar' => 'unpaid',
        'belum_bayar' => 'unpaid',
        'partial_invoice' => 'partial_payment',
        'pembayaran_sebagian' => 'partial_payment',
        'sebagian' => 'partial_payment',
        'overdue_invoice' => 'overdue',
        'invoice_jatuh_tempo' => 'overdue',
        'jatuh_tempo' => 'overdue',
        'invoice_aging' => 'aging',
        'umur_tagihan' => 'aging',
        'riwayat_pembayaran' => 'payment_history',
        'history_pembayaran' => 'payment_history',
        'ppn' => 'ppn_analysis',
        'analisis_ppn' => 'ppn_analysis',
        'pph23' => 'pph23_analysis',
        'pph_23' => 'pph23_analysis',
        'analisis_pph23' => 'pph23_analysis',
        'diskon' => 'discount_analysis',
        'discount' => 'discount_analysis',
        'analisis_diskon' => 'discount_analysis',
        'dp' => 'dp_analysis',
        'down_payment' => 'dp_analysis',
        'analisis_dp' => 'dp_analysis',
        'invoice_items' => 'item_analysis',
        'item_invoice' => 'item_analysis',
        'analisis_item' => 'item_analysis',
        'proforma_final' => 'proforma_final_tracking',
        'proforma_vs_invoice' => 'proforma_final_tracking',
        'tracking_proforma' => 'proforma_final_tracking',
        'invoice_vs_po' => 'vs_po_comparison',
        'perbandingan_invoice_po' => 'vs_po_comparison',
        'by_customer' => 'by_customer_supplier',
        'by_supplier' => 'by_customer_supplier',
        'invoice_per_customer' => 'by_customer_supplier',
        'invoice_per_supplier' => 'by_customer_supplier',
        'by_company' => 'by_company_bank',
        'by_bank' => 'by_company_bank',
        'invoice_per_company' => 'by_company_bank',
        'validasi_invoice' => 'validation',
        'duplicate_invoice' => 'validation',
        'invoice_validation' => 'validation',
        'invoice_financial_report' => 'financial_report',
        'laporan_keuangan_invoice' => 'financial_report',
        'daily_report' => 'financial_report',
        'weekly_report' => 'financial_report',
        'monthly_report' => 'financial_report',
        'yearly_report' => 'financial_report',
    ];

    private const BUCKETS = ['0-7', '8-30', '31-60', '61-90', '90+'];

    private const BILLABLE = "(i.type = 'FINAL' OR (i.type = 'PROFORMA' AND i.closed_at IS NULL))";

    /** Payment status is derived; t_invoices has no status column. */
    private const PAYMENT_STATUS = "CASE "
        ."WHEN i.type = 'PROFORMA' AND i.closed_at IS NOT NULL THEN 'converted' "
        ."WHEN COALESCE(i.unpaid_balance, 0) <= 0 AND COALESCE(i.grand_total, 0) > 0 THEN 'paid' "
        ."WHEN COALESCE(i.total_paid, 0) > 0 THEN 'partial' "
        ."ELSE 'unpaid' END";

    /** grand_total = base + PPN - PPh23, so PPN = (grand_total + PPh23) * rate / (100 + rate). */
    private const PPN_AMOUNT = "CASE WHEN i.is_ppn = 1 AND COALESCE(i.tax_rate_value, 0) > 0 "
        ."THEN ROUND((COALESCE(i.grand_total, 0) + COALESCE(i.pph23_amount, 0)) "
        ."* COALESCE(i.tax_rate_value, 0) / (100 + COALESCE(i.tax_rate_value, 0)), 2) "
        ."ELSE 0 END";

    private const STATUS_LABELS = [
        'paid' => 'LUNAS',
        'partial' => 'SEBAGIAN',
        'unpaid' => 'BELUM BAYAR',
        'converted' => 'PROFORMA -> FINAL',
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

        $payload = match ($report) {
            'summary' => $this->summary($request, $filters),
            'list_detail' => $this->detail($request, $filters),
            'status_monitoring' => $this->statusMonitoring($request, $filters),
            'outstanding' => $this->detail($request, $filters, function (Builder $query): void {
                $query->whereRaw('COALESCE(i.unpaid_balance, 0) > 0');
            }, 'unpaid_balance'),
            'unpaid' => $this->detail($request, $filters, function (Builder $query): void {
                $query->whereRaw('COALESCE(i.unpaid_balance, 0) > 0')
                    ->whereRaw('COALESCE(i.total_paid, 0) <= 0');
            }, 'unpaid_balance'),
            'partial_payment' => $this->detail($request, $filters, function (Builder $query): void {
                $query->whereRaw('COALESCE(i.total_paid, 0) > 0')
                    ->whereRaw('COALESCE(i.unpaid_balance, 0) > 0');
            }, 'unpaid_balance'),
            'overdue' => $this->overdue($request, $filters),
            'aging' => $this->aging($request, $filters),
            'payment_history' => $this->paymentHistory($request, $filters),
            'ppn_analysis' => $this->ppnAnalysis($request, $filters),
            'pph23_analysis' => $this->pph23Analysis($request, $filters),
            'discount_analysis' => $this->discountAnalysis($request, $filters),
            'dp_analysis' => $this->dpAnalysis($request, $filters),
            'item_analysis' => $this->itemAnalysis($request, $filters),
            'proforma_final_tracking' => $this->proformaFinalTracking($request, $filters),
            'vs_po_comparison' => $this->vsPoComparison($request, $filters),
            'by_customer_supplier' => $this->byCustomerSupplier($request, $filters),
            'by_company_bank' => $this->byCompanyBank($request, $filters),
            'validation' => $this->validation($request, $filters),
            'financial_report' => $this->financialReport($request, $filters),
        };

        if (isset($payload['error'])) {
            return $payload;
        }

        $payload['meta'] = array_merge($payload['meta'] ?? [], [
            'report' => $report,
            'as_of_date' => $filters['as_of_date'],
            'period' => $filters['period'],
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
        $group = strtolower((string) ($filters['group_by'] ?? ''));
        $groups = $this->groupSpecs();

        if ($group !== '' && ! isset($groups[$group])) {
            return ['error' => 'Unsupported group_by for report=summary. Use type, status, customer, supplier, company, bank, day, week, month, or year.'];
        }

        $query = $this->baseQuery($filters);
        $query->select([]);
        $query->reorder();
        $this->addMoneyAggregates($query);

        if ($group === '') {
            $row = $query->first();

            return [
                'data' => [$this->formatAggregate($row)],
                'meta' => ['total' => 1, 'returned' => 1],
            ];
        }

        $spec = $groups[$group];
        $query->selectRaw($spec['expression'].' as group_key')
            ->groupBy('group_key')
            ->orderByDesc('invoice_amount')
            ->limit($this->maxRows());

        $rows = $query->get();
        $labels = $this->labels($spec, $rows->pluck('group_key')->all());

        return $this->groupedPayload($rows, $labels, $request, $group, function (object $row) use ($labels): array {
            $key = $row->group_key;

            return array_merge([
                'key' => $key,
                'label' => $labels[$key] ?? ($key === null || $key === '' ? '(empty)' : (string) $key),
            ], $this->formatAggregate($row));
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Request $request, array $filters, ?callable $extra = null, string $order = 'created_at'): array
    {
        $query = $this->baseQuery($filters);

        if ($extra !== null) {
            $extra($query);
        }

        $query->orderBy($order === 'unpaid_balance' ? 'i.unpaid_balance' : 'i.created_at', 'desc')
            ->orderBy('i.id', 'desc');

        return $this->detailPayload($request, $query, $filters, true);
    }

    /**
     * @return array<string, mixed>
     */
    private function overdue(Request $request, array $filters): array
    {
        $query = $this->baseQuery($filters);
        $query->whereRaw('COALESCE(i.unpaid_balance, 0) > 0')
            ->whereNotNull('i.due_date')
            ->whereDate('i.due_date', '<', $filters['as_of_date']);

        if ($filters['overdue_days_explicit']) {
            $query->whereRaw('DATEDIFF(?, i.due_date) >= ?', [$filters['as_of_date'], $filters['overdue_days']]);
        }

        $query->orderBy('i.due_date', 'asc')->orderBy('i.id', 'desc');

        return $this->detailPayload($request, $query, $filters, true);
    }

    /**
     * @return array<string, mixed>
     */
    private function aging(Request $request, array $filters): array
    {
        $age = $this->ageExpression($filters['as_of_date']);
        $bucket = $this->bucketExpression($age);

        $query = $this->baseQuery($filters);
        $query->select([]);
        $query->reorder();
        $rows = $query->selectRaw($bucket.' as group_key')
            ->whereRaw('COALESCE(i.unpaid_balance, 0) > 0')
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
            ->selectRaw('COALESCE(SUM(i.total_paid), 0) as paid_amount')
            ->selectRaw('COALESCE(SUM(i.unpaid_balance), 0) as outstanding_amount')
            ->groupBy('group_key')
            ->get()
            ->keyBy('group_key');

        $data = [];

        foreach (self::BUCKETS as $name) {
            $row = $rows->get($name);

            $data[] = [
                'key' => $name,
                'label' => $name === '90+' ? '> 90 hari' : $name.' hari',
                'invoice_count' => (int) ($row->invoice_count ?? 0),
                'invoice_amount' => $this->money($row->invoice_amount ?? 0),
                'paid_amount' => $this->money($row->paid_amount ?? 0),
                'outstanding_amount' => $this->money($row->outstanding_amount ?? 0),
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
    private function statusMonitoring(Request $request, array $filters): array
    {
        $query = $this->baseQuery($filters, false);
        $query->select([]);
        $query->reorder();
        $rows = $query->selectRaw("CONCAT(i.type, ':', ".self::PAYMENT_STATUS.') as group_key')
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
            ->selectRaw('COALESCE(SUM(i.total_paid), 0) as paid_amount')
            ->selectRaw('COALESCE(SUM(i.unpaid_balance), 0) as outstanding_amount')
            ->groupBy('group_key')
            ->orderByDesc('invoice_count')
            ->limit($this->maxRows())
            ->get();

        return $this->groupedPayload($rows, [], $request, 'type_and_status', function (object $row): array {
            [$documentType, $status] = array_pad(explode(':', (string) $row->group_key, 2), 2, '');
            $status = (string) $status;

            return [
                'key' => $row->group_key,
                'label' => $documentType.' / '.(self::STATUS_LABELS[$status] ?? $status),
                'document_type' => $documentType,
                'payment_status' => $status,
                'payment_status_label' => self::STATUS_LABELS[$status] ?? $status,
                'invoice_count' => (int) $row->invoice_count,
                'invoice_amount' => $this->money($row->invoice_amount),
                'paid_amount' => $this->money($row->paid_amount),
                'outstanding_amount' => $this->money($row->outstanding_amount),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentHistory(Request $request, array $filters): array
    {
        $query = DB::table('t_payment_logs as pl')
            ->join('t_invoices as i', 'i.id', '=', 'pl.invoice_id')
            ->leftJoin('t_purchase_orders as po', 'po.id', '=', 'i.po_id')
            ->leftJoin('m_customer as c', 'c.id', '=', 'po.customer_id')
            ->leftJoin('m_supplier as s', 's.id', '=', 'po.supplier_id')
            ->leftJoin('m_company as co', 'co.id', '=', 'i.company_id')
            ->select([
                'pl.id',
                'pl.invoice_id',
                'i.invoice_no',
                'i.type as invoice_type',
                'i.po_id',
                'po.po_number',
                'i.grand_total',
                'i.total_paid',
                'i.unpaid_balance',
                'pl.amount_paid',
                'pl.evidence_file',
                'pl.notes',
                'pl.verified_at',
                'pl.created_at as payment_date',
                'c.nama_customer as customer_name',
                's.supplier_name',
                'co.nama as company_name',
            ])
            ->where(function (Builder $query): void {
                $query->whereNull('po.id')->orWhere('po.type', 'in');
            });

        if ($filters['invoice_id'] !== null) {
            $query->where('i.id', $filters['invoice_id']);
        }

        $this->applyFilters($query, $filters, false);
        $query->orderBy('pl.created_at', 'desc')->orderBy('pl.id', 'desc');

        return $this->detailPayload($request, $query, $filters, false, function (object $row): array {
            return [
                'id' => $row->id,
                'invoice_id' => $row->invoice_id,
                'invoice_no' => $row->invoice_no,
                'invoice_type' => $row->invoice_type,
                'po_id' => $row->po_id,
                'po_number' => $row->po_number,
                'customer_name' => $row->customer_name,
                'supplier_name' => $row->supplier_name,
                'company_name' => $row->company_name,
                'invoice_amount' => $this->money($row->grand_total),
                'invoice_paid' => $this->money($row->total_paid),
                'invoice_outstanding' => $this->money($row->unpaid_balance),
                'amount_paid' => $this->money($row->amount_paid),
                'has_evidence' => $row->evidence_file !== null,
                'verified' => $row->verified_at !== null,
                'notes' => $row->notes,
                'verified_at' => $this->dateTime($row->verified_at),
                'payment_date' => $this->dateTime($row->payment_date),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function ppnAnalysis(Request $request, array $filters): array
    {
        $query = $this->baseQuery($filters);
        $query->select([]);
        $query->reorder();
        $rows = $query->selectRaw("CASE WHEN i.is_ppn = 1 THEN 'ppn' ELSE 'non_ppn' END as group_key")
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
            ->selectRaw('COALESCE(SUM('.self::PPN_AMOUNT.'), 0) as tax_amount')
            ->selectRaw('COALESCE(AVG(i.tax_rate_value), 0) as average_rate')
            ->groupBy('group_key')
            ->get()
            ->keyBy('group_key');

        $rates = $this->rateBreakdown($filters, 'i.tax_rate_value', 'i.is_ppn');
        $data = [];

        foreach (['ppn', 'non_ppn'] as $key) {
            $row = $rows->get($key);

            $data[] = [
                'key' => $key,
                'label' => $key === 'ppn' ? 'PPN' : 'Non PPN',
                'invoice_count' => (int) ($row->invoice_count ?? 0),
                'invoice_amount' => $this->money($row->invoice_amount ?? 0),
                'tax_amount' => $this->money($row->tax_amount ?? 0),
                'average_rate' => $row?->average_rate !== null ? round((float) $row->average_rate, 2) : 0,
            ];
        }

        return [
            'data' => $data,
            'meta' => ['total' => count($data), 'returned' => count($data), 'rates' => $rates],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function pph23Analysis(Request $request, array $filters): array
    {
        $query = $this->baseQuery($filters);
        $query->select([]);
        $query->reorder();
        $rows = $query->selectRaw("CASE WHEN i.is_pph23 = 1 THEN 'pph23' ELSE 'non_pph23' END as group_key")
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
            ->selectRaw('COALESCE(SUM(i.pph23_amount), 0) as tax_amount')
            ->selectRaw('COALESCE(AVG(i.pph23_rate), 0) as average_rate')
            ->groupBy('group_key')
            ->get()
            ->keyBy('group_key');

        $rates = $this->rateBreakdown($filters, 'i.pph23_rate', 'i.is_pph23');
        $data = [];

        foreach (['pph23', 'non_pph23'] as $key) {
            $row = $rows->get($key);

            $data[] = [
                'key' => $key,
                'label' => $key === 'pph23' ? 'PPh 23' : 'Tanpa PPh 23',
                'invoice_count' => (int) ($row->invoice_count ?? 0),
                'invoice_amount' => $this->money($row->invoice_amount ?? 0),
                'tax_amount' => $this->money($row->tax_amount ?? 0),
                'average_rate' => $row?->average_rate !== null ? round((float) $row->average_rate, 2) : 0,
            ];
        }

        return [
            'data' => $data,
            'meta' => ['total' => count($data), 'returned' => count($data), 'rates' => $rates],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function discountAnalysis(Request $request, array $filters): array
    {
        $query = $this->baseQuery($filters);
        $query->select([]);
        $query->reorder();
        $rows = $query->selectRaw("CASE WHEN COALESCE(i.discount_amount, 0) > 0 THEN 'nominal' "
            ."WHEN COALESCE(i.discount_percentage, 0) > 0 THEN 'percentage' ELSE 'none' END as group_key")
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(i.discount_amount), 0) as discount_amount')
            ->selectRaw('COALESCE(AVG(i.discount_percentage), 0) as average_percentage')
            ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
            ->groupBy('group_key')
            ->get()
            ->keyBy('group_key');

        $labels = ['nominal' => 'Diskon Nominal', 'percentage' => 'Diskon Persentase', 'none' => 'Tanpa Diskon'];
        $data = [];

        foreach ($labels as $key => $label) {
            $row = $rows->get($key);

            $data[] = [
                'key' => $key,
                'label' => $label,
                'invoice_count' => (int) ($row->invoice_count ?? 0),
                'invoice_amount' => $this->money($row->invoice_amount ?? 0),
                'discount_amount' => $this->money($row->discount_amount ?? 0),
                'average_percentage' => $row?->average_percentage !== null ? round((float) $row->average_percentage, 2) : 0,
            ];
        }

        return [
            'data' => $data,
            'meta' => ['total' => count($data), 'returned' => count($data)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dpAnalysis(Request $request, array $filters): array
    {
        $query = $this->baseQuery($filters);
        $query->select([]);
        $query->reorder();
        $rows = $query->selectRaw("CASE WHEN COALESCE(i.dp_amount, 0) > 0 OR COALESCE(i.dp_percentage, 0) > 0 "
            ."THEN 'with_dp' ELSE 'without_dp' END as group_key")
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(i.dp_amount), 0) as dp_amount')
            ->selectRaw('COALESCE(AVG(i.dp_percentage), 0) as average_percentage')
            ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
            ->groupBy('group_key')
            ->get()
            ->keyBy('group_key');

        $labels = ['with_dp' => 'Dengan DP', 'without_dp' => 'Tanpa DP'];
        $data = [];

        foreach ($labels as $key => $label) {
            $row = $rows->get($key);

            $data[] = [
                'key' => $key,
                'label' => $label,
                'invoice_count' => (int) ($row->invoice_count ?? 0),
                'invoice_amount' => $this->money($row->invoice_amount ?? 0),
                'dp_amount' => $this->money($row->dp_amount ?? 0),
                'average_percentage' => $row?->average_percentage !== null ? round((float) $row->average_percentage, 2) : 0,
            ];
        }

        return [
            'data' => $data,
            'meta' => ['total' => count($data), 'returned' => count($data)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function itemAnalysis(Request $request, array $filters): array
    {
        $query = DB::table('t_invoice_items as ii')
            ->join('t_invoices as i', 'i.id', '=', 'ii.invoice_id')
            ->leftJoin('t_purchase_orders as po', 'po.id', '=', 'i.po_id')
            ->leftJoin('m_supplier as s', 's.id', '=', 'po.supplier_id')
            ->where(function (Builder $query): void {
                $query->whereNull('po.id')->orWhere('po.type', 'in');
            })
            ->whereRaw(self::BILLABLE);

        $this->applyFilters($query, $filters);

        $rows = $query->selectRaw('ii.description as group_key')
            ->selectRaw('COUNT(DISTINCT i.id) as invoice_count')
            ->selectRaw('SUM(ii.qty) as total_qty')
            ->selectRaw('SUM(ii.subtotal) as subtotal')
            ->selectRaw('AVG(ii.price) as average_price')
            ->groupBy('ii.description')
            ->orderByDesc('subtotal')
            ->limit($this->maxRows())
            ->get();

        return $this->groupedPayload($rows, [], $request, 'item', function (object $row): array {
            return [
                'key' => $row->group_key,
                'label' => $row->group_key === null || $row->group_key === '' ? '(empty)' : (string) $row->group_key,
                'description' => $row->group_key,
                'invoice_count' => (int) $row->invoice_count,
                'total_qty' => round((float) $row->total_qty, 2),
                'average_price' => $this->money($row->average_price),
                'subtotal' => $this->money($row->subtotal),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function proformaFinalTracking(Request $request, array $filters): array
    {
        $query = $this->baseQuery($filters, false);
        $query->where('i.type', 'PROFORMA');

        $status = $filters['status'];

        if ($status === 'converted') {
            $query->whereNotNull('i.final_invoice_id');
        } elseif ($status === 'open' || $status === 'unpaid') {
            $query->whereNull('i.final_invoice_id');
        }

        $query->orderByDesc('i.created_at')->orderByDesc('i.id');

        return $this->detailPayload($request, $query, $filters, true, function (object $row): array {
            $status = $row->final_invoice_id !== null ? 'converted' : 'open';

            return [
                'id' => $row->id,
                'invoice_no' => $row->invoice_no,
                'invoice_type' => $row->invoice_type,
                'po_id' => $row->po_id,
                'po_number' => $row->po_number,
                'po_date' => $this->date($row->po_date),
                'customer_name' => $row->customer_name,
                'supplier_name' => $row->supplier_name,
                'company_name' => $row->company_name,
                'bank_account_name' => $row->bank_account_name,
                'invoice_date' => $this->dateTime($row->invoice_date),
                'due_date' => $this->date($row->due_date),
                'dp_percentage' => $row->dp_percentage !== null ? round((float) $row->dp_percentage, 2) : null,
                'dp_amount' => $this->money($row->dp_amount),
                'invoice_amount' => $this->money($row->grand_total),
                'paid_amount' => $this->money($row->total_paid),
                'outstanding_amount' => $this->money($row->unpaid_balance),
                'ppn_amount' => $this->money($row->ppn_amount),
                'final_invoice_id' => $row->final_invoice_id,
                'final_invoice_no' => $row->final_invoice_no,
                'final_invoice_amount' => $this->money($row->final_invoice_amount),
                'amount_difference' => $this->money($row->final_invoice_amount ?? 0) - $this->money($row->grand_total),
                'link_status' => $status,
                'link_status_label' => $status === 'converted' ? 'Sudah dikonversi' : 'Masih open',
                'closed_at' => $this->dateTime($row->closed_at),
            ];
        }, [
            'note' => 'Proforma amount is the DP. The difference against the final invoice is informational, not an error by itself.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function vsPoComparison(Request $request, array $filters): array
    {
        $query = $this->baseQuery($filters);
        $query->select([]);
        $query->reorder();
        $rows = $query->selectRaw('po.id as group_key')
            ->selectRaw('po.po_number')
            ->selectRaw('po.grand_total as po_amount')
            ->selectRaw('SUM(i.grand_total) as invoice_amount')
            ->selectRaw('SUM(i.total_paid) as paid_amount')
            ->selectRaw('SUM(i.unpaid_balance) as outstanding_amount')
            ->selectRaw('SUM(i.grand_total) - COALESCE(po.grand_total, 0) as difference')
            ->groupBy('po.id', 'po.po_number', 'po.grand_total')
            ->orderByDesc('difference')
            ->limit($this->maxRows())
            ->get();

        return $this->groupedPayload($rows, [], $request, 'purchase_order', function (object $row): array {
            $difference = $this->money($row->difference);

            return [
                'key' => $row->group_key,
                'label' => $row->po_number ?? ('PO #'.$row->group_key),
                'po_id' => $row->group_key,
                'po_number' => $row->po_number,
                'po_amount' => $this->money($row->po_amount),
                'invoice_amount' => $this->money($row->invoice_amount),
                'paid_amount' => $this->money($row->paid_amount),
                'outstanding_amount' => $this->money($row->outstanding_amount),
                'difference' => $difference,
                'comparison' => $difference > 0 ? 'over_invoiced' : ($difference < 0 ? 'under_invoiced' : 'exact'),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function byCustomerSupplier(Request $request, array $filters): array
    {
        $group = strtolower((string) ($filters['group_by'] ?? 'both'));

        if (! in_array($group, ['both', 'customer', 'supplier'], true)) {
            return ['error' => 'Unsupported group_by for report=by_customer_supplier. Use both, customer, or supplier.'];
        }

        $rows = collect();

        if ($group !== 'supplier') {
            $query = $this->baseQuery($filters);
            $query->select([]);
            $query->reorder();
            $rows = $rows->concat($query->selectRaw("'customer' as party_type")
                ->selectRaw('po.customer_id as group_key')
                ->selectRaw('COUNT(*) as invoice_count')
                ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
                ->selectRaw('COALESCE(SUM(i.total_paid), 0) as paid_amount')
                ->selectRaw('COALESCE(SUM(i.unpaid_balance), 0) as outstanding_amount')
                ->groupBy('po.customer_id')
                ->get());
        }

        if ($group !== 'customer') {
            $query = $this->baseQuery($filters);
            $query->select([]);
            $query->reorder();
            $rows = $rows->concat($query->selectRaw("'supplier' as party_type")
                ->selectRaw('po.supplier_id as group_key')
                ->selectRaw('COUNT(*) as invoice_count')
                ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
                ->selectRaw('COALESCE(SUM(i.total_paid), 0) as paid_amount')
                ->selectRaw('COALESCE(SUM(i.unpaid_balance), 0) as outstanding_amount')
                ->groupBy('po.supplier_id')
                ->get());
        }

        $labels = [];
        $customerIds = $rows->where('party_type', 'customer')->pluck('group_key')->filter()->all();
        $supplierIds = $rows->where('party_type', 'supplier')->pluck('group_key')->filter()->all();

        if ($customerIds !== []) {
            foreach (DB::table('m_customer')->whereIn('id', $customerIds)->select(['id', 'nama_customer'])->get() as $customer) {
                $labels['customer:'.$customer->id] = $customer->nama_customer;
            }
        }

        if ($supplierIds !== []) {
            foreach (DB::table('m_supplier')->whereIn('id', $supplierIds)->select(['id', 'supplier_name'])->get() as $supplier) {
                $labels['supplier:'.$supplier->id] = $supplier->supplier_name;
            }
        }

        $all = $rows->values();

        return $this->groupedPayload($all, $labels, $request, $group, function (object $row) use ($labels): array {
            $key = $row->party_type.':'.$row->group_key;

            return [
                'key' => $key,
                'label' => $labels[$key] ?? '(empty)',
                'party_type' => $row->party_type,
                'party_id' => $row->group_key,
                'invoice_count' => (int) $row->invoice_count,
                'invoice_amount' => $this->money($row->invoice_amount),
                'paid_amount' => $this->money($row->paid_amount),
                'outstanding_amount' => $this->money($row->outstanding_amount),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function byCompanyBank(Request $request, array $filters): array
    {
        $group = strtolower((string) ($filters['group_by'] ?? 'both'));

        if (! in_array($group, ['both', 'company', 'bank'], true)) {
            return ['error' => 'Unsupported group_by for report=by_company_bank. Use both, company, or bank.'];
        }

        $rows = collect();

        if ($group !== 'bank') {
            $query = $this->baseQuery($filters);
            $query->select([]);
            $query->reorder();
            $rows = $rows->concat($query->selectRaw("'company' as group_type")
                ->selectRaw('i.company_id as group_key')
                ->selectRaw('COUNT(*) as invoice_count')
                ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
                ->selectRaw('COALESCE(SUM(i.total_paid), 0) as paid_amount')
                ->selectRaw('COALESCE(SUM(i.unpaid_balance), 0) as outstanding_amount')
                ->groupBy('i.company_id')
                ->get());
        }

        if ($group !== 'company') {
            $query = $this->baseQuery($filters);
            $query->select([]);
            $query->reorder();
            $rows = $rows->concat($query->selectRaw("'bank' as group_type")
                ->selectRaw('i.bank_account_id as group_key')
                ->selectRaw('COUNT(*) as invoice_count')
                ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
                ->selectRaw('COALESCE(SUM(i.total_paid), 0) as paid_amount')
                ->selectRaw('COALESCE(SUM(i.unpaid_balance), 0) as outstanding_amount')
                ->groupBy('i.bank_account_id')
                ->get());
        }

        $labels = [];
        $companyIds = $rows->where('group_type', 'company')->pluck('group_key')->filter()->all();
        $bankIds = $rows->where('group_type', 'bank')->pluck('group_key')->filter()->all();

        if ($companyIds !== []) {
            foreach (DB::table('m_company')->whereIn('id', $companyIds)->select(['id', 'nama'])->get() as $company) {
                $labels['company:'.$company->id] = $company->nama;
            }
        }

        if ($bankIds !== []) {
            foreach (DB::table('m_bank_account')
                ->leftJoin('m_bank', 'm_bank.id', '=', 'm_bank_account.bank_id')
                ->whereIn('m_bank_account.id', $bankIds)
                ->select(['m_bank_account.id', 'm_bank_account.account_name', 'm_bank_account.account_number', 'm_bank.bank_name'])
                ->get() as $bank) {
                $labels['bank:'.$bank->id] = trim(($bank->bank_name ?? '').' '.($bank->account_name ?? '').' '.($bank->account_number ?? ''));
            }
        }

        $all = $rows->values();

        return $this->groupedPayload($all, $labels, $request, $group, function (object $row) use ($labels): array {
            $key = $row->group_type.':'.$row->group_key;

            return [
                'key' => $key,
                'label' => $labels[$key] ?? '(empty)',
                'group_type' => $row->group_type,
                'group_id' => $row->group_key,
                'invoice_count' => (int) $row->invoice_count,
                'invoice_amount' => $this->money($row->invoice_amount),
                'paid_amount' => $this->money($row->paid_amount),
                'outstanding_amount' => $this->money($row->outstanding_amount),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function validation(Request $request, array $filters): array
    {
        $check = strtolower((string) ($filters['check'] ?? 'all'));

        if (! in_array($check, ['all', 'duplicate', 'over_invoice', 'tax_mismatch'], true)) {
            return ['error' => 'Unsupported check. Use all, duplicate, over_invoice, or tax_mismatch.'];
        }

        $issues = collect();

        if ($check === 'all' || $check === 'duplicate') {
            $query = DB::table('t_invoices as i')
                ->leftJoin('t_purchase_orders as po', 'po.id', '=', 'i.po_id')
                ->selectRaw('i.invoice_no as group_key')
                ->selectRaw('COUNT(*) as duplicate_count')
                ->selectRaw('COALESCE(SUM(i.grand_total), 0) as amount')
                ->where(function (Builder $query): void {
                    $query->whereNull('po.id')->orWhere('po.type', 'in');
                })
                ->groupBy('i.invoice_no')
                ->having('duplicate_count', '>', 1)
                ->orderByDesc('duplicate_count')
                ->limit($this->maxRows());
            $this->applyFilters($query, $filters);

            foreach ($query->get() as $row) {
                $issues->push([
                    'key' => 'duplicate:'.$row->group_key,
                    'label' => (string) $row->group_key,
                    'issue' => 'duplicate_invoice_no',
                    'severity' => 'high',
                    'invoice_count' => (int) $row->duplicate_count,
                    'amount' => $this->money($row->amount),
                    'message' => 'Nomor invoice dipakai lebih dari sekali.',
                ]);
            }
        }

        if ($check === 'all' || $check === 'over_invoice') {
            $query = $this->baseQuery($filters);
            $query->select([]);
            $query->reorder();
            $rows = $query->selectRaw('i.po_id as group_key')
                ->selectRaw('MIN(i.invoice_no) as invoice_no')
                ->selectRaw('po.po_number')
                ->selectRaw('po.grand_total as po_amount')
                ->selectRaw('COUNT(*) as invoice_count')
                ->selectRaw('SUM(i.grand_total) as amount')
                ->groupBy('i.po_id', 'po.po_number', 'po.grand_total')
                ->havingRaw('SUM(i.grand_total) > COALESCE(po.grand_total, 0)')
                ->limit($this->maxRows())
                ->get();

            foreach ($rows as $row) {
                $issues->push([
                    'key' => 'over_invoice:'.$row->group_key,
                    'label' => $row->invoice_no,
                    'issue' => 'invoice_exceeds_po',
                    'severity' => 'high',
                    'invoice_count' => (int) $row->invoice_count,
                    'amount' => $this->money($row->amount),
                    'po_amount' => $this->money($row->po_amount),
                    'message' => 'Total invoice melebihi nilai PO '.$row->po_number,
                ]);
            }
        }

        if ($check === 'all' || $check === 'tax_mismatch') {
            $query = $this->baseQuery($filters, false);
            $query->whereRaw('('
                .'(i.is_ppn = 1 AND COALESCE(i.tax_rate_value, 0) <= 0) OR '
                .'(i.is_ppn = 0 AND COALESCE(i.tax_rate_value, 0) > 0) OR '
                .'(i.is_pph23 = 1 AND (COALESCE(i.pph23_rate, 0) <= 0 OR COALESCE(i.pph23_amount, 0) <= 0)) OR '
                .'(COALESCE(i.discount_percentage, 0) > 100) OR '
                .'(COALESCE(i.discount_amount, 0) < 0) OR '
                .'(COALESCE(i.pph23_amount, 0) > COALESCE(i.grand_total, 0))'
                .')');
            $query->orderByDesc('i.created_at')->limit($this->maxRows());

            foreach ($query->get() as $row) {
                $issues->push([
                    'key' => 'tax_mismatch:'.$row->id,
                    'label' => $row->invoice_no,
                    'issue' => 'tax_mismatch',
                    'severity' => 'medium',
                    'invoice_count' => 1,
                    'amount' => $this->money($row->grand_total),
                    'message' => 'PPN/PPh23 atau diskon tidak konsisten dengan flag dan tarifnya.',
                    'invoice_type' => $row->invoice_type,
                    'ppn' => (bool) $row->is_ppn,
                    'tax_rate' => $row->tax_rate_value !== null ? round((float) $row->tax_rate_value, 2) : null,
                    'pph23' => (bool) $row->is_pph23,
                    'pph23_rate' => $row->pph23_rate !== null ? round((float) $row->pph23_rate, 2) : null,
                ]);
            }
        }

        $all = $issues->values();

        return $this->groupedPayload($all, [], $request, 'validation', function (array $row): array {
            return $row;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function financialReport(Request $request, array $filters): array
    {
        $groups = $this->groupSpecs();
        $period = $filters['period'];
        $spec = $groups[$period];
        $query = $this->baseQuery($filters);
        $query->select([]);
        $query->reorder();
        $rows = $query->selectRaw($spec['expression'].' as group_key')
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
            ->selectRaw('COALESCE(SUM(i.total_paid), 0) as paid_amount')
            ->selectRaw('COALESCE(SUM(i.unpaid_balance), 0) as outstanding_amount')
            ->selectRaw('COALESCE(SUM('.self::PPN_AMOUNT.'), 0) as tax_amount')
            ->selectRaw('COALESCE(SUM(i.pph23_amount), 0) as pph23_amount')
            ->selectRaw('COALESCE(SUM(i.discount_amount), 0) as discount_amount')
            ->selectRaw('COALESCE(SUM(i.dp_amount), 0) as dp_amount')
            ->groupBy('group_key')
            ->orderBy('group_key')
            ->limit($this->maxRows())
            ->get();

        return $this->groupedPayload($rows, [], $request, $period, function (object $row): array {
            return [
                'key' => $row->group_key,
                'label' => $row->group_key === null || $row->group_key === '' ? '(empty)' : (string) $row->group_key,
                'invoice_count' => (int) $row->invoice_count,
                'invoice_amount' => $this->money($row->invoice_amount),
                'paid_amount' => $this->money($row->paid_amount),
                'outstanding_amount' => $this->money($row->outstanding_amount),
                'ppn_amount' => $this->money($row->tax_amount),
                'pph23_amount' => $this->money($row->pph23_amount),
                'discount_amount' => $this->money($row->discount_amount),
                'dp_amount' => $this->money($row->dp_amount),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function baseQuery(array $filters, bool $billableOnly = true): Builder
    {
        $query = DB::table('t_invoices as i')
            ->leftJoin('t_purchase_orders as po', 'po.id', '=', 'i.po_id')
            ->leftJoin('m_customer as c', 'c.id', '=', 'po.customer_id')
            ->leftJoin('m_supplier as s', 's.id', '=', 'po.supplier_id')
            ->leftJoin('m_company as src', 'src.id', '=', 'po.po_source')
            ->leftJoin('m_company as co', 'co.id', '=', 'i.company_id')
            ->leftJoin('m_bank_account as ba', 'ba.id', '=', 'i.bank_account_id')
            ->leftJoin('t_invoices as final', 'final.id', '=', 'i.final_invoice_id')
            ->where(function (Builder $query): void {
                $query->whereNull('po.id')->orWhere('po.type', 'in');
            })
            ->select([
                'i.id',
                'i.po_id',
                'po.po_number',
                'po.po_date',
                'po.customer_id',
                'c.nama_customer as customer_name',
                'po.supplier_id',
                's.supplier_name',
                'po.po_source as department_id',
                'src.nama as department_name',
                'i.company_id',
                'co.nama as company_name',
                'i.bank_account_id',
                'ba.account_name as bank_account_name',
                'ba.account_number as bank_account_number',
                'i.invoice_no',
                'i.type as invoice_type',
                'i.due_date',
                'i.created_at as invoice_date',
                'i.notes',
                'i.discount_amount',
                'i.discount_percentage',
                'i.dp_percentage',
                'i.dp_amount',
                'i.is_ppn',
                'i.tax_rate_value',
                'i.is_pph23',
                'i.pph23_rate',
                'i.pph23_amount',
                'i.grand_total',
                'i.total_paid',
                'i.unpaid_balance',
                'i.closed_at',
                'i.final_invoice_id',
                'final.invoice_no as final_invoice_no',
                'final.grand_total as final_invoice_amount',
                DB::raw(self::PPN_AMOUNT.' as ppn_amount'),
                DB::raw(self::PAYMENT_STATUS.' as payment_status'),
                DB::raw($this->ageExpression($filters['as_of_date']).' as age_days'),
                DB::raw($this->bucketExpression($this->ageExpression($filters['as_of_date'])).' as aging_bucket'),
            ]);

        if ($billableOnly) {
            $query->whereRaw(self::BILLABLE);
        }

        $this->applyFilters($query, $filters);

        return $query;
    }

    private function addMoneyAggregates(Builder $query): void
    {
        $query->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
            ->selectRaw('COALESCE(SUM(i.total_paid), 0) as paid_amount')
            ->selectRaw('COALESCE(SUM(i.unpaid_balance), 0) as outstanding_amount')
            ->selectRaw('COALESCE(SUM('.self::PPN_AMOUNT.'), 0) as tax_amount')
            ->selectRaw('COALESCE(SUM(i.pph23_amount), 0) as pph23_amount')
            ->selectRaw('COALESCE(SUM(i.discount_amount), 0) as discount_amount')
            ->selectRaw('COALESCE(SUM(i.dp_amount), 0) as dp_amount');
    }

    private function applyFilters(Builder $query, array $filters, bool $billableAware = true): void
    {
        foreach ([
            'customer_id' => 'po.customer_id',
            'supplier_id' => 'po.supplier_id',
            'department_id' => 'po.po_source',
            'company_id' => 'i.company_id',
            'bank_account_id' => 'i.bank_account_id',
        ] as $parameter => $column) {
            if ($filters[$parameter] !== null) {
                $query->where($column, $filters[$parameter]);
            }
        }

        if ($filters['invoice_id'] !== null && $billableAware) {
            $query->where('i.id', $filters['invoice_id']);
        }

        if ($filters['type'] !== null) {
            $query->where('i.type', $filters['type']);
        }

        if ($filters['status'] !== null) {
            $status = $filters['status'];

            if (in_array($status, ['converted', 'paid', 'partial', 'unpaid'], true)) {
                $query->whereRaw(self::PAYMENT_STATUS.' = ?', [$status]);
            } elseif ($status === 'final' || $status === 'proforma') {
                $query->where('i.type', strtoupper($status));
            } elseif ($status === 'open') {
                $query->whereNull('i.final_invoice_id');
            }
        }

        if ($filters['invoice_no'] !== null) {
            $query->where('i.invoice_no', 'like', $filters['invoice_no'].'%');
        }

        if ($filters['po_number'] !== null) {
            $query->where('po.po_number', 'like', $filters['po_number'].'%');
        }

        if ($filters['date_from'] !== null) {
            $query->whereDate('i.created_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== null) {
            $query->whereDate('i.created_at', '<=', $filters['date_to']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        $status = strtolower(trim((string) ($request->get('status') ?? '')));
        $statusMap = [
            'lunas' => 'paid',
            'sebagian' => 'partial',
            'belum_bayar' => 'unpaid',
            'belum bayar' => 'unpaid',
            'final' => 'final',
            'proforma' => 'proforma',
            'konversi' => 'converted',
            'open' => 'open',
        ];

        return [
            'date_from' => $this->dateValue($request->get('date_from')),
            'date_to' => $this->dateValue($request->get('date_to')),
            'as_of_date' => $this->dateValue($request->get('as_of_date')) ?? Carbon::today()->toDateString(),
            'period' => $this->enum($request->get('period'), ['day', 'week', 'month', 'year'], 'month'),
            'overdue_days' => max(1, min(3650, (int) ($request->get('overdue_days') ?: 30))),
            'overdue_days_explicit' => $request->get('overdue_days') !== null,
            'group_by' => $this->text($request->get('group_by')),
            'check' => $this->enum($request->get('check'), ['all', 'duplicate', 'over_invoice', 'tax_mismatch'], 'all'),
            'customer_id' => $this->integer($request->get('customer_id')),
            'supplier_id' => $this->integer($request->get('supplier_id')),
            'department_id' => $this->integer($request->get('department_id') ?? $request->get('po_source')),
            'company_id' => $this->integer($request->get('company_id')),
            'bank_account_id' => $this->integer($request->get('bank_account_id')),
            'invoice_id' => $this->integer($request->get('invoice_id')),
            'type' => $this->text($request->get('type')) !== null
                ? strtoupper((string) $this->text($request->get('type')))
                : null,
            'status' => $statusMap[$status] ?? ($status !== '' ? $status : null),
            'invoice_no' => $this->text($request->get('invoice_no')),
            'po_number' => $this->text($request->get('po_number')),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function groupSpecs(): array
    {
        return [
            'type' => ['expression' => 'i.type'],
            'status' => ['expression' => self::PAYMENT_STATUS],
            'customer' => ['expression' => 'c.id', 'label_table' => 'm_customer', 'label_column' => 'nama_customer', 'label_key' => 'id'],
            'supplier' => ['expression' => 's.id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name', 'label_key' => 'id'],
            'company' => ['expression' => 'co.id', 'label_table' => 'm_company', 'label_column' => 'nama', 'label_key' => 'id'],
            'bank' => ['expression' => 'ba.id', 'label_table' => 'm_bank_account', 'label_column' => 'account_name', 'label_key' => 'id'],
            'day' => ['expression' => "DATE_FORMAT(i.created_at, '%Y-%m-%d')"],
            'week' => ['expression' => "DATE_FORMAT(i.created_at, '%x-W%v')"],
            'month' => ['expression' => "DATE_FORMAT(i.created_at, '%Y-%m')"],
            'year' => ['expression' => 'YEAR(i.created_at)'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rateBreakdown(array $filters, string $rateColumn, string $flagColumn): array
    {
        $query = $this->baseQuery($filters);
        $query->select([]);
        $query->reorder();
        $rows = $query->selectRaw($rateColumn.' as group_key')
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(i.grand_total), 0) as invoice_amount')
            ->selectRaw('COALESCE(SUM('.self::PPN_AMOUNT.'), 0) as tax_amount')
            ->groupBy($rateColumn, $flagColumn)
            ->orderBy('group_key')
            ->limit($this->maxRows())
            ->get();

        return $rows->map(fn (object $row): array => [
            'rate' => $row->group_key !== null ? round((float) $row->group_key, 2) : null,
            'invoice_count' => (int) $row->invoice_count,
            'invoice_amount' => $this->money($row->invoice_amount),
            'tax_amount' => $this->money($row->tax_amount),
        ])->values()->all();
    }

    private function ageExpression(string $asOf): string
    {
        $date = "'".preg_replace('/[^0-9-]/', '', $asOf)."'";

        return "CASE WHEN i.due_date IS NOT NULL THEN DATEDIFF({$date}, i.due_date) ELSE 0 END";
    }

    private function bucketExpression(string $age): string
    {
        return "CASE WHEN {$age} <= 0 THEN '0-7' WHEN {$age} <= 7 THEN '0-7' "
            ."WHEN {$age} <= 30 THEN '8-30' WHEN {$age} <= 60 THEN '31-60' "
            ."WHEN {$age} <= 90 THEN '61-90' ELSE '90+' END";
    }

    /**
     * @param  array<string, mixed>  $spec
     * @param  array<int, mixed>  $keys
     * @return array<string|int, string>
     */
    private function labels(array $spec, array $keys): array
    {
        if (! isset($spec['label_table'], $spec['label_column'])) {
            return [];
        }

        $keys = array_values(array_filter($keys, fn ($key) => $key !== null && $key !== ''));

        if ($keys === []) {
            return [];
        }

        return DB::table($spec['label_table'])
            ->whereIn($spec['label_key'] ?? 'id', $keys)
            ->pluck($spec['label_column'], $spec['label_key'] ?? 'id')
            ->all();
    }

    /**
     * @param  iterable<object|array<string, mixed>>  $rows
     * @param  array<string|int, string>  $labels
     */
    private function groupedPayload(
        iterable $rows,
        array $labels,
        Request $request,
        string $group,
        callable $formatter
    ): array {
        $all = collect($rows)->values();
        $total = $all->count();
        $page = max(1, (int) $request->get('page', 1));
        $perPage = max(1, (int) $request->get('per_page', 10));
        $slice = $all->slice(($page - 1) * $perPage, $perPage)->values();

        return [
            'data' => $slice->map($formatter)->all(),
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
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $extraMeta
     * @return array<string, mixed>
     */
    private function detailPayload(
        Request $request,
        Builder $query,
        array $filters,
        bool $attachItems,
        ?callable $customFormatter = null,
        array $extraMeta = []
    ): array {
        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return ['error' => $window['error']];
        }

        $paginator = $query->paginate($window['per_page'], ['*'], 'page', $window['page']);
        $rows = collect($paginator->items());
        $itemsByInvoice = [];

        if ($attachItems && $rows->isNotEmpty()) {
            $itemsByInvoice = DB::table('t_invoice_items')
                ->whereIn('invoice_id', $rows->pluck('id')->all())
                ->select(['id', 'invoice_id', 'description', 'netto', 'qty', 'price', 'subtotal'])
                ->orderBy('id')
                ->get()
                ->groupBy('invoice_id')
                ->all();
        }

        $data = $rows->map(function (object $row) use ($customFormatter, $itemsByInvoice, $filters): array {
            if ($customFormatter !== null) {
                return $customFormatter($row);
            }

            $status = (string) ($row->payment_status ?? 'unpaid');

            return [
                'id' => $row->id,
                'invoice_id' => $row->id,
                'invoice_no' => $row->invoice_no,
                'invoice_type' => $row->invoice_type,
                'po_id' => $row->po_id,
                'po_number' => $row->po_number,
                'po_date' => $this->date($row->po_date),
                'customer_id' => $row->customer_id,
                'customer_name' => $row->customer_name,
                'supplier_id' => $row->supplier_id,
                'supplier_name' => $row->supplier_name,
                'department_id' => $row->department_id,
                'department_name' => $row->department_name,
                'company_id' => $row->company_id,
                'company_name' => $row->company_name,
                'bank_account_id' => $row->bank_account_id,
                'bank_account_name' => $row->bank_account_name,
                'bank_account_number' => $row->bank_account_number,
                'invoice_date' => $this->dateTime($row->invoice_date),
                'due_date' => $this->date($row->due_date),
                'notes' => $row->notes,
                'discount_amount' => $this->money($row->discount_amount),
                'discount_percentage' => $this->money($row->discount_percentage),
                'dp_amount' => $this->money($row->dp_amount),
                'dp_percentage' => $this->money($row->dp_percentage),
                'is_ppn' => (bool) $row->is_ppn,
                'tax_rate_value' => $this->money($row->tax_rate_value),
                'ppn_amount' => $this->money($row->ppn_amount),
                'is_pph23' => (bool) $row->is_pph23,
                'pph23_rate' => $this->money($row->pph23_rate),
                'pph23_amount' => $this->money($row->pph23_amount),
                'invoice_amount' => $this->money($row->grand_total),
                'paid_amount' => $this->money($row->total_paid),
                'outstanding_amount' => $this->money($row->unpaid_balance),
                'payment_status' => $status,
                'payment_status_label' => self::STATUS_LABELS[$status] ?? $status,
                'age_days' => (int) ($row->age_days ?? 0),
                'aging_bucket' => $row->aging_bucket,
                'is_overdue' => $filters['as_of_date'] !== null
                    && $row->due_date !== null
                    && (int) $row->age_days > 0
                    && (float) $row->unpaid_balance > 0,
                'closed_at' => $this->dateTime($row->closed_at),
                'final_invoice_id' => $row->final_invoice_id,
                'final_invoice_no' => $row->final_invoice_no,
                'final_invoice_amount' => $this->money($row->final_invoice_amount),
                'items' => collect($itemsByInvoice[$row->id] ?? [])->map(fn (object $item): array => [
                    'id' => $item->id,
                    'description' => $item->description,
                    'netto' => $this->money($item->netto),
                    'qty' => $this->money($item->qty),
                    'price' => $this->money($item->price),
                    'subtotal' => $this->money($item->subtotal),
                ])->values()->all(),
            ];
        })->values()->all();

        return [
            'data' => $data,
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ], $extraMeta),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAggregate(?object $row): array
    {
        return [
            'invoice_count' => (int) ($row->invoice_count ?? 0),
            'invoice_amount' => $this->money($row->invoice_amount ?? 0),
            'paid_amount' => $this->money($row->paid_amount ?? 0),
            'outstanding_amount' => $this->money($row->outstanding_amount ?? 0),
            'ppn_amount' => $this->money($row->tax_amount ?? 0),
            'pph23_amount' => $this->money($row->pph23_amount ?? 0),
            'discount_amount' => $this->money($row->discount_amount ?? 0),
            'dp_amount' => $this->money($row->dp_amount ?? 0),
        ];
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

        return Carbon::parse((string) $value)->toDateString();
    }

    private function dateTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse((string) $value)->toIso8601String();
    }

    private function dateValue(mixed $value): ?string
    {
        $text = $this->text($value);

        if ($text === null || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $text)) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $text)->toDateString();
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
