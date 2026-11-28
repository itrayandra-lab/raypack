<?php

namespace App\Http\Controllers\Admin\PreDevelopment;

use App\Http\Controllers\Controller;
use App\Models\SampleRequest;
use App\Models\Customer;
use App\Models\Brand;
use App\Models\ProductCategory;
use App\Models\PackagingType;
use App\Models\Uom;
use App\Traits\MasterAttributeTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class SampleRequestController extends Controller
{
    use MasterAttributeTrait;

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('monitoring all sample requests'), 403);
        
        $user = Auth::user();
        
        if ($request->ajax()) {
            $query = SampleRequest::with([
                    'customer.salesPic',
                    'brand',
                    'category',
                    'creator.employee.division',
                ])
                ->orderBy('created_at', 'desc');
                
            $query = $this->applyCompanyFilter($query, $user);
            
            if ($request->has('status_filter') && $request->status_filter !== 'all') {
                $query->where('status', $request->status_filter);
            }
            
            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    if ($request->has('search') && $request->search['value'] != '') {
                        $search = $request->search['value'];
                        $query->where(function ($q) use ($search) {
                            $q->where('no_request', 'like', "%{$search}%")
                              ->orWhere('product_name', 'like', "%{$search}%")
                              ->orWhereHas('customer', function ($cq) use ($search) {
                                  $cq->where('nama_customer', 'like', "%{$search}%");
                              })
                              ->orWhereHas('brand', function ($bq) use ($search) {
                                  $bq->where('brand_name', 'like', "%{$search}%");
                              })
                              ->orWhereHas('category', function ($catq) use ($search) {
                                  $catq->where('category_name', 'like', "%{$search}%");
                              })
                              ->orWhereHas('creator', function ($cq) use ($search) {
                                  $cq->where('name', 'like', "%{$search}%");
                              })
                              ->orWhere('status', 'like', "%{$search}%")
                              ->orWhere('target_price', 'like', "%{$search}%")
                              ->orWhere('type_request', 'like', "%{$search}%")
                              ->orWhere('product_purpose', 'like', "%{$search}%")
                              ->orWhere('benchmark', 'like', "%{$search}%")
                              ->orWhere('distribution_channel', 'like', "%{$search}%")
                              ->orWhere('skin_type', 'like', "%{$search}%")
                              ->orWhere('product_application', 'like', "%{$search}%")
                              ->orWhere('claim', 'like', "%{$search}%")
                              ->orWhere('color', 'like', "%{$search}%")
                              ->orWhere('fragrance', 'like', "%{$search}%")
                              ->orWhere('formulation', 'like', "%{$search}%")
                              ->orWhere('active_ingredients', 'like', "%{$search}%")
                              ->orWhere('note_marketing', 'like', "%{$search}%")
                              ->orWhere('note_rnd', 'like', "%{$search}%");
                        });
                    }
                })
                ->addColumn('product_info', function($row) {
                    $customer = $row->customer ? $row->customer->full_name : '-';
                    $brand = $row->brand ? $row->brand->brand_name : '-';
                    $product = $row->product_name;
                    
                    return '<div style="line-height: 1.4;">
                                <strong style="color: #2c3e50;">' . $customer . '</strong><br>
                                <span style="color: #7f8c8d; font-size: 11px;">' . $brand . '</span><br>
                                <span style="color: #34495e;">' . $product . '</span>
                            </div>';
                })
                ->addColumn('category_name', function($row) {
                    return $row->category ? $row->category->category_name : '-';
                })
                ->addColumn('sales_name', function($row) {
                    return $row->customer && $row->customer->salesPic ? $row->customer->salesPic->name : '-';
                })
                ->addColumn('creator_info', function($row) {
                    $creatorName = $row->creator ? $row->creator->name : '-';
                    $divisionCode = '';
                    
                    if ($row->creator && $row->creator->employee && $row->creator->employee->division) {
                        $divisionCode = $row->creator->employee->division->code_div;
                    }
                    
                    $badge = '';
                    if ($divisionCode === 'MKT') {
                        $badge = '<span class="badge badge-warning" style="font-size: 9px;">MKT</span>';
                    } elseif ($divisionCode === 'RND') {
                        $badge = '<span class="badge badge-success" style="font-size: 9px;">RND</span>';
                    } else {
                        $badge = '<span class="badge badge-info" style="font-size: 9px;">' . $divisionCode . '</span>';
                    }
                    
                    return $creatorName . '<br>' . $badge;
                })
                ->addColumn('created_date', function($row) {
                    return $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-';
                })
                ->addColumn('status_badge', function($row) {
                    $statusLabels = [
                        'new' => 'Baru',
                        'pending' => 'Menunggu Review',
                        'release' => 'Disetujui',
                        'reject' => 'Ditolak',
                        'cancel' => 'Dibatalkan',
                        'hold' => 'Hold'
                    ];
                    $statusColors = [
                        'new' => 'badge-info',
                        'pending' => 'badge-warning',
                        'release' => 'badge-success',
                        'reject' => 'badge-danger',
                        'cancel' => 'badge-secondary',
                        'hold' => 'badge-primary'
                    ];
                    $label = $statusLabels[$row->status] ?? $row->status;
                    $color = $statusColors[$row->status] ?? 'badge-secondary';
                    return '<span class="badge ' . $color . '">' . $label . '</span>';
                })
                ->addColumn('target_price_display', function($row) {
                    return $row->target_price ? 'Rp ' . number_format($row->target_price, 0, ',', '.') : '-';
                })
                ->addColumn('action', function($row) {
                    $actions = '';
                    
                    if (auth()->user()->can('monitoring all sample requests')) {
                        $actions .= '<a href="'.route('sample-requests.show', $row->id).'" class="btn btn-info btn-xs" title="Detail">
                                        <i class="fa fa-eye"></i> Detail
                                    </a>';
                    }
                    
                    if (empty($actions)) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return '<div class="btn-group">' . $actions . '</div>';
                })
                ->rawColumns(['product_info', 'creator_info', 'status_badge', 'action'])
                ->make(true);
        }

        $statusCountsQuery = SampleRequest::selectRaw('status, COUNT(*) as count');
        $statusCountsQuery = $this->applyCompanyFilter($statusCountsQuery, $user);
        
        $statusCounts = $statusCountsQuery->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $totalCountQuery = SampleRequest::query();
        $totalCountQuery = $this->applyCompanyFilter($totalCountQuery, $user);
        
        $totalCount = $totalCountQuery->count();

        $stats = [
            'total_count' => $totalCount,
            'new_count' => $statusCounts['new'] ?? 0,
            'pending_count' => $statusCounts['pending'] ?? 0,
            'release_count' => $statusCounts['release'] ?? 0,
            'reject_count' => $statusCounts['reject'] ?? 0,
        ];

        $page = 'Monitoring Sample Request';
        $userDivisionName = $user->division_name;
        
        return view('pages.admin.pre_development.sample_request.index', compact('page', 'stats', 'userDivisionName', 'statusCounts', 'totalCount'));
    }

    public function show($id)
    {
        abort_unless(auth()->user()->can('monitoring all sample requests'), 403);
        
        $user = Auth::user();
        
        $query = SampleRequest::with([
            'customer', 'brand', 'category', 
            'creator', 'updater', 'nettoUom'
        ]);
        
        $query = $this->applyCompanyFilter($query, $user);
        
        $sampleRequest = $query->findOrFail($id);
        
        $page = 'Detail Sample Request';
        return view('pages.admin.pre_development.sample_request.show', compact('page', 'sampleRequest'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('monitoring all sample requests'), 403);

        $page = 'Buat Sample Request';
        $user = Auth::user();
        
        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        $customersQuery = Customer::query();
        if ($activeCompanyId && $activeCompanyId !== 'all') {
            $customersQuery->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                ->where('m_employee.company_id', $activeCompanyId)
                ->select('m_customer.*');
        }
        $customers = $customersQuery->orderBy('m_customer.nama_customer', 'asc')->get();
        
        $brandsQuery = Brand::query();
        if ($activeCompanyId && $activeCompanyId !== 'all') {
            $brandsQuery->join('m_customer', 'm_brand.customer_id', '=', 'm_customer.id')
                ->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                ->where('m_employee.company_id', $activeCompanyId)
                ->select('m_brand.*');
        }
        $brands = $brandsQuery->orderBy('m_brand.brand_name', 'asc')->get();
        
        $categories = ProductCategory::orderBy('category_name', 'asc')->get();
        $primaryPackaging = PackagingType::where('type', 'Primary Master')->where('is_active', true)->orderBy('package_name', 'asc')->get();
        $finishingAccessories = PackagingType::where('type', 'Packaging Features')->where('is_active', true)->orderBy('package_name', 'asc')->get();
        $secondaryPackaging = PackagingType::where('type', 'Secondary Master')->where('is_active', true)->orderBy('package_name', 'asc')->get();
        $uoms = Uom::orderBy('symbol', 'asc')->get();
        
        $appMechs = $this->getAttributesByGroup('APP_MECH');

        return view('pages.admin.pre_development.sample_request.create', compact(
            'page', 'customers', 'brands', 'categories', 'primaryPackaging', 'finishingAccessories', 'uoms', 'appMechs'
        ));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('monitoring all sample requests'), 403);

        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'nullable|exists:m_brand,id',
            'product_name' => 'required|string|max:255',
            'type_request' => 'required|string|max:255',
            'product_purpose' => 'required|string',
            'category_id' => 'required|exists:m_product_category,id',
            'app_mech_id' => 'nullable|exists:m_attribute,id',
            'benchmark' => 'nullable|string',
            'target_price' => 'nullable|numeric|min:0',
            'distribution_channel' => 'nullable|string|max:255',
            'launching_schedule' => 'nullable|date',
            'skin_type' => 'nullable|string|max:255',
            'product_application' => 'nullable|string|max:255',
            'claim' => 'nullable|string',
            'how_to_use' => 'nullable|string',
            'color' => 'nullable|string|max:255',
            'fragrance' => 'nullable|string|max:255',
            'formulation' => 'nullable|string|max:255',
            'netto_value' => 'nullable|numeric|min:0',
            'netto_uom_id' => 'nullable|exists:m_uom,id',
            'active_ingredients' => 'nullable|string',
            'primary_pkg_id' => 'nullable',
            'secondary_pkg_ids' => 'nullable|array',
            'secondary_pkg_ids.*' => 'exists:m_packaging_type,id',
            'note_marketing' => 'nullable|string'
        ]);

        $data = $request->except(['secondary_pkg_ids']);
        
        $user = Auth::user();
        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId || $activeCompanyId === 'all') {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        if ($activeCompanyId && $activeCompanyId !== 'all') {
            $company = \App\Models\Company::find($activeCompanyId);
            $data['no_request'] = SampleRequest::generateRequestNumber($company ? $company->code : null);
        } else {
            $data['no_request'] = SampleRequest::generateRequestNumber();
        }
        
        // Company request = company utama (primary) user yang membuat request.
        $data['company_id'] = $user->primaryCompanyId();
        $data['created_by'] = Auth::id();
        $data['status'] = 'new';
        
        if ($request->has('secondary_pkg_ids') && is_array($request->secondary_pkg_ids)) {
            $data['secondary_pkg_id'] = implode(',', $request->secondary_pkg_ids);
        }
        
        // Proper Case Formatting
        if ($request->product_name) $data['product_name'] = ucwords(strtolower($request->product_name));
        if ($request->color) $data['color'] = ucwords(strtolower($request->color));
        if ($request->fragrance) $data['fragrance'] = ucwords(strtolower($request->fragrance));

        SampleRequest::create($data);

        return redirect()->route('sample-requests.index')
            ->with('success', 'Sample Request berhasil dibuat');
    }

    public function edit($id)
    {
        abort_unless(auth()->user()->can('monitoring all sample requests'), 403);
        
        $sampleRequest = SampleRequest::findOrFail($id);
        $page = 'Edit Sample Request';
        $customers = Customer::orderBy('nama_customer', 'asc')->get();
        $brands = Brand::orderBy('brand_name', 'asc')->get();
        $categories = ProductCategory::orderBy('category_name', 'asc')->get();
        $primaryPackaging = PackagingType::where('type', 'Primary Master')->where('is_active', true)->orderBy('package_name', 'asc')->get();
        $finishingAccessories = PackagingType::where('type', 'Packaging Features')->where('is_active', true)->orderBy('package_name', 'asc')->get();
        $secondaryPackaging = PackagingType::where('type', 'Secondary Master')->where('is_active', true)->orderBy('package_name', 'asc')->get();
        $uoms = Uom::orderBy('symbol', 'asc')->get();
        
        // Fetch app mechanics from Master Attribute
        $appMechs = $this->getAttributesByGroup('APP_MECH');

        return view('pages.admin.pre_development.sample_request.edit', compact(
            'page', 'sampleRequest', 'customers', 'brands', 'categories', 'primaryPackaging', 'finishingAccessories', 'uoms', 'appMechs'
        ));
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->can('monitoring all sample requests'), 403);
        
        $sampleRequest = SampleRequest::findOrFail($id);

        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'nullable|exists:m_brand,id',
            'product_name' => 'required|string|max:255',
            'type_request' => 'required|string|max:255',
            'product_purpose' => 'required|string',
            'category_id' => 'required|exists:m_product_category,id',
            'app_mech_id' => 'nullable|exists:m_attribute,id',
            'benchmark' => 'nullable|string',
            'target_price' => 'nullable|numeric|min:0',
            'distribution_channel' => 'nullable|string|max:255',
            'launching_schedule' => 'nullable|date',
            'skin_type' => 'nullable|string|max:255',
            'product_application' => 'nullable|string|max:255',
            'claim' => 'nullable|string',
            'how_to_use' => 'nullable|string',
            'color' => 'nullable|string|max:255',
            'fragrance' => 'nullable|string|max:255',
            'formulation' => 'nullable|string|max:255',
            'netto_value' => 'nullable|numeric|min:0',
            'netto_uom_id' => 'nullable|exists:m_uom,id',
            'active_ingredients' => 'nullable|string',
            'primary_pkg_id' => 'nullable',
            'secondary_pkg_ids' => 'nullable|array',
            'secondary_pkg_ids.*' => 'exists:m_packaging_type,id',
            'note_marketing' => 'nullable|string',
            'status' => 'required|in:new,pending,release,reject,cancel'
        ]);

        $data = $request->except(['secondary_pkg_ids']);
        $data['updated_by'] = Auth::id();

        if ($request->has('secondary_pkg_ids') && is_array($request->secondary_pkg_ids)) {
            $data['secondary_pkg_id'] = implode(',', $request->secondary_pkg_ids);
        } else {
            $data['secondary_pkg_id'] = null;
        }
        
        // Proper Case Formatting
        if ($request->product_name) $data['product_name'] = ucwords(strtolower($request->product_name));
        if ($request->color) $data['color'] = ucwords(strtolower($request->color));
        if ($request->fragrance) $data['fragrance'] = ucwords(strtolower($request->fragrance));

        $sampleRequest->update($data);

        return redirect()->route('sample-requests.index')
            ->with('success', 'Sample Request berhasil diperbarui');
    }

    public function destroy($id)
    {
        abort(404, 'Aksi tidak tersedia untuk monitoring.');
    }

    public function getStatusCounts()
    {
        abort_unless(auth()->user()->can('monitoring all sample requests'), 403);
        
        $user = Auth::user();
        
        $statusCountsQuery = SampleRequest::selectRaw('status, COUNT(*) as count');
        $statusCountsQuery = $this->applyCompanyFilter($statusCountsQuery, $user);
        
        $statusCounts = $statusCountsQuery->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $totalCountQuery = SampleRequest::query();
        $totalCountQuery = $this->applyCompanyFilter($totalCountQuery, $user);
        
        $totalCount = $totalCountQuery->count();

        return response()->json([
            'counts' => $statusCounts,
            'total' => $totalCount
        ]);
    }

    private function applyCompanyFilter($query, $user = null)
    {
        if (!$user) {
            $user = Auth::user();
        }
        
        $activeCompanyId = session('active_company_id');
        
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->get();
                $companyCodes = $userCompanies->pluck('code')->filter()->toArray();
                
                if (!empty($companyCodes)) {
                    $query->where(function($q) use ($companyCodes) {
                        $q->orWhereIn('t_sample_request.company_id', \App\Models\Company::whereIn('code', $companyCodes)->select('id'));
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $company = \App\Models\Company::find($activeCompanyId);
            if ($company && $company->code) {
                $query->where('t_sample_request.company_id', $company->id);
            }
        }
        
        return $query;
    }
}