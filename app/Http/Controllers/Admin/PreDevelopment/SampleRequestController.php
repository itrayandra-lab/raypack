<?php

namespace App\Http\Controllers\Admin\PreDevelopment;

use App\Http\Controllers\Controller;
use App\Models\SampleRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class SampleRequestController extends Controller
{

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('monitoring all sample requests'), 403);
        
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
                ->rawColumns(['creator_info', 'status_badge', 'action'])
                ->make(true);
        }

        $statusCounts = SampleRequest::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $totalCount = SampleRequest::count();

        $stats = [
            'total_count' => $totalCount,
            'new_count' => $statusCounts['new'] ?? 0,
            'pending_count' => $statusCounts['pending'] ?? 0,
            'release_count' => $statusCounts['release'] ?? 0,
            'reject_count' => $statusCounts['reject'] ?? 0,
        ];

        $page = 'Monitoring Sample Request';
        $user = Auth::user();
        $userDivisionName = $user->division_name;
        
        return view('pages.admin.pre_development.sample_request.index', compact('page', 'stats', 'userDivisionName', 'statusCounts', 'totalCount'));
    }

    public function show($id)
    {
        abort_unless(auth()->user()->can('monitoring all sample requests'), 403);
        
        $sampleRequest = SampleRequest::with([
            'customer', 'brand', 'category', 
            'primaryPackaging', 'secondaryPackaging', 
            'creator', 'updater', 'nettoUom'
        ])->findOrFail($id);
        
        $page = 'Detail Sample Request';
        return view('pages.admin.pre_development.sample_request.show', compact('page', 'sampleRequest'));
    }

    public function create()
    {
        abort(404, 'Halaman tidak tersedia untuk monitoring.');
    }

    public function store(Request $request)
    {
        abort(404, 'Aksi tidak tersedia untuk monitoring.');
    }

    public function edit($id)
    {
        abort(404, 'Halaman tidak tersedia untuk monitoring.');
    }

    public function update(Request $request, $id)
    {
        abort(404, 'Aksi tidak tersedia untuk monitoring.');
    }

    public function destroy($id)
    {
        abort(404, 'Aksi tidak tersedia untuk monitoring.');
    }

    public function getStatusCounts()
    {
        abort_unless(auth()->user()->can('monitoring all sample requests'), 403);
        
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