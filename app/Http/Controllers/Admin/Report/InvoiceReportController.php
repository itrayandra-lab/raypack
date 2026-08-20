<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class InvoiceReportController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view report invoices'), 403);

        $user = Auth::user();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        // ── Company access ───────────────────────────────────────────────────
        if ($isExcludedRole) {
            $userCompanies = Company::orderBy('nama')->get();
        } else {
            $userCompanies = $user->companies()->get();
            if ($userCompanies->isEmpty() && $user->employee && $user->employee->company) {
                $userCompanies = collect([$user->employee->company]);
            }
        }

        $hasMultipleCompanies = $userCompanies->count() > 1;
        $activeCompanyId = session('active_company_id');

        if (!$activeCompanyId && $userCompanies->isNotEmpty()) {
            if ($hasMultipleCompanies) {
                $activeCompanyId = 'all';
            } else {
                $activeCompanyId = $userCompanies->first()->id;
            }
            session(['active_company_id' => $activeCompanyId]);
        }

        // ── Date validation ──────────────────────────────────────────────────
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start = \Carbon\Carbon::parse($request->start_date);
            $end   = \Carbon\Carbon::parse($request->end_date);
            if ($start->diffInDays($end) > 365) {
                return $request->ajax()
                    ? response()->json(['error' => 'Rentang tanggal maksimal 1 tahun (365 hari).'], 422)
                    : back()->with('error', 'Rentang tanggal maksimal 1 tahun (365 hari).');
            }
        }

        // ── DataTable response ──────────────────────────────────────────────
        if ($request->ajax() && !$request->has('monthly') && !$request->has('rekap')) {
            $query = $this->baseQuery()
                ->leftJoin('m_customer', 'm_customer.id', '=', 't_purchase_orders.customer_id');

            $this->applyCompanyAccess($query, $user);

            $this->applyFilters($query, $request);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('invoice_number_link', function ($row) {
                    $url = route('invoices.show', $row->id);
                    return '<a href="' . $url . '" target="_blank" class="text-primary" style="font-weight:600;">'
                        . ($row->invoice_no ?? '-') . '</a>';
                })
                ->addColumn('invoice_date_display', function ($row) {
                    $tgl = $row->created_at ? $row->created_at->format('d/m/Y') : '-';
                    $jatuh = $row->due_date ? $row->due_date->format('d/m/Y') : '-';
                    return '<div>' . $tgl . '</div><small class="text-muted">Jatuh: ' . $jatuh . '</small>';
                })
                ->addColumn('po_display', function ($row) {
                    if (!$row->po_number) return '-';
                    $tgl = $row->po_date ? \Carbon\Carbon::parse($row->po_date)->format('d/m/Y') : '-';
                    return '<div><strong>' . $row->po_number . '</strong></div><small class="text-muted">' . $tgl . '</small>';
                })
                ->addColumn('customer_name', fn($r) => $r->customer_name ?? '-')
                ->addColumn('type_badge', function ($row) {
                    $class = $row->type === 'PROFORMA' ? 'label-info' : 'label-success';
                    return '<span class="label ' . $class . '">' . ($row->type ?? '-') . '</span>';
                })
                ->addColumn('payment_status_badge', function ($row) {
                    return $this->paymentStatusBadge($row);
                })
                ->addColumn('ppn_display', function ($row) {
                    if (!auth()->user()->can('view purchase order prices')) {
                        return '<span class="text-muted">-</span>';
                    }
                    $isDpProforma = $row->type === 'PROFORMA' && (float) ($row->dp_amount ?? 0) > 0;
                    if ($isDpProforma) {
                        $pct = (float) ($row->dp_percentage ?? 0);
                        $dec = (floor($pct) == $pct) ? 0 : 2;
                        $pctTxt = $pct > 0 ? number_format($pct, $dec, '.', ',') . '% ' : '';
                        return $pctTxt . '(Rp ' . number_format((float) $row->dp_amount, 0, ',', '.') . ')';
                    }
                    $baseTagihan = (float) ($row->subtotal_items ?? 0) - (float) ($row->discount_amount ?? 0);
                    $ppn = $row->is_ppn ? $baseTagihan * (float) $row->tax_rate_value / 100 : 0;
                    return $ppn > 0 ? number_format($ppn, 0, ',', '.') : '-';
                })
                ->addColumn('grand_total_display', function ($row) {
                    if (!auth()->user()->can('view purchase order prices')) {
                        return '<span class="text-muted">-</span>';
                    }
                    return number_format((float) ($row->grand_total ?? 0), 0, ',', '.');
                })
                ->addColumn('total_paid_display', fn($r) => number_format((float) ($r->total_paid ?? 0), 0, ',', '.'))
                ->addColumn('unpaid_balance_display', function ($row) {
                    $sisa = (float) ($row->unpaid_balance ?? 0);
                    return '<span class="' . ($sisa > 0 ? 'text-danger' : 'text-success') . '">'
                        . number_format($sisa, 0, ',', '.') . '</span>';
                })
                ->rawColumns([
                    'invoice_number_link', 'invoice_date_display', 'po_display',
                    'type_badge', 'payment_status_badge',
                    'ppn_display', 'grand_total_display', 'unpaid_balance_display',
                ])
                ->make(true);
        }

        // ── Rekap per customer ───────────────────────────────────────────────
        if ($request->ajax() && $request->has('rekap')) {
            return $this->rekapData($request);
        }

        // ── Monthly chart data ───────────────────────────────────────────────
        if ($request->ajax() && $request->has('monthly')) {
            return $this->monthlyData($request);
        }

        // ── Page load ─────────────────────────────────────────────────────────
        $page = 'Report Invoice';
        return view('pages.admin.report.invoice.index', compact(
            'page', 'userCompanies', 'hasMultipleCompanies', 'activeCompanyId', 'isExcludedRole'
        ));
    }

    // ── Query builder ───────────────────────────────────────────────────────

    private function baseQuery()
    {
        return Invoice::query()
            ->select([
                't_invoices.*',
                't_purchase_orders.po_number as po_number',
                't_purchase_orders.po_date as po_date',
                'm_customer.nama_customer as customer_name',
                DB::raw('(SELECT SUM(subtotal) FROM t_invoice_items WHERE t_invoice_items.invoice_id = t_invoices.id) as subtotal_items'),
            ])
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id')
            ->orderBy('t_invoices.created_at', 'desc');
    }

    // ── Rekap per customer ───────────────────────────────────────────────────

    private function buildRekapQuery()
    {
        return DB::table('t_invoices')
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id')
            ->leftJoin('m_customer', 'm_customer.id', '=', 't_purchase_orders.customer_id')
            ->select([
                'm_customer.id as customer_id',
                'm_customer.nama_customer as customer_name',
                DB::raw('COUNT(t_invoices.id) as total_invoice'),
                // ── PROFORMA ──
                DB::raw("COALESCE(SUM(CASE WHEN t_invoices.type = 'PROFORMA' THEN 1 ELSE 0 END),0) as proforma_count"),
                DB::raw("COALESCE(SUM(CASE WHEN t_invoices.type = 'PROFORMA' THEN COALESCE(t_invoices.grand_total,0) ELSE 0 END),0) as proforma_total"),
                DB::raw("COALESCE(SUM(CASE WHEN t_invoices.type = 'PROFORMA' THEN COALESCE(t_invoices.total_paid,0) ELSE 0 END),0) as proforma_paid"),
                DB::raw("COALESCE(SUM(CASE WHEN t_invoices.type = 'PROFORMA' THEN COALESCE(t_invoices.unpaid_balance,0) ELSE 0 END),0) as proforma_unpaid"),
                // ── FINAL ──
                DB::raw("COALESCE(SUM(CASE WHEN t_invoices.type = 'FINAL' THEN 1 ELSE 0 END),0) as final_count"),
                DB::raw("COALESCE(SUM(CASE WHEN t_invoices.type = 'FINAL' THEN COALESCE(t_invoices.grand_total,0) ELSE 0 END),0) as final_total"),
                DB::raw("COALESCE(SUM(CASE WHEN t_invoices.type = 'FINAL' THEN COALESCE(t_invoices.total_paid,0) ELSE 0 END),0) as final_paid"),
                DB::raw("COALESCE(SUM(CASE WHEN t_invoices.type = 'FINAL' THEN COALESCE(t_invoices.unpaid_balance,0) ELSE 0 END),0) as final_unpaid"),
                // ── TOTAL ──
                DB::raw('COALESCE(SUM(COALESCE(t_invoices.grand_total,0)),0) as grand_total'),
                DB::raw('COALESCE(SUM(COALESCE(t_invoices.total_paid,0)),0) as total_paid'),
                DB::raw('COALESCE(SUM(COALESCE(t_invoices.unpaid_balance,0)),0) as unpaid_balance'),
            ]);
    }

    private function rekapData(Request $request)
    {
        $user = Auth::user();

        $query = $this->buildRekapQuery();

        $this->applyCompanyAccess($query, $user);
        $this->applyFilters($query, $request);

        $query->groupBy('m_customer.id', 'm_customer.nama_customer');

        $canViewPrices = auth()->user()->can('view purchase order prices');

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('customer_display', function ($row) {
                return '<div style="font-weight:600;">' . ($row->customer_name ?? '-') . '</div>';
            })
            ->addColumn('proforma_count_display', fn($r) => (int) $r->proforma_count)
            ->addColumn('proforma_total_display', function ($r) use ($canViewPrices) {
                if (!$canViewPrices) return '<span class="text-muted">-</span>';
                $v = (float) $r->proforma_total;
                return $v > 0 ? number_format($v, 0, ',', '.') : '<span class="text-muted">-</span>';
            })
            ->addColumn('proforma_paid_display', function ($r) use ($canViewPrices) {
                if (!$canViewPrices) return '<span class="text-muted">-</span>';
                $v = (float) $r->proforma_paid;
                return $v > 0 ? number_format($v, 0, ',', '.') : '<span class="text-muted">-</span>';
            })
            ->addColumn('proforma_unpaid_display', function ($r) use ($canViewPrices) {
                if (!$canViewPrices) return '<span class="text-muted">-</span>';
                $v = (float) $r->proforma_unpaid;
                if ($v <= 0) return '<span class="text-success">LUNAS</span>';
                return '<span class="text-danger">' . number_format($v, 0, ',', '.') . '</span>';
            })
            ->addColumn('final_count_display', fn($r) => (int) $r->final_count)
            ->addColumn('final_total_display', function ($r) use ($canViewPrices) {
                if (!$canViewPrices) return '<span class="text-muted">-</span>';
                $v = (float) $r->final_total;
                return $v > 0 ? number_format($v, 0, ',', '.') : '<span class="text-muted">-</span>';
            })
            ->addColumn('final_paid_display', function ($r) use ($canViewPrices) {
                if (!$canViewPrices) return '<span class="text-muted">-</span>';
                $v = (float) $r->final_paid;
                return $v > 0 ? number_format($v, 0, ',', '.') : '<span class="text-muted">-</span>';
            })
            ->addColumn('final_unpaid_display', function ($r) use ($canViewPrices) {
                if (!$canViewPrices) return '<span class="text-muted">-</span>';
                $v = (float) $r->final_unpaid;
                if ($v <= 0) return '<span class="text-success">LUNAS</span>';
                return '<span class="text-danger">' . number_format($v, 0, ',', '.') . '</span>';
            })
            ->addColumn('total_invoice_display', function ($row) {
                $count = (int) $row->total_invoice;
                if (!$row->customer_id) {
                    return (string) $count;
                }
                return '<a href="javascript:void(0);" class="btn-view-customer" data-customer-id="' . e($row->customer_id) . '" data-customer-name="' . e($row->customer_name ?? '') . '" style="font-weight:600; text-decoration:underline;" title="Lihat invoice customer ini">' . $count . '</a>';
            })
            ->addColumn('grand_total_display', function ($row) use ($canViewPrices) {
                if (!$canViewPrices) {
                    return '<span class="text-muted">-</span>';
                }
                return number_format((float) $row->grand_total, 0, ',', '.');
            })
            ->addColumn('total_paid_display', function ($row) use ($canViewPrices) {
                if (!$canViewPrices) {
                    return '<span class="text-muted">-</span>';
                }
                return number_format((float) $row->total_paid, 0, ',', '.');
            })
            ->addColumn('unpaid_balance_display', function ($row) use ($canViewPrices) {
                if (!$canViewPrices) {
                    return '<span class="text-muted">-</span>';
                }
                $sisa = (float) $row->unpaid_balance;
                return '<span class="' . ($sisa > 0 ? 'text-danger' : 'text-success') . '">'
                    . number_format($sisa, 0, ',', '.') . '</span>';
            })
            ->rawColumns([
                'customer_display', 'proforma_total_display', 'proforma_paid_display', 'proforma_unpaid_display',
                'final_total_display', 'final_paid_display', 'final_unpaid_display',
                'total_invoice_display', 'grand_total_display', 'total_paid_display', 'unpaid_balance_display',
            ])
            ->make(true);
    }

    private function applyFilters($query, Request $request)
    {
        // Filter: company
        if ($request->filled('company_id') && $request->company_id !== 'all') {
            $query->where('t_invoices.company_id', $request->company_id);
        }

        // Filter: tipe invoice (PROFORMA / FINAL)
        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('t_invoices.type', strtoupper($request->type));
        }

        // Filter: status pembayaran
        if ($request->filled('payment') && $request->payment !== 'all') {
            $this->applyPaymentFilter($query, $request->payment);
        }

        // Filter: tanggal (created_at)
        if ($request->filled('date_from')) {
            $query->whereDate('t_invoices.created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('t_invoices.created_at', '<=', $request->date_to);
        }

        // Filter: customer
        if ($request->has('customer_id') && $request->customer_id !== 'all' && $request->customer_id !== 'null' && $request->customer_id !== '') {
            $query->where('t_purchase_orders.customer_id', $request->customer_id);
        }

        // Filter: No PO
        if ($request->filled('po_number')) {
            $query->where('t_purchase_orders.po_number', 'like', '%' . $request->po_number . '%');
        }

        // Filter: No Invoice
        if ($request->filled('invoice_no')) {
            $query->where('t_invoices.invoice_no', 'like', '%' . $request->invoice_no . '%');
        }
    }

    private function applyChartFilters($query, Request $request)
    {
        $this->applyFilters($query, $request);
    }

    private function applyCompanyAccess($query, $user)
    {
        $activeCompanyId = session('active_company_id') ?? $user->getActiveCompanyId();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
                if (!empty($userCompanies)) {
                    $query->whereIn('t_invoices.company_id', $userCompanies);
                }
            }
        } elseif ($activeCompanyId) {
            $query->where('t_invoices.company_id', $activeCompanyId);
        }
    }

    private function applyPaymentFilter($query, $payment)
    {
        if ($payment === 'lunas') {
            $query->where('t_invoices.unpaid_balance', '<=', 0)->where('t_invoices.grand_total', '>', 0);
        } elseif ($payment === 'sebagian') {
            $query->where('t_invoices.total_paid', '>', 0)->where('t_invoices.unpaid_balance', '>', 0);
        } elseif ($payment === 'belum') {
            $query->where(function ($q) {
                $q->where('t_invoices.total_paid', '<=', 0)
                  ->orWhere('t_invoices.grand_total', '<=', 0);
            });
        }
    }

    private function paymentStatusBadge($row)
    {
        $grand = (float) ($row->grand_total ?? 0);
        $paid  = (float) ($row->total_paid ?? 0);
        $sisa  = (float) ($row->unpaid_balance ?? 0);

        if ($sisa <= 0 && $grand > 0) {
            return '<span class="label label-success">LUNAS</span>';
        } elseif ($paid > 0) {
            return '<span class="label label-warning">SEBAGIAN</span>';
        }
        return '<span class="label label-danger">BELUM BAYAR</span>';
    }

    // ── Charts ──────────────────────────────────────────────────────────────

    private function monthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        $types = ['proforma', 'final'];
        $typeLabels = [
            'proforma' => 'PROFORMA',
            'final'    => 'FINAL',
        ];

        $payments = ['lunas', 'sebagian', 'belum'];
        $paymentLabels = [
            'lunas'    => 'Lunas',
            'sebagian' => 'Sebagian',
            'belum'    => 'Belum Bayar',
        ];

        $user = Auth::user();

        // ── Per-pembayaran count per bulan ───────────────────────────────────
        $baseQuery = Invoice::query()
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id');
        $this->applyCompanyAccess($baseQuery, $user);
        $this->applyChartFilters($baseQuery, $request);

        $rows = (clone $baseQuery)
            ->select(
                DB::raw('MONTH(t_invoices.created_at) as month_num'),
                DB::raw("SUM(CASE WHEN t_invoices.unpaid_balance <= 0 AND t_invoices.grand_total > 0 THEN 1 ELSE 0 END) as lunas"),
                DB::raw("SUM(CASE WHEN t_invoices.total_paid > 0 AND t_invoices.unpaid_balance > 0 THEN 1 ELSE 0 END) as sebagian"),
                DB::raw("SUM(CASE WHEN t_invoices.total_paid <= 0 OR t_invoices.grand_total <= 0 THEN 1 ELSE 0 END) as belum"),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('month_num')
            ->get();

        $grouped = [];
        foreach ($rows as $r) {
            $m = (int) $r->month_num;
            $grouped[$m] = [
                'lunas'    => (int) $r->lunas,
                'sebagian' => (int) $r->sebagian,
                'belum'    => (int) $r->belum,
                'total'    => (int) $r->total,
            ];
        }

        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $g = $grouped[$m] ?? ['lunas' => 0, 'sebagian' => 0, 'belum' => 0, 'total' => 0];
            $result[] = [
                'bulan'    => $monthNames[$m - 1],
                'lunas'    => $g['lunas'],
                'sebagian' => $g['sebagian'],
                'belum'    => $g['belum'],
                'total'    => $g['total'],
            ];
        }

        // ── Grand total nilai per bulan ──────────────────────────────────────
        $totalQuery = Invoice::query()
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id');
        $this->applyCompanyAccess($totalQuery, $user);
        $this->applyChartFilters($totalQuery, $request);

        $totalRows = (clone $totalQuery)
            ->select(
                DB::raw('MONTH(t_invoices.created_at) as month_num'),
                DB::raw('COALESCE(SUM(t_invoices.grand_total), 0) as total_value')
            )
            ->whereNotNull('t_invoices.grand_total')
            ->groupBy('month_num')
            ->orderBy('month_num')
            ->get();

        $monthlyTotals = array_fill(0, 12, 0);
        foreach ($totalRows as $r) {
            $monthlyTotals[(int) $r->month_num - 1] = (float) $r->total_value;
        }

        $overallTotal = array_sum($monthlyTotals);

        // ── Per-type total (doughnut) ────────────────────────────────────────
        $typeQuery = Invoice::query()
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id');
        $this->applyCompanyAccess($typeQuery, $user);
        $this->applyChartFilters($typeQuery, $request);

        $typeRows = (clone $typeQuery)
            ->select('t_invoices.type', DB::raw('COUNT(*) as total'), DB::raw('COALESCE(SUM(t_invoices.grand_total), 0) as total_value'))
            ->groupBy('t_invoices.type')
            ->get();

        $typeTotals = [];
        $typeValues = [];
        foreach ($types as $t) {
            $typeTotals[$t] = 0;
            $typeValues[$t] = 0;
        }
        foreach ($typeRows as $r) {
            $key = strtolower($r->type ?? '');
            if (isset($typeTotals[$key])) {
                $typeTotals[$key] = (int) $r->total;
                $typeValues[$key] = (float) $r->total_value;
            }
        }

        // ── Per-payment total (summary cards) ────────────────────────────────
        $paymentQuery = Invoice::query()
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id');
        $this->applyCompanyAccess($paymentQuery, $user);
        $this->applyChartFilters($paymentQuery, $request);

        $paymentRows = (clone $paymentQuery)
            ->select(
                DB::raw("SUM(CASE WHEN t_invoices.unpaid_balance <= 0 AND t_invoices.grand_total > 0 THEN 1 ELSE 0 END) as lunas"),
                DB::raw("SUM(CASE WHEN t_invoices.total_paid > 0 AND t_invoices.unpaid_balance > 0 THEN 1 ELSE 0 END) as sebagian"),
                DB::raw("SUM(CASE WHEN t_invoices.total_paid <= 0 OR t_invoices.grand_total <= 0 THEN 1 ELSE 0 END) as belum"),
                DB::raw('COUNT(*) as total')
            )
            ->first();

        $paymentTotals = [
            'lunas'    => (int) ($paymentRows->lunas ?? 0),
            'sebagian' => (int) ($paymentRows->sebagian ?? 0),
            'belum'    => (int) ($paymentRows->belum ?? 0),
        ];

        // ── Top 10 Customers (by total grand total) ─────────────────────────
        $topQuery = Invoice::query()
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id');
        $this->applyCompanyAccess($topQuery, $user);
        $this->applyChartFilters($topQuery, $request);

        $topRows = (clone $topQuery)
            ->select(
                't_purchase_orders.customer_id',
                DB::raw('COUNT(*) as total_inv'),
                DB::raw('COALESCE(SUM(t_invoices.grand_total), 0) as total_value')
            )
            ->whereNotNull('t_purchase_orders.customer_id')
            ->groupBy('t_purchase_orders.customer_id')
            ->orderByDesc('total_value')
            ->limit(10)
            ->get();

        $topCustomerIds = $topRows->pluck('customer_id');
        $customerNames = [];
        if ($topCustomerIds->isNotEmpty()) {
            $customerNames = Customer::whereIn('id', $topCustomerIds)
                ->pluck('nama_customer', 'id')
                ->toArray();
        }

        $topCustomers = [];
        foreach ($topRows as $r) {
            $name = $customerNames[$r->customer_id] ?? 'Unknown';
            $topCustomers[] = [
                'customer'   => $name,
                'total_inv'  => (int) $r->total_inv,
                'total_value' => (float) $r->total_value,
            ];
        }

        return response()->json([
            'data'           => $result,
            'type_labels'    => $typeLabels,
            'payment_labels' => $paymentLabels,
            'monthly_totals' => $monthlyTotals,
            'type_totals'    => $typeTotals,
            'type_values'    => $typeValues,
            'payment_totals' => $paymentTotals,
            'overall_total'  => $overallTotal,
            'top_customers'  => $topCustomers,
        ]);
    }

    // ── Export ──────────────────────────────────────────────────────────────

    public function exportExcel(Request $request)
    {
        abort_unless(auth()->user()->can('view report invoices'), 403);

        set_time_limit(300);

        $dateFrom = $request->get('start_date');
        $dateTo   = $request->get('end_date');

        if ($dateFrom && $dateTo) {
            $start = \Carbon\Carbon::parse($dateFrom);
            $end   = \Carbon\Carbon::parse($dateTo);
            if ($start->diffInDays($end) > 365) {
                return back()->with('error', 'Rentang tanggal maksimal 1 tahun (365 hari).');
            }
        }

        $user = Auth::user();

        $query = $this->buildRekapQuery()
            ->groupBy('m_customer.id', 'm_customer.nama_customer')
            ->orderByRaw('grand_total DESC');

        $this->applyCompanyAccess($query, $user);
        $this->applyFilters($query, $request);

        $rekapRows = $query->get();

        if ($rekapRows->isEmpty()) {
            return back()->with('error', 'Tidak ada data invoice untuk diexport.');
        }

        $export = new \App\Exports\InvoiceReportExport();
        return $export->download($rekapRows, $dateFrom, $dateTo);
    }

    public function exportListExcel(Request $request)
    {
        abort_unless(auth()->user()->can('view report invoices'), 403);

        set_time_limit(300);

        $dateFrom = $request->get('start_date');
        $dateTo   = $request->get('end_date');

        if ($dateFrom && $dateTo) {
            $start = \Carbon\Carbon::parse($dateFrom);
            $end   = \Carbon\Carbon::parse($dateTo);
            if ($start->diffInDays($end) > 365) {
                return back()->with('error', 'Rentang tanggal maksimal 1 tahun (365 hari).');
            }
        }

        $user = Auth::user();

        $query = $this->baseQuery()
            ->leftJoin('m_customer', 'm_customer.id', '=', 't_purchase_orders.customer_id')
            ->orderBy('t_invoices.created_at', 'desc');

        $this->applyCompanyAccess($query, $user);
        $this->applyFilters($query, $request);

        $listRows = $query->get();

        if ($listRows->isEmpty()) {
            return back()->with('error', 'Tidak ada data invoice untuk di-export.');
        }

        $export = new \App\Exports\InvoiceListExport();
        return $export->download($listRows, $dateFrom, $dateTo);
    }

    // ── Select2 AJAX ────────────────────────────────────────────────────────

    public function searchCustomers(Request $request)
    {
        $q = $request->get('q', '');
        $customers = Customer::where('nama_customer', 'like', "%{$q}%")
            ->limit(20)
            ->get(['id', 'nama_customer']);

        return response()->json(['results' => $customers->map(fn($c) => [
            'id' => $c->id, 'text' => $c->nama_customer,
        ])]);
    }
}