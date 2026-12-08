<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Formula;
use App\Models\FormulaDetail;
use App\Models\IngredientsTechnical;
use App\Models\Notification;
use App\Models\PpicMaterialCheck;
use App\Models\PpicMaterialCheckDetail;
use App\Models\PpicMaterialCheckDetailHistory;
use App\Models\Stock;
use App\Models\StockReserve;
use App\Services\FormulaIngredientHistoryService;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class FormulaDetailController extends Controller
{
    private FormulaIngredientHistoryService $history;

    public function __construct(FormulaIngredientHistoryService $history)
    {
        $this->history = $history;
    }

    private function checkRnDAccess()
    {
        $user = Auth::user();

        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }

        // if (! $user->employee || ! $user->employee->division || $user->employee->division->code_div !== 'RND') {
        //     abort(403, 'Akses ditolak: Halaman ini khusus untuk divisi Research & Development.');
        // }

        return true;
    }

    private function canEditFormulaStatus(Formula $formula)
    {
        if ($formula->is_customer_request_price) {
            return $formula->status === 'draft' && Auth::user()->can('edit customer request price formulas');
        }

        if ($formula->status === 'draft') {
            return Auth::user()->can('edit formulas draft');
        } elseif ($formula->status === 'checking') {
            return Auth::user()->can('edit formulas checking');
        } elseif ($formula->status === 'release') {
            return Auth::user()->can('edit formulas checking');
        }

        return false;
    }

    private function applyStockAndHalalStatus(FormulaDetail $detail): void
    {
        $technicals = IngredientsTechnical::where('ingredient_master_id', $detail->ingredient_master_id)
            ->get(['supplier_id', 'type_stock', 'halal_status']);

        $supplierTechnical = $technicals->firstWhere('supplier_id', $detail->supplier_id);
        $halalTechnical = $supplierTechnical ?: $technicals->first();

        $detail->type_stock = $supplierTechnical->type_stock ?? 'gudang';
        $detail->is_halal = $halalTechnical && $halalTechnical->halal_status === 'Halal';
    }

    private function logDetailHistory($checkId, $detailId, $ingredientMasterId, $action, $fieldChanged, $oldValue, $newValue): void
    {
        PpicMaterialCheckDetailHistory::create([
            'check_id' => $checkId,
            'check_detail_id' => $detailId,
            'ingredient_master_id' => $ingredientMasterId,
            'action' => $action,
            'field_changed' => $fieldChanged,
            'old_value' => $oldValue !== null ? (is_string($oldValue) ? $oldValue : json_encode($oldValue)) : null,
            'new_value' => $newValue !== null ? (is_string($newValue) ? $newValue : json_encode($newValue)) : null,
            'created_by' => Auth::id(),
        ]);
    }

    private function syncMaterialChecks(Formula $formula): void
    {
        $checks = PpicMaterialCheck::where('formula_id', $formula->id)->get();
        if ($checks->isEmpty()) {
            return;
        }

        $formula->load('details.ingredientMaster');
        $formulaDetailIds = $formula->details->pluck('ingredient_master_id')->toArray();
        $today = Carbon::today()->toDateString();

        $stockService = app(StockService::class);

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
                    ->whereHas('ingredientTechnical', fn ($q) => $q->where('ingredient_master_id', $fd->ingredient_master_id))
                    ->sum('qty_available');

                $selisihKekurangan = max(0.0, $qtyKebutuhan - $stokGudang);
                $status = $stokGudang >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';

                $existingDetail = $existingDetails->get($fd->ingredient_master_id);
                if ($existingDetail) {
                    $existingDetail->update([
                        'formula_detail_id' => $fd->id,
                        'percentage' => $percentage,
                        'qty_kebutuhan' => $qtyKebutuhan,
                        'status_ketersediaan' => $status,
                        'selisih_kekurangan' => $selisihKekurangan,
                    ]);

                    // Auto-adjust stock reserve jika ada perubahan qty
                    if ($existingDetail->stock_reserve_id) {
                        $allReserves = StockReserve::where('ppic_material_check_id', $check->id)
                            ->where('status', '!=', 'Cancelled')
                            ->whereHas('stock.ingredientTechnical', function ($q) use ($fd) {
                                $q->where('ingredient_master_id', $fd->ingredient_master_id);
                            })
                            ->get();

                        if ($allReserves->isNotEmpty()) {
                            $totalBooked = (float) $allReserves->sum('qty_number');
                            $selisih = $qtyKebutuhan - $totalBooked;

                            if (abs($selisih) >= 0.001) {
                                try {
                                    $firstReserve = $allReserves->first();
                                    $newQty = (float) $firstReserve->qty_number + $selisih;
                                    if ($newQty > 0) {
                                        $stockService->adjustReserveQty(
                                            $firstReserve,
                                            $newQty,
                                            'ADJ-'.now()->format('YmdHis'),
                                            Auth::id(),
                                            "Auto-adjust dari formula detail #{$fd->id} ({$percentage}%)"
                                        );
                                    }
                                } catch (\Exception $e) {
                                    \Log::warning('Gagal auto-adjust reserve untuk formula detail', [
                                        'formula_detail_id' => $fd->id,
                                        'ingredient_master_id' => $fd->ingredient_master_id,
                                        'check_id' => $check->id,
                                        'error' => $e->getMessage(),
                                    ]);
                                }
                            }
                        }
                    }
                } else {
                    PpicMaterialCheckDetail::create([
                        'check_id' => $check->id,
                        'ingredient_master_id' => $fd->ingredient_master_id,
                        'formula_detail_id' => $fd->id,
                        'percentage' => $percentage,
                        'qty_kebutuhan' => $qtyKebutuhan,
                        'status_ketersediaan' => $status,
                        'selisih_kekurangan' => $selisihKekurangan,
                    ]);
                }
            }

            foreach ($check->details as $cd) {
                if (! in_array($cd->ingredient_master_id, $formulaDetailIds)) {
                    if ($cd->stock_reserve_id || $cd->pr_item_id) {
                        continue;
                    }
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
            'percentage' => 'required|numeric|min:0.0001|max:100',
            'note_change' => 'nullable|string',
        ]);

        $formula = Formula::findOrFail($request->formula_id);

        if (! $this->canEditFormulaStatus($formula)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk mengedit komposisi formulasi dengan status '.$formula->status_label.'.'], 403);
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
            'logged_at' => now(),
        ]);

        $detail->load(['ingredientMaster', 'supplier', 'function']);

        $this->applyStockAndHalalStatus($detail);

        $newIngName = $detail->ingredientMaster?->name ?? '-';
        $this->syncMaterialChecks($formula);
        $this->history->recordCreate($formula, $detail);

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
                    'title' => 'Bahan Baku Baru Ditambahkan ke Formula',
                    'message' => 'Bahan <strong>'.$newIngName.'</strong> telah ditambahkan ke formula produk <strong>'.($formula->product_name ?? '-').'</strong> ('.$formula->formula_no.') oleh '.Auth::user()->name.'. Data Cek Bahan Baku telah diselaraskan.',
                    'type' => 'info',
                    'redirect_url' => route('ppic.material-check.show', $check->id),
                    'from_user_id' => Auth::id(),
                    'to_user_id' => $check->creator->id,
                ]);
            }
        }

        return response()->json([
            'message' => 'Bahan berhasil ditambahkan'.($relatedChecks->isNotEmpty() ? ' dan data Cek Bahan Baku telah diselaraskan.' : ''),
            'detail' => $detail,
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto,
        ]);
    }

    public function update(Request $request, $id)
    {
        $detail = FormulaDetail::findOrFail($id);
        $formula = $detail->formula;

        if (! $this->canEditFormulaStatus($formula)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk mengedit komposisi formulasi dengan status '.$formula->status_label.'.'], 403);
        }

        $request->validate([
            'phase' => 'nullable|string|max:10',
            'ingredient_master_id' => 'required|exists:m_ingredient_master,id',
            'supplier_id' => 'nullable|exists:m_supplier,id',
            'function_id' => 'nullable|exists:m_ingredient_function,id',
            'percentage' => 'required|numeric|min:0.0001|max:100',
            'note_change' => 'nullable|string',
        ]);

        $quantityWeighted = ($request->percentage / 100) * $formula->netto;

        $oldPercentage = $detail->percentage;
        $detail->load(['ingredientMaster', 'supplier', 'function']);
        $oldIngredient = $detail->ingredientMaster?->name ?? '-';
        $oldIngId = $detail->ingredient_master_id;
        $oldSnapshot = $this->history->snapshot($detail);

        $detail->update([
            'phase' => $request->phase ?? '-',
            'ingredient_master_id' => $request->ingredient_master_id,
            'supplier_id' => $request->supplier_id,
            'function_id' => $request->function_id,
            'percentage' => $request->percentage,
            'quantity_weighted' => $quantityWeighted,
            'note_change' => $request->note_change,
            'logged_at' => now(),
        ]);

        $detail->load(['ingredientMaster', 'supplier', 'function']);
        $this->history->recordUpdate($formula, $detail, $oldSnapshot, $this->history->snapshot($detail));

        $this->applyStockAndHalalStatus($detail);

        $newIngredient = $detail->ingredientMaster?->name ?? '-';
        $changes = [];
        if ($oldIngredient !== $newIngredient) {
            $changes[] = 'bahan: '.$oldIngredient.' → '.$newIngredient;
        }
        if ((float) $oldPercentage !== (float) $request->percentage) {
            $changes[] = 'persentase: '.$oldPercentage.'% → '.$request->percentage.'%';
        }
        $this->syncMaterialChecks($formula);

        $relatedChecks = PpicMaterialCheck::where('formula_id', $formula->id)
            ->with('creator')
            ->get();

        // Cek apakah ada stock reserve yang di-adjust
        $stockAdjusted = false;
        if ($oldIngId === $detail->ingredient_master_id && (float) $oldPercentage !== (float) $request->percentage) {
            $checkIds = $relatedChecks->pluck('id')->toArray();
            if ($checkIds) {
                $stockAdjusted = StockReserve::where('status', '!=', 'Cancelled')
                    ->whereIn('ppic_material_check_id', $checkIds)
                    ->whereHas('stock.ingredientTechnical', function ($q) use ($detail) {
                        $q->where('ingredient_master_id', $detail->ingredient_master_id);
                    })
                    ->exists();
            }
        }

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
                $stockNote = $stockAdjusted ? ' Stock reserve dan stok gudang juga telah disesuaikan otomatis.' : '';
                Notification::create([
                    'title' => 'Bahan Baku Diperbarui di Formula',
                    'message' => 'Bahan <strong>'.$newIngredient.'</strong> pada formula produk <strong>'.($formula->product_name ?? '-').'</strong> ('.$formula->formula_no.') diubah oleh '.Auth::user()->name.': '.implode('; ', $changes).'. Data Cek Bahan Baku telah diselaraskan.'.$stockNote,
                    'type' => 'info',
                    'redirect_url' => route('ppic.material-check.show', $check->id),
                    'from_user_id' => Auth::id(),
                    'to_user_id' => $check->creator->id,
                ]);
            }

            // Notifikasi ke WHS dan PRD jika stock reserve di-adjust
            if ($stockAdjusted) {
                $productName = $formula->product_name ?? '-';
                $poNumber = $check->purchaseOrder->po_number ?? '-';
                $detailName = $newIngredient;
                $oldPct = $oldPercentage;
                $newPct = $request->percentage;

                $whsDiv = Division::where('code_div', 'WHS')->first();
                if ($whsDiv) {
                    Notification::create([
                        'title' => 'Adjust Stock Reserve oleh RnD',
                        'message' => Auth::user()->name.' mengubah persentase bahan <strong>'.$detailName.'</strong> dari '.$oldPct.'% ke '.$newPct.'% pada formula produk <strong>'.$productName.'</strong> ('.$formula->formula_no.', PO: '.$poNumber.'). Stock reserve dan stok gudang telah disesuaikan otomatis. Silakan cek penurunan stok.',
                        'type' => 'info',
                        'redirect_url' => route('warehouse.gudang-bb.booking-releases'),
                        'from_user_id' => Auth::id(),
                        'to_division_id' => $whsDiv->id,
                    ]);
                }

                $prdDiv = Division::where('code_div', 'PRD')->first();
                if ($prdDiv) {
                    Notification::create([
                        'title' => 'Adjust Stock Reserve oleh RnD',
                        'message' => Auth::user()->name.' mengubah persentase bahan <strong>'.$detailName.'</strong> dari '.$oldPct.'% ke '.$newPct.'% pada formula produk <strong>'.$productName.'</strong> ('.$formula->formula_no.', PO: '.$poNumber.'). Stock reserve telah disesuaikan otomatis.',
                        'type' => 'info',
                        'redirect_url' => route('ppic.material-check.show', $check->id),
                        'from_user_id' => Auth::id(),
                        'to_division_id' => $prdDiv->id,
                    ]);
                }
            }
        }

        return response()->json([
            'message' => 'Bahan berhasil diperbarui'.($changes ? ' dan data Cek Bahan Baku telah diselaraskan.' : ''),
            'detail' => $detail,
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto,
        ]);
    }

    public function checkBooking($id)
    {
        $detail = FormulaDetail::findOrFail($id);
        $formula = $detail->formula;

        \Log::info('=== checkBooking START ===', [
            'formula_detail_id' => $id,
            'ingredient_master_id' => $detail->ingredient_master_id,
            'ingredient_name' => $detail->ingredientMaster?->name ?? '-',
            'formula_id' => $formula->id,
            'formula_no' => $formula->formula_no ?? '-',
        ]);

        // 1. Cek tabel t_ppic_material_check (link ke formula ini)
        $checkIds = PpicMaterialCheck::where('formula_id', $formula->id)->pluck('id');
        \Log::info('[CHECK 1] t_ppic_material_check', [
            'query' => "SELECT id FROM t_ppic_material_check WHERE formula_id = {$formula->id}",
            'found_ids' => $checkIds->toArray(),
            'count' => $checkIds->count(),
        ]);

        $blocked = false;
        $reasons = [];

        if ($checkIds->isNotEmpty()) {
            // 2. Cek tabel t_stock_reserve (booking stok aktif)
            $reservesQuery = StockReserve::where('status', '!=', 'Cancelled')
                ->whereIn('ppic_material_check_id', $checkIds)
                ->whereHas('stock.ingredientTechnical', function ($q) use ($detail) {
                    $q->where('ingredient_master_id', $detail->ingredient_master_id);
                });
            $hasBooking = $reservesQuery->exists();
            $reserveData = StockReserve::where('status', '!=', 'Cancelled')
                ->whereIn('ppic_material_check_id', $checkIds)
                ->with('stock.ingredientTechnical')
                ->get()
                ->filter(fn ($r) => $r->stock?->ingredientTechnical?->ingredient_master_id == $detail->ingredient_master_id);

            \Log::info('[CHECK 2] t_stock_reserve (booking stok aktif)', [
                'query' => "SELECT * FROM t_stock_reserve WHERE status != 'Cancelled' AND ppic_material_check_id IN (".implode(',', $checkIds->toArray()).") → cek stock.ingredientTechnical.ingredient_master_id = {$detail->ingredient_master_id}",
                'blocked' => $hasBooking,
                'matched_reserves' => $reserveData->map(fn ($r) => [
                    'id' => $r->id,
                    'stock_id' => $r->stock_id,
                    'qty_number' => $r->qty_number,
                    'status' => $r->status,
                    'batch_number' => $r->stock?->batch_number ?? '-',
                    'ingredient_name' => $r->stock?->ingredientTechnical?->ingredientMaster?->name ?? '-',
                ])->toArray(),
            ]);

            if ($hasBooking) {
                $blocked = true;
                $reasons[] = 'booking stok aktif';
            }

            // 3. Cek tabel t_ppic_material_check_detail (pengajuan pembelian aktif)
            $prQuery = PpicMaterialCheckDetail::whereIn('check_id', $checkIds)
                ->where('formula_detail_id', $id)
                ->whereNotNull('pr_item_id');
            $hasPr = $prQuery->exists();
            $prData = PpicMaterialCheckDetail::whereIn('check_id', $checkIds)
                ->where('formula_detail_id', $id)
                ->whereNotNull('pr_item_id')
                ->get();

            \Log::info('[CHECK 3] t_ppic_material_check_detail (pengajuan pembelian aktif)', [
                'query' => 'SELECT * FROM t_ppic_material_check_detail WHERE check_id IN ('.implode(',', $checkIds->toArray()).") AND formula_detail_id = {$id} AND pr_item_id IS NOT NULL",
                'blocked' => $hasPr,
                'matched_details' => $prData->map(fn ($d) => [
                    'id' => $d->id,
                    'check_id' => $d->check_id,
                    'ingredient_master_id' => $d->ingredient_master_id,
                    'pr_item_id' => $d->pr_item_id,
                    'stock_reserve_id' => $d->stock_reserve_id,
                ])->toArray(),
            ]);

            if ($hasPr) {
                $blocked = true;
                $reasons[] = 'pengajuan pembelian aktif';
            }
        } else {
            \Log::info('[CHECK 1] Tidak ada t_ppic_material_check ditemukan untuk formula ini → skip semua cek');
        }

        $message = '';
        if ($blocked) {
            $message = 'Tidak dapat memproses bahan karena memiliki '.implode(' dan ', $reasons).'. Batalkan terlebih dahulu.';
        }

        \Log::info('=== checkBooking RESULT ===', [
            'blocked' => $blocked,
            'reasons' => $reasons,
            'message' => $message,
        ]);

        return response()->json([
            'blocked' => $blocked,
            'message' => $message,
        ]);
    }

    public function destroy($id)
    {
        $detail = FormulaDetail::findOrFail($id);
        $formula = $detail->formula;

        if (! $this->canEditFormulaStatus($formula)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk menghapus komposisi formulasi dengan status '.$formula->status_label.'.'], 403);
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
                    'error' => 'Tidak dapat menghapus bahan karena memiliki '.implode(' dan ', $reasons).'. Batalkan terlebih dahulu.',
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

        $this->history->recordDelete($formula, $detail);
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
                'title' => 'Bahan Baku Dihapus dari Formula',
                'message' => 'Bahan <strong>'.$ingredientName.'</strong> telah dihapus dari formula produk <strong>'.($formula->product_name ?? '-').'</strong> ('.$formula->formula_no.') oleh '.Auth::user()->name.'. Data terkait di Cek Bahan Baku otomatis dihapus.',
                'type' => 'warning',
                'redirect_url' => route('ppic.material-check.show', $check->id),
                'from_user_id' => Auth::id(),
                'to_user_id' => $check->creator->id,
            ]);
        }

        return response()->json([
            'message' => 'Bahan berhasil dihapus'.($relatedChecks->isNotEmpty() ? ' dan data Cek Bahan Baku terkait telah disesuaikan.' : ''),
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto,
        ]);
    }

    public function batchDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:t_formula_detail,id',
        ]);

        $details = FormulaDetail::whereIn('id', $request->ids)
            ->with(['ingredientMaster', 'supplier', 'function'])
            ->get();
        if ($details->isEmpty()) {
            return response()->json(['error' => 'Tidak ada bahan yang dipilih.'], 422);
        }

        $formula = $details->first()->formula;
        if (! $this->canEditFormulaStatus($formula)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk menghapus komposisi formulasi dengan status '.$formula->status_label.'.'], 403);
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
                    'error' => 'Tidak dapat menghapus bahan karena beberapa bahan memiliki '.implode(' dan ', $reasons).'. Batalkan terlebih dahulu.',
                ], 422);
            }
        }

        $deletedIds = $formulaDetailIds;
        $deletedIngredientNames = $details->pluck('ingredientMaster.name')->map(function ($name, $i) use ($details) {
            return $name ?? 'ID '.$details[$i]->id;
        })->toArray();

        $relatedChecks = PpicMaterialCheck::where('formula_id', $formula->id)
            ->with(['creator', 'details' => function ($q) use ($deletedIds) {
                $q->whereIn('formula_detail_id', $deletedIds);
            }])
            ->get()
            ->filter(function ($check) {
                return $check->details->isNotEmpty() && $check->creator;
            });

        $operationId = Str::uuid()->toString();
        foreach ($details as $detail) {
            $this->history->recordDelete($formula, $detail, 'hapus_massal', $operationId);
            $detail->delete();
        }

        $this->syncMaterialChecks($formula);

        $message = count($deletedIds).' bahan berhasil dihapus.';

        foreach ($relatedChecks as $check) {
            Notification::create([
                'title' => 'Bahan Baku Dihapus dari Formula',
                'message' => count($deletedIds).' bahan ('.implode(', ', $deletedIngredientNames).') telah dihapus dari formula produk <strong>'.($formula->product_name ?? '-').'</strong> ('.$formula->formula_no.') oleh '.Auth::user()->name.'. Data terkait di Cek Bahan Baku otomatis dihapus.',
                'type' => 'warning',
                'redirect_url' => route('ppic.material-check.show', $check->id),
                'from_user_id' => Auth::id(),
                'to_user_id' => $check->creator->id,
            ]);
        }

        if ($relatedChecks->isNotEmpty()) {
            $message .= ' Data Cek Bahan Baku terkait telah disesuaikan.';
        }

        return response()->json([
            'message' => $message,
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto,
        ]);
    }

    public function recalculate($formulaId)
    {
        $formula = Formula::findOrFail($formulaId);

        if (! $this->canEditFormulaStatus($formula)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk mengedit komposisi formulasi dengan status '.$formula->status_label.'.'], 403);
        }

        foreach ($formula->details as $detail) {
            $quantityWeighted = ($detail->percentage / 100) * $formula->netto;
            $detail->update(['quantity_weighted' => $quantityWeighted]);
        }

        return response()->json([
            'message' => 'Kalkulasi berhasil diperbarui',
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto,
        ]);
    }

    public function getSuppliersByIngredient($ingredientId)
    {
        $this->checkRnDAccess();

        $rows = IngredientsTechnical::where('ingredient_master_id', $ingredientId)
            ->with('supplier')
            ->get()
            ->filter(fn ($it) => $it->supplier !== null)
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
