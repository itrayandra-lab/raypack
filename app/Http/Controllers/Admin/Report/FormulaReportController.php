<?php

namespace App\Http\Controllers\Admin\Report;

use App\Exports\FormulaReportExport;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Formula;
use App\Models\Customer;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class FormulaReportController extends Controller
{
    /** Kategori PO yang undergo proses registrasi (REG/HKI/ADMIN/UJI/HALAL/LEGAL) */
    private const REG_CATEGORY_CODES = ['LEGAL', 'HKI', 'ADMIN', 'UJI', 'HALAL', 'REG'];

    public function index(Request $request)
    {
        // Date range validation
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start = \Carbon\Carbon::parse($request->start_date);
            $end   = \Carbon\Carbon::parse($request->end_date);
            if ($start->diffInDays($end) > 365) {
                return $request->ajax()
                    ? response()->json(['error' => 'Rentang tanggal maksimal 1 tahun (365 hari).'], 422)
                    : back()->with('error', 'Rentang tanggal maksimal 1 tahun (365 hari).');
            }
        }

        // DataTable response
        if ($request->ajax() && !$request->has('chart') && !$request->has('monthly') && !$request->has('formulator_monthly') && !$request->has('operator_monthly') && !$request->has('createdby_monthly') && !$request->has('approved_monthly') && !$request->has('pending_reg_monthly')) {
            $query = Formula::with(['customer', 'creator'])
                ->select('t_formula.*')
                ->orderBy('created_at', 'desc');

            $this->applyFilters($query, $request);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('customer_name', fn($r) => $r->customer?->nama_customer ?? '-')
                ->addColumn('formula_no', function ($r) {
                    $badge = $r->is_innovation
                        ? '<br><span class="label label-success" style="font-size: 11px;"><i class="fa fa-lightbulb-o"></i> Produk Inovasi</span>'
                        : '';
                    return $r->formula_no . $badge;
                })
                ->addColumn('netto_display', fn($r) => $this->fmtNum($r->netto) . ' ' . ($r->unit ?? ''))
                ->addColumn('total_display', fn($r) => $this->fmtNum($r->total_percentage) . '%')
                ->addColumn('status_badge', function ($r) {
                    $colors = ['draft'=>'badge-secondary','checking'=>'badge-warning','release'=>'badge-success','update'=>'badge-info'];
                    $labels = ['draft'=>'Draft','checking'=>'Checking','release'=>'Release','update'=>'Update'];
                    return '<span class="badge '.($colors[$r->status] ?? 'badge-secondary').'">'.($labels[$r->status] ?? $r->status).'</span>';
                })
                ->addColumn('trial_date_display', fn($r) => $r->trial_date?->format('d/m/Y'))
                ->addColumn('created_date', fn($r) => $r->created_at?->format('d/m/Y'))
                ->rawColumns(['status_badge', 'formula_no'])
                ->make(true);
        }

        // Monthly chart data
        if ($request->ajax() && $request->has('monthly')) {
            return $this->monthlyData($request);
        }

        // Formulator monthly table data
        if ($request->ajax() && $request->has('formulator_monthly')) {
            return $this->formulatorMonthlyData($request);
        }

        // Operator monthly table data
        if ($request->ajax() && $request->has('operator_monthly')) {
            return $this->operatorMonthlyData($request);
        }

        // Created-by monthly table data
        if ($request->ajax() && $request->has('createdby_monthly')) {
            return $this->createdByMonthlyData($request);
        }

        // Approved (BPOM) monthly chart data
        if ($request->ajax() && $request->has('approved_monthly')) {
            return $this->approvedMonthlyData($request);
        }

        // Formulasi ACC Marketing tapi belum APPROVED_REG monthly chart data
        if ($request->ajax() && $request->has('pending_reg_monthly')) {
            return $this->pendingRegMonthlyData($request);
        }

        $user = Auth::user();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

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

        $page = 'Report Formulasi';
        return view('pages.admin.report.formulasi.index', compact('page', 'userCompanies', 'hasMultipleCompanies', 'activeCompanyId', 'isExcludedRole'));
    }

    private function monthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $statuses   = ['draft','checking','release','update'];

        $query = Formula::select(
            DB::raw('MONTH(created_at) as month_num'),
            'status',
            DB::raw('COUNT(*) as total')
        );
        $this->applyFilters($query, $request);
        $rows = $query->groupBy('month_num', 'status')->get();

        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $row = ['bulan' => $monthNames[$m - 1], 'total' => 0];
            foreach ($statuses as $s) {
                $count    = $rows->where('month_num', $m)->where('status', $s)->sum('total');
                $row[$s]  = $count;
                $row['total'] += $count;
            }
            $result[] = $row;
        }

        // Grafik 2 kategori is_innovation (abaikan filter innovation agar perbandingannya selalu tampil)
        $originalInnovation = $request->input('innovation');
        $request->merge(['innovation' => 'all']);

        $inovQuery = Formula::select(
            DB::raw('SUM(CASE WHEN is_innovation = 1 THEN 1 ELSE 0 END) as inovasi'),
            DB::raw('SUM(CASE WHEN is_innovation = 0 OR is_innovation IS NULL THEN 1 ELSE 0 END) as biasa')
        );
        $this->applyFilters($inovQuery, $request);
        $inovCounts = $inovQuery->first();

        $inovPerMonth = Formula::select(
            DB::raw('MONTH(created_at) as month_num'),
            DB::raw('SUM(CASE WHEN is_innovation = 1 THEN 1 ELSE 0 END) as inovasi'),
            DB::raw('SUM(CASE WHEN is_innovation = 0 OR is_innovation IS NULL THEN 1 ELSE 0 END) as biasa'),
            DB::raw('COUNT(*) as total')
        );
        $this->applyFilters($inovPerMonth, $request);
        $inovRows = $inovPerMonth->groupBy('month_num')->get()->keyBy('month_num');

        $request->merge(['innovation' => $originalInnovation]);

        $innovationData = [];
        for ($m = 1; $m <= 12; $m++) {
            $r = $inovRows->get($m);
            $innovationData[] = [
                'bulan'   => $monthNames[$m - 1],
                'inovasi' => (int) ($r->inovasi ?? 0),
                'biasa'   => (int) ($r->biasa ?? 0),
            ];
        }

        return response()->json([
            'data' => $result,
            'innovation' => [
                'inovasi' => (int) ($inovCounts->inovasi ?? 0),
                'biasa'   => (int) ($inovCounts->biasa ?? 0),
            ],
            'innovation_monthly' => $innovationData,
        ]);
    }

    private function formulatorMonthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        $rows = Formula::select(
            'formulator_id',
            DB::raw('MONTH(created_at) as month_num'),
            DB::raw('COUNT(*) as total')
        )
        ->whereNotNull('formulator_id')
        ->with('formulator')
        ->groupBy('formulator_id', 'month_num');

        $this->applyFilters($rows, $request);

        $rows = $rows->orderBy('formulator_id')->get();

        // Group by formulator
        $formulators = [];
        $monthTotals = array_fill(1, 12, 0);

        foreach ($rows as $r) {
            $fid = $r->formulator_id;
            $fname = $r->formulator?->name ?? 'Unknown';
            if (!isset($formulators[$fid])) {
                $formulators[$fid] = [
                    'name' => $fname,
                    'months' => array_fill(1, 12, 0),
                    'total' => 0,
                ];
            }
            $formulators[$fid]['months'][$r->month_num] = (int) $r->total;
            $formulators[$fid]['total'] += (int) $r->total;
            $monthTotals[$r->month_num] += (int) $r->total;
        }

        $grandTotal = array_sum($monthTotals);

        $formulatorList = [];
        foreach ($formulators as $fid => $f) {
            $formulatorList[] = [
                'id' => $fid,
                'name' => $f['name'],
                'data' => $f['months'],
                'total' => $f['total'],
            ];
        }

        return response()->json([
            'months'         => $monthNames,
            'formulators'    => $formulatorList,
            'monthTotals'    => $monthTotals,
            'grandTotal'     => $grandTotal,
        ]);
    }

    private function operatorMonthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        $rows = Formula::select(
            'operator_id',
            DB::raw('MONTH(created_at) as month_num'),
            DB::raw('COUNT(*) as total')
        )
        ->with('operator')
        ->groupBy('operator_id', 'month_num');

        $this->applyFilters($rows, $request);

        // Tempelkan baris operator null (tidak ada) di posisi terakhir
        $rows = $rows->orderByRaw('operator_id IS NULL, operator_id')->get();

        $people = [];
        $monthTotals = array_fill(1, 12, 0);

        foreach ($rows as $r) {
            $pid   = $r->operator_id;
            $pname = ($pid === null)
                ? 'Operator tidak ada'
                : ($r->operator?->name ?? 'Unknown');

            if (!isset($people[$pid])) {
                $people[$pid] = [
                    'name'   => $pname,
                    'months' => array_fill(1, 12, 0),
                    'total'  => 0,
                ];
            }
            $people[$pid]['months'][$r->month_num] = (int) $r->total;
            $people[$pid]['total'] += (int) $r->total;
            $monthTotals[$r->month_num] += (int) $r->total;
        }

        $grandTotal = array_sum($monthTotals);

        $personList = [];
        foreach ($people as $pid => $p) {
            $personList[] = [
                'id'    => $pid,
                'name'  => $p['name'],
                'data'  => $p['months'],
                'total' => $p['total'],
            ];
        }

        return response()->json([
            'months'      => $monthNames,
            'operators'   => $personList,
            'monthTotals' => $monthTotals,
            'grandTotal'  => $grandTotal,
        ]);
    }

    private function createdByMonthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        $rows = Formula::select(
            'created_by',
            DB::raw('MONTH(created_at) as month_num'),
            DB::raw('COUNT(*) as total')
        )
        ->with('creator')
        ->groupBy('created_by', 'month_num');

        $this->applyFilters($rows, $request);

        $rows = $rows->orderBy('created_by')->get();

        $people = [];
        $monthTotals = array_fill(1, 12, 0);

        foreach ($rows as $r) {
            $pid   = $r->created_by;
            $pname = $r->creator?->name ?? 'Unknown';

            if (!isset($people[$pid])) {
                $people[$pid] = [
                    'name'   => $pname,
                    'months' => array_fill(1, 12, 0),
                    'total'  => 0,
                ];
            }
            $people[$pid]['months'][$r->month_num] = (int) $r->total;
            $people[$pid]['total'] += (int) $r->total;
            $monthTotals[$r->month_num] += (int) $r->total;
        }

        $grandTotal = array_sum($monthTotals);

        $personList = [];
        foreach ($people as $pid => $p) {
            $personList[] = [
                'id'    => $pid,
                'name'  => $p['name'],
                'data'  => $p['months'],
                'total' => $p['total'],
            ];
        }

        return response()->json([
            'months'      => $monthNames,
            'creators'    => $personList,
            'monthTotals' => $monthTotals,
            'grandTotal'  => $grandTotal,
        ]);
    }

    /**
     * Jumlah item formula yang berstatus notifikasi APPROVED_REG (Diterima)
     * per bulan, dari t_purchase_orders_items di-join ke PO (t_purchase_orders),
     * dikelompokkan berdasarkan tanggal PO (po_date).
     */
    private function approvedMonthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        $query = PurchaseOrderItem::join('t_purchase_orders as po', 'po.id', '=', 't_purchase_orders_items.purchase_orders_id')
            ->select(
                DB::raw('MONTH(po.po_date) as month_num'),
                DB::raw('COUNT(*) as total')
            )
            ->where('t_purchase_orders_items.status_notif', 'APPROVED_REG')
            ->whereNotNull('po.po_date');

        if ($request->filled('start_date')) {
            $query->whereDate('po.po_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('po.po_date', '<=', $request->end_date);
        }

        $rows = $query->groupBy('month_num')->get();

        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $row = ['bulan' => $monthNames[$m - 1], 'total' => 0];
            $found = $rows->firstWhere('month_num', $m);
            if ($found) {
                $row['total'] = (int) $found->total;
            }
            $result[] = $row;
        }

        return response()->json(['data' => $result]);
    }

    /**
     * Jumlah formulasi yang sudah di-ACC oleh Marketing (t_product_approval_signoffs
     * role='marketing' + sign_status='approved') tetapi BELUM berstatus notifikasi
     * APPROVED_REG di t_purchase_orders_items.
     *
     * Base data: item PO yang punya formula_id dan PO-nya ber kategori registrasi
     * (REG_CATEGORY_CODES), dikelompokkan per bulan berdasarkan tanggal PO (po_date)
     * agar sebanding dengan grafik APPROVED_REG di atasnya.
     *
     * Dihitung per formula unik (bukan per item PO) supaya formula yang dipakai di
     * beberapa PO tidak terhitung berkali-kali.
     */
    private function pendingRegMonthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        $query = PurchaseOrderItem::join('t_purchase_orders as po', 'po.id', '=', 't_purchase_orders_items.purchase_orders_id')
            ->join('m_attribute as cat', 'cat.id', '=', 'po.po_category')
            ->whereIn('cat.code', self::REG_CATEGORY_CODES)
            ->whereNotNull('po.po_date')
            ->whereNotNull('t_purchase_orders_items.formula_id')
            // "Approved Registration" hanya satu dari beberapa status notifikasi,
            // jadi yang dihitung adalah semua SELAIN itu (termasuk NULL = belum diproses).
            ->where(function ($q) {
                $q->whereNull('t_purchase_orders_items.status_notif')
                    ->orWhere('t_purchase_orders_items.status_notif', '')
                    ->orWhere('t_purchase_orders_items.status_notif', '<>', 'APPROVED_REG');
            })
            // Sudah di-ACC oleh Marketing
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('t_product_approval_signoffs as pas')
                    ->join('t_product_approval as pa', 'pa.id', '=', 'pas.product_approval_id')
                    ->whereColumn('pa.formula_id', 't_purchase_orders_items.formula_id')
                    ->where('pas.role', 'marketing')
                    ->where('pas.sign_status', 'approved');
            })
            ->select(
                't_purchase_orders_items.formula_id',
                DB::raw('MONTH(po.po_date) as month_num')
            );

        if ($request->filled('start_date')) {
            $query->whereDate('po.po_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('po.po_date', '<=', $request->end_date);
        }

        $rows = $query->groupBy('t_purchase_orders_items.formula_id', 'month_num')->get();

        $monthly = array_fill(0, 12, 0);
        foreach ($rows as $r) {
            $monthly[$r->month_num - 1]++;
        }

        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $result[] = ['bulan' => $monthNames[$m - 1], 'total' => (int) $monthly[$m - 1]];
        }

        return response()->json([
            'data'       => $result,
            'grand_total' => array_sum($monthly),
        ]);
    }

    private function applyFilters($query, Request $request)
    {
        if ($request->filled('formula_no')) {
            $keyword = $request->formula_no;
            $query->where(function ($q) use ($keyword) {
                $q->where('formula_no', 'like', '%' . $keyword . '%');
                if (stripos($keyword, 'inovasi') !== false || stripos($keyword, 'innovation') !== false) {
                    $q->orWhere('is_innovation', true);
                }
            });
        }
        if ($request->filled('innovation') && $request->innovation !== 'all') {
            $query->where('is_innovation', $request->innovation === 'yes');
        }
        if ($request->filled('company_id') && $request->company_id !== 'all') {
            $query->where('sales_id', $request->company_id);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('customer_id') && $request->customer_id !== 'all') {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }
    }

    public function exportExcel(Request $request)
    {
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

        $query = Formula::with(['customer', 'creator'])
            ->select('t_formula.*')
            ->orderBy('created_at', 'desc');

        $this->applyFilters($query, $request);

        $formulas = $query->get();

        if ($formulas->isEmpty()) {
            return back()->with('error', 'Tidak ada data formulasi untuk diexport.');
        }

        $export = new FormulaReportExport();
        return $export->download($formulas, $dateFrom, $dateTo);
    }

    private function fmtNum($v)
    {
        if ($v === null || $v === '') return '-';
        $v = (float) $v;
        if ($v == (int) $v) return (int) $v;
        return rtrim(rtrim(number_format($v, 4, ',', '.'), '0'), ',');
    }

    public function searchCustomers(Request $request)
    {
        $q = $request->get('q', '');
        $user = Auth::user();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        $customers = Customer::where('nama_customer', 'like', "%{$q}%");

        if (!$isExcludedRole) {
            $companyIds = $user->companies()->pluck('m_company.id');
            if ($companyIds->isNotEmpty()) {
                $customers->whereHas('salesPic.employee', function ($q) use ($companyIds) {
                    $q->whereIn('company_id', $companyIds);
                });
            } elseif ($user->employee && $user->employee->company_id) {
                $customers->whereHas('salesPic.employee', function ($q) use ($user) {
                    $q->where('company_id', $user->employee->company_id);
                });
            }
        }

        $customers = $customers->limit(20)->get(['id', 'nama_customer']);

        $results = $customers->map(fn($c) => [
            'id'   => $c->id,
            'text' => $c->nama_customer,
        ]);

        return response()->json(['results' => $results]);
    }

    public function searchCompanies(Request $request)
    {
        $q = $request->get('q', '');
        $user = Auth::user();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        $companies = Company::where('nama', 'like', "%{$q}%");

        if (!$isExcludedRole) {
            $userCompanyIds = $user->companies()->pluck('m_company.id');
            if ($userCompanyIds->isNotEmpty()) {
                $companies->whereIn('id', $userCompanyIds);
            } elseif ($user->employee && $user->employee->company_id) {
                $companies->where('id', $user->employee->company_id);
            }
        }

        $companies = $companies->limit(20)->get(['id', 'nama']);

        $results = $companies->map(fn($c) => [
            'id'   => $c->id,
            'text' => $c->nama,
        ]);

        return response()->json(['results' => $results]);
    }
}
