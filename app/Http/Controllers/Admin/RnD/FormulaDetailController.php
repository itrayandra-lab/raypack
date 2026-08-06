<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\FormulaDetail;
use App\Models\IngredientsTechnical;
use App\Models\Notification;
use App\Models\PpicMaterialCheck;
use App\Models\PpicMaterialCheckDetail;
use App\Models\Stock;
use App\Models\StockReserve;
use App\Models\PpicMaterialCheckDetailHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FormulaDetailController extends Controller
{
    private function checkRnDAccess()
    {
        $user = Auth::user();
        
        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }
        
        if (!$user->employee || !$user->employee->division || $user->employee->division->code_div !== 'RND') {
            abort(403, 'Akses ditolak: Halaman ini khusus untuk divisi Research & Development.');
        }
        
        return true;
    }

    private function canEditFormulaStatus($status)
    {
        if ($status === 'draft') {
            return Auth::user()->can('edit formulas draft');
        } elseif ($status === 'checking') {
            return Auth::user()->can('edit formulas checking');
        } elseif ($status === 'release') {
            return Auth::user()->can('edit formulas checking');
        }
        return false;
    }

    private function logDetailHistory($checkId, $detailId, $ingredientMasterId, $action, $fieldChanged, $oldValue, $newValue): void
    {
        PpicMaterialCheckDetailHistory::create([
            'check_id'             => $checkId,
            'check_detail_id'      => $detailId,
            'ingredient_master_id' => $ingredientMasterId,
            'action'               => $action,
            'field_changed'        => $fieldChanged,
            'old_value'            => $oldValue !== null ? (is_string($oldValue) ? $oldValue : json_encode($oldValue)) : null,
            'new_value'            => $newValue !== null ? (is_string($newValue) ? $newValue : json_encode($newValue)) : null,
            'created_by'           => Auth::id(),
        ]);
    }

    private function syncMaterialChecks(Formula $formula): void
    {
        $checks = PpicMaterialCheck::where('formula_id', $formula->id)->get();
        if ($checks->isEmpty()) return;

        $formula->load('details.ingredientMaster');
        $formulaDetailIds = $formula->details->pluck('ingredient_master_id')->toArray();
        $today = \Carbon\Carbon::today()->toDateString();

        foreach ($checks as $check) {
            $existingDetails = $check->details->keyBy('ingredient_master_id');

            foreach ($formula->details as $fd) {
                $totalProduksi = (float) $check->total_produksi;
                $percentage = (float) $fd->percentage;
                $qtyKebutuhan = $totalProduksi * $percentage / 100;

                $stokGudang = (float) Stock::where('status_qc', 'Release')
                    ->where('item_type', 'IngredientsTechnical')
                    ->where(function ($q) use ($today) {
                        $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
                    })
                    ->whereHas('ingredientTechnical', fn($q) => $q->where('ingredient_master_id', $fd->ingredient_master_id))
                    ->sum('qty_available');

                $selisihKekurangan = max(0.0, $qtyKebutuhan - $stokGudang);
                $status = $stokGudang >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';

                $existingDetail = $existingDetails->get($fd->ingredient_master_id);
                if ($existingDetail) {
                    if ($existingDetail->stock_reserve_id || $existingDetail->pr_item_id) continue;
                    $existingDetail->update([
                        'formula_detail_id'   => $fd->id,
                        'percentage'          => $percentage,
                        'qty_kebutuhan'       => $qtyKebutuhan,
                        'status_ketersediaan' => $status,
                        'selisih_kekurangan'  => $selisihKekurangan,
                    ]);
                } else {
                    PpicMaterialCheckDetail::create([
                        'check_id'             => $check->id,
                        'ingredient_master_id' => $fd->ingredient_master_id,
                        'formula_detail_id'    => $fd->id,
                        'percentage'           => $percentage,
                        'qty_kebutuhan'        => $qtyKebutuhan,
                        'status_ketersediaan'  => $status,
                        'selisih_kekurangan'   => $selisihKekurangan,
                    ]);
                }
            }

            foreach ($check->details as $cd) {
                if (!in_array($cd->ingredient_master_id, $formulaDetailIds)) {
                    if ($cd->stock_reserve_id || $cd->pr_item_id) continue;
                    $cd->delete();
                }
            }
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'formula_id' => 'required|exists:t_formula,id',
            'phase' => 'nullable|string|max:10',
            'ingredient_master_id' => 'required|exists:m_ingredient_master,id',
            'supplier_id' => 'nullable|exists:m_supplier,id',
            'function_id' => 'nullable|exists:m_ingredient_function,id',
            'percentage' => 'required|numeric|min:0.001|max:100',
            'note_change' => 'nullable|string'
        ]);

        $formula = Formula::findOrFail($request->formula_id);
        
        if (!$this->canEditFormulaStatus($formula->status)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk mengedit komposisi formulasi dengan status ' . $formula->status_label . '.'], 403);
        }

        $quantityWeighted = ($request->percentage / 100) * $formula->netto;

        $detail = FormulaDetail::create([
            'formula_id' => $request->formula_id,
            'phase' => $request->phase ?? '-',
            'ingredient_master_id' => $request->ingredient_master_id,
            'supplier_id' => $request->supplier_id,
            'function_id' => $request->function_id,
            'percentage' => $request->percentage,
            'quantity_weighted' => $quantityWeighted,
            'note_change' => $request->note_change,
            'logged_at' => now()
        ]);

        $detail->load(['ingredientMaster', 'supplier', 'function']);

        $detail->type_stock = IngredientsTechnical::where('ingredient_master_id', $detail->ingredient_master_id)
            ->where('supplier_id', $detail->supplier_id)
            ->value('type_stock') ?? 'gudang';

        $newIngName = $detail->ingredientMaster?->name ?? '-';
        $this->syncMaterialChecks($formula);

        $relatedChecks = PpicMaterialCheck::where('formula_id', $formula->id)
            ->with('creator')
            ->get();

        foreach ($relatedChecks as $check) {
            $this->logDetailHistory(
                $check->id, null, $detail->ingredient_master_id,
                'tambah_bahan', null, null,
                ['ingredient_master_id' => $detail->ingredient_master_id, 'percentage' => (float) $request->percentage]
            );
            if ($check->creator) {
                Notification::create([
                    'title'          => 'Bahan Baku Baru Ditambahkan ke Formula',
                    'message'        => 'Bahan <strong>' . $newIngName . '</strong> telah ditambahkan ke formula produk <strong>' . ($formula->product_name ?? '-') . '</strong> (' . $formula->formula_no . ') oleh ' . Auth::user()->name . '. Data Cek Bahan Baku telah diselaraskan.',
                    'type'           => 'info',
                    'redirect_url'   => route('ppic.material-check.show', $check->id),
                    'from_user_id'   => Auth::id(),
                    'to_user_id'     => $check->creator->id,
                ]);
            }
        }

        return response()->json([
            'message' => 'Bahan berhasil ditambahkan' . ($relatedChecks->isNotEmpty() ? ' dan data Cek Bahan Baku telah diselaraskan.' : ''),
            'detail' => $detail,
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto
        ]);
    }

    public function update(Request $request, $id)
    {
        $detail = FormulaDetail::findOrFail($id);
        $formula = $detail->formula;
        
        if (!$this->canEditFormulaStatus($formula->status)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk mengedit komposisi formulasi dengan status ' . $formula->status_label . '.'], 403);
        }

        $request->validate([
            'phase' => 'nullable|string|max:10',
            'ingredient_master_id' => 'required|exists:m_ingredient_master,id',
            'supplier_id' => 'nullable|exists:m_supplier,id',
            'function_id' => 'nullable|exists:m_ingredient_function,id',
            'percentage' => 'required|numeric|min:0.001|max:100',
            'note_change' => 'nullable|string'
        ]);

        $quantityWeighted = ($request->percentage / 100) * $formula->netto;

        $oldPercentage = $detail->percentage;
        $oldIngredient = $detail->ingredientMaster?->name ?? '-';

        $detail->update([
            'phase' => $request->phase ?? '-',
            'ingredient_master_id' => $request->ingredient_master_id,
            'supplier_id' => $request->supplier_id,
            'function_id' => $request->function_id,
            'percentage' => $request->percentage,
            'quantity_weighted' => $quantityWeighted,
            'note_change' => $request->note_change,
            'logged_at' => now()
        ]);

        $newIngredient = $detail->ingredientMaster?->name ?? '-';
        $changes = [];
        $oldIngId = $detail->getOriginal('ingredient_master_id');
        if ($oldIngredient !== $newIngredient) {
            $changes[] = 'bahan: ' . $oldIngredient . ' → ' . $newIngredient;
        }
        if ((float) $oldPercentage !== (float) $request->percentage) {
            $changes[] = 'persentase: ' . $oldPercentage . '% → ' . $request->percentage . '%';
        }
        $this->syncMaterialChecks($formula);

        $relatedChecks = PpicMaterialCheck::where('formula_id', $formula->id)
            ->with('creator')
            ->get();
        foreach ($relatedChecks as $check) {
            if ($oldIngredient !== $newIngredient) {
                $this->logDetailHistory(
                    $check->id, null, $detail->ingredient_master_id,
                    'ganti_bahan', null,
                    ['ingredient_master_id' => $oldIngId],
                    ['ingredient_master_id' => $detail->ingredient_master_id, 'percentage' => (float) $request->percentage]
                );
            } elseif ((float) $oldPercentage !== (float) $request->percentage) {
                $this->logDetailHistory(
                    $check->id, null, $detail->ingredient_master_id,
                    'ubah_persen', null,
                    ['percentage' => (float) $oldPercentage],
                    ['percentage' => (float) $request->percentage]
                );
            }
            if ($check->creator) {
                Notification::create([
                    'title'          => 'Bahan Baku Diperbarui di Formula',
                    'message'        => 'Bahan <strong>' . $newIngredient . '</strong> pada formula produk <strong>' . ($formula->product_name ?? '-') . '</strong> (' . $formula->formula_no . ') diubah oleh ' . Auth::user()->name . ': ' . implode('; ', $changes) . '. Data Cek Bahan Baku telah diselaraskan.',
                    'type'           => 'info',
                    'redirect_url'   => route('ppic.material-check.show', $check->id),
                    'from_user_id'   => Auth::id(),
                    'to_user_id'     => $check->creator->id,
                ]);
            }
        }

        return response()->json([
            'message' => 'Bahan berhasil diperbarui' . ($changes ? ' dan data Cek Bahan Baku telah diselaraskan.' : ''),
            'detail' => $detail,
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto
        ]);
    }

    public function checkBooking($id)
    {
        $detail = FormulaDetail::findOrFail($id);
        $formula = $detail->formula;

        $checkIds = PpicMaterialCheck::where('formula_id', $formula->id)->pluck('id');
        $blocked = false;
        $reasons = [];

        if ($checkIds->isNotEmpty()) {
            if (StockReserve::where('status', '!=', 'Cancelled')
                ->whereIn('ppic_material_check_id', $checkIds)
                ->whereHas('stock.ingredientTechnical', function ($q) use ($detail) {
                    $q->where('ingredient_master_id', $detail->ingredient_master_id);
                })
                ->exists()
            ) {
                $blocked = true;
                $reasons[] = 'booking stok aktif';
            }

            if (PpicMaterialCheckDetail::whereIn('check_id', $checkIds)
                ->where('formula_detail_id', $id)
                ->whereNotNull('pr_item_id')
                ->exists()
            ) {
                $blocked = true;
                $reasons[] = 'pengajuan pembelian aktif';
            }
        }

        $message = '';
        if ($blocked) {
            $message = 'Tidak dapat memproses bahan karena memiliki ' . implode(' dan ', $reasons) . '. Batalkan terlebih dahulu.';
        }

        return response()->json([
            'blocked' => $blocked,
            'message' => $message
        ]);
    }

    public function destroy($id)
    {
        $detail = FormulaDetail::findOrFail($id);
        $formula = $detail->formula;
        
        if (!$this->canEditFormulaStatus($formula->status)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk menghapus komposisi formulasi dengan status ' . $formula->status_label . '.'], 403);
        }

        $ingredientName = $detail->ingredientMaster?->name ?? '-';
        $ingredientId = $detail->ingredient_master_id;

        $checkIds = PpicMaterialCheck::where('formula_id', $formula->id)->pluck('id');
        if ($checkIds->isNotEmpty()) {
            $reasons = [];

            if (StockReserve::where('status', '!=', 'Cancelled')
                ->whereIn('ppic_material_check_id', $checkIds)
                ->whereHas('stock.ingredientTechnical', function ($q) use ($detail) {
                    $q->where('ingredient_master_id', $detail->ingredient_master_id);
                })
                ->exists()
            ) {
                $reasons[] = 'booking stok aktif';
            }

            if (PpicMaterialCheckDetail::whereIn('check_id', $checkIds)
                ->where('formula_detail_id', $id)
                ->whereNotNull('pr_item_id')
                ->exists()
            ) {
                $reasons[] = 'pengajuan pembelian aktif';
            }

            if ($reasons) {
                return response()->json([
                    'error' => 'Tidak dapat menghapus bahan karena memiliki ' . implode(' dan ', $reasons) . '. Batalkan terlebih dahulu.'
                ], 422);
            }
        }

        $relatedChecks = PpicMaterialCheck::where('formula_id', $formula->id)
            ->with(['creator', 'details' => function ($q) use ($id) {
                $q->where('formula_detail_id', $id);
            }])
            ->get()
            ->filter(function ($check) {
                return $check->details->isNotEmpty() && $check->creator;
            });

        $detail->delete();

        $this->syncMaterialChecks($formula);

        foreach ($relatedChecks as $check) {
            $this->logDetailHistory(
                $check->id, null, $ingredientId,
                'hapus_bahan', null,
                ['ingredient_master_id' => $ingredientId],
                null
            );
            Notification::create([
                'title'          => 'Bahan Baku Dihapus dari Formula',
                'message'        => 'Bahan <strong>' . $ingredientName . '</strong> telah dihapus dari formula produk <strong>' . ($formula->product_name ?? '-') . '</strong> (' . $formula->formula_no . ') oleh ' . Auth::user()->name . '. Data terkait di Cek Bahan Baku otomatis dihapus.',
                'type'           => 'warning',
                'redirect_url'   => route('ppic.material-check.show', $check->id),
                'from_user_id'   => Auth::id(),
                'to_user_id'     => $check->creator->id,
            ]);
        }

        return response()->json([
            'message' => 'Bahan berhasil dihapus' . ($relatedChecks->isNotEmpty() ? ' dan data Cek Bahan Baku terkait telah disesuaikan.' : ''),
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto
        ]);
    }

    public function batchDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:t_formula_detail,id'
        ]);

        $details = FormulaDetail::whereIn('id', $request->ids)->get();
        if ($details->isEmpty()) {
            return response()->json(['error' => 'Tidak ada bahan yang dipilih.'], 422);
        }

        $formula = $details->first()->formula;
        if (!$this->canEditFormulaStatus($formula->status)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk menghapus komposisi formulasi dengan status ' . $formula->status_label . '.'], 403);
        }

        $ingredientIds = $details->pluck('ingredient_master_id')->toArray();
        $formulaDetailIds = $details->pluck('id')->toArray();
        $checkIds = PpicMaterialCheck::where('formula_id', $formula->id)->pluck('id');
        if ($checkIds->isNotEmpty()) {
            $reasons = [];

            if (StockReserve::where('status', '!=', 'Cancelled')
                ->whereIn('ppic_material_check_id', $checkIds)
                ->whereHas('stock.ingredientTechnical', function ($q) use ($ingredientIds) {
                    $q->whereIn('ingredient_master_id', $ingredientIds);
                })
                ->exists()
            ) {
                $reasons[] = 'booking stok aktif';
            }

            if (PpicMaterialCheckDetail::whereIn('check_id', $checkIds)
                ->whereIn('formula_detail_id', $formulaDetailIds)
                ->whereNotNull('pr_item_id')
                ->exists()
            ) {
                $reasons[] = 'pengajuan pembelian aktif';
            }

            if ($reasons) {
                return response()->json([
                    'error' => 'Tidak dapat menghapus bahan karena beberapa bahan memiliki ' . implode(' dan ', $reasons) . '. Batalkan terlebih dahulu.'
                ], 422);
            }
        }

        $deletedIds = $formulaDetailIds;
        $deletedIngredientNames = $details->pluck('ingredientMaster.name')->map(function ($name, $i) use ($details) {
            return $name ?? 'ID ' . $details[$i]->id;
        })->toArray();

        $relatedChecks = PpicMaterialCheck::where('formula_id', $formula->id)
            ->with(['creator', 'details' => function ($q) use ($deletedIds) {
                $q->whereIn('formula_detail_id', $deletedIds);
            }])
            ->get()
            ->filter(function ($check) {
                return $check->details->isNotEmpty() && $check->creator;
            });

        foreach ($details as $detail) {
            $detail->delete();
        }

        $this->syncMaterialChecks($formula);

        $message = count($deletedIds) . ' bahan berhasil dihapus.';

        foreach ($relatedChecks as $check) {
            Notification::create([
                'title'          => 'Bahan Baku Dihapus dari Formula',
                'message'        => count($deletedIds) . ' bahan (' . implode(', ', $deletedIngredientNames) . ') telah dihapus dari formula produk <strong>' . ($formula->product_name ?? '-') . '</strong> (' . $formula->formula_no . ') oleh ' . Auth::user()->name . '. Data terkait di Cek Bahan Baku otomatis dihapus.',
                'type'           => 'warning',
                'redirect_url'   => route('ppic.material-check.show', $check->id),
                'from_user_id'   => Auth::id(),
                'to_user_id'     => $check->creator->id,
            ]);
        }

        if ($relatedChecks->isNotEmpty()) {
            $message .= ' Data Cek Bahan Baku terkait telah disesuaikan.';
        }

        return response()->json([
            'message' => $message,
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto
        ]);
    }

    public function recalculate($formulaId)
    {
        $formula = Formula::findOrFail($formulaId);
        
        if (!$this->canEditFormulaStatus($formula->status)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk mengedit komposisi formulasi dengan status ' . $formula->status_label . '.'], 403);
        }

        foreach ($formula->details as $detail) {
            $quantityWeighted = ($detail->percentage / 100) * $formula->netto;
            $detail->update(['quantity_weighted' => $quantityWeighted]);
        }

        return response()->json([
            'message' => 'Kalkulasi berhasil diperbarui',
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto
        ]);
    }

    public function getSuppliersByIngredient($ingredientId)
    {
        $this->checkRnDAccess();

        $rows = IngredientsTechnical::where('ingredient_master_id', $ingredientId)
            ->with('supplier')
            ->get()
            ->filter(fn($it) => $it->supplier !== null)
            ->groupBy('supplier_id')
            ->map(function ($group) {
                $preferred = $group->sortByDesc(function ($it) {
                    $stockPriority = $it->type_stock === 'sample' ? 1 : 2;
                    $statusPriority = $it->status === 'Available' ? 1 : 0;
                    return $stockPriority * 10 + $statusPriority;
                })->first();

                $supplier = $preferred->supplier;

                return [
                    'id' => $supplier->id,
                    'supplier_name' => $supplier->supplier_name,
                    'prefix' => $supplier->prefix,
                    'full_name' => $supplier->full_name,
                    'type_stock' => $preferred->type_stock,
                    'status' => $preferred->status,
                ];
            })
            ->sortByDesc(function ($item) {
                $stockPriority = $item['type_stock'] === 'sample' ? 1 : 2;
                $statusPriority = $item['status'] === 'Available' ? 1 : 0;
                return $stockPriority * 10 + $statusPriority;
            })
            ->values();

        return response()->json($rows);
    }
}