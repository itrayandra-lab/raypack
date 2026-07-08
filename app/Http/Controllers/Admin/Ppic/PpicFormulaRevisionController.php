<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Formula;
use App\Models\IngredientMaster;
use App\Models\Notification;
use App\Models\PpicFormulaRevision;
use App\Models\PpicMaterialCheck;
use App\Models\PpicMaterialCheckDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class PpicFormulaRevisionController extends Controller
{
    /**
     * Daftar pengajuan revisi formulasi.
     * PPIC: lihat milik sendiri
     * R&D / Admin: lihat semua
     */
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.formula-revision.view'), 403);

        if ($request->ajax()) {
            $query = PpicFormulaRevision::with([
                'check.purchaseOrder',
                'check.poItem.product',
                'formula',
                'items.oldIngredient',
                'items.newIngredient',
                'newFormula',
                'requester',
                'processor',
            ])->select('t_ppic_formula_revision.*');

            $user = Auth::user();
            if (!$user->hasRole(['Admin', 'RnD', 'R&D']) && !$user->can('view all formula revisions')) {
                $query->where('requested_by', $user->id);
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('search') && !empty($request->search['value'])) {
                $search = $request->search['value'];
                $query->where(function ($q) use ($search) {
                    $q->where('alasan', 'like', "%{$search}%")
                      ->orWhereHas('check.purchaseOrder', fn($po) => $po->where('po_number', 'like', "%{$search}%"))
                      ->orWhereHas('formula', fn($f) => $f->where('formula_no', 'like', "%{$search}%"))
                      ->orWhereHas('requester', fn($u) => $u->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('newFormula', fn($nf) => $nf->where('formula_no', 'like', "%{$search}%"))
                      ->orWhereHas('items.oldIngredient', fn($oi) => $oi->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('items.newIngredient', fn($ni) => $ni->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('check.poItem.product', fn($p) => $p->where('name', 'like', "%{$search}%"));
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('tanggal', fn($r) => $r->created_at->format('d/m/Y H:i'))
                ->addColumn('po', fn($r) => $r->check?->purchaseOrder?->po_number ?? '-')
                ->addColumn('po_url', fn($r) => $r->check_id ? route('ppic.material-check.show', $r->check_id) : '#')
                ->addColumn('formula_no', fn($r) => $r->formula?->formula_no ?? '-')
                ->addColumn('formula_url', fn($r) => $r->formula_id ? route('formulas.show', $r->formula_id) : '#')
                ->addColumn('produk', fn($r) => $r->check?->poItem?->product?->name ?? '-')
                ->addColumn('perubahan', function ($r) {
                    $html = '';
                    foreach ($r->items as $item) {
                        $html .= '<div style="margin-bottom:3px;">';
                        $html .= '<span class="label label-' . $item->type_color . '">' . $item->type_label . '</span> ';
                        if ($item->type === 'replace') {
                            $html .= '<small>' . e($item->oldIngredient->name ?? '-') . ' → <strong>' . e($item->newIngredient->name ?? '-') . '</strong></small>';
                        } else {
                            $html .= '<small>+ <strong>' . e($item->newIngredient->name ?? '-') . '</strong></small>';
                        }
                        $html .= '</div>';
                    }
                    return $html;
                })
                ->addColumn('alasan', fn($r) => '<small>' . e($r->alasan) . '</small>')
                ->addColumn('pengaju', fn($r) => $r->requester?->name ?? '-')
                ->addColumn('status_badge', function ($r) {
                    $html = '<span class="label label-' . $r->status_color . '">' . $r->status_label . '</span>';
                    if ($r->rnd_note) {
                        $html .= '<br><small class="text-muted">' . e($r->rnd_note) . '</small>';
                    }
                    return $html;
                })
                ->addColumn('formula_baru', function ($r) {
                    if ($r->newFormula) {
                        return '<a href="' . route('formulas.show', $r->new_formula_id) . '" target="_blank" class="label label-success">' . e($r->newFormula->formula_no) . '</a>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->addColumn('action', function ($r) {
                    $html = '<a href="' . route('ppic.formula-revision.show', $r->id) . '" class="btn btn-default btn-xs" target="_blank"><i class="fa fa-search"></i> Detail</a> ';
                    if ($r->status === 'pending') {
                        $html .= '<button type="button" class="btn btn-info btn-xs btn-proses" data-id="' . $r->id . '"><i class="fa fa-flask"></i> Buat Trial Baru</button> ';
                        $html .= '<button type="button" class="btn btn-danger btn-xs btn-tolak" data-id="' . $r->id . '" data-formula="' . e($r->formula?->formula_no ?? '-') . '" data-po="' . e($r->check?->purchaseOrder?->po_number ?? '-') . '"><i class="fa fa-times"></i> Tolak</button>';
                    } elseif ($r->status === 'in_progress') {
                        $html .= '<a href="' . route('formulas.show', $r->formula_id) . '" target="_blank" class="btn btn-warning btn-xs"><i class="fa fa-external-link"></i> Buka Formulasi</a> ';
                        $html .= '<button type="button" class="btn btn-success btn-xs btn-selesai" data-id="' . $r->id . '"><i class="fa fa-check"></i> Selesai</button>';
                    }
                    return $html;
                })
                ->rawColumns(['perubahan', 'alasan', 'status_badge', 'formula_baru', 'action'])
                ->make(true);
        }

        $user = Auth::user();
        $baseQuery = PpicFormulaRevision::query();
        if (!$user->hasRole(['Admin', 'RnD', 'R&D']) && !$user->can('view all formula revisions')) {
            $baseQuery->where('requested_by', $user->id);
        }

        $statusCounts = [
            'all'         => (clone $baseQuery)->count(),
            'pending'     => (clone $baseQuery)->where('status', 'pending')->count(),
            'in_progress' => (clone $baseQuery)->where('status', 'in_progress')->count(),
            'selesai'     => (clone $baseQuery)->where('status', 'selesai')->count(),
            'ditolak'     => (clone $baseQuery)->where('status', 'ditolak')->count(),
        ];

        $page = 'PPIC - Revisi Formulasi';
        return view('pages.admin.ppic.formula_revision.index', compact('page', 'statusCounts'));
    }

    /**
     * PPIC ajukan revisi formulasi — bisa multiple penggantian + penambahan bahan baku.
     */
    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.formula-revision.create'), 403);
        $request->validate([
            'check_id'       => 'required|exists:t_ppic_material_check,id',
            'alasan'         => 'required|string|min:10',
            'items'          => 'required|array|min:1',
            'items.*.type'   => 'required|in:replace,add',
            'items.*.new_ingredient_master_id' => 'required|exists:m_ingredient_master,id',
            'items.*.old_ingredient_master_id' => 'required_if:items.*.type,replace|nullable|exists:m_ingredient_master,id',
            'items.*.check_detail_id'          => 'nullable|exists:t_ppic_material_check_detail,id',
            'items.*.alasan_item'              => 'nullable|string',
        ]);

        $check = PpicMaterialCheck::with(['formula', 'purchaseOrder'])->findOrFail($request->check_id);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $check) {
            // Buat header revisi
            $revision = PpicFormulaRevision::create([
                'check_id'     => $check->id,
                'formula_id'   => $check->formula_id,
                'alasan'       => $request->alasan,
                'status'       => 'pending',
                'requested_by' => Auth::id(),
            ]);

            // Buat detail items
            foreach ($request->items as $item) {
                \App\Models\PpicFormulaRevisionItem::create([
                    'revision_id'               => $revision->id,
                    'type'                      => $item['type'],
                    'old_ingredient_master_id'  => $item['old_ingredient_master_id'] ?? null,
                    'new_ingredient_master_id'  => $item['new_ingredient_master_id'],
                    'check_detail_id'           => $item['check_detail_id'] ?? null,
                    'alasan_item'               => $item['alasan_item'] ?? null,
                ]);

                // Tandai detail yang diganti
                if (!empty($item['check_detail_id'])) {
                    $detail = PpicMaterialCheckDetail::find($item['check_detail_id']);
                    if ($detail) {
                        $detail->update([
                            'original_ingredient_master_id' => $detail->original_ingredient_master_id ?? $detail->ingredient_master_id,
                            'rnd_approval_status'           => 'pending',
                        ]);
                    }
                }
            }

            // Ringkasan perubahan untuk notifikasi
            $replaceCount = collect($request->items)->where('type', 'replace')->count();
            $addCount     = collect($request->items)->where('type', 'add')->count();
            $summary = [];
            if ($replaceCount) $summary[] = "{$replaceCount} penggantian bahan baku";
            if ($addCount)     $summary[] = "{$addCount} penambahan bahan baku";

            foreach (['RND', 'PUR', 'PRD'] as $codeDiv) {
                $div = \App\Models\Division::where('code_div', $codeDiv)->first();
                if ($div) {
                    Notification::create([
                        'title'          => 'Pengajuan Revisi Formulasi dari PPIC',
                        'message'        => Auth::user()->name . ' mengajukan revisi formulasi ' .
                            $check->formula->formula_no . ' untuk PO ' . $check->purchaseOrder->po_number .
                            '. Perubahan: ' . implode(', ', $summary) .
                            '. Alasan: ' . $request->alasan,
                        'type'           => 'warning',
                        'redirect_url'   => $codeDiv === 'RND'
                            ? route('formulation-verification.show', $check->po_item_id)
                            : route('ppic.formula-revision.index'),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $div->id,
                    ]);
                }
            }
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Pengajuan revisi berhasil dikirim ke R&D.']);
        }

        return redirect()->route('ppic.formula-revision.index')
            ->with('success', 'Pengajuan revisi formulasi berhasil dikirim ke R&D.');
    }

    /**
     * R&D mulai proses revisi — diarahkan ke halaman formulasi untuk buat trial baru.
     */
    public function process(Request $request, PpicFormulaRevision $revision)
    {
        abort_unless(auth()->user()->can('ppic.formula-revision.process'), 403);
        $revision->update([
            'status'       => 'in_progress',
            'processed_by' => Auth::id(),
            'processed_at' => now(),
        ]);

        $revision->load(['items.oldIngredient', 'items.newIngredient', 'formula', 'check.purchaseOrder']);

        $changes = $revision->items->map(function ($item) {
            if ($item->type === 'replace') {
                return ($item->oldIngredient->name ?? '-') . ' → ' . ($item->newIngredient->name ?? '-');
            }
            return '+ ' . ($item->newIngredient->name ?? '-');
        })->implode(', ');

        // Notifikasi ke semua divisi
        $msg = Auth::user()->name . ' mulai memproses revisi formulasi ' . $revision->formula->formula_no .
            ' untuk PO ' . $revision->check->purchaseOrder->po_number .
            '. Perubahan: ' . $changes;
        foreach (['RND', 'PUR', 'PRD'] as $codeDiv) {
            $div = \App\Models\Division::where('code_div', $codeDiv)->first();
            if ($div) {
                Notification::create([
                    'title'          => 'Revisi Formulasi Diproses',
                    'message'        => $msg,
                    'type'           => 'info',
                    'redirect_url'   => route('ppic.formula-revision.show', $revision->id),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $div->id,
                ]);
            }
        }

        $redirectUrl = route('formulas.show', $revision->formula_id) . '?info=' . urlencode(
            'Silakan buat Trial Baru dari formulasi ini. Perubahan: ' . $changes . '. Alasan: ' . $revision->alasan
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['redirect' => $redirectUrl]);
        }

        return redirect()->to($redirectUrl);
    }

    /**
     * R&D selesaikan revisi — link formula baru hasil trial.
     */
    public function complete(Request $request, PpicFormulaRevision $revision)
    {
        abort_unless(auth()->user()->can('ppic.formula-revision.complete'), 403);

        if ($request->filled('formula_no')) {
            $request->validate(['formula_no' => 'required|string|exists:t_formula,formula_no']);
            $formula = \App\Models\Formula::where('formula_no', $request->formula_no)->firstOrFail();
            $newFormulaId = $formula->id;
        } else {
            $request->validate(['new_formula_id' => 'required|exists:t_formula,id']);
            $newFormulaId = $request->new_formula_id;
        }

        $request->validate(['rnd_note' => 'nullable|string']);

        $revision->update([
            'status'         => 'selesai',
            'new_formula_id' => $newFormulaId,
            'rnd_note'       => $request->rnd_note,
            'processed_by'   => Auth::id(),
            'processed_at'   => now(),
        ]);

        // Update detail: tandai revisi selesai
        $detail = $revision->checkDetail;
        if ($detail) {
            $detail->update(['rnd_approval_status' => 'approved']);
        }

        // Notifikasi ke semua divisi
        $msg = Auth::user()->name . ' menyelesaikan revisi formulasi untuk PO ' .
            $revision->check->purchaseOrder->po_number .
            '. Formula baru: ' . $revision->newFormula->formula_no .
            '. Silakan buat sesi cek kebutuhan baru.';
        foreach (['RND', 'PUR', 'PRD'] as $codeDiv) {
            $div = \App\Models\Division::where('code_div', $codeDiv)->first();
            if ($div) {
                Notification::create([
                    'title'          => 'Revisi Formulasi Selesai',
                    'message'        => $msg,
                    'type'           => 'success',
                    'redirect_url'   => route('ppic.formula-revision.show', $revision->id),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $div->id,
                ]);
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Revisi formulasi selesai.']);
        }

        return redirect()->route('ppic.formula-revision.index')
            ->with('success', 'Revisi formulasi selesai. PPIC telah dinotifikasi.');
    }

    /**
     * R&D tolak pengajuan revisi.
     */
    public function reject(Request $request, PpicFormulaRevision $revision)
    {
        abort_unless(auth()->user()->can('ppic.formula-revision.reject'), 403);
        $request->validate([
            'rnd_note' => 'required|string|min:5',
        ]);

        $revision->update([
            'status'       => 'ditolak',
            'rnd_note'     => $request->rnd_note,
            'processed_by' => Auth::id(),
            'processed_at' => now(),
        ]);

        // Reset detail
        $detail = $revision->checkDetail;
        if ($detail) {
            $detail->update([
                'original_ingredient_master_id' => null,
                'rnd_approval_status'           => 'rejected',
                'rnd_approval_note'             => $request->rnd_note,
            ]);
        }

        // Notifikasi ke semua divisi
        $msg = Auth::user()->name . ' menolak pengajuan revisi formulasi untuk PO ' .
            $revision->check->purchaseOrder->po_number .
            '. Alasan: ' . $request->rnd_note;
        foreach (['RND', 'PUR', 'PRD'] as $codeDiv) {
            $div = \App\Models\Division::where('code_div', $codeDiv)->first();
            if ($div) {
                Notification::create([
                    'title'          => 'Pengajuan Revisi Formulasi Ditolak',
                    'message'        => $msg,
                    'type'           => 'danger',
                    'redirect_url'   => route('ppic.formula-revision.show', $revision->id),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $div->id,
                ]);
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Pengajuan revisi ditolak.']);
        }

        return redirect()->route('ppic.formula-revision.index')
            ->with('warning', 'Pengajuan revisi ditolak.');
    }

    public function show(PpicFormulaRevision $revision)
    {
        abort_unless(auth()->user()->can('ppic.formula-revision.view'), 403);

        $revision->load([
            'check.purchaseOrder',
            'check.poItem.product.brand',
            'check.formula',
            'items.oldIngredient',
            'items.newIngredient',
            'formula',
            'newFormula',
            'requester',
            'processor',
        ]);

        $page = 'Detail Revisi Formulasi';
        return view('pages.admin.ppic.formula_revision.show', compact('revision', 'page'));
    }

    public function getChecks(Request $request)
    {
        $q = $request->q;
        $query = PpicMaterialCheck::with(['purchaseOrder', 'formula', 'poItem.product'])
            ->select('t_ppic_material_check.*');

        if ($q) {
            $query->whereHas('purchaseOrder', fn($q2) =>
                $q2->where('po_number', 'like', "%{$q}%")
            )->orWhereHas('formula', fn($q2) =>
                $q2->where('formula_no', 'like', "%{$q}%")
            )->orWhereHas('poItem.product', fn($q2) =>
                $q2->where('name', 'like', "%{$q}%")
            );
        }

        $checks = $query->orderByDesc('id')->limit(20)->get();

        return response()->json([
            'results' => $checks->map(fn($c) => [
                'id'   => $c->id,
                'text' => ($c->purchaseOrder->po_number ?? '-') . ' — ' . ($c->formula->formula_no ?? '-') . ' — ' . ($c->poItem?->product?->name ?? '-'),
            ]),
        ]);
    }

    public function getFormulasRelease()
    {
        $formulas = Formula::where('status', 'release')
            ->orderByDesc('id')
            ->limit(200)
            ->get(['id', 'formula_no', 'product_name']);

        return response()->json([
            'formulas' => $formulas->map(fn($f) => [
                'id'   => $f->id,
                'text' => $f->formula_no . ' — ' . $f->product_name,
            ]),
        ]);
    }

    public function getCheckIngredients($check)
    {
        $check = PpicMaterialCheck::with(['formula.details.ingredientMaster', 'details'])->findOrFail($check);
        $ingredients = $check->formula->details->map(fn($d) => [
            'id'   => $d->ingredient_master_id,
            'text' => $d->ingredientMaster->name ?? '-',
        ]);

        return response()->json([
            'formula_no'  => $check->formula->formula_no ?? '-',
            'ingredients' => $ingredients,
        ]);
    }
}
