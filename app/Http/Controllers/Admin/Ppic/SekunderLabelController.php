<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\ProductionItem;
use App\Models\SekunderBox;
use App\Models\SekunderJob;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Halaman ringkas "Sekunder Label" untuk operator sekunder.
 * Alur: input no batch -> data label terisi otomatis -> generate & simpan label dus
 * -> kirim ke Gudang Produk Jadi (status_gudang draft -> dikirim, sama seperti alur sekunder).
 */
class SekunderLabelController extends Controller
{
    /**
     * List data label yang sudah dibuat, dikelompokkan per batch produk.
     * Satu baris = satu batch (production item) yang sudah punya label dus.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->get('search', ''));

        $query = ProductionItem::with([
                'production.product.brand',
                'production.uom',
                'sekunderJob',
            ])
            ->whereHas('sekunderJob.boxes')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'like', "%{$search}%")
                  ->orWhereHas('production.product', fn($pq) => $pq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('production.product.brand', fn($bq) => $bq->where('brand_name', 'like', "%{$search}%"));
            });
        }

        $rows = $query->paginate(20)->withQueryString();

        // Hitung ringkasan qty per baris tanpa N+1 berlebih.
        $itemIds = $rows->pluck('id')->all();
        $boxAgg = SekunderBox::whereIn('production_item_id', $itemIds)
            ->selectRaw('production_item_id, COUNT(*) as dus, COALESCE(SUM(qty_dus),0) as qty, SUM(CASE WHEN status_gudang = ? THEN 1 ELSE 0 END) as draft_dus, SUM(CASE WHEN status_gudang = ? THEN qty_dus ELSE 0 END) as draft_qty, SUM(CASE WHEN status_gudang = ? THEN 1 ELSE 0 END) as dikirim_dus', ['draft', 'draft', 'dikirim'])
            ->groupBy('production_item_id')
            ->get()
            ->keyBy('production_item_id');

        $page = 'PPIC - Sekunder Label';
        $pageTitle = 'Sekunder Label';

        return view('pages.admin.ppic.sekunder-label.index', compact(
            'page', 'pageTitle', 'rows', 'boxAgg', 'search'
        ));
    }

    /**
     * Halaman create: operator input no batch -> data label terisi otomatis -> generate & simpan.
     */
    public function create(Request $request)
    {
        $batchNo = trim((string) $request->get('batch_no', ''));
        $item = null;
        $sekunder = null;
        $boxes = collect();
        $stats = [
            'labeled_dus' => 0,
            'labeled_qty' => 0,
            'terkirim_qty' => 0,
            'remaining_label' => 0,
            'sisa_kirim' => 0,
        ];

        if ($batchNo !== '') {
            $item = $this->findItem($batchNo);
            if ($item) {
                $sekunder = $item->sekunderJob;
                $boxes = $sekunder ? $sekunder->boxes->sortBy('no_dus')->values() : collect();
                $stats = $this->buildStats($item, $sekunder, $boxes);
            }
        }

        $page = 'PPIC - Sekunder Label';
        $pageTitle = 'Buat Label Sekunder';

        return view('pages.admin.ppic.sekunder-label.create', compact(
            'page', 'pageTitle', 'batchNo', 'item', 'sekunder', 'boxes', 'stats'
        ));
    }

    /**
     * Detail label per batch: daftar dus + kirim ke GPJ + print.
     */
    public function show($itemId)
    {
        $item = ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'filling',
            'sekunderJob.boxes' => fn($q) => $q->orderBy('no_dus'),
        ])->findOrFail($itemId);

        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder || $sekunder->boxes->isEmpty(), 404, 'Belum ada label untuk batch ini.');
        $boxes = $sekunder->boxes->sortBy('no_dus')->values();
        $stats = $this->buildStats($item, $sekunder, $boxes);

        $page = 'PPIC - Sekunder Label';
        $pageTitle = 'Detail Label - ' . $item->batch_no;

        return view('pages.admin.ppic.sekunder-label.show', compact(
            'page', 'pageTitle', 'item', 'sekunder', 'boxes', 'stats'
        ));
    }

    /**
     * Halaman edit: tambah qty (melanjutkan no dus terakhir) dan/atau
     * edit qty dus yang masih Draft. Dus yang sudah dikirim dikunci.
     */
    public function edit($itemId)
    {
        $item = ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'filling',
            'sekunderJob.boxes' => fn($q) => $q->orderBy('no_dus'),
        ])->findOrFail($itemId);

        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder || $sekunder->boxes->isEmpty(), 404, 'Belum ada label untuk batch ini.');
        $boxes = $sekunder->boxes->sortBy('no_dus')->values();
        $stats = $this->buildStats($item, $sekunder, $boxes);
        $nextNo = ((int) $boxes->max('no_dus')) + 1;

        $page = 'PPIC - Sekunder Label';
        $pageTitle = 'Edit Label - ' . $item->batch_no;

        return view('pages.admin.ppic.sekunder-label.edit', compact(
            'page', 'pageTitle', 'item', 'sekunder', 'boxes', 'stats', 'nextNo'
        ));
    }

    /**
     * Update label per batch:
     * - qty_dikerjakan / qty_per_dus boleh naik (untuk penambahan qty),
     * - qty tiap dus yang masih Draft boleh diubah,
     * - dus yang sudah dikirim (dikirim/diterima/dikeluarkan) dikunci.
     */
    public function update(Request $request, $itemId)
    {
        $request->validate([
            'qty_dikerjakan' => 'nullable|integer|min:0',
            'qty_per_dus' => 'nullable|integer|min:1',
            'boxes' => 'nullable|array',
            'boxes.*.id' => 'required|integer|exists:t_sekunder_boxes,id',
            'boxes.*.qty_dus' => 'required|numeric|min:1',
        ]);

        $item = ProductionItem::with('sekunderJob')->findOrFail($itemId);
        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder, 404);

        try {
            DB::transaction(function () use ($request, $sekunder) {
                $locked = SekunderJob::lockForUpdate()->findOrFail($sekunder->id);

                if ($request->filled('qty_dikerjakan')) {
                    $locked->qty_dikerjakan = (int) $request->qty_dikerjakan;
                }
                if ($request->filled('qty_per_dus')) {
                    $locked->qty_per_dus = (int) $request->qty_per_dus;
                }
                $locked->updated_by = Auth::id();
                $locked->save();

                foreach ((array) $request->input('boxes', []) as $row) {
                    $box = SekunderBox::lockForUpdate()->findOrFail($row['id']);
                    if ((int) $box->production_item_id !== (int) $locked->production_item_id) {
                        throw new \Exception("Dus {$box->id_dus} bukan milik batch ini.");
                    }
                    if ($box->status_gudang !== 'draft') {
                        throw new \Exception("Dus {$box->id_dus} sudah {$box->status_gudang}, tidak bisa diubah.");
                    }
                    $box->qty_dus = (float) $row['qty_dus'];
                    $box->updated_by = Auth::id();
                    $box->save();
                }

                $labeledQty = (float) SekunderBox::where('sekunder_job_id', $locked->id)->sum('qty_dus');
                if ($labeledQty > (float) ($locked->qty_dikerjakan ?? 0)) {
                    throw new \Exception('Total qty label (' . number_format($labeledQty, 0, ',', '.') . ' pcs) melebihi Qty Dikerjakan (' . number_format((float) $locked->qty_dikerjakan, 0, ',', '.') . ' pcs). Naikkan dulu Qty Dikerjakan.');
                }
            });

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Label berhasil diupdate.']);
            }

            return redirect()->route('ppic.sekunder-label.show', $itemId)->with('success', 'Label berhasil diupdate.');
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * JSON lookup untuk auto-fill saat operator mengetik no batch (tanpa reload).
     */
    public function lookup(Request $request)
    {
        $batchNo = trim((string) $request->get('batch_no', ''));
        if ($batchNo === '') {
            return response()->json(['success' => false, 'message' => 'No batch kosong.'], 422);
        }

        $item = ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'filling',
            'sekunderJob.boxes' => fn($q) => $q->orderBy('no_dus'),
        ])
            ->where('batch_no', $batchNo)
            ->orderByDesc('id')
            ->first();

        if (!$item) {
            return response()->json(['success' => false, 'message' => "Batch '{$batchNo}' tidak ditemukan."], 404);
        }

        $sekunder = $item->sekunderJob;
        $boxes = $sekunder ? $sekunder->boxes->sortBy('no_dus')->values() : collect();
        $stats = $this->buildStats($item, $sekunder, $boxes);

        $nettoRaw = $item->production?->netto;
        $nettoFmt = ($nettoRaw === null || $nettoRaw === '')
            ? ''
            : ((((float) $nettoRaw) == (int) ((float) $nettoRaw))
                ? number_format((float) $nettoRaw, 0, ',', '.')
                : rtrim(rtrim(number_format((float) $nettoRaw, 3, ',', '.'), '0'), ','));

        return response()->json([
            'success' => true,
            'item' => [
                'id' => $item->id,
                'batch_no' => $item->batch_no,
                'produk' => $this->produkLabel($item),
                'netto' => $item->production?->netto,
                'netto_formatted' => $nettoFmt,
                'uom' => $item->production?->uom?->symbol,
                'expired_date' => $item->expired_date,
                'sekunder_status' => $sekunder?->status,
                'qty_dikerjakan' => (float) ($sekunder?->qty_dikerjakan ?? 0),
                'qty_per_dus' => (int) ($sekunder?->qty_per_dus ?? 0),
                'jenis_dus' => $sekunder?->jenis_dus,
                'operator' => $sekunder?->operator,
            ],
            'stats' => $stats,
            'boxes' => $boxes->map(fn($b) => [
                'id' => $b->id,
                'id_dus' => $b->id_dus,
                'no_dus' => $b->no_dus,
                'qty_dus' => (float) $b->qty_dus,
                'status_qc' => $b->status_qc,
                'status_gudang' => $b->status_gudang,
            ])->values(),
            'show_url' => $sekunder && $sekunder->boxes->isNotEmpty()
                ? route('ppic.sekunder-label.show', $item->id)
                : route('ppic.sekunder-label.create', ['batch_no' => $item->batch_no]),
        ]);
    }

    /**
     * Autocomplete daftar batch untuk datalist.
     */
    public function batches(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $items = ProductionItem::query()
            ->when($q !== '', fn($qq) => $qq->where('batch_no', 'like', "%{$q}%"))
            ->orderByDesc('id')
            ->limit(30)
            ->get(['batch_no']);

        return response()->json($items->pluck('batch_no')->unique()->values());
    }

    /**
     * Simpan label dus. Operator cukup kirim item_id + qty_label + qty_per_dus.
     * SekunderJob otomatis dibuat / qty_dikerjakan otomatis disesuaikan agar
     * operator tidak wajib membuka halaman proses sekunder dulu.
     */
    public function save(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:t_production_items,id',
            'qty_label' => 'required|numeric|min:1',
            'qty_per_dus' => 'required|integer|min:1',
            'keterangan' => 'nullable|string|max:255',
            'labels' => 'nullable',
        ]);

        $item = ProductionItem::with(['production.product.brand', 'production.uom', 'sekunderJob'])
            ->findOrFail($request->item_id);

        $labels = $request->input('labels', []);
        if (is_string($labels)) {
            $labels = json_decode($labels, true) ?? [];
        }

        // Jika frontend hanya kirim qty_label + qty_per_dus, generate rincian di server.
        if (empty($labels)) {
            $qtyLabel = (float) $request->qty_label;
            $perDus = (int) $request->qty_per_dus;
            $jumlah = (int) ceil($qtyLabel / $perDus);
            $sisa = $qtyLabel - (($jumlah - 1) * $perDus);
            for ($i = 0; $i < $jumlah; $i++) {
                $labels[] = [
                    'qty_dus' => ($i === $jumlah - 1) ? $sisa : $perDus,
                    'keterangan' => $request->keterangan,
                ];
            }
        }

        $newQty = 0;
        foreach ($labels as $l) {
            $newQty += (float) ($l['qty_dus'] ?? 0);
        }
        if ($newQty < 1) {
            return response()->json(['success' => false, 'message' => 'Qty label tidak valid.'], 422);
        }

        try {
            $saved = DB::transaction(function () use ($item, $labels, $newQty, $request) {
                $sekunder = $item->sekunderJob;
                if (!$sekunder) {
                    $sekunder = SekunderJob::create([
                        'production_item_id' => $item->id,
                        'filling_id' => $item->filling?->id,
                        'status' => 'proses',
                        'tanggal_mulai' => now(),
                        'qty_per_dus' => (int) $request->qty_per_dus,
                        'qty_dikerjakan' => (int) ceil($newQty),
                        'operator' => Auth::user()?->name,
                        'created_by' => Auth::id(),
                    ]);
                    $sekunder->activities()->create([
                        'activity' => 'START',
                        'note' => 'Mulai via Sekunder Label',
                        'created_by' => Auth::id(),
                        'started_at' => now(),
                    ]);
                } else {
                    // Sesuaikan agar operator tidak terhambat validasi qty_dikerjakan.
                    $labeledQty = (float) $sekunder->boxes()->sum('qty_dus');
                    $needTotal = $labeledQty + $newQty;
                    $update = ['updated_by' => Auth::id()];
                    if ((float) ($sekunder->qty_dikerjakan ?? 0) < $needTotal) {
                        $update['qty_dikerjakan'] = (int) ceil($needTotal);
                    }
                    if (!$sekunder->qty_per_dus) {
                        $update['qty_per_dus'] = (int) $request->qty_per_dus;
                    }
                    if (in_array($sekunder->status, ['draft', 'pending'], true)) {
                        $update['status'] = 'proses';
                    }
                    $sekunder->update($update);
                }

                $sekunder->refresh();
                $labeledQty = (float) $sekunder->boxes()->sum('qty_dus');
                $qtyDikerjakan = (float) ($sekunder->qty_dikerjakan ?? 0);
                if ($labeledQty + $newQty > $qtyDikerjakan) {
                    throw new \Exception('Qty label melebihi Total Qty Dikerjakan. Sisa: ' . number_format(max(0, $qtyDikerjakan - $labeledQty), 0, ',', '.') . ' pcs.');
                }

                $lastBox = $sekunder->boxes()->latest('no_dus')->first();
                $nextNo = $lastBox ? ((int) $lastBox->no_dus + 1) : 1;
                $idDusPrefix = preg_replace('/[^A-Za-z0-9]/', '', $item->batch_no ?? '');
                $namaProduk = $this->produkLabel($item);

                $result = [];
                foreach ($labels as $l) {
                    $qtyDus = (float) ($l['qty_dus'] ?? 0);
                    if ($qtyDus < 1) {
                        continue;
                    }
                    $result[] = SekunderBox::create([
                        'sekunder_job_id' => $sekunder->id,
                        'production_item_id' => $item->id,
                        'id_dus' => $idDusPrefix . '-' . date('dmy') . '-' . str_pad($nextNo, 3, '0', STR_PAD_LEFT),
                        'no_batch' => $item->batch_no ?? '-',
                        'nama_produk' => $namaProduk,
                        'qty_dus' => $qtyDus,
                        'no_dus' => $nextNo,
                        'keterangan' => $l['keterangan'] ?? $request->keterangan,
                        'created_by' => Auth::id(),
                    ]);
                    $nextNo++;
                }

                return $result;
            });

            return response()->json(['success' => true, 'message' => count($saved) . ' label dus berhasil disimpan.', 'data' => $saved]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Kirim label dus ke Gudang Produk Jadi (draft -> dikirim).
     * Sama seperti alur SekunderController@kirimGudangProdukJadi.
     */
    public function kirim(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:t_production_items,id',
            'box_ids' => 'required|array|min:1',
            'box_ids.*' => 'integer|exists:t_sekunder_boxes,id',
        ]);

        $item = ProductionItem::with('sekunderJob')->findOrFail($request->item_id);
        $sekunder = $item->sekunderJob;
        if (!$sekunder || !$sekunder->qty_dikerjakan) {
            return response()->json(['success' => false, 'message' => 'Qty dikerjakan masih kosong.'], 422);
        }

        $boxes = SekunderBox::where('production_item_id', $item->id)
            ->whereIn('id', $request->box_ids)
            ->where('status_gudang', 'draft')
            ->get();

        if ($boxes->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Tidak ada label yang dapat dikirim (hanya status Draft).'], 422);
        }

        $selectedQty = (float) $boxes->sum('qty_dus');
        $sampleValue = (int) preg_replace('/[^0-9]/', '', $sekunder->sample_pertinggal ?? '0');
        $maxTotal = (float) $sekunder->qty_dikerjakan - $sampleValue;
        $alreadySent = (float) Stock::where('item_type', 'FinishGoodItem')
            ->where('item_id', $item->id)
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->sum('qty_total');
        $remaining = $maxTotal - $alreadySent;

        if ($selectedQty > $remaining) {
            return response()->json([
                'success' => false,
                'message' => 'Qty melebihi sisa kirim (' . number_format(max(0, $remaining), 0, ',', '.') . ' pcs).',
            ], 422);
        }

        SekunderBox::whereIn('id', $boxes->pluck('id'))->update([
            'status_gudang' => 'dikirim',
            'updated_by' => Auth::id(),
        ]);

        return response()->json(['success' => true, 'message' => count($boxes) . ' label dus berhasil dikirim ke Gudang Produk Jadi.']);
    }

    /**
     * Hapus seluruh label dus satu batch. Hanya boleh jika semua dus
     * masih Draft (yang sudah dikirim/diterima/dikeluarkan dikunci).
     */
    public function destroy($itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::with('sekunderJob')->findOrFail($itemId);
        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder, 404, 'Belum ada label untuk batch ini.');

        try {
            $deleted = DB::transaction(function () use ($sekunder) {
                $sent = SekunderBox::where('sekunder_job_id', $sekunder->id)
                    ->where('status_gudang', '!=', 'draft')
                    ->count();
                if ($sent > 0) {
                    throw new \Exception("Tidak bisa dihapus: {$sent} dus sudah dikirim ke gudang. Penghapusan hanya untuk label yang masih Draft.");
                }

                return SekunderBox::where('sekunder_job_id', $sekunder->id)->delete();
            });

            return redirect()->route('ppic.sekunder-label.index')
                ->with('success', "Label batch {$item->batch_no} berhasil dihapus ({$deleted} dus).");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function print(Request $request, $itemId)
    {
        $boxIds = $request->input('box_ids', []);
        $query = SekunderBox::with([
            'productionItem.production.product.brand',
            'productionItem.production.uom',
            'productionItem.production.poItems.purchaseOrder.supplier',
        ])->where('production_item_id', $itemId);

        if (!empty($boxIds)) {
            $query->whereIn('id', is_array($boxIds) ? $boxIds : [$boxIds]);
        }

        $boxes = $query->orderBy('no_dus')->get();

        if ($boxes->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada label dus yang dipilih.');
        }

        $pdf = new \App\Fpdf\SekunderLabelFpdf($boxes);

        return response($pdf->build(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="label-dus-sekunder.pdf"',
        ]);
    }

    private function findItem(string $batchNo)
    {
        return ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'filling',
            'sekunderJob.boxes' => fn($q) => $q->orderBy('no_dus'),
        ])
            ->where('batch_no', $batchNo)
            ->orderByDesc('id')
            ->first();
    }

    private function buildStats($item, $sekunder, $boxes): array
    {
        $labeledQty = (float) $boxes->sum('qty_dus');
        $terkirimQty = (float) Stock::where('item_type', 'FinishGoodItem')
            ->where('item_id', $item->id)
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->sum('qty_total');
        $qtyDikerjakan = (float) ($sekunder?->qty_dikerjakan ?? 0);
        $sampleValue = (int) preg_replace('/[^0-9]/', '', $sekunder?->sample_pertinggal ?? '0');

        return [
            'labeled_dus' => $boxes->count(),
            'labeled_qty' => $labeledQty,
            'terkirim_qty' => $terkirimQty,
            'remaining_label' => max(0, $qtyDikerjakan - $labeledQty),
            'sisa_kirim' => max(0, $qtyDikerjakan - $sampleValue - $terkirimQty),
        ];
    }

    private function produkLabel($item): string
    {
        $prod = $item->production;
        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }

            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        return trim(($prod?->product?->brand?->brand_name ?? '') . ' ' . ($prod?->product?->name ?? '-') . ' ' . $fmt($prod?->netto ?? 0) . ($prod?->uom?->symbol ?? ''));
    }
}
