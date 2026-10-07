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
                    return $ppn > 0 ? 'Rp ' . number_format($ppn, 0, ',', '.') : '-';
                })
                ->addColumn('grand_total_display', function ($row) {
                    if (!auth()->user()->can('view purchase order prices')) {
                        return '<span class="text-muted">-</span>';
                    }
                    return 'Rp ' . number_format((float) ($row->grand_total ?? 0), 0, ',', '.');
                })
                ->addColumn('total_paid_display', fn($r) => 'Rp ' . number_format((float) ($r->total_paid ?? 0), 0, ',', '.'))
                ->addColumn('unpaid_balance_display', function ($row) {
                    if ($row->type === 'PROFORMA' && !empty($row->closed_at)) {
                        return '<span class="text-muted">SUDAH DITAGIHKAN DI FINAL' . ($row->final_invoice_no ? ' (' . $row->final_invoice_no . ')' : '') . '</span>';
                    }
                    $sisa = (float) ($row->unpaid_balance ?? 0);
                    return '<span class="' . ($sisa > 0 ? 'text-danger' : 'text-success') . '">'
                        . 'Rp ' . number_format($sisa, 0, ',', '.') . '</span>';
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
                DB::raw('(SELECT invoice_no FROM t_invoices fi WHERE fi.id = t_invoices.final_invoice_id) as final_invoice_no'),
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
                DB::raw('COALESCE(SUM(CASE WHEN (t_invoices.type <> \'PROFORMA\' OR t_invoices.closed_at IS NULL) THEN COALESCE(t_invoices.grand_total,0) ELSE 0 END),0) as grand_total'),
                DB::raw('COALESCE(SUM(CASE WHEN (t_invoices.type <> \'PROFORMA\' OR t_invoices.closed_at IS NULL) THEN COALESCE(t_invoices.total_paid,0) ELSE 0 END),0) as total_paid'),
                DB::raw('COALESCE(SUM(CASE WHEN (t_invoices.type <> \'PROFORMA\' OR t_invoices.closed_at IS NULL) THEN COALESCE(t_invoices.unpaid_balance,0) ELSE 0 END),0) as unpaid_balance'),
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
            ->addColumn('expand', function ($row) {
                return '<span class="rekap-expand" style="cursor:pointer; user-select:none;" title="Lihat rincian PO"><i class="fa fa-chevron-right" style="color:#2c3e50;"></i></span>';
            })
            ->addColumn('customer_display', function ($row) {
                return '<div style="font-weight:600;">' . ($row->customer_name ?? '-') . '</div>';
            })
            ->addColumn('grand_total_display', function ($row) use ($canViewPrices) {
                if (!$canViewPrices) {
                    return '<span class="text-muted">-</span>';
                }
                return 'Rp ' . number_format((float) $row->grand_total, 0, ',', '.');
            })
            ->addColumn('total_paid_display', function ($row) use ($canViewPrices) {
                if (!$canViewPrices) {
                    return '<span class="text-muted">-</span>';
                }
                return 'Rp ' . number_format((float) $row->total_paid, 0, ',', '.');
            })
            ->addColumn('unpaid_balance_display', function ($row) use ($canViewPrices) {
                if (!$canViewPrices) {
                    return '<span class="text-muted">-</span>';
                }
                $sisa = (float) $row->unpaid_balance;
                if ($sisa <= 0) {
                    return '<span class="text-success">LUNAS</span>';
                }
                return '<span class="text-danger">Rp ' . number_format($sisa, 0, ',', '.') . '</span>';
            })
            ->rawColumns([
                'expand', 'customer_display', 'grand_total_display', 'total_paid_display', 'unpaid_balance_display',
            ])
            ->make(true);
    }

    public function rekapDetail(Request $request)
    {
        $customerId = $request->get('customer_id');
        if (!$customerId) {
            return response('<tr><td colspan="6" class="text-muted text-center">Customer tidak ditemukan.</td></tr>');
        }

        $user = Auth::user();

        $query = DB::table('t_invoices')
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id')
            ->leftJoin('m_attribute', 'm_attribute.id', '=', 't_purchase_orders.po_category')
            ->where('t_purchase_orders.customer_id', $customerId)
            ->select([
                't_purchase_orders.id as po_id',
                't_purchase_orders.po_number as po_number',
                'm_attribute.name as po_category_name',
                DB::raw('COUNT(t_invoices.id) as invoice_count'),
                DB::raw('COALESCE(SUM(CASE WHEN (t_invoices.type <> \'PROFORMA\' OR t_invoices.closed_at IS NULL) THEN COALESCE(t_invoices.grand_total,0) ELSE 0 END),0) as grand_total'),
                DB::raw('COALESCE(SUM(CASE WHEN (t_invoices.type <> \'PROFORMA\' OR t_invoices.closed_at IS NULL) THEN COALESCE(t_invoices.total_paid,0) ELSE 0 END),0) as total_paid'),
                DB::raw('COALESCE(SUM(CASE WHEN (t_invoices.type <> \'PROFORMA\' OR t_invoices.closed_at IS NULL) THEN COALESCE(t_invoices.unpaid_balance,0) ELSE 0 END),0) as unpaid_balance'),
            ]);

        $this->applyCompanyAccess($query, $user);
        $this->applyFilters($query, $request);

        $query->groupBy('t_purchase_orders.id', 't_purchase_orders.po_number', 'm_attribute.name')
            ->orderBy('t_purchase_orders.po_number');

        $canViewPrices = auth()->user()->can('view purchase order prices');

        $rows = $query->get();

        if ($rows->isEmpty()) {
            return response('<div class="text-center text-muted" style="padding:8px;">Tidak ada data invoice untuk customer ini.</div>');
        }

        $html = '<table class="table table-condensed table-bordered table-striped po-breakdown-table" style="margin:0; width:100%; background:#fff;">'
              . '<thead><tr class="active">'
              . '<th style="width:3%; text-align:center;"></th>'
              . '<th style="width:4%; text-align:center;">No</th>'
              . '<th>PO Number</th>'
              . '<th>Kategori</th>'
              . '<th style="text-align:center;">Invoice</th>'
              . '<th style="text-align:right;">Grand Total PO</th>'
              . '<th style="text-align:right;">Dibayar</th>'
              . '<th style="text-align:right;">Sisa</th>'
              . '</tr></thead><tbody>';

        $i = 1;
        foreach ($rows as $r) {
            $sisa = (float) $r->unpaid_balance;

            $html .= '<tr class="po-expandable" data-po-id="' . (int) $r->po_id . '" style="cursor:pointer;">'
                . '<td class="po-expand" style="text-align:center; user-select:none;"><i class="fa fa-chevron-right" style="color:#2c3e50;"></i></td>'
                . '<td style="text-align:center;">' . $i++ . '</td>'
                . '<td><a href="' . route('purchase-orders-in.show', $r->po_id) . '" class="text-primary" target="_blank" style="font-weight:600;">' . e($r->po_number ?? '-') . '</a></td>'
                . '<td>' . e($r->po_category_name ?? '-') . '</td>'
                . '<td style="text-align:center;">' . (int) $r->invoice_count . '</td>';

            if (!$canViewPrices) {
                $html .= '<td class="text-muted" style="text-align:right;">-</td>'
                      . '<td class="text-muted" style="text-align:right;">-</td>'
                      . '<td class="text-muted" style="text-align:right;">-</td>';
            } else {
                $html .= '<td style="text-align:right;">Rp ' . number_format((float) $r->grand_total, 0, ',', '.') . '</td>'
                    . '<td style="text-align:right;">Rp ' . number_format((float) $r->total_paid, 0, ',', '.') . '</td>'
                    . '<td style="text-align:right;">' . ($sisa <= 0 ? '<span class="text-success">LUNAS</span>' : '<span class="text-danger">Rp ' . number_format($sisa, 0, ',', '.') . '</span>') . '</td>';
            }

            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        return response($html);
    }

    public function rekapInvoiceDetail(Request $request)
    {
        $poId = $request->get('po_id');
        if (!$poId) {
            return response('<tr><td colspan="6" class="text-muted text-center">PO tidak ditemukan.</td></tr>');
        }

        $user = Auth::user();

        $query = DB::table('t_invoices')
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id')
            ->where('t_invoices.po_id', $poId)
            ->select([
                't_invoices.id as invoice_id',
                't_invoices.invoice_no as invoice_no',
                't_invoices.type as type',
                't_invoices.created_at as created_at',
                't_invoices.grand_total as grand_total',
                't_invoices.total_paid as total_paid',
                't_invoices.unpaid_balance as unpaid_balance',
                't_invoices.closed_at as closed_at',
            ]);

        $this->applyCompanyAccess($query, $user);
        $this->applyFilters($query, $request);

        $query->orderBy('t_invoices.created_at');

        $canViewPrices = auth()->user()->can('view purchase order prices');

        $rows = $query->get();

        if ($rows->isEmpty()) {
            return response('<div class="text-muted text-center" style="padding:6px;">Tidak ada invoice untuk PO ini.</div>');
        }

        $html = '<table class="table table-condensed table-bordered table-striped invoice-breakdown-table" style="margin:0; width:100%; background:#fff;">'
              . '<thead><tr class="active">'
              . '<th style="width:4%; text-align:center;">No</th>'
              . '<th>No. Invoice</th>'
              . '<th>Tipe</th>'
              . '<th style="text-align:right;">Grand Total</th>'
              . '<th style="text-align:right;">Dibayar</th>'
              . '<th style="text-align:right;">Sisa</th>'
              . '</tr></thead><tbody>';

        $i = 1;
        foreach ($rows as $r) {
            $sisa = (float) $r->unpaid_balance;
            $tgl  = $r->created_at ? date('d/m/Y', strtotime($r->created_at)) : '-';

            $html .= '<tr>'
                . '<td style="text-align:center;">' . $i++ . '</td>'
                . '<td><a href="' . route('invoices.show', $r->invoice_id) . '" class="text-primary" target="_blank" style="font-weight:600;">' . e($r->invoice_no ?? '-') . '</a><br><small class="text-muted">' . $tgl . '</small></td>'
                . '<td>' . e($r->type ?? '-') . '</td>';

            if (!$canViewPrices) {
                $html .= '<td class="text-muted" style="text-align:right;">-</td>'
                      . '<td class="text-muted" style="text-align:right;">-</td>'
                      . '<td class="text-muted" style="text-align:right;">-</td>';
            } elseif (($r->type ?? null) === 'PROFORMA' && !empty($r->closed_at)) {
                $html .= '<td style="text-align:right;">Rp ' . number_format((float) $r->grand_total, 0, ',', '.') . '</td>'
                    . '<td style="text-align:right;">Rp ' . number_format((float) $r->total_paid, 0, ',', '.') . '</td>'
                    . '<td style="text-align:right;"><span class="label label-default">SUDAH DITAGIHKAN DI FINAL</span></td>';
            } else {
                $html .= '<td style="text-align:right;">Rp ' . number_format((float) $r->grand_total, 0, ',', '.') . '</td>'
                    . '<td style="text-align:right;">Rp ' . number_format((float) $r->total_paid, 0, ',', '.') . '</td>'
                    . '<td style="text-align:right;">' . ($sisa <= 0 ? '<span class="text-success">LUNAS</span>' : '<span class="text-danger">Rp ' . number_format($sisa, 0, ',', '.') . '</span>') . '</td>';
            }

            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        return response($html);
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
            // Proforma closed mengikuti status FINAL-nya; kecuali dipilih filter "Sudah Ditagihkan"
            if ($request->payment !== 'closed') {
                $query->where(function ($q) {
                    $q->whereNull('t_invoices.closed_at')
                      ->orWhere('t_invoices.type', '<>', 'PROFORMA');
                });
            }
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
        } elseif ($payment === 'closed') {
            $query->where('t_invoices.type', 'PROFORMA')->whereNotNull('t_invoices.closed_at');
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
                DB::raw("SUM(CASE WHEN t_invoices.unpaid_balance <= 0 AND t_invoices.grand_total > 0 AND (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN 1 ELSE 0 END) as lunas"),
                DB::raw("SUM(CASE WHEN t_invoices.total_paid > 0 AND t_invoices.unpaid_balance > 0 AND (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN 1 ELSE 0 END) as sebagian"),
                DB::raw("SUM(CASE WHEN (t_invoices.total_paid <= 0 OR t_invoices.grand_total <= 0) AND (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN 1 ELSE 0 END) as belum"),
                DB::raw("SUM(CASE WHEN t_invoices.type = 'PROFORMA' AND t_invoices.closed_at IS NOT NULL THEN 1 ELSE 0 END) as sudah_final"),
                DB::raw("COUNT(CASE WHEN (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN 1 ELSE NULL END) as total")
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
                'sudah_final' => (int) $r->sudah_final,
                'total'    => (int) $r->total + (int) $r->sudah_final,
            ];
        }

        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $g = $grouped[$m] ?? ['lunas' => 0, 'sebagian' => 0, 'belum' => 0, 'sudah_final' => 0, 'total' => 0];
            $result[] = [
                'bulan'    => $monthNames[$m - 1],
                'lunas'    => $g['lunas'],
                'sebagian' => $g['sebagian'],
                'belum'    => $g['belum'],
                'sudah_final' => $g['sudah_final'],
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
                DB::raw("COALESCE(SUM(CASE WHEN (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN t_invoices.grand_total ELSE 0 END), 0) as total_value")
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

        // ── Total terbayar & belum dibayar (angsuran aktif dari FINAL + proforma aktif) ──
        $paidQuery = Invoice::query()
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id');
        $this->applyCompanyAccess($paidQuery, $user);
        $this->applyChartFilters($paidQuery, $request);

        $paidRow = (clone $paidQuery)
            ->select(
                DB::raw("COALESCE(SUM(CASE WHEN (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN t_invoices.total_paid ELSE 0 END), 0) as total_paid"),
                DB::raw("COALESCE(SUM(CASE WHEN (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN t_invoices.unpaid_balance ELSE 0 END), 0) as total_unpaid")
            )
            ->first();

        $overallPaid   = (float) ($paidRow->total_paid ?? 0);
        $overallUnpaid = (float) ($paidRow->total_unpaid ?? 0);

        // ── Per-type total (doughnut) ────────────────────────────────────────
        $typeQuery = Invoice::query()
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id');
        $this->applyCompanyAccess($typeQuery, $user);
        $this->applyChartFilters($typeQuery, $request);

        $typeRows = (clone $typeQuery)
            ->select('t_invoices.type', DB::raw('COUNT(*) as total'), DB::raw("COALESCE(SUM(CASE WHEN (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN t_invoices.grand_total ELSE 0 END), 0) as total_value"))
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
                DB::raw("SUM(CASE WHEN t_invoices.unpaid_balance <= 0 AND t_invoices.grand_total > 0 AND (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN 1 ELSE 0 END) as lunas"),
                DB::raw("SUM(CASE WHEN t_invoices.total_paid > 0 AND t_invoices.unpaid_balance > 0 AND (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN 1 ELSE 0 END) as sebagian"),
                DB::raw("SUM(CASE WHEN (t_invoices.total_paid <= 0 OR t_invoices.grand_total <= 0) AND (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN 1 ELSE 0 END) as belum"),
                DB::raw("COUNT(CASE WHEN (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN 1 ELSE NULL END) as total"),
                DB::raw("SUM(CASE WHEN t_invoices.type = 'PROFORMA' AND t_invoices.closed_at IS NOT NULL THEN 1 ELSE 0 END) as sudah_final")
            )
            ->first();

        $paymentTotals = [
            'lunas'    => (int) ($paymentRows->lunas ?? 0),
            'sebagian' => (int) ($paymentRows->sebagian ?? 0),
            'belum'    => (int) ($paymentRows->belum ?? 0),
            'sudah_final' => (int) ($paymentRows->sudah_final ?? 0),
        ];

        // ── Top 10 Customers (by total grand total) ─────────────────────────
        $topQuery = Invoice::query()
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id');
        $this->applyCompanyAccess($topQuery, $user);
        $this->applyChartFilters($topQuery, $request);

        $topRows = (clone $topQuery)
            ->select(
                't_purchase_orders.customer_id',
                DB::raw("COUNT(CASE WHEN (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN 1 ELSE NULL END) as total_inv"),
                DB::raw("COALESCE(SUM(CASE WHEN (t_invoices.type <> 'PROFORMA' OR t_invoices.closed_at IS NULL) THEN t_invoices.grand_total ELSE 0 END), 0) as total_value")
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
            'overall_paid'   => $overallPaid,
            'overall_unpaid' => $overallUnpaid,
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

        $customers = $this->buildNestedRekapData($request, $user);

        if ($customers->isEmpty()) {
            return back()->with('error', 'Tidak ada data invoice untuk diexport.');
        }

        $export = new \App\Exports\InvoiceReportExport();
        return $export->download($customers, $dateFrom, $dateTo);
    }

    private function buildNestedRekapData(Request $request, $user)
    {
        // 1. Rekap per customer
        $custQuery = $this->buildRekapQuery();
        $this->applyCompanyAccess($custQuery, $user);
        $this->applyFilters($custQuery, $request);
        $customers = $custQuery->groupBy('m_customer.id', 'm_customer.nama_customer')
            ->orderByRaw('grand_total DESC')
            ->get();

        $customerIds = $customers->pluck('customer_id')->filter()->unique()->values()->all();
        if (empty($customerIds)) {
            return collect();
        }

        // 2. Rincian PO per customer
        $poQuery = DB::table('t_invoices')
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id')
            ->leftJoin('m_attribute', 'm_attribute.id', '=', 't_purchase_orders.po_category')
            ->whereIn('t_purchase_orders.customer_id', $customerIds)
            ->select([
                't_purchase_orders.id as po_id',
                't_purchase_orders.customer_id as customer_id',
                't_purchase_orders.po_number as po_number',
                'm_attribute.name as po_category_name',
                DB::raw('COUNT(t_invoices.id) as invoice_count'),
                DB::raw('COALESCE(SUM(CASE WHEN (t_invoices.type <> \'PROFORMA\' OR t_invoices.closed_at IS NULL) THEN COALESCE(t_invoices.grand_total,0) ELSE 0 END),0) as grand_total'),
                DB::raw('COALESCE(SUM(CASE WHEN (t_invoices.type <> \'PROFORMA\' OR t_invoices.closed_at IS NULL) THEN COALESCE(t_invoices.total_paid,0) ELSE 0 END),0) as total_paid'),
                DB::raw('COALESCE(SUM(CASE WHEN (t_invoices.type <> \'PROFORMA\' OR t_invoices.closed_at IS NULL) THEN COALESCE(t_invoices.unpaid_balance,0) ELSE 0 END),0) as unpaid_balance'),
            ]);
        $this->applyCompanyAccess($poQuery, $user);
        $this->applyFilters($poQuery, $request);
        $pos = $poQuery->groupBy(
                't_purchase_orders.id',
                't_purchase_orders.customer_id',
                't_purchase_orders.po_number',
                'm_attribute.name'
            )
            ->orderBy('t_purchase_orders.po_number')
            ->get()
            ->groupBy('customer_id');

        // 3. Rincian invoice per PO
        $poIds = $pos->flatten(1)->pluck('po_id')->filter()->unique()->values()->all();
        $invQuery = DB::table('t_invoices')
            ->leftJoin('t_purchase_orders', 't_purchase_orders.id', '=', 't_invoices.po_id')
            ->whereIn('t_invoices.po_id', $poIds)
            ->select([
                't_invoices.id as invoice_id',
                't_invoices.po_id as po_id',
                't_invoices.invoice_no as invoice_no',
                't_invoices.type as type',
                't_invoices.created_at as created_at',
                't_invoices.grand_total as grand_total',
                't_invoices.total_paid as total_paid',
                't_invoices.unpaid_balance as unpaid_balance',
                't_invoices.closed_at as closed_at',
            ]);
        $this->applyCompanyAccess($invQuery, $user);
        $this->applyFilters($invQuery, $request);
        $invoices = $invQuery->orderBy('t_invoices.created_at')->get()->groupBy('po_id');

        return $customers->map(function ($c) use ($pos, $invoices) {
            $row = (array) $c;
            $row['pos'] = ($pos->get($row['customer_id'] ?? null) ?? collect())->map(function ($p) use ($invoices) {
                $arr = (array) $p;
                $arr['invoices'] = $invoices->get($arr['po_id'] ?? null) ?? collect();
                return $arr;
            });
            return $row;
        })->values();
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