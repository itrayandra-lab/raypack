<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\OperationActivity;
use App\Models\Penimbangan;
use App\Models\PenimbanganItem;
use App\Models\ProductionItem;
use App\Models\Stock;
use App\Models\StockReserve;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
            $v = (float) $v;
            if ($v == (int)$v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $daftarTimbang = collect();
        if ($check) {
            $penimbanganExist = PenimbanganItem::with('operator')
                ->where('production_item_id', $item->id)
                ->get()
                ->keyBy('stock_id');

            $reserves = $check->reserves()
                ->where('status', '!=', 'Cancelled')
                ->with(['stock.ingredientTechnical.ingredientMaster', 'stock.supplier', 'stock.originalUom'])
                ->get()
                ->filter(function ($r) {
                    return $r->stock && $r->stock->ingredientTechnical;
                });

            $daftarTimbang = $reserves->map(function ($r) use ($penimbanganExist, $uomSymbol) {
                $stock = $r->stock;
                $existing = $penimbanganExist->get($stock->id);

                return (object)[
                    'stock_id'             => $stock->id,
                    'ingredient_master_id' => $stock->ingredientTechnical->ingredient_master_id,
                    'nama_bahan'           => $stock->ingredientTechnical->ingredientMaster?->name ?? '-',
                    'supplier_name'        => $stock->supplier?->supplier_name ?? '-',
                    'batch_no'             => $stock->batch_number ?? '-',
                    'qty_required'         => (float)($r->qty_number ?? 0),
                    'qty_actual'           => $existing ? (float)$existing->qty_actual : 0,
                    'uom'                  => $stock->originalUom?->symbol ?? $uomSymbol,
                    'existing_id'          => $existing?->id,
                    'status'               => $existing?->status ?? 'BelumDitimbang',
                    'operator_name'        => $existing?->operator?->name ?? null,
                ];
            })->filter(function ($row) {
                return $row->nama_bahan !== '-';
            })->values();
        }

        $page = 'Penimbangan - Proses';
        return view('pages.admin.ppic.penimbangan.proses', compact('page', 'item', 'daftarTimbang', 'fmt', 'uomSymbol'));
    }

    public function store(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.create'), 403);

        $request->validate([
            'qty_actual'   => 'required|array',
            'qty_actual.*' => 'nullable|numeric|min:0',
            'stock_id'     => 'required|array',
            'stock_id.*'   => 'numeric',
        ]);

        $job = $item->penimbangan;
        if (!$job) {
            $job = $item->penimbangan()->create([
                'operator_id' => Auth::id(),
                'status'      => 'diproses',
                'started_at'  => now(),
                'completed_at'=> null,
                'durasi_menit'=> 0,
            ]);
        }

        $user = Auth::user();
        $this->simpanDataPenimbangan($request, $item, $job, $user);

        return redirect()->route('ppic.penimbangan.index')
            ->with('success', 'Data penimbangan berhasil disimpan.');
    }

    public function finish(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $request->validate([
            'qty_actual'   => 'required|array',
            'qty_actual.*' => 'nullable|numeric|min:0',
            'stock_id'     => 'required|array',
            'stock_id.*'   => 'numeric',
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

        return redirect()->route('ppic.penimbangan.index')
            ->with('success', 'Penimbangan selesai, menunggu QC.');
    }

    public function pending(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $job = $item->penimbangan;
        abort_if(!$job || !$job->started_at || $job->completed_at, 404);

        $request->validate([
            'qty_actual'   => 'required|array',
            'qty_actual.*' => 'nullable|numeric|min:0',
            'stock_id'     => 'required|array',
            'stock_id.*'   => 'numeric',
        ]);

        $user = Auth::user();
        $this->simpanDataPenimbangan($request, $item, $job, $user);

        $now = now();
        $job->update(['status' => 'pending']);
        $job->activities()->create([
            'activity'   => 'PENDING',
            'note'       => $request->pending_note ?? 'Ditunda',
            'created_by' => Auth::id(),
            'started_at' => $now,
        ]);

        return redirect()->route('ppic.penimbangan.index')
            ->with('success', 'Penimbangan di-pending. Data telah tersimpan.');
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
            'stock_id'   => 'required|numeric|exists:t_stock,id',
            'qty_actual' => 'nullable|numeric|min:0',
            'is_weighed' => 'required|in:0,1',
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

        $stock = Stock::with('ingredientTechnical.ingredientMaster', 'supplier')->find($request->stock_id);
        if (!$stock || !$stock->ingredientTechnical) {
            return response()->json(['success' => false, 'message' => 'Stock tidak valid.'], 422);
        }

        $reserve = StockReserve::with('stock.supplier')
            ->where('stock_id', $stock->id)
            ->where('status', '!=', 'Cancelled')
            ->orderByDesc('id')
            ->first();

        $existing = PenimbanganItem::where('penimbangan_id', $job->id)
            ->where('stock_id', $stock->id)
            ->first();

        $data = [
            'qty_actual'  => $qtyActual,
            'operator_id' => Auth::id(),
            'status'      => $isWeighed ? 'SudahDitimbang' : 'BelumDitimbang',
        ];

        if ($existing) {
            $existing->update($data);
        } else {
            PenimbanganItem::create([
                'penimbangan_id'       => $job->id,
                'production_item_id'   => $item->id,
                'ingredient_master_id' => $stock->ingredientTechnical->ingredient_master_id,
                'stock_id'             => $stock->id,
                'nama_bahan'           => $stock->ingredientTechnical->ingredientMaster?->name ?? '-',
                'supplier_name'        => $stock->supplier?->supplier_name ?? '-',
                'batch_no'             => $stock->batch_number ?? '-',
                'qty_required'         => (float)($reserve?->qty_number ?? 0),
                'qty_actual'           => $qtyActual,
                'operator_id'          => Auth::id(),
                'status'               => $isWeighed ? 'SudahDitimbang' : 'BelumDitimbang',
            ]);
        }

        return response()->json([
            'success'       => true,
            'is_weighed'    => $isWeighed,
            'status'        => $data['status'],
            'operator_name' => Auth::user()->name,
            'qty_actual'    => $qtyActual,
            'message'       => $isWeighed ? 'Bahan ditandai sudah ditimbang.' : 'Bahan ditandai belum ditimbang.',
        ]);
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

        $hasPenimbangan = function ($q) {
            $q->where('qty_actual', '>', 0);
        };

        $statusFilter = $request->get('status', 'all');

        $itemsQuery = ProductionItem::whereHas('penimbanganItems', $hasPenimbangan)
            ->with([
                'production.check.poItem.product.brand',
                'production.check.formula',
                'production.check.uom',
                'production.product.brand',
                'production.formula',
                'production.uom',
                'production.machine',
                'penimbangan',
            ])
            ->withCount(['penimbanganItems as total_timbang'])
            ->withCount(['penimbanganItems as total_pending' => function ($q) {
                $q->where('status', 'SudahDitimbang');
            }]);

        if ($statusFilter === 'all') {
            $itemsQuery->whereHas('penimbangan', function ($q) {
                $q->where('status', 'selesai');
            });
        } elseif ($statusFilter === 'menunggu_qc') {
            $itemsQuery->whereHas('penimbangan', function ($q) {
                $q->where('status', 'selesai')->whereNull('status_qc');
            });
        } elseif ($statusFilter === 'revisi') {
            $itemsQuery->whereHas('penimbangan', function ($q) {
                $q->where('status_qc', 'revisi');
            });
        } else {
            $itemsQuery->whereHas('penimbangan', function ($q) use ($statusFilter) {
                $q->where('status', 'selesai')->where('status_qc', $statusFilter);
            });
        }

        $items = $itemsQuery->orderByDesc('created_at')
            ->get()
            ->filter(function ($item) {
                return $item->total_timbang > 0;
            })
            ->values();

        $countQuery = ProductionItem::whereHas('penimbanganItems', $hasPenimbangan);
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

        $fmt = function($v) {
            $v = (float) $v;
            if ($v == (int)$v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        return view('pages.admin.ppic.penimbangan.qc_index', compact('page', 'items', 'fmt', 'statusCounts', 'totalCount', 'statusFilter'));
    }

    public function qcDetail(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item->load([
            'production.check.poItem.product.brand',
            'production.check.formula',
            'production.check.uom',
            'production.product.brand',
            'production.formula',
            'production.uom',
            'production.machine',
            'machine',
            'penimbangan.items.operator',
        ]);

        $daftarTimbang = $item->penimbangan?->items ?? collect();

        $fmt = function($v) {
            $v = (float) $v;
            if ($v == (int)$v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $page = 'QC - Detail Penimbangan';
        return view('pages.admin.ppic.penimbangan.qc_detail', compact('page', 'item', 'daftarTimbang', 'fmt'));
    }

    public function detail(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item->load([
            'production.check.poItem.product.brand',
            'production.check.formula',
            'production.check.uom',
            'production.product.brand',
            'production.formula',
            'production.uom',
            'production.machine',
            'machine',
            'penimbangan.operator',
            'penimbangan.items.operator',
            'penimbangan.activities',
        ]);

        $daftarTimbang = $item->penimbangan?->items ?? collect();

        $fmt = function($v) {
            $v = (float) $v;
            if ($v == (int)$v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $page = 'Detail Penimbangan';
        return view('pages.admin.ppic.penimbangan.detail', compact('page', 'item', 'daftarTimbang', 'fmt'));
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
        $stockIds = $request->stock_id;
        $qtyActuals = $request->qty_actual;

        DB::transaction(function () use ($stockIds, $qtyActuals, $item, $job, $user) {
            foreach ($stockIds as $i => $stockId) {
                if (!$stockId) continue;

                $qtyActual = (float)($qtyActuals[$i] ?? 0);
                $existing = PenimbanganItem::where('penimbangan_id', $job->id)
                    ->where('stock_id', $stockId)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'qty_actual'  => $qtyActual,
                        'operator_id' => $user->id,
                        'status'      => $qtyActual > 0 ? 'SudahDitimbang' : 'BelumDitimbang',
                    ]);
                } else {
                    $stock = Stock::with('ingredientTechnical.ingredientMaster', 'supplier')->find($stockId);
                    if (!$stock || !$stock->ingredientTechnical) continue;

                    $reserve = StockReserve::with('stock.supplier')
                        ->where('stock_id', $stockId)
                        ->where('status', '!=', 'Cancelled')
                        ->orderByDesc('id')
                        ->first();

                    PenimbanganItem::create([
                        'penimbangan_id'       => $job->id,
                        'production_item_id'   => $item->id,
                        'ingredient_master_id' => $stock->ingredientTechnical->ingredient_master_id,
                        'stock_id'             => $stock->id,
                        'nama_bahan'           => $stock->ingredientTechnical->ingredientMaster?->name ?? '-',
                        'supplier_name'        => $stock->supplier?->supplier_name ?? '-',
                        'batch_no'             => $stock->batch_number ?? '-',
                        'qty_required'         => (float)($reserve?->qty_number ?? 0),
                        'qty_actual'           => $qtyActual,
                        'operator_id'          => $user->id,
                        'status'               => $qtyActual > 0 ? 'SudahDitimbang' : 'BelumDitimbang',
                    ]);
                }
            }
        });
    }
}
