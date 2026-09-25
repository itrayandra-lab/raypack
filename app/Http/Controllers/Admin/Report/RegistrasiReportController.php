<?php

namespace App\Http\Controllers\Admin\Report;

use App\Exports\RegistrasiReportExport;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class RegistrasiReportController extends Controller
{
    private const REG_CATEGORY_CODES = ['LEGAL', 'HKI', 'ADMIN', 'UJI', 'HALAL', 'REG'];
    private const REG_STATUS_ORDER_CODES = ['CONFIRM_PO', 'CONFIRMED_PO'];

    private const STATUS_KEYS = [
        'pending',
        'SUBMITTED_REG',
        'PENDING_REG',
        'APPROVED_REG',
        'REJECTED_REG',
        'REFORMULATION_REG',
        'INCINAME_REG',
    ];

    private const STATUS_LABELS = [
        'pending'           => 'Belum Diproses',
        'SUBMITTED_REG'     => 'Proses Notif',
        'PENDING_REG'       => 'Menunggu',
        'APPROVED_REG'      => 'Diterima',
        'REJECTED_REG'      => 'Ditolak',
        'REFORMULATION_REG' => 'Reformulasi',
        'INCINAME_REG'      => 'Inciname',
    ];

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view report registrasi'), 403);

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
        if ($request->ajax() && !$request->has('monthly') && !$request->has('category_monthly') && !$request->has('status_monthly')) {
            $query = $this->baseQuery()
                ->with([
                    'purchaseOrder' => fn($q) => $q->with(['customer', 'category', 'statusOrder', 'brand', 'creator']),
                    'formula',
                    'product.brand',
                    'statusNotifAttribute',
                ])
                ->orderByDesc('po_hdr.po_date');

            $this->applyFilters($query, $request);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('po_date_display', fn($r) => $r->purchaseOrder?->po_date?->format('d/m/Y') ?? '-')
                ->addColumn('formula_info', fn($r) => $this->formulaInfoHtml($r))
                ->addColumn('customer_name', fn($r) => $r->purchaseOrder?->customer?->nama_customer ?? '-')
                ->addColumn('brand_name', fn($r) => $r->purchaseOrder?->brand?->brand_name ?? '-')
                ->addColumn('category_info', fn($r) => $this->categoryInfoHtml($r))
                ->addColumn('status_info', fn($r) => $this->statusInfoHtml($r))
                ->addColumn('creator', fn($r) => $r->purchaseOrder?->creator?->name ?? '-')
                ->addColumn('action', fn($r) => '<a href="' . route('registration.tracking-notification.show', $r->id) . '" class="btn btn-primary btn-xs"><i class="fa fa-eye"></i> Detail</a>')
                ->rawColumns(['formula_info', 'category_info', 'status_info', 'action'])
                ->make(true);
        }

        // ── Monthly chart data ───────────────────────────────────────────────
        if ($request->ajax() && $request->has('monthly')) {
            return $this->monthlyData($request);
        }

        // ── Tabel per kategori per bulan ─────────────────────────────────────
        if ($request->ajax() && $request->has('category_monthly')) {
            return $this->categoryMonthlyData($request);
        }

        // ── Tabel per status per bulan ───────────────────────────────────────
        if ($request->ajax() && $request->has('status_monthly')) {
            return $this->statusMonthlyData($request);
        }

        $page = 'Report Registrasi';
        return view('pages.admin.report.registrasi.index', compact('page', 'userCompanies', 'hasMultipleCompanies', 'activeCompanyId', 'isExcludedRole'));
    }

    // ── Base query (join header PO) ──────────────────────────────────────────

    private function baseQuery()
    {
        return PurchaseOrderItem::query()
            ->select(
                't_purchase_orders_items.*',
                'po_hdr.po_number',
                'po_hdr.po_date',
                'po_hdr.customer_id as po_customer_id',
                'po_hdr.brand_id as po_brand_id',
                'po_hdr.po_category',
                'po_hdr.po_source',
                'po_hdr.created_by as po_created_by'
            )
            ->leftJoin('t_purchase_orders as po_hdr', 'po_hdr.id', '=', 't_purchase_orders_items.purchase_orders_id')
            ->whereHas('purchaseOrder', function ($q) {
                $q->whereHas('category', fn($c) => $c->whereIn('code', self::REG_CATEGORY_CODES))
                  ->whereHas('statusOrder', fn($s) => $s->whereIn('code', self::REG_STATUS_ORDER_CODES));
            });
    }

    private function applyCompanyAccess($query, $user)
    {
        $activeCompanyId = session('active_company_id') ?? $user->getActiveCompanyId();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
                if (!empty($userCompanies)) {
                    $query->whereIn('po_hdr.po_source', $userCompanies);
                }
            }
        } elseif ($activeCompanyId) {
            $query->where('po_hdr.po_source', $activeCompanyId);
        }
    }

    private function applyFilters($query, Request $request)
    {
        $query->whereNotNull('po_hdr.id');

        if ($request->filled('company_id') && $request->company_id !== 'all') {
            $query->where('po_hdr.po_source', $request->company_id);
        }
        if ($request->filled('category') && $request->category !== 'all') {
            $query->whereHas('purchaseOrder.category', fn($c) => $c->where('code', $request->category));
        }
        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'pending') {
                $query->where(function ($q) {
                    $q->whereNull('t_purchase_orders_items.status_notif')
                      ->orWhere('t_purchase_orders_items.status_notif', '');
                });
            } else {
                $query->where('t_purchase_orders_items.status_notif', $request->status);
            }
        }
        if ($request->has('customer_id') && $request->customer_id !== 'all' && $request->customer_id !== 'null' && $request->customer_id !== '') {
            $query->where('po_hdr.customer_id', $request->customer_id);
        }
        if ($request->has('brand_id') && $request->brand_id !== 'all' && $request->brand_id !== 'null' && $request->brand_id !== '') {
            $query->where('po_hdr.brand_id', $request->brand_id);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('po_hdr.po_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('po_hdr.po_date', '<=', $request->end_date);
        }
    }

    private function filteredRows(Request $request, array $selectColumns)
    {
        $user = Auth::user();
        $query = $this->baseQuery()->select($selectColumns);
        $this->applyFilters($query, $request);
        $this->applyCompanyAccess($query, $user);
        return $query->get();
    }

    // ── Charts ──────────────────────────────────────────────────────────────

    private function monthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        $rows = $this->filteredRows($request, [
            't_purchase_orders_items.status_notif',
            DB::raw('MONTH(po_hdr.po_date) as month_num'),
        ])->whereNotNull('month_num');

        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $row = ['bulan' => $monthNames[$m - 1], 'total' => 0];
            foreach (self::STATUS_KEYS as $s) {
                $count = $rows->where('month_num', $m)->filter(fn($r) => $this->statusBucket($r->status_notif) === $s)->count();
                $row[$s] = $count;
                $row['total'] += $count;
            }
            $result[] = $row;
        }

        return response()->json(['data' => $result]);
    }

    private function categoryMonthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        $rows = $this->filteredRows($request, [
            'po_hdr.po_category',
            DB::raw('MONTH(po_hdr.po_date) as month_num'),
        ])->whereNotNull('month_num');

        $catIds = $rows->pluck('po_category')->unique()->filter()->values();
        $catMap = [];
        if ($catIds->isNotEmpty()) {
            $attrs = \App\Models\MasterData\Attribute::whereIn('id', $catIds)->get(['id', 'code', 'name']);
            foreach ($attrs as $a) {
                $catMap[$a->id] = $a->name && $a->name !== $a->code ? $a->code . ' - ' . $a->name : $a->code;
            }
        }

        $categories = [];
        $monthTotals = array_fill(1, 12, 0);

        foreach ($rows as $r) {
            $cid = $r->po_category;
            $cname = $cid !== null ? ($catMap[$cid] ?? 'Tanpa Kategori') : 'Tanpa Kategori';
            $key = $cid ?? 'null';
            if (!isset($categories[$key])) {
                $categories[$key] = [
                    'name'   => $cname,
                    'months' => array_fill(1, 12, 0),
                    'total'  => 0,
                ];
            }
            $categories[$key]['months'][$r->month_num] += 1;
            $categories[$key]['total'] += 1;
            $monthTotals[$r->month_num] += 1;
        }

        $grandTotal = array_sum($monthTotals);

        $catList = [];
        foreach ($categories as $c) {
            $catList[] = [
                'name'  => $c['name'],
                'data'  => $c['months'],
                'total' => $c['total'],
            ];
        }

        return response()->json([
            'months'      => $monthNames,
            'categories'  => $catList,
            'monthTotals' => $monthTotals,
            'grandTotal'  => $grandTotal,
        ]);
    }

    private function statusMonthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        $rows = $this->filteredRows($request, [
            't_purchase_orders_items.status_notif',
            DB::raw('MONTH(po_hdr.po_date) as month_num'),
        ])->whereNotNull('month_num');

        $statuses = [];
        $monthTotals = array_fill(1, 12, 0);

        foreach ($rows as $r) {
            $key = $this->statusBucket($r->status_notif);
            if (!in_array($key, self::STATUS_KEYS, true)) {
                continue;
            }
            if (!isset($statuses[$key])) {
                $statuses[$key] = [
                    'label'  => self::STATUS_LABELS[$key],
                    'months' => array_fill(1, 12, 0),
                    'total'  => 0,
                ];
            }
            $statuses[$key]['months'][$r->month_num] += 1;
            $statuses[$key]['total'] += 1;
            $monthTotals[$r->month_num] += 1;
        }

        $grandTotal = array_sum($monthTotals);

        $statusList = [];
        foreach (self::STATUS_KEYS as $key) {
            if (isset($statuses[$key])) {
                $statusList[] = [
                    'label' => $statuses[$key]['label'],
                    'data'  => $statuses[$key]['months'],
                    'total' => $statuses[$key]['total'],
                ];
            }
        }

        return response()->json([
            'months'      => $monthNames,
            'statuses'    => $statusList,
            'monthTotals' => $monthTotals,
            'grandTotal'  => $grandTotal,
        ]);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    private function statusBucket(?string $statusNotif): string
    {
        if ($statusNotif === null || $statusNotif === '') {
            return 'pending';
        }
        return $statusNotif;
    }

    private function formulaInfoHtml($row)
    {
        $formulaNo = '-';
        $productName = '-';
        $brandName = '';
        $fullBpomName = '';

        if ($row->formula_id && $row->formula) {
            $formulaNo = $row->formula->formula_no;

            $bpomProduct = DB::table('t_bpom_product')
                ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
                ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
                ->where('t_bpom_product.formula_id', $row->formula_id)
                ->select('t_bpom_product.product_name', 'm_brand.brand_name')
                ->first();

            if ($bpomProduct) {
                $brandName = $bpomProduct->brand_name;
                $fullBpomName = $brandName . ' ' . $bpomProduct->product_name;
            }
        }

        if (!$brandName && $row->purchaseOrder && $row->purchaseOrder->brand) {
            $brandName = $row->purchaseOrder->brand->brand_name;
        }

        if ($row->product_id && $row->product) {
            $prodDisplay = $row->product->name ?? '-';
            if ($row->product->brand) {
                $prodDisplay = strtoupper($row->product->brand->brand_name) . ' ' . $prodDisplay;
            }
            if ($row->description) {
                $productName = $row->description . ' - ' . $prodDisplay;
            } else {
                $productName = $prodDisplay;
            }
        } elseif ($row->description) {
            $productName = $row->description;
        }

        $html = '<div style="line-height:1.8;">';
        $html .= '<strong class="text-primary">' . $formulaNo . '</strong><br>';
        $html .= '<small>' . $productName . '</small>';

        if ($brandName) {
            $html .= '<br><small class="text-muted"><i class="fa fa-tag"></i> Brand: ' . $brandName . '</small>';
        }

        if ($fullBpomName) {
            $noNa = $row->na_number ? ' | ' . $row->na_number : '';
            $html .= '<br><small class="text-success"><i class="fa fa-file-text-o"></i> Penamaan BPOM: ' . $fullBpomName . $noNa . '</small>';
        } else {
            $html .= '<br><small class="text-danger"><i class="fa fa-exclamation-circle"></i> Penamaan BPOM: Belum ada data penamaan</small>';
        }

        $html .= '</div>';
        return $html;
    }

    private function categoryInfoHtml($row)
    {
        $cat = $row->purchaseOrder?->category;
        if (!$cat) {
            return '-';
        }
        $colors = [
            'LEGAL' => 'info',
            'HKI'   => 'success',
            'ADMIN' => 'warning',
            'UJI'   => 'primary',
            'HALAL' => 'success',
            'REG'   => 'default',
        ];
        $color = $colors[$cat->code] ?? 'default';
        return '<span class="label label-' . $color . '">' . $cat->code . '</span>';
    }

    private function statusInfoHtml($row)
    {
        $html = '';

        if (empty($row->status_notif)) {
            $html .= '<span class="badge badge-warning">Belum Diproses</span>';
        } else {
            $statusCode = $row->status_notif;
            if ($row->statusNotifAttribute) {
                $statusCode = $row->statusNotifAttribute->code;
            }

            $label = self::STATUS_LABELS[$statusCode] ?? $statusCode;
            $badgeClass = 'badge-secondary';
            switch ($statusCode) {
                case 'SUBMITTED_REG':     $badgeClass = 'badge-info'; break;
                case 'APPROVED_REG':      $badgeClass = 'badge-success'; break;
                case 'REJECTED_REG':      $badgeClass = 'badge-danger'; break;
                case 'REFORMULATION_REG': $badgeClass = 'badge-warning'; break;
                case 'INCINAME_REG':      $badgeClass = 'badge-primary'; break;
                case 'PENDING_REG':       $badgeClass = 'badge-default'; break;
            }
            $html .= '<span class="badge ' . $badgeClass . '">' . $label . '</span>';
        }

        return $html;
    }

    // ── Export ──────────────────────────────────────────────────────────────

    public function exportExcel(Request $request)
    {
        abort_unless(auth()->user()->can('export report registrasi'), 403);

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

        $query = $this->baseQuery()
            ->with([
                'purchaseOrder' => fn($q) => $q->with(['customer', 'category', 'statusOrder', 'brand', 'creator']),
                'formula',
                'product.brand',
                'statusNotifAttribute',
            ])
            ->orderByDesc('po_hdr.po_date');

        $this->applyFilters($query, $request);
        $this->applyCompanyAccess($query, Auth::user());

        $items = $query->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'Tidak ada data registrasi untuk diexport.');
        }

        $export = new RegistrasiReportExport();
        return $export->download($items, $dateFrom, $dateTo);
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

    public function searchBrands(Request $request)
    {
        $q = $request->get('q', '');
        $brands = Brand::where('brand_name', 'like', "%{$q}%")
            ->limit(20)
            ->get(['id', 'brand_name']);

        return response()->json(['results' => $brands->map(fn($b) => [
            'id' => $b->id, 'text' => $b->brand_name,
        ])]);
    }
}