<?php

namespace App\Http\Controllers\Admin\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Uom;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PurchaseRequestController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view purchase requests'), 403);

        if ($request->ajax()) {
            $query = PurchaseRequest::with(['requester'])
                ->orderBy('created_at', 'desc');

            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                $query->where('status', $request->status_filter);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('requester_name', fn($row) => $row->requester ? $row->requester->name : '-')
                ->addColumn('request_date_fmt', fn($row) => Carbon::parse($row->request_date)->format('d/m/Y'))
                ->addColumn('status_badge', function ($row) {
                    $map = [
                        'Draft'     => 'default',
                        'Submitted' => 'warning',
                        'Approved'  => 'success',
                        'Rejected'  => 'danger',
                    ];
                    $color = $map[$row->status] ?? 'default';
                    return '<span class="badge badge-' . $color . '">' . $row->status . '</span>';
                })
                ->addColumn('items_count', fn($row) => $row->items()->count())
                ->addColumn('action', function ($row) {
                    $user = auth()->user();
                    $btn  = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown"><i class="fa fa-cog"></i> Aksi <span class="caret"></span></button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    if ($user->can('view purchase requests')) {
                        $btn .= '<li><a href="' . route('purchase-requests.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    }
                    if ($user->can('edit purchase requests') && $row->status === 'Draft') {
                        $btn .= '<li><a href="' . route('purchase-requests.edit', $row->id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                    }
                    if ($user->can('edit purchase requests') && $row->status === 'Draft') {
                        $btn .= '<li><a href="#" onclick="submitRequest(' . $row->id . ')"><i class="fa fa-paper-plane"></i> Submit</a></li>';
                    }
                    if ($user->can('approve purchase requests') && $row->status === 'Submitted') {
                        $btn .= '<li><a href="#" onclick="approveRequest(' . $row->id . ')"><i class="fa fa-check"></i> Approve</a></li>';
                        $btn .= '<li><a href="#" onclick="rejectRequest(' . $row->id . ')"><i class="fa fa-times"></i> Reject</a></li>';
                    }
                    if ($user->can('delete purchase requests') && $row->status === 'Draft') {
                        $btn .= '<li class="divider"></li>';
                        $btn .= '<li><a href="#" onclick="deleteRequest(' . $row->id . ')" class="text-danger"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }
                    $btn .= '</ul></div>';
                    return $btn;
                })
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        $counts = [
            'all'       => PurchaseRequest::count(),
            'Draft'     => PurchaseRequest::where('status', 'Draft')->count(),
            'Submitted' => PurchaseRequest::where('status', 'Submitted')->count(),
            'Approved'  => PurchaseRequest::where('status', 'Approved')->count(),
            'Rejected'  => PurchaseRequest::where('status', 'Rejected')->count(),
        ];

        return view('pages.admin.purchasing.purchase_request.index', [
            'page'   => 'Purchase Request',
            'counts' => $counts,
        ]);
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create purchase requests'), 403);

        $uoms = Uom::orderBy('name')->get();
        return view('pages.admin.purchasing.purchase_request.create', [
            'page' => 'Buat Purchase Request',
            'uoms' => $uoms,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create purchase requests'), 403);

        $request->validate([
            'request_date'         => 'required|date',
            'note'                 => 'nullable|string',
            'items'                => 'required|array|min:1',
            'items.*.item_type'    => 'required|string|max:50',
            'items.*.item_name'    => 'nullable|string|max:255',
            'items.*.quantity'     => 'required|numeric|min:0.0001',
            'items.*.uom_id'       => 'required|exists:m_uom,id',
            'items.*.required_date'=> 'nullable|date',
            'items.*.note'         => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {
            $pr = PurchaseRequest::create([
                'request_number' => $this->generateRequestNumber(),
                'request_date'   => $request->request_date,
                'requester_id'   => Auth::id(),
                'status'         => 'Draft',
                'note'           => $request->note,
            ]);

            foreach ($request->items as $item) {
                $pr->items()->create([
                    'item_type'     => $item['item_type'],
                    'item_id'       => $item['item_id'] ?? null,
                    'item_name'     => $item['item_name'] ?? null,
                    'quantity'      => $item['quantity'],
                    'uom_id'        => $item['uom_id'],
                    'required_date' => $item['required_date'] ?? null,
                    'note'          => $item['note'] ?? null,
                ]);
            }
        });

        return response()->json(['redirect' => route('purchase-requests.index')]);
    }

    public function show(PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('view purchase requests'), 403);

        $purchaseRequest->load(['requester', 'items.uom']);
        return view('pages.admin.purchasing.purchase_request.show', [
            'page'            => 'Detail Purchase Request',
            'purchaseRequest' => $purchaseRequest,
        ]);
    }

    public function edit(PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('edit purchase requests'), 403);
        abort_unless($purchaseRequest->status === 'Draft', 403);

        $uoms = Uom::orderBy('name')->get();
        $purchaseRequest->load('items.uom');

        return view('pages.admin.purchasing.purchase_request.edit', [
            'page'            => 'Edit Purchase Request',
            'purchaseRequest' => $purchaseRequest,
            'uoms'            => $uoms,
        ]);
    }

    public function update(Request $request, PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('edit purchase requests'), 403);
        abort_unless($purchaseRequest->status === 'Draft', 403);

        $request->validate([
            'request_date'         => 'required|date',
            'note'                 => 'nullable|string',
            'items'                => 'required|array|min:1',
            'items.*.item_type'    => 'required|string|max:50',
            'items.*.item_name'    => 'nullable|string|max:255',
            'items.*.quantity'     => 'required|numeric|min:0.0001',
            'items.*.uom_id'       => 'required|exists:m_uom,id',
            'items.*.required_date'=> 'nullable|date',
            'items.*.note'         => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $purchaseRequest) {
            $purchaseRequest->update([
                'request_date' => $request->request_date,
                'note'         => $request->note,
            ]);

            $purchaseRequest->items()->delete();

            foreach ($request->items as $item) {
                $purchaseRequest->items()->create([
                    'item_type'     => $item['item_type'],
                    'item_id'       => $item['item_id'] ?? null,
                    'item_name'     => $item['item_name'] ?? null,
                    'quantity'      => $item['quantity'],
                    'uom_id'        => $item['uom_id'],
                    'required_date' => $item['required_date'] ?? null,
                    'note'          => $item['note'] ?? null,
                ]);
            }
        });

        return response()->json(['redirect' => route('purchase-requests.show', $purchaseRequest->id)]);
    }

    public function destroy(PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('delete purchase requests'), 403);
        abort_unless($purchaseRequest->status === 'Draft', 403);

        $purchaseRequest->delete();

        return response()->json(['success' => true, 'message' => 'Purchase Request berhasil dihapus.']);
    }

    public function submit(PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('edit purchase requests'), 403);
        abort_unless($purchaseRequest->status === 'Draft', 403);

        $purchaseRequest->update(['status' => 'Submitted']);

        return response()->json(['success' => true, 'message' => 'Purchase Request berhasil disubmit.']);
    }

    public function approve(PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('approve purchase requests'), 403);
        abort_unless($purchaseRequest->status === 'Submitted', 403);

        $purchaseRequest->update(['status' => 'Approved']);

        return response()->json(['success' => true, 'message' => 'Purchase Request berhasil diapprove.']);
    }

    public function reject(Request $request, PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('approve purchase requests'), 403);
        abort_unless($purchaseRequest->status === 'Submitted', 403);

        $purchaseRequest->update(['status' => 'Rejected']);

        return response()->json(['success' => true, 'message' => 'Purchase Request berhasil direject.']);
    }

    private function generateRequestNumber(): string
    {
        $prefix = 'PR/' . date('Y/m');
        $last   = PurchaseRequest::where('request_number', 'like', $prefix . '/%')
            ->orderBy('id', 'desc')->first();
        $seq    = $last ? ((int) substr($last->request_number, -4)) + 1 : 1;
        return $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
