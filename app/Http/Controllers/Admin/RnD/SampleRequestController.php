<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\SampleRequest;
use App\Models\Customer;
use App\Models\Brand;
use App\Models\ProductCategory;
use App\Models\PackagingType;
use App\Models\Uom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class SampleRequestController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view rnd sample requests'), 403);
        
        if ($request->ajax()) {
            $query = SampleRequest::with(['customer', 'brand', 'category', 'creator'])
                ->orderBy('created_at', 'desc');
            
            if ($request->has('status_filter') && $request->status_filter !== 'all') {
                $query->where('status', $request->status_filter);
            }
            
            $requests = $query->get();
            
            return DataTables::of($requests)
                ->addIndexColumn()
                ->addColumn('customer_name', function($row) {
                    return $row->customer ? $row->customer->nama_customer : '-';
                })
                ->addColumn('brand_name', function($row) {
                    return $row->brand ? $row->brand->brand_name : '-';
                })
                ->addColumn('category_name', function($row) {
                    return $row->category ? $row->category->category_name : '-';
                })
                ->addColumn('creator_name', function($row) {
                    return $row->creator ? $row->creator->name : '-';
                })
                ->addColumn('creator_division', function($row) {
                    return $row->creator && $row->creator->employee && $row->creator->employee->division 
                        ? $row->creator->employee->division->division_name 
                        : '-';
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
                        'cancel' => 'Dibatalkan'
                    ];
                    $statusColors = [
                        'new' => 'badge-info',
                        'pending' => 'badge-warning',
                        'release' => 'badge-success',
                        'reject' => 'badge-danger',
                        'cancel' => 'badge-secondary'
                    ];
                    $label = $statusLabels[$row->status] ?? $row->status;
                    $color = $statusColors[$row->status] ?? 'badge-secondary';
                    
                    $indicator = '';
                    if ($row->status === 'pending') {
                        $indicator = ' <i class="fa fa-exclamation-triangle text-warning" title="Perlu Review"></i>';
                    }
                    
                    return '<span class="badge ' . $color . '">' . $label . '</span>' . $indicator;
                })
                ->addColumn('target_price_display', function($row) {
                    return $row->target_price ? 'Rp ' . number_format($row->target_price, 0, ',', '.') : '-';
                })
                ->addColumn('action', function($row) {
                    $user = Auth::user();
                    $actions = '';
                    
                    // View action - always available if user can view
                    if (auth()->user()->can('view rnd sample requests')) {
                        $actions .= '<a href="'.route('rnd.sample-requests.show', $row->id).'" class="btn btn-info btn-xs" title="Detail">
                                        <i class="fa fa-eye"></i>
                                    </a> ';
                    }
                    
                    // Review action - only for pending status and with edit permission
                    if ($row->status === 'pending' && auth()->user()->can('edit rnd sample requests')) {
                        $actions .= '<a href="'.route('rnd.sample-requests.review', $row->id).'" class="btn btn-success btn-xs" title="Review & Approve/Reject">
                                        <i class="fa fa-check-circle"></i>
                                    </a> ';
                    }
                    
                    // Edit action - with edit permission and ownership check
                    if (auth()->user()->can('edit rnd sample requests') && ($user->hasRole(['Super Admin', 'IT Raycorp']) || $row->created_by == $user->id)) {
                        $actions .= '<a href="'.route('rnd.sample-requests.edit', $row->id).'" class="btn btn-warning btn-xs" title="Edit">
                                        <i class="fa fa-edit"></i>
                                    </a> ';
                    }
                    
                    // Delete action - with delete permission, ownership check, and status check
                    if (auth()->user()->can('delete rnd sample requests') && ($user->hasRole(['Super Admin', 'IT Raycorp']) || $row->created_by == $user->id) && in_array($row->status, ['new', 'pending'])) {
                        $actions .= '<form action="'.route('rnd.sample-requests.destroy', $row->id).'" method="POST" style="display: inline;">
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
                    
                    return '<div class="btn-group">' . $actions . '</div>';
                })
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        $statusCounts = SampleRequest::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $totalCount = SampleRequest::count();

        $stats = [
            'pending_count' => $statusCounts['pending'] ?? 0,
            'new_count' => $statusCounts['new'] ?? 0,
            'total_count' => $totalCount
        ];

        $page = 'Review Sample Request';
        return view('pages.admin.rnd.sample_request.index', compact('page', 'stats', 'statusCounts', 'totalCount'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create rnd sample requests'), 403);

        $page = 'Buat Request Sample (R&D)';
        $customers = Customer::all();
        $brands = Brand::all();
        $categories = ProductCategory::all();
        $primaryPackaging = PackagingType::where('type', 'Primary')->get();
        $secondaryPackaging = PackagingType::where('type', 'Secondary')->get();
        $uoms = Uom::all();
        
        return view('pages.admin.rnd.sample_request.create', compact(
            'page', 'customers', 'brands', 'categories', 'primaryPackaging', 'secondaryPackaging', 'uoms'
        ));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create rnd sample requests'), 403);

        $user = Auth::user();

        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'required|exists:m_brand,id',
            'product_name' => 'required|string|max:255',
            'type_request' => 'required|string|max:255',
            'product_purpose' => 'required|string',
            'category_id' => 'required|exists:m_product_category,id',
            'benchmark' => 'nullable|string',
            'target_price' => 'nullable|numeric|min:0',
            'distribution_channel' => 'required|string|max:255',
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
            'primary_pkg_id' => 'nullable|exists:m_packaging_type,id',
            'secondary_pkg_id' => 'nullable|exists:m_packaging_type,id',
            'note_marketing' => 'nullable|string',
            'note_rnd' => 'nullable|string',
            'status' => 'required|in:new,pending,release,reject,cancel'
        ]);

        $data = $request->all();
        $data['no_request'] = SampleRequest::generateRequestNumber();
        $data['created_by'] = $user->id;

        SampleRequest::create($data);

        return redirect()->route('rnd.sample-requests.index')
            ->with('success', 'Request sample berhasil dibuat');
    }

    public function show($id)
    {
        abort_unless(auth()->user()->can('view rnd sample requests'), 403);
        
        $sampleRequest = SampleRequest::with([
            'customer', 'brand', 'category', 
            'primaryPackaging', 'secondaryPackaging', 
            'creator', 'updater', 'nettoUom'
        ])->findOrFail($id);
        
        $page = 'Detail Request Sample';
        return view('pages.admin.rnd.sample_request.show', compact('page', 'sampleRequest'));
    }

    public function edit($id)
    {
        abort_unless(auth()->user()->can('edit rnd sample requests'), 403);
        
        $user = Auth::user();
        $sampleRequest = SampleRequest::findOrFail($id);
        
        if (!$user->hasRole('admin') && $sampleRequest->created_by != $user->id) {
            abort(403, 'Anda hanya bisa edit request yang Anda buat sendiri.');
        }

        $page = 'Edit Request Sample';
        $customers = Customer::all();
        $brands = Brand::all();
        $categories = ProductCategory::all();
        $primaryPackaging = PackagingType::where('type', 'Primary')->get();
        $secondaryPackaging = PackagingType::where('type', 'Secondary')->get();
        $uoms = Uom::all();
        
        return view('pages.admin.rnd.sample_request.edit', compact(
            'page', 'sampleRequest', 'customers', 'brands', 'categories', 'primaryPackaging', 'secondaryPackaging', 'uoms'
        ));
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->can('edit rnd sample requests'), 403);
        
        $user = Auth::user();
        $sampleRequest = SampleRequest::findOrFail($id);
        
        if (!$user->hasRole('admin') && $sampleRequest->created_by != $user->id) {
            abort(403, 'Anda hanya bisa edit request yang Anda buat sendiri.');
        }
        
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'required|exists:m_brand,id',
            'product_name' => 'required|string|max:255',
            'type_request' => 'required|string|max:255',
            'product_purpose' => 'required|string',
            'category_id' => 'required|exists:m_product_category,id',
            'benchmark' => 'nullable|string',
            'target_price' => 'nullable|numeric|min:0',
            'distribution_channel' => 'required|string|max:255',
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
            'primary_pkg_id' => 'nullable|exists:m_packaging_type,id',
            'secondary_pkg_id' => 'nullable|exists:m_packaging_type,id',
            'note_marketing' => 'nullable|string',
            'note_rnd' => 'nullable|string',
            'status' => 'required|in:new,pending,release,reject,cancel'
        ]);

        $data = $request->all();
        $data['updated_by'] = $user->id;

        $sampleRequest->update($data);

        return redirect()->route('rnd.sample-requests.index')
            ->with('success', 'Request sample berhasil diperbarui');
    }

    public function review($id)
    {
        abort_unless(auth()->user()->can('edit rnd sample requests'), 403);
        
        $sampleRequest = SampleRequest::with([
            'customer', 'brand', 'category', 
            'primaryPackaging', 'secondaryPackaging', 
            'creator', 'updater', 'nettoUom'
        ])->where('status', 'pending')->findOrFail($id);
        
        $page = 'Review Request Sample';
        return view('pages.admin.rnd.sample_request.review', compact('page', 'sampleRequest'));
    }

    public function processReview(Request $request, $id)
    {
        abort_unless(auth()->user()->can('edit rnd sample requests'), 403);
        
        $user = Auth::user();
        $sampleRequest = SampleRequest::where('status', 'pending')->findOrFail($id);
        
        $request->validate([
            'status' => 'required|in:release,reject',
            'note_rnd' => 'required|string|min:10'
        ]);

        $sampleRequest->update([
            'status' => $request->status,
            'note_rnd' => $request->note_rnd,
            'updated_by' => $user->id
        ]);

        $statusText = $request->status === 'release' ? 'disetujui' : 'ditolak';
        
        return redirect()->route('rnd.sample-requests.index')
            ->with('success', "Request sample berhasil {$statusText}");
    }

    public function destroy($id)
    {
        abort_unless(auth()->user()->can('delete rnd sample requests'), 403);
        
        $user = Auth::user();
        $sampleRequest = SampleRequest::findOrFail($id);
        
        if (!$user->hasRole('admin') && $sampleRequest->created_by != $user->id) {
            abort(403, 'Anda hanya bisa hapus request yang Anda buat sendiri.');
        }
        
        if (!in_array($sampleRequest->status, ['new', 'pending'])) {
            return response()->json(['error' => 'Hanya request dengan status Baru atau Pending yang bisa dihapus'], 400);
        }

        $sampleRequest->delete();

        return response()->json(['message' => 'Request sample berhasil dihapus']);
    }

    public function getStatusCounts()
    {
        abort_unless(auth()->user()->can('view rnd sample requests'), 403);
        
        $statusCounts = SampleRequest::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $totalCount = SampleRequest::count();

        return response()->json([
            'counts' => $statusCounts,
            'total' => $totalCount
        ]);
    }
}