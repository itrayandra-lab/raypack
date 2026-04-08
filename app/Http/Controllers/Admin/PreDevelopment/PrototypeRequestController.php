<?php

namespace App\Http\Controllers\Admin\PreDevelopment;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\PrototypeRequest;
use App\Models\Uom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class PrototypeRequestController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view prototype requests'), 403);

        if ($request->ajax()) {
            $query = PrototypeRequest::with(['satuan', 'creator'])->orderBy('created_at', 'desc');

            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                $query->where('status', $request->status_filter);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('satuan_name', fn($row) => $row->satuan ? $row->satuan->symbol : '-')
                ->addColumn('netto_fmt', fn($row) => number_format($row->netto, 0, ',', '.'))
                ->addColumn('quantity_fmt', fn($row) => number_format($row->quantity, 0, ',', '.'))
                ->addColumn('creator_name', fn($row) => $row->creator ? $row->creator->name : '-')
                ->addColumn('created_date', fn($row) => $row->created_at->format('d/m/Y H:i'))
                ->addColumn('status_badge', function ($row) {
                    $map   = \App\Models\PrototypeRequest::$statusMap;
                    $entry = $map[$row->status] ?? ['label' => $row->status, 'color' => 'default'];
                    return '<span class="badge badge-' . $entry['color'] . '">' . $entry['label'] . '</span>';
                })
                ->addColumn('action', function ($row) {
                    $show = route('prototype-requests.show', $row->id);
                    $edit = route('prototype-requests.edit', $row->id);
                    return '
                        <a href="' . $show . '" class="btn btn-xs btn-info"><i class="fa fa-eye"></i></a>
                        <a href="' . $edit . '" class="btn btn-xs btn-warning"><i class="fa fa-edit"></i></a>
                    ';
                })
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        $statusCounts = PrototypeRequest::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $totalCount = PrototypeRequest::count();

        $page = 'Permintaan Prototype';
        return view('pages.admin.pre_development.prototype_request.index', compact('page', 'statusCounts', 'totalCount'));
    }

    public function getStatusCounts()
    {
        $counts     = PrototypeRequest::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
        $total      = PrototypeRequest::count();

        return response()->json(['counts' => $counts, 'total' => $total]);
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create prototype requests'), 403);

        $page     = 'Buat Permintaan Prototype';
        $uoms     = Uom::orderBy('name')->get();
        $formulas = $this->getFormulasForActiveCompany();

        return view('pages.admin.pre_development.prototype_request.create', compact('page', 'uoms', 'formulas'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create prototype requests'), 403);

        $request->validate([
            'no_formulasi' => 'required|string|max:100',
            'netto'        => 'required|numeric|min:0',
            'satuan_id'    => 'required|exists:m_uom,id',
            'quantity'     => 'required|numeric|min:0',
            'kemasan'      => 'nullable|string|max:255',
            'keterangan'   => 'nullable|string',
        ]);

        $data                = $request->only(['no_formulasi', 'nama_produk', 'netto', 'satuan_id', 'quantity', 'kemasan', 'keterangan']);
        $data['no_request']  = PrototypeRequest::generateRequestNumber();
        $data['status']      = 'new';
        $data['created_by']  = Auth::id();

        PrototypeRequest::create($data);

        return redirect()->route('prototype-requests.index')
            ->with('success', 'Permintaan Prototype berhasil dibuat.');
    }

    public function show(PrototypeRequest $prototypeRequest)
    {
        abort_unless(auth()->user()->can('view prototype requests'), 403);

        $prototypeRequest->load(['satuan', 'creator']);
        $page = 'Detail Permintaan Prototype';
        return view('pages.admin.pre_development.prototype_request.show', compact('page', 'prototypeRequest'));
    }

    public function edit(PrototypeRequest $prototypeRequest)
    {
        abort_unless(auth()->user()->can('edit prototype requests'), 403);

        $page     = 'Edit Permintaan Prototype';
        $uoms     = Uom::orderBy('name')->get();
        $formulas = $this->getFormulasForActiveCompany();

        return view('pages.admin.pre_development.prototype_request.edit', compact('page', 'uoms', 'prototypeRequest', 'formulas'));
    }

    public function update(Request $request, PrototypeRequest $prototypeRequest)
    {
        abort_unless(auth()->user()->can('edit prototype requests'), 403);

        $request->validate([
            'no_formulasi' => 'required|string|max:100',
            'netto'        => 'required|numeric|min:0',
            'satuan_id'    => 'required|exists:m_uom,id',
            'quantity'     => 'required|numeric|min:0',
            'kemasan'      => 'nullable|string|max:255',
            'keterangan'   => 'nullable|string',
        ]);

        $data               = $request->only(['no_formulasi', 'nama_produk', 'netto', 'satuan_id', 'quantity', 'kemasan', 'keterangan']);
        $data['updated_by'] = Auth::id();

        $prototypeRequest->update($data);

        return redirect()->route('prototype-requests.show', $prototypeRequest->id)
            ->with('success', 'Permintaan Prototype berhasil diperbarui.');
    }

    public function destroy(PrototypeRequest $prototypeRequest)
    {
        abort_unless(auth()->user()->can('delete prototype requests'), 403);

        $prototypeRequest->delete();

        return redirect()->route('prototype-requests.index')
            ->with('success', 'Permintaan Prototype berhasil dihapus.');
    }

    public function updateStatus(Request $request, PrototypeRequest $prototypeRequest)
    {
        abort_unless(auth()->user()->can('review prototype requests'), 403);

        $request->validate([
            'status'      => 'required|in:process,approved,rejected,done,sent',
            'review_note' => 'nullable|string|max:1000',
        ]);

        $prototypeRequest->update([
            'status'      => $request->status,
            'review_note' => $request->review_note,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'updated_by'  => Auth::id(),
        ]);

        return redirect()->route('prototype-requests.show', $prototypeRequest->id)
            ->with('success', 'Status berhasil diperbarui.');
    }

    private function getFormulasForActiveCompany()
    {
        $user            = Auth::user();
        $activeCompanyId = session('active_company_id') ?: $user->getActiveCompanyId();

        $query = Formula::select('id', 'formula_no', 'product_name', 'sales_id', 'status')
            ->orderBy('formula_no');

        if ($activeCompanyId && $activeCompanyId !== 'all') {
            $query->where('sales_id', $activeCompanyId);
        } else {
            // jika 'all', batasi ke company yang dimiliki user (kecuali Super Admin / IT Raycorp)
            if (!$user->hasRole(['Super Admin', 'IT Raycorp'])) {
                $companyIds = $user->companies()->pluck('id')->toArray();
                if (!empty($companyIds)) {
                    $query->whereIn('sales_id', $companyIds);
                }
            }
        }

        return $query->get();
    }
}
