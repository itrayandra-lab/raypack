<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Helpers\QuantityFormatter;
use App\Models\Penimbangan;
use App\Models\PenimbanganItem;
use App\Models\ProductionItem;
use App\Models\Stock;
use App\Models\StockReserve;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PenimbanganController extends Controller
{

    public function proses(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item->load([
            'production.check.poItem.product.brand',
            'production.check.formula',
            'production.check.uom',
            'production.poItems.check',
            'production.product.brand',
            'production.formula',
            'machine',
        ]);

        $job = $item->penimbangan()->firstOrCreate(
            ['production_item_id' => $item->id],
            [
                'operator_id' => Auth::id(),
                'status'      => 'draft',
                'started_at'  => null,
                'completed_at'=> null,
                'durasi_menit'=> 0,
            ]
        );

        $item->setRelation('penimbangan', $job);

        if ($job->status === 'draft' || in_array($job->status_qc, ['revisi', 'karantina'])) {
            $job->update([
                'status'       => 'diproses',
                'completed_at' => null,
            ]);
        }

        if ($job->status === 'pending') {
            $job->update(['status' => 'diproses']);
            $job->activities()->create([
                'activity'   => 'RESUME',
                'note'       => 'Lanjutkan Proses',
                'created_by' => Auth::id(),
                'started_at' => now(),
            ]);
        }

        if (!$job->started_at) {
            $now = now();
            $job->update(['started_at' => $now]);
            $job->activities()->create([
                'activity'   => 'START',
                'note'       => 'Mulai Proses',
                'created_by' => Auth::id(),
                'started_at' => $now,
            ]);
        }

        if ($job->status !== 'selesai' && $job->completed_at) {
            $job->update(['completed_at' => null]);
        }

        $prod = $item->production;
        $check = $prod?->check ?? $prod?->poItems->first()?->check;
        $uomSymbol = $check?->uom?->symbol ?? 'gr';

        $fmt = function($v) {
            return QuantityFormatter::formatGoogleSheet($v);
        };

        $daftarTimbang = $this->buildDaftarTimbang($item, $prod, $check, $uomSymbol);

        $page = 'Penimbangan - Proses';
        return view('pages.admin.ppic.penimbangan.proses', compact('page', 'item', 'daftarTimbang', 'fmt', 'uomSymbol'));
    }

    private function buildDaftarTimbang(ProductionItem $item, $prod, $check, $uomSymbol)
    {
        $daftarTimbang = collect();
        if (!$check) {
            return $daftarTimbang;
        }

        $penimbanganExist = PenimbanganItem::with('operator')
            ->where('production_item_id', $item->id)
            ->get();
        $existByStock = $penimbanganExist->whereNotNull('stock_id')->keyBy('stock_id');
        $existByKey = $penimbanganExist->whereNull('stock_id')
            ->keyBy(fn($p) => $p->ingredient_master_id . '|' . $p->supplier_name);

        $reserves = $check->reserves()
            ->where('status', '!=', 'Cancelled')
            ->with(['stock.ingredientTechnical.ingredientMaster', 'stock.supplier', 'stock.originalUom'])
            ->get()
            ->filter(function ($r) {
                return $r->stock && $r->stock->ingredientTechnical;
            });

        $formulaDetails = $prod?->formula?->details()->with('ingredientMaster', 'supplier')->get() ?? collect();

        $unlimitedIngIds = \App\Models\IngredientsTechnical::whereIn('ingredient_master_id', $formulaDetails->pluck('ingredient_master_id')->filter()->unique())
            ->where('is_unlimited', true)
            ->pluck('ingredient_master_id')
            ->unique()
            ->toArray();

        $stockAvailMap = collect();
        $ingMasterIds = $formulaDetails->pluck('ingredient_master_id')->filter()->unique()->values()->toArray();
        if (!empty($ingMasterIds)) {
            $stockAvailMap = \App\Models\Stock::where('status_qc', 'Release')
                ->where('item_type', 'IngredientsTechnical')
                ->where('qty_available', '>', 0)
                ->whereHas('ingredientTechnical', function ($q) use ($ingMasterIds) {
                    $q->whereIn('ingredient_master_id', $ingMasterIds);
                })
                ->selectRaw('SUM(qty_available) as total, item_id')
                ->groupBy('item_id')
                ->pluck('total', 'item_id');
        }

        // Candidate stocks per ingredient (for batch switching)
        $availableStocksByIng = collect();
        if (!empty($ingMasterIds)) {
            $candidateStocks = \App\Models\Stock::where('item_type', 'IngredientsTechnical')
                ->whereHas('ingredientTechnical', function ($q) use ($ingMasterIds) {
                    $q->whereIn('ingredient_master_id', $ingMasterIds);
                })
                ->with('uom', 'originalUom', 'ingredientTechnical')
                ->get();
            foreach ($ingMasterIds as $ingId) {
                $reservedStockIds = $reserves
                    ->filter(fn($r) => $r->stock?->ingredientTechnical?->ingredient_master_id == $ingId)
                    ->pluck('stock_id')
                    ->map(fn($v) => (int) $v)
                    ->values();
                $availableStocksByIng[$ingId] = $candidateStocks
                    ->filter(function ($s) use ($ingId, $reservedStockIds) {
                        if ((int) $s->ingredientTechnical?->ingredient_master_id !== (int) $ingId) return false;
                        if ((float) $s->qty_available > 0 && $s->status_qc === 'Release') return true;
                        return $reservedStockIds->contains((int) $s->id);
                    })
                    ->sortBy('batch_number')
                    ->values();
            }
        }

        $totalProduksiGram = (float) ($check->total_produksi ?? 0);
        $reservesByIng = $reserves->groupBy(function ($r) {
            return $r->stock->ingredientTechnical->ingredient_master_id;
        });

        $detailGroups = $formulaDetails->groupBy(function ($fd) {
            return $fd->ingredient_master_id . '|' . ($fd->supplier?->supplier_name ?? '-');
        });

        return $detailGroups->map(function ($group) use ($reservesByIng, $existByStock, $existByKey, $uomSymbol, $unlimitedIngIds, $stockAvailMap, $totalProduksiGram, $availableStocksByIng) {
            $first = $group->first();
            $ingId = $first->ingredient_master_id;
            $supplierName = $first->supplier?->supplier_name ?? '-';
            $key = $ingId . '|' . $supplierName;
            $kebutuhanTotal = $group->sum(fn($fd) => ((float) $fd->percentage / 100) * $totalProduksiGram);

            $isUnlimited = in_array($ingId, $unlimitedIngIds);

            $totalAvail = 0;
            $techs = $first->ingredientMaster?->technicalIngredients ?? collect();
            foreach ($techs as $ti) {
                $totalAvail += (float) ($stockAvailMap->get($ti->id) ?? 0);
            }

            $ingReserves = $reservesByIng->get($ingId, collect());

            $batches = $ingReserves->map(function ($r) use ($existByStock, $isUnlimited) {
                $stock = $r->stock;
                $existing = $existByStock->get($stock->id);
                $origSymbol = $stock?->originalUom?->symbol ?? 'gr';
                $origTotal  = (float) ($stock?->original_qty ?? 0);
                $convTotal  = (float) ($stock?->converted_qty ?? 1);
                $origAvail  = $convTotal > 0 ? round(($origTotal / $convTotal) * (float) ($stock?->qty_available ?? 0), 3) : 0;
                return (object)[
                    'stock_id'             => $stock->id,
                    'reserve_id'           => $r->id,
                    'reserve_status'       => $r->status,
                    'ingredient_master_id' => $stock->ingredientTechnical->ingredient_master_id,
                    'supplier_name'        => $stock->supplier?->supplier_name ?? '-',
                    'batch_no'             => $stock->batch_number ?? '-',
                    'qty_required'         => (float) ($r->qty_number ?? 0),
                    'qty_actual'           => $existing ? (float) $existing->qty_actual : 0,
                    'uom'                  => $stock->originalUom?->symbol ?? 'gr',
                    'existing_id'          => $existing?->id,
                    'status'               => $existing?->status ?? 'BelumDitimbang',
                    'operator_name'        => $existing?->operator?->name ?? null,
                    'is_unlimited'         => $isUnlimited,
                    'qty_available'        => (float) ($stock?->qty_available ?? 0),
                    'qty_total'            => (float) ($stock?->qty_total ?? 0),
                    'orig_available'       => $origAvail,
                    'orig_total'           => $origTotal,
                    'orig_uom_symbol'      => $origSymbol,
                ];
            });

            if ($batches->isEmpty()) {
                $existing = $existByKey->get($key);
                $batches = collect([(object)[
                    'stock_id'             => null,
                    'ingredient_master_id' => $ingId,
                    'supplier_name'        => $supplierName,
                    'batch_no'             => '-',
                    'qty_required'         => round($kebutuhanTotal, 3),
                    'qty_actual'           => $existing ? (float) $existing->qty_actual : 0,
                    'uom'                  => $uomSymbol,
                    'existing_id'          => $existing?->id,
                    'status'               => $existing?->status ?? 'BelumDitimbang',
                    'operator_name'        => $existing?->operator?->name ?? null,
                    'is_unlimited'         => $isUnlimited,
                    'qty_available'        => $totalAvail,
                    'qty_total'            => $totalAvail,
                    'orig_available'       => $totalAvail,
                    'orig_total'           => $totalAvail,
                    'orig_uom_symbol'      => 'gr',
                ]]);
            }

            return (object)[
                'ingredient_master_id' => $ingId,
                'nama_bahan'           => $first->ingredientMaster?->name ?? '-',
                'supplier_name'        => $supplierName,
                'supplier_display'     => $first->supplier
                    ? (trim(($first->supplier->prefix ?? '') . ' ' . ($first->supplier->supplier_name ?? '')) ?: '-')
                    : '-',
                'uom'                  => $batches->first()->uom,
                'batches'              => $batches->values()->all(),
                'available_stocks'     => $availableStocksByIng->get($ingId, collect()),
                'batch_count'          => $batches->count(),
                'qty_required_total'   => $batches->sum('qty_required'),
                'qty_actual_total'     => $batches->sum('qty_actual'),
                'is_unlimited'         => $isUnlimited,
                'qty_available'        => $totalAvail,
            ];
        })->values();
    }

    public function finish(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $request->validate([
            'qty_actual'          => 'required|array',
            'qty_actual.*'        => 'nullable|numeric|min:0',
            'stock_id'            => 'required|array',
            'stock_id.*'          => 'nullable|numeric',
            'ingredient_master_id' => 'required|array',
            'ingredient_master_id.*' => 'numeric',
        ]);

        $job = $item->penimbangan;
        abort_if(!$job, 404);

        if (!$job->started_at) {
            $job->update(['started_at' => now()]);
        }

        $this->simpanDataPenimbangan($request, $item, $job, Auth::user());

        $now = now();
        $job->update([
            'status'       => 'selesai',
            'status_qc'    => null,
            'completed_at' => $now,
        ]);

        $activities = $job->activities()->orderBy('started_at')->get();
        $durasiMenit = $this->hitungDurasiPenimbangan($activities);
        $job->update(['durasi_menit' => $durasiMenit]);

        $job->activities()->create([
            'activity'   => 'FINISH',
            'note'       => 'Selesaikan Proses',
            'created_by' => Auth::id(),
            'started_at' => $now,
            'ended_at'   => $now,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Penimbangan selesai, menunggu QC.',
                'redirect' => route('ppic.penimbangan.index'),
            ]);
        }

        return redirect()->route('ppic.penimbangan.index')
            ->with('success', 'Penimbangan selesai, menunggu QC.');
    }

    public function pending(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $job = $item->penimbangan;
        abort_if(!$job || !$job->started_at || $job->completed_at, 404);

        $now = now();
        $note = $request->pending_note ?? 'Ditunda';
        $job->update(['status' => 'pending']);
        $job->activities()->create([
            'activity'   => 'PENDING',
            'note'       => $note,
            'created_by' => Auth::id(),
            'started_at' => $now,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Penimbangan di-pending. Data telah tersimpan.',
                'redirect' => route('ppic.penimbangan.index'),
            ]);
        }

        return redirect()->route('ppic.penimbangan.index')
            ->with('success', 'Penimbangan di-pending. Data telah tersimpan.');
    }

    public function updateNotes(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $request->validate([
            'notes' => 'nullable|string',
        ]);

        $job = $item->penimbangan;
        if (!$job) {
            $job = $item->penimbangan()->create([
                'operator_id' => Auth::id(),
                'status'      => 'draft',
                'started_at'  => null,
                'completed_at'=> null,
                'durasi_menit'=> 0,
            ]);
        }

        $job->update(['notes' => $request->notes ?? null]);

        return response()->json([
            'success' => true,
            'message' => 'Catatan tersimpan.',
        ]);
    }

    public function lanjutProses(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $job = $item->penimbangan;
        abort_if(!$job || !$job->started_at || $job->completed_at, 404);

        $now = now();
        $job->update(['status' => 'diproses']);
        $job->activities()->create([
            'activity'   => 'RESUME',
            'note'       => 'Lanjutkan Proses',
            'created_by' => Auth::id(),
            'started_at' => $now,
        ]);

        return redirect()->route('ppic.produksi.penimbangan.proses', $item->id)
            ->with('success', 'Penimbangan dilanjutkan.');
    }

    public function tandaiDitimbang(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $request->validate([
            'stock_id'             => 'nullable|numeric|exists:t_stock,id',
            'ingredient_master_id' => 'nullable|numeric|exists:m_ingredient_master,id',
            'supplier_name'        => 'nullable|string|max:255',
            'nama_bahan'           => 'nullable|string|max:255',
            'qty_required'         => 'nullable|numeric|min:0',
            'qty_actual'           => 'nullable|numeric|min:0',
            'is_weighed'           => 'required|in:0,1',
        ]);

        if ((int) $request->input('is_weighed') === 1 && (float) ($request->input('qty_actual', 0)) <= 0) {
            return response()->json(['success' => false, 'message' => 'Isi qty ditimbang terlebih dahulu.'], 422);
        }

        $job = $item->penimbangan;
        if (!$job) {
            $job = $item->penimbangan()->create([
                'operator_id' => Auth::id(),
                'status'      => 'diproses',
                'started_at'  => null,
                'completed_at'=> null,
                'durasi_menit'=> 0,
            ]);
        }

        if (in_array($job->status, ['draft', 'revisi', 'karantina'])) {
            $job->update(['status' => 'diproses']);
        }

        if (!$job->started_at) {
            $now = now();
            $job->update(['started_at' => $now]);
            $job->activities()->create([
                'activity'   => 'START',
                'note'       => 'Mulai Proses',
                'created_by' => Auth::id(),
                'started_at' => $now,
            ]);
        }

        $isWeighed = (int) $request->input('is_weighed') === 1;
        $qtyActual = $isWeighed ? (float)($request->input('qty_actual', 0)) : 0;

        $stockId = $request->stock_id ? (int) $request->stock_id : null;
        $ingId = (int) ($request->ingredient_master_id ?? 0);
        $supplierName = $request->supplier_name ?? '-';
        $namaBahan = $request->nama_bahan ?? '-';
        $qtyRequired = (float) ($request->qty_required ?? 0);
        $batchNo = '-';

        if ($stockId) {
            $stock = Stock::with('ingredientTechnical.ingredientMaster', 'supplier')->find($stockId);
            if (!$stock || !$stock->ingredientTechnical) {
                return response()->json(['success' => false, 'message' => 'Stock tidak valid.'], 422);
            }
            $ingId = (int) $stock->ingredientTechnical->ingredient_master_id;
            $namaBahan = $stock->ingredientTechnical->ingredientMaster?->name ?? '-';
            $supplierName = $stock->supplier?->supplier_name ?? '-';
            $batchNo = $stock->batch_number ?? '-';
        } elseif (!$ingId) {
            return response()->json(['success' => false, 'message' => 'Bahan tidak valid.'], 422);
        }

        $existing = PenimbanganItem::where('penimbangan_id', $job->id)
            ->where(function ($q) use ($stockId, $ingId, $supplierName) {
                if ($stockId) {
                    $q->where('stock_id', $stockId);
                } else {
                    $q->whereNull('stock_id')
                        ->where('ingredient_master_id', $ingId)
                        ->where('supplier_name', $supplierName);
                }
            })
            ->first();

        if (!$isWeighed) {
            if ($existing) {
                $existing->delete();
            }
            return response()->json([
                'success'       => true,
                'is_weighed'    => false,
                'status'        => 'BelumDitimbang',
                'operator_name' => Auth::user()->name,
                'qty_actual'    => 0,
                'message'       => 'Penimbangan dibatalkan, silakan timbang ulang.',
            ]);
        }

        $data = [
            'qty_actual'  => $qtyActual,
            'operator_id' => Auth::id(),
            'status'      => 'SudahDitimbang',
        ];

        if ($existing) {
            $existing->update($data);
        } else {
            PenimbanganItem::create([
                'penimbangan_id'       => $job->id,
                'production_item_id'   => $item->id,
                'ingredient_master_id' => $ingId,
                'stock_id'             => $stockId,
                'nama_bahan'           => $namaBahan,
                'supplier_name'        => $supplierName,
                'batch_no'             => $batchNo,
                'qty_required'         => $qtyRequired,
                'qty_actual'           => $qtyActual,
                'operator_id'          => Auth::id(),
                'status'               => 'SudahDitimbang',
            ]);
        }

        return response()->json([
            'success'       => true,
            'is_weighed'    => $isWeighed,
            'status'        => $data['status'],
            'operator_name' => Auth::user()->name,
            'qty_actual'    => $qtyActual,
            'message'       => 'Bahan ditandai sudah ditimbang.',
        ]);
    }

    /**
     * Pindahkan booking ke stok/batch lain dari halaman penimbangan.
     * Booking lama dikembalikan ke stok asal, lalu di-reservasi ulang
     * pada stok tujuan. Jika bahan sudah ditimbang, data penimbangan
     * (t_penimbangan_item) ikut diperbarui.
     */
    public function updateBatch(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $request->validate([
            'reserve_id' => 'required|integer|exists:t_stock_reserve,id',
            'stock_id'   => 'required|integer|exists:t_stock,id',
        ]);

        $reserveId  = (int) $request->reserve_id;
        $newStockId = (int) $request->stock_id;

        try {
            $result = DB::transaction(function () use ($item, $reserveId, $newStockId) {
                $reserve = StockReserve::findOrFail($reserveId);

                $prod = $item->production;
                $check = $prod?->check ?? $prod?->poItems->first()?->check;
                if (!$check || (int) $reserve->ppic_material_check_id !== (int) $check->id) {
                    throw new \Exception('Reservasi tidak terkait dengan produksi ini.');
                }

                if ($reserve->status !== 'Pending') {
                    throw new \Exception('Booking sudah tidak berstatus Pending, batch tidak dapat dipindah.');
                }

                $oldStockId = (int) $reserve->stock_id;

                if ($newStockId !== $oldStockId) {
                    $this->switchReserveStock($reserve, $newStockId);
                }

                // Jika sudah ditimbang, perbarui data penimbangan agar menunjuk ke batch baru
                $weighedUpdated = false;
                $job = $item->penimbangan;
                if ($job && $newStockId !== $oldStockId) {
                    $penimbanganItem = PenimbanganItem::where('penimbangan_id', $job->id)
                        ->where('stock_id', $oldStockId)
                        ->first();
                    if ($penimbanganItem) {
                        $newStock = Stock::with('ingredientTechnical.ingredientMaster', 'supplier')->find($newStockId);
                        if ($newStock && $newStock->ingredientTechnical) {
                            $penimbanganItem->update([
                                'stock_id'       => $newStock->id,
                                'nama_bahan'     => $newStock->ingredientTechnical->ingredientMaster?->name ?? $penimbanganItem->nama_bahan,
                                'supplier_name'  => $newStock->supplier?->supplier_name ?? $penimbanganItem->supplier_name,
                                'batch_no'       => $newStock->batch_number ?? '-',
                            ]);
                            $weighedUpdated = true;
                        }
                    }
                }

                $reserve->refresh();
                $reserve->load('stock');

                return [
                    'stock_id'        => (int) $reserve->stock_id,
                    'batch_number'    => $reserve->stock?->batch_number ?? '-',
                    'qty_available'   => (float) ($reserve->stock?->qty_available ?? 0),
                    'weighed_updated' => $weighedUpdated,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => $result['weighed_updated']
                    ? 'Batch berhasil diubah, data penimbangan ikut diperbarui.'
                    : 'Batch berhasil diubah.',
                'data'    => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Kembalikan reservasi ke stok asal, lalu reservasi ulang pada stok tujuan.
     */
    private function switchReserveStock(StockReserve $reserve, int $newStockId): void
    {
        $newStock = Stock::lockForUpdate()->findOrFail($newStockId);
        if ($newStock->id === (int) $reserve->stock_id) return;

        if ($newStock->status_qc !== 'Release') {
            throw new \Exception("Stok batch {$newStock->batch_number} belum berstatus Release.");
        }

        $tech = \App\Models\IngredientsTechnical::where('is_unlimited', true)
            ->where('id', $newStock->item_id)
            ->first();
        if (!$tech && $newStock->qty_available < $reserve->qty_number) {
            throw new \Exception("Stok batch {$newStock->batch_number} tidak mencukupi. Tersedia: {$newStock->qty_available}.");
        }

        $origStock = Stock::lockForUpdate()->find($reserve->stock_id);
        if ($origStock) {
            $origStock->qty_reserved  -= $reserve->qty_number;
            $origStock->qty_available += $reserve->qty_number;
            $origStock->last_updated   = now();
            $origStock->save();
        }

        $newStock->qty_reserved  += $reserve->qty_number;
        $newStock->qty_available -= $reserve->qty_number;
        $newStock->last_updated   = now();
        $newStock->save();

        $reserve->stock_id = $newStock->id;
        $reserve->save();
    }

    private function hitungDurasiPenimbangan($activities)
    {
        $start = null;
        $totalPendingSeconds = 0;
        $pendingTime = null;

        foreach ($activities as $act) {
            if ($act->activity === 'START') {
                $start = $act->started_at;
            } elseif ($act->activity === 'PENDING') {
                $pendingTime = $act->started_at;
            } elseif ($act->activity === 'RESUME' && $pendingTime) {
                $totalPendingSeconds += $act->started_at->diffInSeconds($pendingTime, true);
                $pendingTime = null;
            }
        }

        if (!$start) return 0;

        $finish = $activities->where('activity', 'FINISH')->first()?->started_at ?? now();
        $totalSeconds = $finish->diffInSeconds($start, true) - $totalPendingSeconds;

        return max(0, (int) round($totalSeconds / 60));
    }

    public function qcIndex(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $page = 'QC - Penimbangan';

        $statusFilter = $request->get('status', 'all');

        $fmt = function($v) {
            return QuantityFormatter::formatGoogleSheet($v);
        };

        if ($request->ajax()) {
            $query = ProductionItem::query()
                ->with([
                    'production.check.poItem.product.brand',
                    'production.check.formula',
                    'production.check.uom',
                    'production.poItems.check.poItem.product.brand',
                    'production.poItems.check.formula',
                    'production.poItems.check.uom',
                    'penimbangan',
                ])
                ->whereHas('penimbanganItems', function ($q) {
                    $q->where('qty_actual', '>', 0);
                });

            if ($statusFilter === 'all') {
                $query->whereHas('penimbangan', function ($q) {
                    $q->where('status', 'selesai');
                });
            } elseif ($statusFilter === 'menunggu_qc') {
                $query->whereHas('penimbangan', function ($q) {
                    $q->where('status', 'selesai')->whereNull('status_qc');
                });
            } elseif ($statusFilter === 'revisi') {
                $query->whereHas('penimbangan', function ($q) {
                    $q->where('status_qc', 'revisi');
                });
            } else {
                $query->whereHas('penimbangan', function ($q) use ($statusFilter) {
                    $q->where('status', 'selesai')->where('status_qc', $statusFilter);
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('batch', function($item) {
                    return '<strong>' . e($item->batch_no) . '</strong>';
                })
                ->addColumn('produk', function($item) use ($fmt) {
                    $prod = $item->production;
                    $check = $prod?->check ?? $prod?->poItems->first()?->check;
                    $poItem = $check?->poItem;
                    $productName = null;
                    if ($poItem && $poItem->product) {
                        $productName = ($poItem->product->brand->brand_name ?? '') . ' ' . $poItem->product->name;
                    } elseif ($prod && $prod->product) {
                        $productName = ($prod->product->brand->brand_name ?? '') . ' ' . $prod->product->name;
                    }
                    $html = e($productName ?? '-');
                    $netto = (float)($prod?->netto ?? 0);
                    if ($netto > 0 && $productName) {
                        $html .= ' ' . $fmt($netto) . ' ' . ($check?->uom?->symbol ?? 'gr');
                    }
                    return $html;
                })
                ->addColumn('total_produksi', function($item) use ($fmt) {
                    $prod = $item->production;
                    $check = $prod?->check ?? $prod?->poItems->first()?->check;
                    return $fmt((float)($prod?->total_production ?? 0)) . ' ' . ($check?->uom?->symbol ?? 'gr');
                })
                ->addColumn('formula', function($item) {
                    $prod = $item->production;
                    $check = $prod?->check ?? $prod?->poItems->first()?->check;
                    return e($check?->formula?->formula_no ?? $prod?->formula?->formula_no ?? '-');
                })
                ->addColumn('status', function($item) {
                    $statusLabels = [
                        'revisi'    => ['label' => 'Revisi',    'class' => 'label-warning'],
                        'karantina' => ['label' => 'Karantina', 'class' => 'label-warning'],
                        'release'   => ['label' => 'Release',   'class' => 'label-success'],
                        'reject'    => ['label' => 'Reject',    'class' => 'label-danger'],
                    ];
                    $qc = $item->penimbangan?->status_qc;
                    $s = $qc ? ($statusLabels[$qc] ?? ['label' => 'Revisi', 'class' => 'label-warning']) : ['label' => 'Draft', 'class' => 'label-default'];
                    return '<span class="label ' . $s['class'] . '">' . $s['label'] . '</span>';
                })
                ->addColumn('action', function($item) {
                    return '<a href="' . route('ppic.penimbangan.qc.detail', $item->id) . '" class="btn btn-info btn-xs"><i class="fa fa-search"></i> Detail</a>';
                })
                ->filterColumn('batch', function($query, $keyword) {
                    $query->where('batch_no', 'like', "%{$keyword}%");
                })
                ->filterColumn('produk', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->whereHas('production.check.poItem.product', function($sq) use ($keyword) {
                            $sq->where('name', 'like', "%{$keyword}%")
                               ->orWhereHas('brand', fn($b) => $b->where('brand_name', 'like', "%{$keyword}%"));
                        })->orWhereHas('production.poItems.check.poItem.product', function($sq) use ($keyword) {
                            $sq->where('name', 'like', "%{$keyword}%")
                               ->orWhereHas('brand', fn($b) => $b->where('brand_name', 'like', "%{$keyword}%"));
                        })->orWhereHas('production.product', function($sq) use ($keyword) {
                            $sq->where('name', 'like', "%{$keyword}%")
                               ->orWhereHas('brand', fn($b) => $b->where('brand_name', 'like', "%{$keyword}%"));
                        });
                    });
                })
                ->filterColumn('formula', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->whereHas('production.check.formula', fn($sq) => $sq->where('formula_no', 'like', "%{$keyword}%"))
                          ->orWhereHas('production.poItems.check.formula', fn($sq) => $sq->where('formula_no', 'like', "%{$keyword}%"))
                          ->orWhereHas('production.formula', fn($sq) => $sq->where('formula_no', 'like', "%{$keyword}%"));
                    });
                })
                ->rawColumns(['batch', 'produk', 'status', 'action'])
                ->make(true);
        }

        $countQuery = ProductionItem::whereHas('penimbanganItems', function ($q) {
            $q->where('qty_actual', '>', 0);
        });
        $statusCounts = [];
        foreach (['menunggu_qc', 'revisi', 'karantina', 'release', 'reject'] as $st) {
            $statusCounts[$st] = (clone $countQuery)
                ->whereHas('penimbangan', $st === 'menunggu_qc'
                    ? fn ($q) => $q->where('status', 'selesai')->whereNull('status_qc')
                    : fn ($q) => $q->where('status_qc', $st))
                ->count();
        }
        $totalCount = (clone $countQuery)
            ->whereHas('penimbangan', function ($q) {
                $q->where('status', 'selesai');
            })
            ->count();

        return view('pages.admin.ppic.penimbangan.qc_index', compact('page', 'statusCounts', 'totalCount', 'statusFilter'));
    }

    public function qcDetail(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item->load([
            'production.check.poItem.product.brand',
            'production.check.formula',
            'production.check.uom',
            'production.poItems.check.poItem.product.brand',
            'production.poItems.check.formula',
            'production.poItems.check.uom',
            'production.machine',
            'machine',
            'penimbangan.items.operator',
        ]);

        $prod = $item->production;
        $check = $prod?->check ?? $prod?->poItems->first()?->check;
        $uomSymbol = $check?->uom?->symbol ?? 'gr';
        $daftarTimbang = $this->buildDaftarTimbang($item, $prod, $check, $uomSymbol);

        $fmt = function($v) {
            return QuantityFormatter::formatGoogleSheet($v);
        };

        $page = 'QC - Detail Penimbangan';
        return view('pages.admin.ppic.penimbangan.qc_detail', compact('page', 'item', 'daftarTimbang', 'fmt', 'uomSymbol'));
    }

    public function detail(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item->load([
            'production.check.poItem.product.brand',
            'production.check.formula',
            'production.check.uom',
            'production.poItems.check.poItem.product.brand',
            'production.poItems.check.formula',
            'production.poItems.check.uom',
            'production.product.brand',
            'production.formula',
            'production.uom',
            'production.machine',
            'machine',
            'penimbangan.operator',
            'penimbangan.items.operator',
            'penimbangan.activities',
        ]);

        $prod = $item->production;
        $check = $prod?->check ?? $prod?->poItems->first()?->check;
        $uomSymbol = $check?->uom?->symbol ?? 'gr';
        $daftarTimbang = $this->buildDaftarTimbang($item, $prod, $check, $uomSymbol);

        $fmt = function($v) {
            return QuantityFormatter::formatGoogleSheet($v);
        };

        $page = 'Detail Penimbangan';
        return view('pages.admin.ppic.penimbangan.detail', compact('page', 'item', 'daftarTimbang', 'fmt', 'uomSymbol'));
    }

    public function qcUpdate(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $request->validate([
            'status'   => 'required|in:pending,approved,revisi,karantina,rejected',
            'qc_notes' => 'nullable|string',
        ]);

        $job = $item->penimbangan;
        abort_if(!$job, 404);

        $user = Auth::user();

        $penimbanganQuery = PenimbanganItem::where('production_item_id', $item->id);

        if (in_array($request->status, ['pending', 'revisi', 'karantina'])) {
            $penimbanganQuery->where('status', 'SudahDitimbang')
                ->update([
                    'qc_id'   => $user->id,
                    'qc_notes'=> $request->qc_notes,
                    'qc_at'   => now(),
                ]);
        } else {
            $penimbanganQuery->update([
                'qc_id'   => $user->id,
                'qc_notes'=> $request->qc_notes,
                'qc_at'   => now(),
            ]);
        }

        $mapStatusQc = [
            'pending'   => 'revisi',
            'approved'  => 'release',
            'revisi'    => 'revisi',
            'karantina' => 'karantina',
            'rejected'  => 'reject',
        ];
        $job->update(['status_qc' => $mapStatusQc[$request->status]]);

        $statusLabels = [
            'pending'  => 'Pending',
            'approved' => 'Release',
            'revisi'   => 'Revisi',
            'karantina' => 'Karantina',
            'rejected' => 'Ditolak',
        ];
        $statusLabel = $statusLabels[$request->status] ?? $request->status;
        return redirect()->route('ppic.penimbangan.qc.index')
            ->with('success', "Hasil penimbangan batch {$item->batch_no} telah {$statusLabel}.");
    }

    private function simpanDataPenimbangan(Request $request, ProductionItem $item, Penimbangan $job, $user)
    {
        $stockIds = $request->stock_id ?? [];
        $qtyActuals = $request->qty_actual ?? [];
        $ingredientIds = $request->ingredient_master_id ?? [];
        $supplierNames = $request->supplier_name ?? [];
        $namaBahans = $request->nama_bahan ?? [];
        $qtyRequireds = $request->qty_required ?? [];

        DB::transaction(function () use ($stockIds, $qtyActuals, $ingredientIds, $supplierNames, $namaBahans, $qtyRequireds, $item, $job, $user) {
            foreach ($stockIds as $i => $stockId) {
                $stockId = $stockId ? (int) $stockId : null;
                $qtyActual = (float) ($qtyActuals[$i] ?? 0);
                $ingId = (int) ($ingredientIds[$i] ?? 0);
                $supplierName = $supplierNames[$i] ?? '-';
                $namaBahan = $namaBahans[$i] ?? '-';
                $qtyRequired = (float) ($qtyRequireds[$i] ?? 0);

                if (!$ingId) continue;

                $existing = PenimbanganItem::where('penimbangan_id', $job->id)
                    ->where(function ($q) use ($stockId, $ingId, $supplierName) {
                        if ($stockId) {
                            $q->where('stock_id', $stockId);
                        } else {
                            $q->whereNull('stock_id')
                                ->where('ingredient_master_id', $ingId)
                                ->where('supplier_name', $supplierName);
                        }
                    })
                    ->first();

                if ($existing) {
                    $existing->update([
                        'qty_required' => $qtyRequired,
                        'qty_actual'   => $qtyActual,
                        'operator_id'  => $user->id,
                        'status'       => $qtyActual > 0 ? 'SudahDitimbang' : 'BelumDitimbang',
                    ]);
                    continue;
                }

                $stock = $stockId ? Stock::with('ingredientTechnical.ingredientMaster', 'supplier')->find($stockId) : null;
                if ($stockId && (!$stock || !$stock->ingredientTechnical)) continue;

                PenimbanganItem::create([
                    'penimbangan_id'       => $job->id,
                    'production_item_id'   => $item->id,
                    'ingredient_master_id' => $ingId,
                    'stock_id'             => $stockId,
                    'nama_bahan'           => $stock ? ($stock->ingredientTechnical->ingredientMaster?->name ?? '-') : $namaBahan,
                    'supplier_name'        => $stock ? ($stock->supplier?->supplier_name ?? '-') : $supplierName,
                    'batch_no'             => $stock?->batch_number ?? '-',
                    'qty_required'         => $qtyRequired,
                    'qty_actual'           => $qtyActual,
                    'operator_id'          => $user->id,
                    'status'               => $qtyActual > 0 ? 'SudahDitimbang' : 'BelumDitimbang',
                ]);
            }
        });
    }
}
