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
        $query = PpicFormulaRevision::with([
            'check.purchaseOrder',
            'formula',
            'items.oldIngredient',
            'items.newIngredient',
            'newFormula',
            'requester',
            'processor',
        ])->orderByDesc('created_at');

        $user = Auth::user();
        // PPIC hanya lihat milik sendiri
        if (!$user->hasRole(['Admin', 'RnD', 'R&D']) && !$user->can('view all formula revisions')) {
            $query->where('requested_by', $user->id);
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $revisions = $query->paginate(20)->withQueryString();
        $page = 'PPIC - Revisi Formulasi';

        return view('pages.admin.ppic.formula_revision.index', compact('revisions', 'page'));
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

            // Kirim notifikasi ke divisi R&D
            $rndDiv = \App\Models\Division::where('code_div', 'RND')->first();
            if ($rndDiv) {
                Notification::create([
                    'title'          => 'Pengajuan Revisi Formulasi dari PPIC',
                    'message'        => Auth::user()->name . ' mengajukan revisi formulasi ' .
                        $check->formula->formula_no . ' untuk PO ' . $check->purchaseOrder->po_number .
                        '. Perubahan: ' . implode(', ', $summary) .
                        '. Alasan: ' . $request->alasan,
                    'type'           => 'warning',
                    'redirect_url'   => route('ppic.formula-revision.index'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $rndDiv->id,
                ]);
            }
        });

        return redirect()->route('ppic.material-check.show', $request->check_id)
            ->with('success', 'Pengajuan revisi formulasi berhasil dikirim ke R&D.');
    }

    /**
     * R&D mulai proses revisi — diarahkan ke halaman formulasi untuk buat trial baru.
     */
    public function process(PpicFormulaRevision $revision)
    {
        abort_unless(auth()->user()->can('ppic.formula-revision.process'), 403);
        $revision->update([
            'status'       => 'in_progress',
            'processed_by' => Auth::id(),
            'processed_at' => now(),
        ]);

        $revision->load(['items.oldIngredient', 'items.newIngredient', 'formula']);

        // Buat ringkasan perubahan untuk flash message
        $changes = $revision->items->map(function ($item) {
            if ($item->type === 'replace') {
                return ($item->oldIngredient->name ?? '-') . ' → ' . ($item->newIngredient->name ?? '-');
            }
            return '+ ' . ($item->newIngredient->name ?? '-');
        })->implode(', ');

        // Arahkan ke halaman formulasi untuk buat trial baru
        return redirect()->route('formulas.show', $revision->formula_id)
            ->with('info',
                'Silakan buat <strong>Trial Baru</strong> dari formulasi ini. ' .
                'Perubahan yang diminta PPIC: <strong>' . $changes . '</strong>. ' .
                'Alasan: ' . $revision->alasan
            );
    }

    /**
     * R&D selesaikan revisi — link formula baru hasil trial.
     */
    public function complete(Request $request, PpicFormulaRevision $revision)
    {
        abort_unless(auth()->user()->can('ppic.formula-revision.complete'), 403);
        $request->validate([
            'new_formula_id' => 'required|exists:t_formula,id',
            'rnd_note'       => 'nullable|string',
        ]);

        $revision->update([
            'status'         => 'selesai',
            'new_formula_id' => $request->new_formula_id,
            'rnd_note'       => $request->rnd_note,
            'processed_by'   => Auth::id(),
            'processed_at'   => now(),
        ]);

        // Update detail: tandai revisi selesai
        $detail = $revision->checkDetail;
        if ($detail) {
            $detail->update(['rnd_approval_status' => 'approved']);
        }

        // Kirim notifikasi ke PPIC
        Notification::create([
            'title'        => 'Revisi Formulasi Selesai',
            'message'      => 'R&D telah menyelesaikan revisi formulasi untuk PO ' .
                $revision->check->purchaseOrder->po_number .
                '. Formula baru: ' . $revision->newFormula->formula_no .
                '. Silakan buat sesi cek kebutuhan baru.',
            'type'         => 'success',
            'redirect_url' => route('ppic.formula-revision.index'),
            'from_user_id' => Auth::id(),
            'to_user_id'   => $revision->requested_by,
        ]);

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

        // Notifikasi ke PPIC
        Notification::create([
            'title'        => 'Pengajuan Revisi Formulasi Ditolak',
            'message'      => 'R&D menolak pengajuan revisi formulasi untuk PO ' .
                $revision->check->purchaseOrder->po_number .
                '. Alasan: ' . $request->rnd_note,
            'type'         => 'danger',
            'redirect_url' => route('ppic.formula-revision.index'),
            'from_user_id' => Auth::id(),
            'to_user_id'   => $revision->requested_by,
        ]);

        return redirect()->route('ppic.formula-revision.index')
            ->with('warning', 'Pengajuan revisi ditolak.');
    }
}
