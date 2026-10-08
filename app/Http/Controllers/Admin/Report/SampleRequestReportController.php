<?php

namespace App\Http\Controllers\Admin\Report;

use App\Exports\SampleRequestReportExport;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\SampleRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class SampleRequestReportController extends Controller
{
    public function index(Request $request)
    {
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start = \Carbon\Carbon::parse($request->start_date);
            $end   = \Carbon\Carbon::parse($request->end_date);
            if ($start->diffInDays($end) > 365) {
                return response()->json(['error' => 'Rentang tanggal maksimal 1 tahun (365 hari).'], 422);
            }
        }

        if ($request->ajax() && !$request->has('chart') && !$request->has('monthly')) {
            $query = SampleRequest::with(['customer', 'brand', 'category', 'creator'])
                ->select('t_sample_request.*')
                ->orderBy('created_at', 'desc');

            $this->applyFilters($query, $request);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('no_request',    function ($r) {
                    $badge = $r->is_innovation
                        ? '<br><span class="label label-success" style="font-size: 11px;"><i class="fa fa-lightbulb-o"></i> Produk Inovasi</span>'
                        : '';
                    return $r->no_request . $badge;
                })
                ->addColumn('customer_name', fn($r) => $r->customer?->full_name ?? '-')
                ->addColumn('brand_name',    fn($r) => $r->brand?->brand_name ?? '-')
                ->addColumn('category_name', fn($r) => $r->category?->category_name ?? '-')
                ->addColumn('creator_name',  fn($r) => $r->creator?->name ?? '-')
                ->filterColumn('creator_name', function ($query, $keyword) {
                    $query->whereHas('creator', function ($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('status_badge',  function ($r) {
                    $colors = ['new'=>'badge-info','pending'=>'badge-warning','release'=>'badge-success','reject'=>'badge-danger','cancel'=>'badge-secondary','hold'=>'badge-primary'];
                    $labels = ['new'=>'Baru','pending'=>'Menunggu Review','release'=>'Disetujui','reject'=>'Ditolak','cancel'=>'Dibatalkan','hold'=>'Hold'];
                    return '<span class="badge '.($colors[$r->status] ?? 'badge-secondary').'">'.($labels[$r->status] ?? $r->status).'</span>';
                })
                ->addColumn('created_date', fn($r) => $r->created_at?->format('d/m/Y'))
                ->rawColumns(['status_badge', 'no_request'])
                ->make(true);
        }

        if ($request->ajax() && $request->has('monthly')) {
            return $this->monthlyData($request);
        }

        $user = Auth::user();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        if ($isExcludedRole) {
            $userCompanies = Company::all();
        } else {
            $userCompanies = $user->companies()->get();
            if ($userCompanies->isEmpty() && $user->employee && $user->employee->company) {
                $userCompanies = collect([$user->employee->company]);
            }
        }

        $hasMultipleCompanies = $userCompanies->count() > 1;
        $activeCompanyId      = session('active_company_id');

        if (!$activeCompanyId && $userCompanies->isNotEmpty()) {
            $activeCompanyId = $hasMultipleCompanies ? 'all' : $userCompanies->first()->id;
            session(['active_company_id' => $activeCompanyId]);
        }

        $companies = $userCompanies;

        $creators = \App\Models\User::whereIn('id', SampleRequest::select('created_by')->distinct()->pluck('created_by'))
            ->orderBy('name')
            ->get();

        $page = 'Report Sample Request';
        return view('pages.admin.report.sample_request.index', compact('page', 'companies', 'activeCompanyId', 'hasMultipleCompanies', 'isExcludedRole', 'creators'));
    }

    private function monthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $statuses   = ['new','pending','release','reject','cancel','hold'];

        $query = SampleRequest::select(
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

        // Per-bulan berdasarkan sumber: Marketing, RND (Request Marketing), RND (Produk Inovasi)
        $sourceQuery = SampleRequest::select(
            DB::raw('MONTH(created_at) as month_num'),
            DB::raw("SUM(CASE WHEN is_innovation = 1 THEN 1 ELSE 0 END) as inovasi"),
            DB::raw("SUM(CASE WHEN is_innovation = 0 AND LEFT(no_request, 3) = 'RND' THEN 1 ELSE 0 END) as rnd"),
            DB::raw("SUM(CASE WHEN is_innovation = 0 AND LEFT(no_request, 3) != 'RND' THEN 1 ELSE 0 END) as marketing")
        );
        $originalType = $request->input('request_type');
        $request->merge(['request_type' => 'all']);
        $this->applyFilters($sourceQuery, $request);
        $request->merge(['request_type' => $originalType]);
        $sourceRows = $sourceQuery->groupBy('month_num')->get()->keyBy('month_num');

        $bySource = [];
        for ($m = 1; $m <= 12; $m++) {
            $sRow = $sourceRows->get($m);
            $bySource[] = [
                'bulan'    => $monthNames[$m - 1],
                'marketing'=> (int) ($sRow->marketing ?? 0),
                'rnd'      => (int) ($sRow->rnd ?? 0),
                'inovasi'  => (int) ($sRow->inovasi ?? 0),
            ];
        }

        return response()->json(['data' => $result, 'by_source' => $bySource]);
    }

    private function applyFilters($query, Request $request)
    {
        $user = Auth::user();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        $companyId   = $request->input('company_id', 'all');
        $requestType = $request->input('request_type', 'all');

        // Company filter (seperti marketing sample-requests)
        if ($companyId === 'all') {
            if (!$isExcludedRole) {
                $companyCodes = $user->companies()->pluck('m_company.code')->filter()->toArray();
                if (empty($companyCodes) && $user->employee && $user->employee->company) {
                    $companyCodes = [$user->employee->company->code];
                }
                if (!empty($companyCodes)) {
                    $query->where(function ($q) use ($companyCodes) {
                        foreach ($companyCodes as $code) {
                            $q->orWhereRaw('LEFT(no_request, 3) = ?', [$code]);
                        }
                        $q->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
                    });
                }
            }
        } else {
            $company = Company::find($companyId);
            if ($company && $company->code) {
                $query->where(function ($q) use ($company) {
                    $q->whereRaw('LEFT(no_request, 3) = ?', [$company->code])
                      ->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
                });
            }
        }

        // Request type filter
        if ($requestType === 'rnd') {
            $query->whereRaw('LEFT(no_request, 3) = ?', ['RND']);
        } elseif ($requestType === 'sumber') {
            $query->whereRaw('LEFT(no_request, 3) != ?', ['RND']);
        } elseif ($requestType === 'inovasi') {
            $query->where('is_innovation', true);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('creator_id') && $request->creator_id !== 'all') {
            $query->where('created_by', $request->creator_id);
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
        $user = Auth::user();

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

        $query = SampleRequest::with(['customer', 'brand', 'category', 'creator', 'nettoUom'])
            ->select('t_sample_request.*')
            ->orderBy('created_at', 'desc');

        $this->applyFilters($query, $request);

        $requests = $query->get();

        if ($requests->isEmpty()) {
            return back()->with('error', 'Tidak ada data sample request untuk diexport.');
        }

        $export = new SampleRequestReportExport();
        return $export->download($requests, $dateFrom, $dateTo);
    }

}
