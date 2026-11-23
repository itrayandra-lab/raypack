<?php

namespace App\Mcp\Global;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;

/**
 * Cross-domain tracking: delivery note -> purchase order -> invoice.
 *
 * Results are one row per PO that has at least one delivery note. The row
 * carries the SJ list, the PO, and the billable invoice totals so questions
 * like "PO sudah dikirim tapi belum lunas" can be answered in one call.
 *
 * Only PO with type=in are considered, matching SuratJalanController::searchPo
 * and the invoice tools. A billable invoice is FINAL or an OPEN proforma;
 * converted proformas are excluded because their DP moved to the FINAL one.
 */
class DeliveryNoteTracking
{
    public const PAYMENT_STATUSES = [
        'all',
        'belum_lunas',
        'unpaid',
        'partial',
        'paid',
        'no_invoice',
    ];

    private const BILLABLE = "(type = 'FINAL' OR (type = 'PROFORMA' AND closed_at IS NULL))";

    /** Derived on the joined aggregate aliases. */
    private const STATUS = "CASE "
        ."WHEN COALESCE(inv.billable_count, 0) = 0 THEN 'no_invoice' "
        ."WHEN COALESCE(inv.outstanding_amount, 0) <= 0 THEN 'paid' "
        ."WHEN COALESCE(inv.paid_amount, 0) > 0 THEN 'partial' "
        ."ELSE 'unpaid' END";

    private const LABELS = [
        'no_invoice' => 'BELUM DITAGIH',
        'paid' => 'LUNAS',
        'partial' => 'SEBAGIAN',
        'unpaid' => 'BELUM BAYAR',
    ];

    /** @var array<string, array<string, mixed>> */
    private const GROUPS = [
        'status' => ['expression' => self::STATUS],
        'customer' => ['column' => 'c.id', 'label_table' => 'm_customer', 'label_column' => 'nama_customer', 'label_key' => 'id'],
        'supplier' => ['column' => 's.id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name', 'label_key' => 'id'],
        'company' => ['column' => 'sj.company_id', 'label_table' => 'm_company', 'label_column' => 'nama'],
        'department' => ['column' => 't_purchase_orders.po_source', 'label_table' => 'm_company', 'label_column' => 'nama'],
    ];

    public function __construct(
        private readonly GlobalPagination $pagination,
        private readonly MasterDataAggregate $aggregate,
    ) {
        //
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Request $request): array
    {
        $filters = $this->filters($request);
        $query = $this->query($filters);

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return ['error' => $window['error']];
        }

        if ($filters['count_only'] || $filters['group_by'] !== null) {
            return $this->aggregate($query, $request, $filters);
        }

        /** @var LengthAwarePaginator $paginator */
        $paginator = $query
            ->orderByDesc('sj.last_delivery_date')
            ->orderByDesc('t_purchase_orders.id')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        $rows = collect($paginator->items());
        $poIds = $rows->pluck('id')->all();
        $deliveryNotes = $this->deliveryNotes($poIds);
        $invoices = $this->invoices($poIds);

        $data = $rows->map(function ($row) use ($deliveryNotes, $invoices): array {
            $status = (string) $row->payment_status;

            return [
                'po_id' => $row->id,
                'po_number' => $row->po_number,
                'po_date' => $row->po_date?->format('Y-m-d'),
                'po_amount' => $this->money($row->po_amount),
                'customer_id' => $row->customer_id,
                'customer_name' => $row->customer_name,
                'supplier_id' => $row->supplier_id,
                'supplier_name' => $row->supplier_name,
                'department_id' => $row->department_id,
                'department_name' => $row->department_name,
                'company_id' => $row->company_id,
                'company_name' => $row->company_name,
                'delivery_note_count' => (int) ($row->sj_count ?? 0),
                'first_delivery_date' => $row->first_delivery_date,
                'last_delivery_date' => $row->last_delivery_date,
                'delivery_notes' => $deliveryNotes[$row->id] ?? [],
                'invoice_count' => (int) ($row->billable_count ?? 0),
                'invoices' => $invoices[$row->id] ?? [],
                'invoice_amount' => $this->money($row->invoice_amount ?? 0),
                'paid_amount' => $this->money($row->paid_amount ?? 0),
                'outstanding_amount' => $this->money($row->outstanding_amount ?? 0),
                'earliest_unpaid_due_date' => $row->earliest_unpaid_due_date,
                'payment_status' => $status,
                'payment_status_label' => self::LABELS[$status] ?? $status,
                'is_unpaid' => (float) ($row->outstanding_amount ?? 0) > 0,
            ];
        })->values()->all();

        return [
            'data' => $data,
            'meta' => array_merge($this->pagination->meta($window, $filters), [
                'section' => 'tracking',
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'payment_status_filter' => $filters['payment_status'],
                'definition' => 'PO type=in yang punya surat jalan; belum lunas = ada invoice billable dengan sisa tagihan > 0.',
            ]),
        ];
    }

    private function query(array $filters): Builder
    {
        return \App\Models\PurchaseOrder::query()
            ->joinSub($this->deliveryAggregate(), 'sj', fn (JoinClause $join) => $join->on('sj.po_id', '=', 't_purchase_orders.id'))
            ->leftJoinSub($this->invoiceAggregate(), 'inv', fn (JoinClause $join) => $join->on('inv.po_id', '=', 't_purchase_orders.id'))
            ->leftJoin('m_customer as c', 'c.id', '=', 't_purchase_orders.customer_id')
            ->leftJoin('m_supplier as s', 's.id', '=', 't_purchase_orders.supplier_id')
            ->leftJoin('m_company as src', 'src.id', '=', 't_purchase_orders.po_source')
            ->leftJoin('m_company as co', 'co.id', '=', 'sj.company_id')
            ->select([
                't_purchase_orders.id',
                't_purchase_orders.po_number',
                't_purchase_orders.po_date',
                't_purchase_orders.grand_total as po_amount',
                't_purchase_orders.customer_id',
                'c.nama_customer as customer_name',
                't_purchase_orders.supplier_id',
                's.supplier_name',
                't_purchase_orders.po_source as department_id',
                'src.nama as department_name',
                'sj.company_id',
                'co.nama as company_name',
                'sj.sj_count',
                'sj.first_delivery_date',
                'sj.last_delivery_date',
                DB::raw('COALESCE(inv.billable_count, 0) as billable_count'),
                DB::raw('COALESCE(inv.billable_amount, 0) as invoice_amount'),
                DB::raw('COALESCE(inv.paid_amount, 0) as paid_amount'),
                DB::raw('COALESCE(inv.outstanding_amount, 0) as outstanding_amount'),
                'inv.earliest_unpaid_due_date',
                DB::raw(self::STATUS.' as payment_status'),
            ])
            ->where('t_purchase_orders.type', 'in')
            ->tap(fn (Builder $query) => $this->applyFilters($query, $filters));
    }

    private function deliveryAggregate(): QueryBuilder
    {
        return DB::table('t_delivery_note')
            ->select([
                'po_id',
                DB::raw('COUNT(DISTINCT id) as sj_count'),
                DB::raw('MIN(delivery_date) as first_delivery_date'),
                DB::raw('MAX(delivery_date) as last_delivery_date'),
                DB::raw('MAX(company_id) as company_id'),
            ])
            ->whereNotNull('po_id')
            ->groupBy('po_id');
    }

    private function invoiceAggregate(): QueryBuilder
    {
        return DB::table('t_invoices')
            ->select([
                'po_id',
                DB::raw('COUNT(*) as billable_count'),
                DB::raw('COALESCE(SUM(grand_total), 0) as billable_amount'),
                DB::raw('COALESCE(SUM(total_paid), 0) as paid_amount'),
                DB::raw('COALESCE(SUM(unpaid_balance), 0) as outstanding_amount'),
                DB::raw('MIN(CASE WHEN COALESCE(unpaid_balance, 0) > 0 THEN due_date END) as earliest_unpaid_due_date'),
            ])
            ->whereRaw(self::BILLABLE)
            ->groupBy('po_id');
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        foreach ([
            'po_id' => 't_purchase_orders.id',
            'customer_id' => 't_purchase_orders.customer_id',
            'supplier_id' => 't_purchase_orders.supplier_id',
            'company_id' => 'sj.company_id',
            'department_id' => 't_purchase_orders.po_source',
        ] as $parameter => $column) {
            if ($filters[$parameter] !== null) {
                $query->where($column, $filters[$parameter]);
            }
        }

        if ($filters['po_number'] !== null) {
            $query->where('t_purchase_orders.po_number', 'like', $filters['po_number'].'%');
        }

        if ($filters['sj_no'] !== null) {
            $query->whereExists(function (QueryBuilder $query) use ($filters): void {
                $query->select(DB::raw(1))
                    ->from('t_delivery_note')
                    ->whereColumn('t_delivery_note.po_id', 't_purchase_orders.id')
                    ->where('t_delivery_note.sj_no', $filters['sj_no']);
            });
        }

        if ($filters['delivery_date_from'] !== null) {
            $query->whereDate('sj.last_delivery_date', '>=', $filters['delivery_date_from']);
        }

        if ($filters['delivery_date_to'] !== null) {
            $query->whereDate('sj.first_delivery_date', '<=', $filters['delivery_date_to']);
        }

        if ($filters['po_date_from'] !== null) {
            $query->whereDate('t_purchase_orders.po_date', '>=', $filters['po_date_from']);
        }

        if ($filters['po_date_to'] !== null) {
            $query->whereDate('t_purchase_orders.po_date', '<=', $filters['po_date_to']);
        }

        if ($filters['payment_status'] === 'belum_lunas') {
            $query->whereRaw('COALESCE(inv.outstanding_amount, 0) > 0');
        } elseif ($filters['payment_status'] !== 'all') {
            $query->whereRaw(self::STATUS.' = ?', [$filters['payment_status']]);
        }

        if ($filters['has_invoice'] !== null) {
            $query->whereRaw('COALESCE(inv.billable_count, 0) '.($filters['has_invoice'] ? '>' : '=').' 0');
        }

        $search = $filters['search'];

        if ($search !== null) {
            $pattern = '%'.$search.'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->where('t_purchase_orders.po_number', 'like', $pattern)
                    ->orWhere('c.nama_customer', 'like', $pattern)
                    ->orWhere('s.supplier_name', 'like', $pattern)
                    ->orWhereExists(function (QueryBuilder $query) use ($pattern): void {
                        $query->select(DB::raw(1))
                            ->from('t_delivery_note')
                            ->whereColumn('t_delivery_note.po_id', 't_purchase_orders.id')
                            ->where('t_delivery_note.sj_no', 'like', $pattern);
                    });
            });
        }
    }

    /**
     * @param  array<int, int>  $poIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function deliveryNotes(array $poIds): array
    {
        if ($poIds === []) {
            return [];
        }

        return DB::table('t_delivery_note')
            ->whereIn('po_id', $poIds)
            ->select(['id', 'po_id', 'sj_no', 'delivery_date', 'status'])
            ->orderBy('delivery_date', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('po_id')
            ->map(fn ($rows) => $rows->map(fn ($row) => [
                'delivery_note_id' => $row->id,
                'sj_no' => $row->sj_no,
                'delivery_date' => $row->delivery_date,
                'status' => $row->status,
            ])->values()->all())
            ->all();
    }

    /**
     * @param  array<int, int>  $poIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function invoices(array $poIds): array
    {
        if ($poIds === []) {
            return [];
        }

        return DB::table('t_invoices')
            ->whereIn('po_id', $poIds)
            ->whereRaw(self::BILLABLE)
            ->select(['id', 'po_id', 'invoice_no', 'type', 'grand_total', 'total_paid', 'unpaid_balance', 'due_date'])
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('po_id')
            ->map(fn ($rows) => $rows->map(fn ($row) => [
                'invoice_id' => $row->id,
                'invoice_no' => $row->invoice_no,
                'type' => $row->type,
                'invoice_amount' => $this->money($row->grand_total),
                'paid_amount' => $this->money($row->total_paid),
                'outstanding_amount' => $this->money($row->unpaid_balance),
                'due_date' => $row->due_date,
            ])->values()->all())
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function aggregate(Builder $query, Request $request, array $filters): array
    {
        $countQuery = (clone $query)->withoutEagerLoads();
        $groupBy = $filters['group_by'] ?? 'total';

        if ($groupBy !== 'total' && ! array_key_exists($groupBy, self::GROUPS)) {
            return ['error' => 'Unsupported group_by for section tracking. Use total, '.implode(', ', array_keys(self::GROUPS)).'.'];
        }

        $total = $this->aggregate->total($countQuery);
        $limit = (int) ($request->get('count_limit') ?: 25);

        if ($groupBy === 'total') {
            $data = [['key' => 'total', 'label' => 'Total', 'count' => $total]];
            $truncated = false;
        } else {
            $grouped = $this->aggregate->group($countQuery, $groupBy, self::GROUPS[$groupBy], $limit);
            $data = $grouped['data'];
            $truncated = $grouped['truncated'];
        }

        return [
            'data' => $data,
            'meta' => [
                'count_only' => true,
                'section' => 'tracking',
                'total' => $total,
                'group_by' => $groupBy,
                'returned' => count($data),
                'truncated' => $truncated,
                'count_limit' => $limit,
                'limits' => ['max_groups' => MasterDataAggregate::MAX_GROUPS],
                'payment_status_filter' => $filters['payment_status'],
                'filters' => $filters,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        $status = strtolower((string) ($this->text($request->get('payment_status')) ?? ''));
        $statusMap = [
            'belum lunas' => 'belum_lunas',
            'belum_bayar' => 'unpaid',
            'sebagian' => 'partial',
            'lunas' => 'paid',
            'paid' => 'paid',
            'unpaid' => 'unpaid',
            'partial' => 'partial',
            'no invoice' => 'no_invoice',
            'belum ditagih' => 'no_invoice',
        ];

        return [
            'payment_status' => in_array($status, self::PAYMENT_STATUSES, true)
                ? $status
                : ($statusMap[$status] ?? 'all'),
            'po_id' => $this->integer($request->get('po_id')),
            'customer_id' => $this->integer($request->get('customer_id')),
            'supplier_id' => $this->integer($request->get('supplier_id')),
            'company_id' => $this->integer($request->get('company_id')),
            'department_id' => $this->integer($request->get('department_id') ?? $request->get('po_source')),
            'po_number' => $this->text($request->get('po_number')),
            'sj_no' => $this->text($request->get('sj_no')),
            'delivery_date_from' => $this->date($request->get('delivery_date_from')),
            'delivery_date_to' => $this->date($request->get('delivery_date_to')),
            'po_date_from' => $this->date($request->get('po_date_from')),
            'po_date_to' => $this->date($request->get('po_date_to')),
            'has_invoice' => $this->boolean($request->get('has_invoice')),
            'search' => $this->text($request->get('search')),
            'group_by' => $this->text($request->get('group_by')) ?? $this->text($request->get('count_by')),
            'count_only' => filter_var($request->get('count_only'), FILTER_VALIDATE_BOOLEAN),
        ];
    }

    private function boolean(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private function money(mixed $value): float
    {
        return round((float) $value, 2);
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

    private function date(mixed $value): ?string
    {
        $text = $this->text($value);

        if ($text === null || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $text)) {
            return null;
        }

        return $text;
    }
}
