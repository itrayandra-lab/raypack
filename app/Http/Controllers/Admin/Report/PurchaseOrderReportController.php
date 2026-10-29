<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PurchaseOrderReportController extends Controller
{
    public function index(Request $request)
    {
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
        if ($request->ajax() && !$request->has('monthly')) {
            $query = PurchaseOrder::where('t_purchase_orders.type', 'in')
                ->with(['customer', 'statusOrder', 'brand', 'category', 'poSource', 'creator'])
                ->select('t_purchase_orders.*')
                ->leftJoin('m_attribute as status_attr', 'status_attr.id', '=', 't_purchase_orders.status_order_id')
                ->leftJoin('m_customer', 'm_customer.id', '=', 't_purchase_orders.customer_id')
                ->leftJoin('m_brand', 'm_brand.id', '=', 't_purchase_orders.brand_id')
                ->orderBy('t_purchase_orders.po_date', 'desc');

            // Multi-tenant: filter by session company
            $this->applyCompanyAccess($query, $user);

            // Filter: company dari form
            if ($request->filled('company_id') && $request->company_id !== 'all') {
                $query->where('t_purchase_orders.po_source', $request->company_id);
            }

            // Filter: status
            if ($request->filled('status') && $request->status !== 'all') {
                $statusCodes = $this->statusCodeMap();
                if (isset($statusCodes[$request->status])) {
                    $codes = (array) $statusCodes[$request->status];
                    $query->whereHas('statusOrder', fn($q) => $q->whereIn('code', $codes));
                }
            }

            // Filter: tanggal
            if ($request->filled('date_from')) {
                $query->whereDate('t_purchase_orders.po_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('t_purchase_orders.po_date', '<=', $request->date_to);
            }

            // Filter: customer
            $customerIds = $this->parseIds($request->get('customer_id'));
            if (!empty($customerIds)) {
                $query->whereIn('t_purchase_orders.customer_id', $customerIds);
            }

            // Filter: category
            if ($request->has('category_id') && $request->category_id !== 'all' && $request->category_id !== 'null' && $request->category_id !== '') {
                $query->where('t_purchase_orders.po_category', $request->category_id);
            }

            // Filter: PO number
            if ($request->filled('po_number')) {
                $query->where('t_purchase_orders.po_number', 'like', '%' . $request->po_number . '%');
            }

            // Filter: brand
            $brandIds = $this->parseIds($request->get('brand_id'));
            if (!empty($brandIds)) {
                $query->whereIn('t_purchase_orders.brand_id', $brandIds);
            }

            // Filter: sales PIC (via customer)
            if ($request->filled('sales_pic_id') && $request->sales_pic_id !== 'all') {
                $query->whereIn('t_purchase_orders.customer_id', Customer::where('sales_pic_id', $request->sales_pic_id)->select('id'));
            }

            // Filter: dibuat oleh
            if ($request->filled('creator_id') && $request->creator_id !== 'all') {
                $query->where('t_purchase_orders.created_by', $request->creator_id);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('po_number_link', function ($row) {
                    $url = route('purchase-orders-in.show', $row->id);
                    return '<a href="' . $url . '" target="_blank" class="text-primary" style="font-weight:600;">'
                        . ($row->po_number ?? '-') . '</a>';
                })
                ->addColumn('customer_name', fn($r) => $r->customer?->nama_customer ?? '-')
                ->addColumn('brand_name', fn($r) => $r->brand?->brand_name ?? '-')
                ->addColumn('category_name', fn($r) => $r->category?->name ?? '-')
                ->addColumn('status_badge', function ($row) {
                    $name = $row->statusOrder?->name ?? '-';
                    $codes = [
                        'DRAFT_PO' => 'badge-secondary',
                        'PENDING_PO' => 'badge-warning',
                        'CONFIRM_PO' => 'badge-primary',
                        'PROCESS_PO' => 'badge-info',
                        'SENT_PO' => 'badge-info',
                        'DONE_PO' => 'badge-success',
                        'CANCELED_PO' => 'badge-danger',
                        'CANCEL_PO' => 'badge-danger',
                    ];
                    $code = $row->statusOrder?->code;
                    $class = $codes[$code] ?? 'badge-secondary';
                    $pendingCr = '';
                    if ($row->activeRequest) {
                        $pendingCr = ' <span class="badge badge-danger" style="font-size:9px;">Pending CR</span>';
                    }
                    return '<span class="badge ' . $class . '">' . $name . '</span>' . $pendingCr;
                })
                ->addColumn('po_date_display', fn($r) => $r->po_date?->format('d/m/Y') ?? '-')
                ->addColumn('po_source_name', fn($r) => $r->poSource?->nama ?? '-')
                ->addColumn('grand_total_display', function ($r) {
                    if (!auth()->user()->can('view purchase order prices')) {
                        return '<span class="text-muted">-</span>';
                    }
                    return number_format($r->grand_total, 0, ',', '.');
                })
                ->rawColumns(['po_number_link', 'status_badge', 'grand_total_display'])
                ->make(true);
        }

        // ── Monthly chart data ───────────────────────────────────────────────
        if ($request->ajax() && $request->has('monthly')) {
            return $this->monthlyData($request);
        }

        // ── Page load ─────────────────────────────────────────────────────────
        $page = 'Report Purchase Order';
        $categories = \App\Models\MasterData\Attribute::whereHas('group', fn($q) => $q->where('code', 'SLS_CATEGORY'))
            ->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);
        return view('pages.admin.report.purchase_order.index', compact(
            'page', 'userCompanies', 'hasMultipleCompanies', 'activeCompanyId', 'isExcludedRole', 'categories'
        ));
    }

    // ── Charts ──────────────────────────────────────────────────────────────

    private function monthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        $statuses = ['draft','pending','confirmed','process','cancel'];
        $statusLabels = [
            'draft'     => 'Draft',
            'pending'   => 'Pending',
            'confirmed' => 'Confirmed',
            'process'   => 'Process',
            'cancel'    => 'Cancel',
        ];

        $statusCodeMap = $this->statusCodeMap();
        $user = Auth::user();

        // ── Per-status count per bulan ──────────────────────────────────────
        $baseQuery = PurchaseOrder::where('t_purchase_orders.type', 'in')
            ->join('m_attribute as status_attr', 'status_attr.id', '=', 't_purchase_orders.status_order_id')
            ->select(
                DB::raw('MONTH(t_purchase_orders.po_date) as month_num'),
                'status_attr.code',
                DB::raw('COUNT(*) as total')
            );

        $this->applyCompanyAccess($baseQuery, $user);
        $this->applyChartFilters($baseQuery, $request);

        $rows = $baseQuery->groupBy('month_num', 'status_attr.code')->get();

        // Group rows by assigned status groups
        $grouped = [];
        foreach ($rows as $r) {
            $group = 'cancel';
            foreach ($statusCodeMap as $key => $codes) {
                if (in_array($r->code, (array) $codes)) {
                    $group = $key;
                    break;
                }
            }
            $key = $r->month_num . '_' . $group;
            $grouped[$key] = ($grouped[$key] ?? 0) + $r->total;
        }

        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $row = ['bulan' => $monthNames[$m - 1], 'total' => 0];
            foreach ($statuses as $s) {
                $val = $grouped[$m . '_' . $s] ?? 0;
                $row[$s] = $val;
                $row['total'] += $val;
            }
            $result[] = $row;
        }

        // ── Grand total per bulan ───────────────────────────────────────────
        $totalQuery = PurchaseOrder::where('t_purchase_orders.type', 'in');
        $this->applyCompanyAccess($totalQuery, $user);
        $this->applyChartFilters($totalQuery, $request);

        $totalRows = $totalQuery
            ->select(
                DB::raw('MONTH(po_date) as month_num'),
                DB::raw('COALESCE(SUM(grand_total), 0) as total_value')
            )
            ->whereNotNull('grand_total')
            ->groupBy('month_num')
            ->orderBy('month_num')
            ->get();

        $monthlyTotals = array_fill(0, 12, 0);
        foreach ($totalRows as $r) {
            $monthlyTotals[$r->month_num - 1] = (float) $r->total_value;
        }

        // ── Grand total keseluruhan ─────────────────────────────────────────
        $overallTotal = array_sum($monthlyTotals);

        // ── Per-status total (doughnut) ─────────────────────────────────────
        $statusTotalQuery = PurchaseOrder::where('t_purchase_orders.type', 'in')
            ->join('m_attribute as status_attr', 'status_attr.id', '=', 't_purchase_orders.status_order_id');
        $this->applyCompanyAccess($statusTotalQuery, $user);
        $this->applyChartFilters($statusTotalQuery, $request);

        $statusTotalRows = $statusTotalQuery
            ->select('status_attr.code', DB::raw('COUNT(*) as total'))
            ->groupBy('status_attr.code')
            ->get();

        $statusTotals = [];
        foreach ($statuses as $s) {
            $statusTotals[$s] = 0;
        }
        foreach ($statusTotalRows as $r) {
            $group = 'cancel';
            foreach ($statusCodeMap as $key => $codes) {
                if (in_array($r->code, (array) $codes)) {
                    $group = $key;
                    break;
                }
            }
            $statusTotals[$group] = ($statusTotals[$group] ?? 0) + $r->total;
        }

        // ── Top 10 Customers (by total grand total) ─────────────────────────
        $topQuery = PurchaseOrder::where('t_purchase_orders.type', 'in');
        $this->applyCompanyAccess($topQuery, $user);
        $this->applyChartFilters($topQuery, $request);

        $topRows = $topQuery
            ->select(
                't_purchase_orders.customer_id',
                DB::raw('COUNT(*) as total_po'),
                DB::raw('COALESCE(SUM(grand_total), 0) as total_value')
            )
            ->whereNotNull('customer_id')
            ->groupBy('customer_id')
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
                'total_po'   => (int) $r->total_po,
                'total_value' => (float) $r->total_value,
            ];
        }

        return response()->json([
            'data'           => $result,
            'labels'         => $statusLabels,
            'monthly_totals' => $monthlyTotals,
            'status_totals'  => $statusTotals,
            'overall_total'  => $overallTotal,
            'top_customers'  => $topCustomers,
        ]);
    }

    private function applyChartFilters($query, Request $request)
    {
        if ($request->filled('company_id') && $request->company_id !== 'all') {
            $query->where('t_purchase_orders.po_source', $request->company_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('t_purchase_orders.po_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('t_purchase_orders.po_date', '<=', $request->date_to);
        }
        $customerIds = $this->parseIds($request->get('customer_id'));
        if (!empty($customerIds)) {
            $query->whereIn('t_purchase_orders.customer_id', $customerIds);
        }
        if ($request->has('category_id') && $request->category_id !== 'all' && $request->category_id !== 'null' && $request->category_id !== '') {
            $query->where('t_purchase_orders.po_category', $request->category_id);
        }
        if ($request->filled('po_number')) {
            $query->where('t_purchase_orders.po_number', 'like', '%' . $request->po_number . '%');
        }
        $brandIds = $this->parseIds($request->get('brand_id'));
        if (!empty($brandIds)) {
            $query->whereIn('t_purchase_orders.brand_id', $brandIds);
        }
        if ($request->filled('sales_pic_id') && $request->sales_pic_id !== 'all') {
            $query->whereIn('t_purchase_orders.customer_id', Customer::where('sales_pic_id', $request->sales_pic_id)->select('id'));
        }
        if ($request->filled('creator_id') && $request->creator_id !== 'all') {
            $query->where('t_purchase_orders.created_by', $request->creator_id);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $statusCodes = $this->statusCodeMap();
            if (isset($statusCodes[$request->status])) {
                $codes = (array) $statusCodes[$request->status];
                $query->whereHas('statusOrder', fn($q) => $q->whereIn('code', $codes));
            }
        }
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    private function statusCodeMap()
    {
        return [
            'draft'     => 'DRAFT_PO',
            'pending'   => 'PENDING_PO',
            'confirmed' => 'CONFIRM_PO',
            'process'   => 'PROCESS_PO',
            'cancel'    => ['CANCELED_PO', 'CANCEL_PO'],
        ];
    }

    private function parseIds($value)
    {
        $values = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_filter($values, fn($v) => $v !== '' && $v !== null && $v !== 'all' && $v !== 'null'));
    }

    private function applyCompanyAccess($query, $user)
    {
        $activeCompanyId = session('active_company_id') ?? $user->getActiveCompanyId();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
                if (!empty($userCompanies)) {
                    $query->whereIn('t_purchase_orders.po_source', $userCompanies);
                }
            }
        } elseif ($activeCompanyId) {
            $query->where('t_purchase_orders.po_source', $activeCompanyId);
        }
    }

    // ── Export ──────────────────────────────────────────────────────────────

    public function exportExcel(Request $request)
    {
        set_time_limit(300);

        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');

        if ($dateFrom && $dateTo) {
            $start = \Carbon\Carbon::parse($dateFrom);
            $end   = \Carbon\Carbon::parse($dateTo);
            if ($start->diffInDays($end) > 365) {
                return back()->with('error', 'Rentang tanggal maksimal 1 tahun (365 hari).');
            }
        }

        $user = Auth::user();

        $query = PurchaseOrder::where('t_purchase_orders.type', 'in')
            ->with(['customer', 'statusOrder', 'brand', 'category', 'poSource', 'items.product', 'items.uom'])
            ->select('t_purchase_orders.*')
            ->leftJoin('m_attribute as status_attr', 'status_attr.id', '=', 't_purchase_orders.status_order_id')
            ->leftJoin('m_customer', 'm_customer.id', '=', 't_purchase_orders.customer_id')
            ->leftJoin('m_brand', 'm_brand.id', '=', 't_purchase_orders.brand_id')
            ->orderBy('t_purchase_orders.po_date', 'desc');

        $this->applyCompanyAccess($query, $user);

        if ($request->filled('company_id') && $request->company_id !== 'all') {
            $query->where('t_purchase_orders.po_source', $request->company_id);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $statusCodes = $this->statusCodeMap();
            if (isset($statusCodes[$request->status])) {
                $codes = (array) $statusCodes[$request->status];
                $query->whereHas('statusOrder', fn($q) => $q->whereIn('code', $codes));
            }
        }
        if ($request->filled('date_from')) {
            $query->whereDate('t_purchase_orders.po_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('t_purchase_orders.po_date', '<=', $request->date_to);
        }
        $customerIds = $this->parseIds($request->get('customer_id'));
        if (!empty($customerIds)) {
            $query->whereIn('t_purchase_orders.customer_id', $customerIds);
        }
        if ($request->has('category_id') && $request->category_id !== 'all' && $request->category_id !== 'null' && $request->category_id !== '') {
            $query->where('t_purchase_orders.po_category', $request->category_id);
        }
        if ($request->filled('po_number')) {
            $query->where('t_purchase_orders.po_number', 'like', '%' . $request->po_number . '%');
        }
        $brandIds = $this->parseIds($request->get('brand_id'));
        if (!empty($brandIds)) {
            $query->whereIn('t_purchase_orders.brand_id', $brandIds);
        }
        if ($request->filled('sales_pic_id') && $request->sales_pic_id !== 'all') {
            $query->whereIn('t_purchase_orders.customer_id', Customer::where('sales_pic_id', $request->sales_pic_id)->select('id'));
        }
        if ($request->filled('creator_id') && $request->creator_id !== 'all') {
            $query->where('t_purchase_orders.created_by', $request->creator_id);
        }

        $pos = $query->get();

        if ($pos->isEmpty()) {
            return back()->with('error', 'Tidak ada data PO untuk diexport.');
        }

        $export = new \App\Exports\PurchaseOrderReportExport();
        return $export->download($pos, $dateFrom, $dateTo);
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

    public function searchFilterOptions(Request $request)
    {
        $type = $request->get('type');
        $q = trim((string) $request->get('q', ''));
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 20;

        $query = match ($type) {
            'brand' => Brand::query()
                ->whereIn('id', PurchaseOrder::where('type', 'in')->whereNotNull('brand_id')->select('brand_id')->distinct())
                ->select('id', 'brand_name'),
            'sales_pic' => User::query()
                ->whereIn('id', Customer::whereNotNull('sales_pic_id')->select('sales_pic_id')->distinct())
                ->select('id', 'name'),
            'creator' => User::query()
                ->whereIn('id', PurchaseOrder::where('type', 'in')->select('created_by')->distinct())
                ->select('id', 'name'),
            default => null,
        };

        if (!$query) {
            return response()->json(['results' => [], 'pagination' => ['more' => false]]);
        }

        $column = $type === 'brand' ? 'brand_name' : 'name';
        if ($q !== '') {
            $query->where($column, 'like', '%' . $q . '%');
        }

        $rows = $query->orderBy($column)->forPage($page, $perPage + 1)->get();
        $hasMore = $rows->count() > $perPage;
        $rows = $rows->take($perPage);

        return response()->json([
            'results' => $rows->map(fn($row) => [
                'id' => $row->id,
                'text' => $type === 'brand' ? $row->brand_name : $row->name,
            ])->values(),
            'pagination' => ['more' => $hasMore],
        ]);
    }

}
