<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\CashFlow;
use App\Models\Division;
use App\Models\BankAccount;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class CashFlowController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view cash flows'), 403);

        $user = auth()->user();
        $userDivisionId = $user->employee?->division_id;
        $isAdmin = $user->hasRole(['Super Admin', 'IT Raycorp']);

        if ($request->ajax()) {
            $query = CashFlow::with(['division', 'createdBy', 'cashflowable'])
                ->orderByDesc('transaction_date');

            if (!$isAdmin && $userDivisionId) {
                $query->where('division_id', $userDivisionId);
            }

            if ($request->filled('division_id')) {
                $query->where('division_id', $request->division_id);
            }
            if ($request->filled('flow_type')) {
                $query->where('flow_type', $request->flow_type);
            }
            if ($request->filled('category')) {
                $query->where('category', $request->category);
            }
            if ($request->filled('status') && $request->status !== 'all') {
                $query->where('status', $request->status);
            }
            if ($request->filled('date_from')) {
                $query->whereDate('transaction_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('transaction_date', '<=', $request->date_to);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('transaction_date_fmt', fn($r) => Carbon::parse($r->transaction_date)->format('d/m/Y'))
                ->addColumn('division_name', fn($r) => $r->division?->division_name ?? '-')
                ->addColumn('flow_type_badge', function ($r) {
                    if ($r->flow_type === 'debit') {
                        return '<span class="badge badge-success"><i class="fa fa-arrow-down"></i> Debit</span>';
                    }
                    return '<span class="badge badge-danger"><i class="fa fa-arrow-up"></i> Kredit</span>';
                })
                ->addColumn('category_label', function ($r) {
                    $labels = [
                        'debt'            => 'Utang',
                        'payment'         => 'Pembayaran',
                        'settlement'      => 'Pelunasan',
                        'additional_cost' => 'Biaya Tambahan',
                        'return'          => 'Retur',
                    ];
                    return $labels[$r->category] ?? $r->category;
                })
                ->addColumn('amount_fmt', fn($r) => 'Rp' . number_format($r->amount, 0, ',', '.'))
                ->addColumn('ref_link', function ($r) {
                    if (!$r->cashflowable) {
                        return '<span class="text-muted">-</span>';
                    }
                    $modelName = class_basename($r->cashflowable_type);
                    if ($modelName === 'ProcurementOrder') {
                        $route = route('procurement-orders.show', $r->cashflowable_id);
                        return '<a href="' . $route . '" target="_blank">' . $r->cashflowable->po_number . '</a>';
                    }
                    return $modelName . '#' . $r->cashflowable_id;
                })
                ->addColumn('status_badge', function ($r) {
                    if ($r->status === 'verified') {
                        return '<span class="badge badge-success">Verified</span>';
                    }
                    if ($r->status === 'cancelled') {
                        return '<span class="badge badge-danger">Cancelled</span>';
                    }
                    return '<span class="badge badge-warning">Pending</span>';
                })
                ->addColumn('created_by_name', fn($r) => $r->createdBy?->name ?? '-')
                ->addColumn('action', function ($r) {
                    $user = auth()->user();
                    $html = '<div class="btn-group">';
                    $html .= '<button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown"><i class="fa fa-cog"></i> Aksi <span class="caret"></span></button>';
                    $html .= '<ul class="dropdown-menu dropdown-menu-right">';
                    $html .= '<li><a href="' . route('cash-flows.show', $r->id) . '"><i class="fa fa-eye"></i> Detail</a></li>';
                    if ($user->can('edit cash flows')) {
                        $html .= '<li><a href="' . route('cash-flows.edit', $r->id) . '"><i class="fa fa-pencil"></i> Edit</a></li>';
                    }
                    if ($user->can('verify cash flows') && $r->status === 'pending') {
                        $html .= '<li><a href="#" class="btn-verify-cf" data-id="' . $r->id . '"><i class="fa fa-check-circle text-success"></i> Verify</a></li>';
                    }
                    if ($user->can('cancel cash flows') && $r->status !== 'cancelled') {
                        $html .= '<li><a href="#" class="btn-cancel-cf" data-id="' . $r->id . '"><i class="fa fa-ban text-danger"></i> Cancel</a></li>';
                    }
                    $html .= '</ul></div>';
                    return $html;
                })
                ->rawColumns(['flow_type_badge', 'ref_link', 'status_badge', 'action'])
                ->make(true);
        }

        $divisions = Division::orderBy('division_name')->get();

        $baseQuery = CashFlow::query();
        if (!$isAdmin && $userDivisionId) {
            $baseQuery->where('division_id', $userDivisionId);
        }

        $counts = [
            'all'       => (clone $baseQuery)->count(),
            'pending'   => (clone $baseQuery)->where('status', 'pending')->count(),
            'verified'  => (clone $baseQuery)->where('status', 'verified')->count(),
            'cancelled' => (clone $baseQuery)->where('status', 'cancelled')->count(),
        ];

        return view('pages.admin.finance.cash_flow.index', [
            'page'      => 'Cash Flow',
            'divisions' => $divisions,
            'counts'    => $counts,
            'userDivisionId' => $userDivisionId,
            'isAdmin'   => $isAdmin,
        ]);
    }

    public function show(CashFlow $cashFlow)
    {
        abort_unless(auth()->user()->can('view cash flows'), 403);
        $cashFlow->load(['division', 'bankAccount.bank', 'createdBy', 'updatedBy', 'verifiedBy', 'cashflowable']);

        return view('pages.admin.finance.cash_flow.show', [
            'page'     => 'Detail Cash Flow',
            'cashFlow' => $cashFlow,
        ]);
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create cash flows'), 403);

        $userDivision = Auth::user()->employee?->division;
        $bankAccounts = BankAccount::with('bank')->whereHas('bank')->get();

        return view('pages.admin.finance.cash_flow.create', [
            'page'         => 'Tambah Cash Flow',
            'userDivision' => $userDivision,
            'bankAccounts' => $bankAccounts,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create cash flows'), 403);

        $request->validate([
            'division_id'      => 'required|exists:m_division,id',
            'flow_type'        => 'required|in:debit,credit',
            'category'         => 'required|string',
            'payment_method'   => 'nullable|string',
            'bank_account_id'  => 'nullable|exists:m_bank_account,id',
            'amount'           => 'required|numeric|min:0',
            'evidence_file'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'description'      => 'nullable|string',
            'transaction_date' => 'required|date',
        ]);

        $data = [
            'cashflowable_type' => 'App\\Models\\CashFlow',
            'cashflowable_id'   => 0,
            'division_id'       => $request->division_id,
            'flow_type'         => $request->flow_type,
            'category'          => $request->category,
            'payment_method'    => $request->payment_method,
            'bank_account_id'   => $request->bank_account_id,
            'amount'            => (float) $request->amount,
            'description'       => $request->description,
            'transaction_date'  => $request->transaction_date,
            'status'            => 'pending',
            'created_by'        => Auth::id(),
        ];

        if ($request->hasFile('evidence_file')) {
            $file = $request->file('evidence_file');
            $filename = 'evidence_' . time() . '_' . $file->getClientOriginalName();
            $data['evidence_file'] = $file->storeAs('cash_flows/evidence', $filename, 'public');
        }

        CashFlow::create($data);

        return response()->json(['redirect' => route('cash-flows.index')]);
    }

    public function edit(CashFlow $cashFlow)
    {
        abort_unless(auth()->user()->can('edit cash flows'), 403);

        $userDivision = Auth::user()->employee?->division;
        $bankAccounts = BankAccount::with('bank')->whereHas('bank')->get();

        return view('pages.admin.finance.cash_flow.edit', [
            'page'         => 'Edit Cash Flow',
            'cashFlow'     => $cashFlow,
            'userDivision' => $userDivision,
            'bankAccounts' => $bankAccounts,
        ]);
    }

    public function update(Request $request, CashFlow $cashFlow)
    {
        abort_unless(auth()->user()->can('edit cash flows'), 403);

        $request->validate([
            'division_id'      => 'required|exists:m_division,id',
            'flow_type'        => 'required|in:debit,credit',
            'category'         => 'required|string',
            'payment_method'   => 'nullable|string',
            'bank_account_id'  => 'nullable|exists:m_bank_account,id',
            'amount'           => 'required|numeric|min:0',
            'evidence_file'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'description'      => 'nullable|string',
            'transaction_date' => 'required|date',
        ]);

        $data = [
            'division_id'      => $request->division_id,
            'flow_type'        => $request->flow_type,
            'category'         => $request->category,
            'payment_method'   => $request->payment_method,
            'bank_account_id'  => $request->bank_account_id,
            'amount'           => (float) $request->amount,
            'description'      => $request->description,
            'transaction_date' => $request->transaction_date,
            'updated_by'       => Auth::id(),
        ];

        if ($request->hasFile('evidence_file')) {
            if ($cashFlow->evidence_file && Storage::disk('public')->exists($cashFlow->evidence_file)) {
                Storage::disk('public')->delete($cashFlow->evidence_file);
            }
            $file = $request->file('evidence_file');
            $filename = 'evidence_' . time() . '_' . $file->getClientOriginalName();
            $data['evidence_file'] = $file->storeAs('cash_flows/evidence', $filename, 'public');
        }

        $cashFlow->update($data);

        return response()->json(['redirect' => route('cash-flows.index')]);
    }

    public function cancel(CashFlow $cashFlow)
    {
        abort_unless(auth()->user()->can('cancel cash flows'), 403);

        $cashFlow->update([
            'status'     => 'cancelled',
            'updated_by' => Auth::id(),
        ]);

        return response()->json(['message' => 'Cash Flow berhasil dibatalkan.']);
    }

    public function verify(CashFlow $cashFlow)
    {
        abort_unless(auth()->user()->can('verify cash flows'), 403);

        $cashFlow->update([
            'status'      => 'verified',
            'verified_at' => now(),
            'verified_by' => Auth::id(),
            'updated_by'  => Auth::id(),
        ]);

        return response()->json(['message' => 'Cash Flow berhasil diverifikasi.']);
    }
}
