<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Material;
use App\Models\PackagingType;
use App\Models\ProductCategory;
use App\Models\Division;
use App\Models\Notification;
use App\Models\SampleRequest;
use App\Models\Uom;
use App\Traits\MasterAttributeTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yajra\DataTables\Facades\DataTables;

class SampleRequestController extends Controller
{
    use MasterAttributeTrait;

    public function index(Request $request)
    {
        $user = Auth::user();
            
        if ($request->ajax()) {
            $query = SampleRequest::with(['customer', 'brand', 'category', 'creator'])
                ->select('t_sample_request.*')->orderBy('id', 'desc');
            
            $query = $this->applyCompanyFilter($query, $user);
            
            if ($request->has('status_filter') && $request->status_filter !== 'all') {
                $query->where('status', $request->status_filter);
            }

            if ($request->filled('customer_filter')) {
                $query->where('customer_id', $request->customer_filter);
            }

            if ($request->filled('brand_filter')) {
                $query->where('brand_id', $request->brand_filter);
            }

            if ($request->filled('date_from')) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }

            if ($request->filled('date_to')) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }
            
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('customer_name', function($row) {
                    return $row->customer ? $row->customer->full_name : '-';
                })
                ->addColumn('brand_name', function($row) {
                    return $row->brand ? $row->brand->brand_name : '-';
                })
                ->addColumn('category_name', function($row) {
                    return $row->category ? $row->category->category_name : '-';
                })                                  
                ->addColumn('created_date', function($row) {
                    return $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-';
                })
                ->addColumn('status_badge', function($row) {
                    $statusLabels = [
                        'new' => __('page.msr_status_new'),
                        'pending' => __('page.msr_status_review'),
                        'release' => __('page.msr_status_approved'),
                        'reject' => __('page.msr_status_rejected'),
                        'cancel' => __('page.msr_status_cancelled'),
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
                    $user = auth()->user();

                    // Unread message count (dalam 1 minggu terakhir)
                    $conv = \App\Models\Conversation::where('context_type', \App\Models\SampleRequest::class)
                        ->where('context_id', $row->id)
                        ->first();
                    $unread = 0;
                    if ($conv) {
                        $unread = \App\Models\Message::where('conversation_id', $conv->id)
                            ->where('created_at', '>=', now()->subWeek())
                            ->whereDoesntHave('reads', fn($q) => $q->where('user_id', auth()->id()))
                            ->count();
                    }
                    if ($unread > 0) {
                        $actions .= '<a href="'.route('marketing.sample-requests.show', $row->id).'#diskusi" class="btn btn-default btn-xs" title="' . $unread . ' pesan belum dibaca" style="position:relative;">
                                        <i class="fa fa-comments"></i>
                                        <span style="position:absolute;top:-6px;right:-6px;background:#e74c3c;color:#fff;border-radius:50%;width:16px;height:16px;font-size:10px;display:flex;align-items:center;justify-content:center;font-weight:700;">' . ($unread > 9 ? '9+' : $unread) . '</span>
                                    </a> ';
                    }

                    if ($user->can('view marketing sample requests')) {
                        $actions .= '<a href="'.route('marketing.sample-requests.show', $row->id).'" class="btn btn-info btn-xs" title="Detail">
                                        <i class="fa fa-eye"></i>
                                    </a> ';
                    }

                    $canEdit = $user->can('edit marketing sample requests any status')
                        || (in_array($row->status, ['new', 'pending', 'reject', 'cancel']) && $user->can('edit marketing sample requests'));

                    if ($canEdit) {
                        $actions .= '<a href="'.route('marketing.sample-requests.edit', $row->id).'" class="btn btn-warning btn-xs" title="Edit">
                                        <i class="fa fa-edit"></i>
                                    </a> ';
                    }

                    if (in_array($row->status, ['new', 'reject']) && $user->can('edit marketing sample requests')) {
                        $actions .= '<button type="button" class="btn btn-primary btn-xs submit-review" data-id="'.$row->id.'" title="Submit untuk Review">
                                        <i class="fa fa-paper-plane"></i>
                                    </button> ';
                    }

                    $canDelete = $user->can('delete marketing sample requests any status')
                        || (in_array($row->status, ['new', 'reject']) && $user->can('delete marketing sample requests'));

                    if ($canDelete) {
                        $actions .= '<form action="'.route('marketing.sample-requests.destroy', $row->id).'" method="POST" style="display: inline;">
                                        '.csrf_field().'
                                        '.method_field('DELETE').'
                                        <button type="submit" class="btn btn-danger btn-xs delete-request" title="Hapus">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </form>';
                    }

                    if (empty($actions)) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }

                    return '<div style="display:flex;gap:4px;flex-wrap:wrap;">' . $actions . '</div>';
                })
                ->filterColumn('no_request', function($query, $keyword) {
                    $query->where('no_request', 'like', "%{$keyword}%");
                })
                ->filterColumn('product_name', function($query, $keyword) {
                    $query->where('product_name', 'like', "%{$keyword}%");
                })
                ->filterColumn('customer_name', function($query, $keyword) {
                    $query->whereHas('customer', function($q) use ($keyword) {
                        $q->where('nama_customer', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('brand_name', function($query, $keyword) {
                    $query->whereHas('brand', function($q) use ($keyword) {
                        $q->where('brand_name', 'like', "%{$keyword}%");
                    });
                })
                ->orderColumn('created_at', function($query, $order) {
                    $query->orderBy('created_at', $order);
                })
                ->rawColumns(['status_badge', 'action'])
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

        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId || $activeCompanyId === 'all') {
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

        $page = __('page.msr_title');
        return view('pages.admin.marketing.sample_request.index', compact('page', 'statusCounts', 'totalCount', 'customers', 'brands'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create marketing sample requests'), 403);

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
        $primaryPackaging = PackagingType::where('type', 'Primary Master')->where('is_active', true)
            ->orderBy('package_name', 'asc')
            ->get();
        $finishingAccessories = PackagingType::where('type', 'Packaging Features')->where('is_active', true)
            ->orderBy('package_name', 'asc')
            ->get();
        $uoms = Uom::orderBy('symbol', 'asc')->get();
        $materials = Material::all();
        $appMechs = $this->getAttributesByGroup('APP_MECH');
        
        return view('pages.admin.marketing.sample_request.create', compact(
            'page', 'customers', 'brands', 'categories', 'primaryPackaging', 'finishingAccessories', 'uoms', 'materials', 'appMechs'
        ));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create marketing sample requests'), 403);

        $user = Auth::user();

        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'nullable|exists:m_brand,id',
            'product_name' => 'required|string|max:255',
            'type_request' => 'required|string|max:255',
            'product_purpose' => 'required|string',
            'category_id' => 'required|exists:m_product_category,id',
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
            'primary_pkg_ids' => 'nullable|array',
            'primary_pkg_ids.*' => 'exists:m_packaging_type,id',
            'secondary_pkg_ids' => 'nullable|array',
            'secondary_pkg_ids.*' => 'exists:m_packaging_type,id',
            'note_marketing' => 'nullable|string',
            'color_reference_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120'
        ]);

        $data = $request->except(['primary_pkg_ids', 'secondary_pkg_ids', 'color_reference_file']);
        
        if (!empty($data['product_name'])) {
            $data['product_name'] = ucwords(strtolower($data['product_name']));
        }
        if (!empty($data['color'])) {
            $data['color'] = ucwords(strtolower($data['color']));
        }
        if (!empty($data['fragrance'])) {
            $data['fragrance'] = ucwords(strtolower($data['fragrance']));
        }
        if (!empty($data['active_ingredients'])) {
            $data['active_ingredients'] = ucwords(strtolower($data['active_ingredients']));
        }
        
        if (!empty($data['product_application'])) {
            $data['product_application'] = ucfirst(strtolower($data['product_application']));
        }
        if (!empty($data['benchmark'])) {
            $data['benchmark'] = ucfirst(strtolower($data['benchmark']));
        }
        if (!empty($data['claim'])) {
            $data['claim'] = ucfirst($data['claim']);
        }
        if (!empty($data['how_to_use'])) {
            $data['how_to_use'] = ucfirst($data['how_to_use']);
        }
        if (!empty($data['note_marketing'])) {
            $data['note_marketing'] = ucfirst($data['note_marketing']);
        }
        
        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId || $activeCompanyId === 'all') {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        if ($activeCompanyId && $activeCompanyId !== 'all') {
            $company = Company::find($activeCompanyId);
            $data['no_request'] = SampleRequest::generateRequestNumber($company ? $company->code : null);
        } else {
            $data['no_request'] = SampleRequest::generateRequestNumber();
        }
        
        $data['created_by'] = $user->id;
        $data['status'] = 'new';

        if ($request->hasFile('color_reference_file')) {
            $file = $request->file('color_reference_file');
            $folder = 'sample_requests/color_references';
            $filename = 'color_ref_' . time();
            $data['color_reference_file'] = FileHelper::saveFile($file, $folder, $filename);
        }

        if ($request->has('primary_pkg_ids') && is_array($request->primary_pkg_ids)) {
            $data['primary_pkg_id'] = implode(',', $request->primary_pkg_ids);
        }

        if ($request->has('secondary_pkg_ids') && is_array($request->secondary_pkg_ids)) {
            $data['secondary_pkg_id'] = implode(',', $request->secondary_pkg_ids);
        } else {
            $data['secondary_pkg_id'] = null;
        }

        SampleRequest::create($data);

        return redirect()->route('marketing.sample-requests.index')
            ->with('success', 'Sample Request berhasil dibuat');
    }

    public function show($id)
    {
        $user = Auth::user();
        
        $query = SampleRequest::with([
            'customer', 'brand', 'category', 
            'creator', 'updater', 'nettoUom'
        ]);
        
        $query = $this->applyCompanyFilter($query, $user);
        
        $sampleRequest = $query->findOrFail($id);
        
        $page = 'Detail Sample Request';
        return view('pages.admin.marketing.sample_request.show', compact('page', 'sampleRequest'));
    }

    public function edit($id)
    {
        abort_unless(auth()->user()->can('edit marketing sample requests') || auth()->user()->can('edit marketing sample requests any status'), 403);
        
        $user = Auth::user();
        
        $allowedStatuses = ['new', 'reject', 'pending', 'cancel'];
        $query = $user->can('edit marketing sample requests any status')
            ? SampleRequest::query()
            : SampleRequest::whereIn('status', $allowedStatuses);
        
        $query = $this->applyCompanyFilter($query, $user);
        
        $sampleRequest = $query->findOrFail($id);

        $page = 'Edit Sample Request';
        $customers = Customer::all();
        $brands = Brand::all();
        $categories = ProductCategory::all();
        $primaryPackaging = PackagingType::where('type', 'Primary Master')->where('is_active', true)->get();
        $finishingAccessories = PackagingType::where('type', 'Packaging Features')->where('is_active', true)->get();
        $uoms = Uom::all();
        $materials = Material::all();
        $appMechs = $this->getAttributesByGroup('APP_MECH');
        
        return view('pages.admin.marketing.sample_request.edit', compact(
            'page', 'sampleRequest', 'customers', 'brands', 'categories', 
            'primaryPackaging', 'finishingAccessories', 'uoms', 'materials', 'appMechs'
        ));
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->can('edit marketing sample requests') || auth()->user()->can('edit marketing sample requests any status'), 403);
        
        $user = Auth::user();
        
        $allowedStatuses = ['new', 'reject', 'pending', 'cancel'];
        $query = $user->can('edit marketing sample requests any status')
            ? SampleRequest::query()
            : SampleRequest::whereIn('status', $allowedStatuses);
        
        $query = $this->applyCompanyFilter($query, $user);
        
        $sampleRequest = $query->findOrFail($id);

        // Block edit jika sudah release (kecuali punya permission any status)
        if ($sampleRequest->status === 'release' && !$user->can('edit marketing sample requests any status')) {
            return redirect()->route('marketing.sample-requests.show', $id)
                ->with('error', 'Sample request yang sudah release tidak dapat diubah.');
        }
        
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
            'primary_pkg_ids' => 'nullable|array',
            'primary_pkg_ids.*' => 'exists:m_packaging_type,id',
            'secondary_pkg_ids' => 'nullable|array',
            'secondary_pkg_ids.*' => 'exists:m_packaging_type,id',
            'note_marketing' => 'nullable|string',
            'color_reference_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'status' => 'nullable|string|in:new,pending,cancel,release'
        ]);

        $data = $request->except(['primary_pkg_ids', 'secondary_pkg_ids', 'color_reference_file', 'status']);
        $data['updated_by'] = $user->id;

        if ($request->hasFile('color_reference_file')) {
            if ($sampleRequest->color_reference_file) {
                FileHelper::deleteFile($sampleRequest->color_reference_file);
            }
            
            $file = $request->file('color_reference_file');
            $folder = 'sample_requests/color_references';
            $filename = 'color_ref_' . time();
            $data['color_reference_file'] = FileHelper::saveFile($file, $folder, $filename);
        }

        if ($request->has('primary_pkg_ids') && is_array($request->primary_pkg_ids)) {
            $data['primary_pkg_id'] = implode(',', $request->primary_pkg_ids);
        } else {
            $data['primary_pkg_id'] = null;
        }

        if ($request->has('secondary_pkg_ids') && is_array($request->secondary_pkg_ids)) {
            $data['secondary_pkg_id'] = implode(',', $request->secondary_pkg_ids);
        } else {
            $data['secondary_pkg_id'] = null;
        }

        // If status was reject, reset to pending (Under Review)
        if ($sampleRequest->status === 'reject') {
            $data['status'] = 'pending';
        }
        // If status is pending, keep it as pending (still under review)

        // Handle status change from form (new -> cancel, pending -> cancel)
        if ($request->has('status')) {
            $currentStatus = $sampleRequest->status;
            $newStatus = $request->input('status');

            $allowedTransitions = [
                'new'     => ['new', 'cancel'],
                'pending' => ['pending', 'cancel'],
                'reject'  => ['pending'],
                'cancel'  => ['new', 'cancel'],
            ];

            if (isset($allowedTransitions[$currentStatus]) && in_array($newStatus, $allowedTransitions[$currentStatus])) {
                $data['status'] = $newStatus;
            }
        }

        $sampleRequest->update($data);

        return redirect()->route('marketing.sample-requests.index')
            ->with('success', __('page.sample_msg_update_success'));
    }

    public function destroy($id)
    {
        abort_unless(auth()->user()->can('delete marketing sample requests') || auth()->user()->can('delete marketing sample requests any status'), 403);
        
        $user = Auth::user();
        
        $query = $user->can('delete marketing sample requests any status')
            ? SampleRequest::query()
            : SampleRequest::whereIn('status', ['new', 'reject']);
        
        $query = $this->applyCompanyFilter($query, $user);
        
        $sampleRequest = $query->findOrFail($id);

        // Delete color reference file if exists
        if ($sampleRequest->color_reference_file) {
            FileHelper::deleteFile($sampleRequest->color_reference_file);
        }

        $sampleRequest->delete();

        return response()->json(['message' => 'Sample Request berhasil dihapus']);
    }

    public function submitForReview($id)
    {
        abort_unless(auth()->user()->can('edit marketing sample requests'), 403);
        
        $user = Auth::user();
        
        $query = SampleRequest::whereIn('status', ['new', 'reject']);
        
        $query = $this->applyCompanyFilter($query, $user);
        
        $sampleRequest = $query->findOrFail($id);

        $sampleRequest->update([
            'status' => 'pending',
            'updated_by' => $user->id
        ]);

        $rndDiv = Division::where('code_div', 'RND')->first();
        if ($rndDiv) {
            Notification::create([
                'title'          => 'Sample Request Baru untuk Review',
                'message'        => $user->name . ' mengirim Sample Request #' . $sampleRequest->id . ' untuk direview',
                'type'           => 'info',
                'redirect_url'   => route('rnd.sample-requests.show', $sampleRequest->id),
                'from_user_id'   => $user->id,
                'to_division_id' => $rndDiv->id,
            ]);
        }

        return response()->json(['message' => __('page.sample_msg_submit_success')]);
    }

    public function getStatusCounts(Request $request)
    {
        abort_unless(auth()->user()->can('view marketing sample requests'), 403);
        
        $user = Auth::user();

        $customerId = $request->get('customer_filter');
        $brandId    = $request->get('brand_filter');
        $dateFrom   = $request->get('date_from');
        $dateTo     = $request->get('date_to');
        
        $statusCountsQuery = SampleRequest::selectRaw('status, COUNT(*) as count');
        $statusCountsQuery = $this->applyCompanyFilter($statusCountsQuery, $user);

        if ($request->filled('customer_filter')) {
            $statusCountsQuery->where('customer_id', $request->customer_filter);
        }
        if ($request->filled('brand_filter')) {
            $statusCountsQuery->where('brand_id', $request->brand_filter);
        }
        if ($request->filled('date_from')) {
            $statusCountsQuery->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $statusCountsQuery->whereDate('created_at', '<=', $request->date_to);
        }
        
        $statusCounts = $statusCountsQuery->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $totalCountQuery = SampleRequest::query();
        $totalCountQuery = $this->applyCompanyFilter($totalCountQuery, $user);

        if ($request->filled('customer_filter')) {
            $totalCountQuery->where('customer_id', $request->customer_filter);
        }
        if ($request->filled('brand_filter')) {
            $totalCountQuery->where('brand_id', $request->brand_filter);
        }
        if ($request->filled('date_from')) {
            $totalCountQuery->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $totalCountQuery->whereDate('created_at', '<=', $request->date_to);
        }
        
        $totalCount = $totalCountQuery->count();

        return response()->json([
            'counts' => $statusCounts,
            'total' => $totalCount
        ]);
    }

    public function exportExcel(Request $request)
    {
        abort_unless(auth()->user()->can('view marketing sample requests'), 403);

        $user = Auth::user();

        $statusFilter = $request->get('status_filter', 'all');
        $customerId   = $request->get('customer_filter');
        $brandId      = $request->get('brand_filter');
        $dateFrom     = $request->get('date_from');
        $dateTo       = $request->get('date_to');

        $query = SampleRequest::with(['customer', 'brand', 'category', 'creator', 'nettoUom'])
            ->select('t_sample_request.*')
            ->orderBy('id', 'desc');

        $query = $this->applyCompanyFilter($query, $user);

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        if ($brandId) {
            $query->where('brand_id', $brandId);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $requests = $query->get();

        if ($requests->isEmpty()) {
            return back()->with('error', 'Tidak ada data sample request untuk diexport.');
        }

        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Sample Request');

        $styles = [
            'header' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cell' => [
                'font' => ['size' => 10],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cellAlt' => [
                'font' => ['size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F7FB']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
        ];

        $statusLabels = [
            'new' => 'Baru',
            'pending' => 'Review',
            'release' => 'Disetujui',
            'reject' => 'Ditolak',
            'cancel' => 'Dibatalkan',
            'hold' => 'Hold',
        ];

        $hdrCols = [
            'No',
            'No Request',
            'Customer',
            'Brand',
            'Nama Produk',
            'Kategori',
            'Tipe Request',
            'Tujuan Produk',
            'Target Price',
            'Distribution Channel',
            'Launching Schedule',
            'Jenis Kulit',
            'Aplikasi Produk',
            'Claim',
            'Cara Pakai',
            'Warna',
            'Fragrance',
            'Formulasi',
            'Netto',
            'Satuan Netto',
            'Active Ingredients',
            'Benchmark',
            'Request Source',
            'Status',
            'Dibuat Oleh',
            'Tanggal Dibuat',
        ];

        foreach ($hdrCols as $i => $title) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $hs->setCellValue($col . '1', $title);
            $hs->getStyle($col . '1')->applyFromArray($styles['header']);
        }

        $hs->freezePane('A2');

        $row = 2;
        $no = 1;

        foreach ($requests as $req) {
            $useAlt = ($row % 2 == 0);

            $data = [
                $no++,
                $req->no_request ?? '-',
                optional($req->customer)->nama_customer ?? '-',
                optional($req->brand)->brand_name ?? '-',
                $req->product_name ?? '-',
                optional($req->category)->category_name ?? '-',
                $req->type_request ?? '-',
                $req->product_purpose ?? '-',
                $req->target_price ? 'Rp ' . number_format($req->target_price, 0, ',', '.') : '-',
                $req->distribution_channel ?? '-',
                $req->launching_schedule ? $req->launching_schedule->format('d/m/Y') : '-',
                $req->skin_type ?? '-',
                $req->product_application ?? '-',
                $req->claim ?? '-',
                $req->how_to_use ?? '-',
                $req->color ?? '-',
                $req->fragrance ?? '-',
                $req->formulation ?? '-',
                $req->netto_value ? (float) $req->netto_value : '-',
                optional($req->nettoUom)->symbol ?? '-',
                $req->active_ingredients ?? '-',
                $req->benchmark ?? '-',
                $req->request_source ?? '-',
                $statusLabels[$req->status] ?? $req->status,
                optional($req->creator)->name ?? '-',
                $req->created_at ? $req->created_at->format('d/m/Y H:i') : '-',
            ];

            foreach ($data as $j => $val) {
                $col = Coordinate::stringFromColumnIndex($j + 1);
                $cell = $col . $row;
                $hs->setCellValue($cell, $val);
                $hs->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
            }

            $row++;
        }

        foreach (range(1, count($hdrCols)) as $ci) {
            $hs->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }

        $hs->setAutoFilter('A1:' . Coordinate::stringFromColumnIndex(count($hdrCols)) . '1');

        $writer = new Xlsx($spreadsheet);

        $filenameParts = ['sample_request'];

        if ($customerId) {
            $customer = Customer::find($customerId);
            if ($customer) {
                $filenameParts[] = strtolower(str_replace([' ', '/', '\\'], '_', $customer->nama_customer));
            }
        }

        if ($brandId) {
            $brand = Brand::find($brandId);
            if ($brand) {
                $filenameParts[] = strtolower(str_replace([' ', '/', '\\'], '_', $brand->brand_name));
            }
        }

        $months = ['', 'januari', 'februari', 'maret', 'april', 'mei', 'juni', 'juli', 'agustus', 'september', 'oktober', 'november', 'desember'];

        if ($dateFrom) {
            $d = (int) date('j', strtotime($dateFrom));
            $m = (int) date('n', strtotime($dateFrom));
            $y = date('Y', strtotime($dateFrom));
            $filenameParts[] = $d . '_' . $months[$m] . '_' . $y;
        }

        if ($dateTo && $dateTo !== $dateFrom) {
            $d = (int) date('j', strtotime($dateTo));
            $m = (int) date('n', strtotime($dateTo));
            $y = date('Y', strtotime($dateTo));
            $lastKey = count($filenameParts) - 1;
            $filenameParts[$lastKey] .= '-' . $d . '_' . $months[$m] . '_' . $y;
        }

        $filename = implode('_', $filenameParts) . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function storePackaging(Request $request)
    {
        abort_unless(auth()->user()->can('create marketing sample requests'), 403);

        try {
            $request->validate([
                'package_name' => 'required|string|max:255',
                'material_id' => 'required|exists:m_material,id',
                'capacity_value' => 'nullable|numeric|min:0',
                'uom_id' => 'nullable|exists:m_uom,id',
                'capacity' => 'nullable|string|max:255',
                'type' => 'required|in:Primary,Primary Master,Secondary,Secondary Master,Packaging Features'
            ]);

            $material = Material::find($request->material_id);

            $packaging = PackagingType::create([
                'package_name' => $request->package_name,
                'material_id' => $request->material_id,
                'material' => $material->name,
                'capacity_value' => $request->capacity_value,
                'uom_id' => $request->uom_id,
                'capacity' => $request->capacity,
                'type' => $request->type
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Packaging berhasil ditambahkan',
                'packaging' => [
                    'id' => $packaging->id,
                    'package_name' => $packaging->package_name,
                    'material' => $packaging->material,
                    'type' => $packaging->type
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan packaging: ' . $e->getMessage()
            ], 500);
        }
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
                        foreach ($companyCodes as $code) {
                            $q->orWhereRaw('LEFT(no_request, 3) = ?', [$code]);
                        }
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $company = Company::find($activeCompanyId);
            if ($company && $company->code) {
                $query->whereRaw('LEFT(no_request, 3) = ?', [$company->code]);
            }
        }
        
        return $query;
    }
}