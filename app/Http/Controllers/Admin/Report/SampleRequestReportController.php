<?php

namespace App\Http\Controllers\Admin\Report;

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
        if ($request->ajax() && !$request->has('chart') && !$request->has('monthly')) {
            $query = SampleRequest::with(['customer', 'brand', 'category', 'creator'])
                ->select('t_sample_request.*')
                ->orderBy('created_at', 'desc');

            $this->applyFilters($query, $request);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('no_request',    fn($r) => $r->no_request)
                ->addColumn('customer_name', fn($r) => $r->customer?->full_name ?? '-')
                ->addColumn('brand_name',    fn($r) => $r->brand?->brand_name ?? '-')
                ->addColumn('category_name', fn($r) => $r->category?->category_name ?? '-')
                ->addColumn('status_badge',  function ($r) {
                    $colors = ['new'=>'badge-info','pending'=>'badge-warning','release'=>'badge-success','reject'=>'badge-danger','cancel'=>'badge-secondary','hold'=>'badge-primary'];
                    $labels = ['new'=>'Baru','pending'=>'Menunggu Review','release'=>'Disetujui','reject'=>'Ditolak','cancel'=>'Dibatalkan','hold'=>'Hold'];
                    return '<span class="badge '.($colors[$r->status] ?? 'badge-secondary').'">'.($labels[$r->status] ?? $r->status).'</span>';
                })
                ->addColumn('created_date', fn($r) => $r->created_at?->format('d/m/Y'))
                ->rawColumns(['status_badge'])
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

        $page = 'Report Sample Request';
        return view('pages.admin.report.sample_request.index', compact('page', 'companies', 'activeCompanyId', 'hasMultipleCompanies', 'isExcludedRole'));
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

        return response()->json(['data' => $result]);
    }

    private function applyFilters($query, Request $request)
    {
        $user = Auth::user();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        $companyId   = $request->input('company_id', 'all');
        $requestType = $request->input('request_type', 'all');

        if ($requestType === 'rnd') {
            $query->whereRaw('LEFT(no_request, 3) = ?', ['RND']);
        } elseif ($requestType === 'sumber') {
            $query->whereRaw('LEFT(no_request, 3) != ?', ['RND']);
            $this->applyCompanyFilter($query, $companyId, $user, $isExcludedRole);
        } else {
            if (!$isExcludedRole) {
                if ($companyId !== 'all') {
                    $company = Company::find($companyId);
                    if ($company && $company->code) {
                        $query->where(function ($q) use ($company) {
                            $q->whereRaw('LEFT(no_request, 3) = ?', [$company->code])
                              ->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
                        });
                    }
                } else {
                    $companyCodes = $user->companies()->pluck('m_company.code')->filter()->toArray();
                    if (empty($companyCodes) && $user->employee && $user->employee->company) {
                        $companyCodes = [$user->employee->company->code];
                    }
                    if (!empty($companyCodes)) {
                        $query->where(function ($q) use ($companyCodes) {
                            $q->whereRaw('LEFT(no_request, 3) = ?', ['RND']);
                            foreach ($companyCodes as $code) {
                                $q->orWhereRaw('LEFT(no_request, 3) = ?', [$code]);
                            }
                        });
                    }
                }
            } elseif ($companyId !== 'all') {
                $company = Company::find($companyId);
                if ($company && $company->code) {
                    $query->where(function ($q) use ($company) {
                        $q->whereRaw('LEFT(no_request, 3) = ?', [$company->code])
                          ->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
                    });
                }
            }
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }
    }

    private function applyCompanyFilter($query, $companyId, $user, $isExcludedRole)
    {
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
                    });
                }
            }
        } else {
            $company = Company::find($companyId);
            if ($company && $company->code) {
                $query->whereRaw('LEFT(no_request, 3) = ?', [$company->code]);
            }
        }
    }
}
