<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Penimbangan;
use App\Models\ProductionItem;
use App\Models\Stock;
use App\Models\StockReserve;
use App\Models\PpicMaterialCheckDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PenimbanganController extends Controller
{
    public function proses(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        if (in_array($item->penimbangan_status, ['draft', 'revisi', 'karantina'])) {
            $item->update(['penimbangan_status' => 'diproses']);
        }

        $item->load([
            'production.check.poItem.product.brand',
            'production.check.formula',
            'production.check.uom',
            'machine',
        ]);

        $prod = $item->production;
        $check = $prod?->check;
        $uomSymbol = $check?->uom?->symbol ?? 'gr';
        $totalProduksiGram = (float)($prod?->total_production ?? 0);
        $batchQtyGram = (float)$item->qty * 1000;

        $fmt = function($v) {
            $v = (float) $v;
            if ($v == (int)$v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $daftarTimbang = collect();
        if ($check && $totalProduksiGram > 0) {
            $penimbanganExist = Penimbangan::where('production_item_id', $item->id)
                ->get()
                ->keyBy('check_detail_id');

            $reserveIds = $check->details->pluck('stock_reserve_id')->filter()->unique()->toArray();
            $stockData = collect();
            if (!empty($reserveIds)) {
                $stockData = DB::table('t_stock_reserve as sr')
                    ->join('t_stock as s', 'sr.stock_id', '=', 's.id')
                    ->leftJoin('m_supplier as sup', 's.supplier_id', '=', 'sup.id')
                    ->whereIn('sr.id', $reserveIds)
                    ->select('sr.id as reserve_id', 's.id as stock_id', 's.batch_number', 'sup.supplier_name')
                    ->get()
                    ->keyBy('reserve_id');
            }

            $check->load(['details.ingredientMaster', 'details.supplier', 'details.formulaDetail']);

            $daftarTimbang = $check->details->map(function ($dt) use ($item, $batchQtyGram, $totalProduksiGram, $uomSymbol, $stockData, $penimbanganExist) {
                $qtyKebutuhanTotal = (float)($dt->qty_kebutuhan ?? 0);
                $qtyRequired = $totalProduksiGram > 0 ? ($qtyKebutuhanTotal * $batchQtyGram / $totalProduksiGram) : 0;
                $sd = $stockData->get($dt->stock_reserve_id);

                $existing = $penimbanganExist->get($dt->id);

                return (object)[
                    'check_detail_id'   => $dt->id,
                    'ingredient_master_id' => $dt->ingredient_master_id,
                    'stock_id'          => $sd?->stock_id,
                    'nama_bahan'        => $dt->ingredientMaster?->name ?? '-',
                    'supplier_name'     => $sd?->supplier_name ?? $dt->supplier?->name ?? '-',
                    'batch_no'          => $sd?->batch_number ?? '-',
                    'qty_required'      => $qtyRequired,
                    'qty_actual'        => $existing ? (float)$existing->qty_actual : 0,
                    'uom'               => $uomSymbol,
                    'existing_id'       => $existing?->id,
                    'status'            => $existing?->status ?? 'pending',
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
            'qty_actual'           => 'required|array',
            'qty_actual.*'         => 'numeric|min:0',
            'check_detail_id'      => 'required|array',
            'check_detail_id.*'    => 'numeric',
        ]);

        $user = Auth::user();
        $checkDetailIds = $request->check_detail_id;
        $qtyActuals = $request->qty_actual;

        DB::transaction(function () use ($checkDetailIds, $qtyActuals, $item, $user) {
            foreach ($checkDetailIds as $i => $cdId) {
                $qtyActual = (float)($qtyActuals[$i] ?? 0);
                $existing = Penimbangan::where('production_item_id', $item->id)
                    ->where('check_detail_id', $cdId)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'qty_actual'  => $qtyActual,
                        'operator_id' => $user->id,
                        'status'      => 'pending',
                    ]);
                } else {
                    $dt = PpicMaterialCheckDetail::with('ingredientMaster')->find($cdId);
                    if (!$dt) continue;

                    $reserve = StockReserve::with('stock.supplier')->find($dt->stock_reserve_id);

                    Penimbangan::create([
                        'production_item_id'   => $item->id,
                        'check_detail_id'      => $cdId,
                        'ingredient_master_id' => $dt->ingredient_master_id,
                        'stock_id'             => $reserve?->stock_id,
                        'nama_bahan'           => $dt->ingredientMaster?->name ?? '-',
                        'supplier_name'        => $reserve?->stock?->supplier?->supplier_name ?? $dt->supplier?->name ?? '-',
                        'batch_no'             => $reserve?->stock?->batch_number ?? '-',
                        'qty_required'         => (float)($dt->qty_kebutuhan ?? 0),
                        'qty_actual'           => $qtyActual,
                        'operator_id'          => $user->id,
                        'status'               => 'pending',
                    ]);
                }
            }

            $totalItems = Penimbangan::where('production_item_id', $item->id)->count();
            $completedItems = Penimbangan::where('production_item_id', $item->id)
                ->where('qty_actual', '>', 0)
                ->count();

            if ($totalItems > 0 && $completedItems >= $totalItems) {
                $item->update(['penimbangan_status' => 'menunggu_qc']);
            } else {
                if (in_array($item->penimbangan_status, ['draft', 'revisi', 'karantina'])) {
                    $item->update(['penimbangan_status' => 'diproses']);
                }
            }
        });

        return redirect()->route('ppic.produksi.penimbangan')
            ->with('success', 'Data penimbangan berhasil disimpan.');
    }

    public function qcIndex(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $page = 'QC - Penimbangan';

        $hasPenimbangan = function ($q) {
            $q->where('qty_actual', '>', 0);
        };

        $statusFilter = $request->get('status', 'all');

        $itemsQuery = ProductionItem::whereHas('penimbangan', $hasPenimbangan)
            ->with(['production.check.poItem.product.brand', 'production.check.formula', 'production.check.uom', 'penimbangan'])
            ->withCount(['penimbangan as total_timbang'])
            ->withCount(['penimbangan as total_pending' => function ($q) {
                $q->where('status', 'pending');
            }]);

        if ($statusFilter === 'all') {
            $itemsQuery->whereIn('penimbangan_status', ['menunggu_qc', 'revisi', 'karantina', 'release', 'reject']);
        } elseif ($statusFilter === 'revisi') {
            $itemsQuery->where('penimbangan_status', 'revisi');
        } else {
            $itemsQuery->where('penimbangan_status', $statusFilter);
        }

        $items = $itemsQuery->orderByDesc('created_at')
            ->get()
            ->filter(function ($item) {
                return $item->total_timbang > 0;
            })
            ->values();

        $countQuery = ProductionItem::whereHas('penimbangan', $hasPenimbangan);
        $statusCounts = [
            'menunggu_qc' => (clone $countQuery)->where('penimbangan_status', 'menunggu_qc')->count(),
            'revisi'      => (clone $countQuery)->where('penimbangan_status', 'revisi')->count(),
            'karantina'   => (clone $countQuery)->where('penimbangan_status', 'karantina')->count(),
            'release'     => (clone $countQuery)->where('penimbangan_status', 'release')->count(),
            'reject'      => (clone $countQuery)->where('penimbangan_status', 'reject')->count(),
        ];
        $totalCount = (clone $countQuery)->whereIn('penimbangan_status', ['menunggu_qc', 'revisi', 'karantina', 'release', 'reject'])->count();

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
            'production.machine',
            'machine',
            'penimbangan.operator',
        ]);

        $daftarTimbang = $item->penimbangan;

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

    public function qcUpdate(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $request->validate([
            'status'   => 'required|in:pending,approved,revisi,karantina,rejected',
            'qc_notes' => 'nullable|string',
        ]);

        $user = Auth::user();

        if (in_array($request->status, ['pending', 'revisi', 'karantina'])) {
            Penimbangan::where('production_item_id', $item->id)
                ->where('status', 'pending')
                ->update([
                    'qc_id'   => $user->id,
                    'qc_notes'=> $request->qc_notes,
                    'qc_at'   => now(),
                ]);
        } else {
            Penimbangan::where('production_item_id', $item->id)
                ->update([
                    'status'  => $request->status,
                    'qc_id'   => $user->id,
                    'qc_notes'=> $request->qc_notes,
                    'qc_at'   => now(),
                ]);
        }

        $mapPenimbanganStatus = [
            'pending'  => 'revisi',
            'approved' => 'release',
            'revisi'   => 'revisi',
            'karantina' => 'karantina',
            'rejected' => 'reject',
        ];
        $item->update(['penimbangan_status' => $mapPenimbanganStatus[$request->status]]);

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
}
