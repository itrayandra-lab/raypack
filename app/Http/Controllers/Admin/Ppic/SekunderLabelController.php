<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ProductionItem;
use App\Models\SekunderBox;
use App\Models\SekunderJob;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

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
     * Non-AJAX: tampilkan view kosong (data di-load via Yajra DataTables).
     * AJAX: balas respons serverSide DataTables.
     */
    public function index(Request $request)
    {
        if ($request->ajax() || $request->expectsJson() || $request->input('draw')) {
            return $this->indexData($request);
        }

        $page = 'PPIC - Sekunder Label';
        $pageTitle = 'Sekunder Label';

        return view('pages.admin.ppic.sekunder-label.index', compact('page', 'pageTitle'));
    }

    /**
     * Data serverSide untuk Yajra DataTables (halaman index sekunder label).
     */
    protected function indexData(Request $request)
    {
        $fmtQty = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $query = ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'sekunderJob.boxes' => fn($q) => $q->orderBy('no_dus'),
        ])
            ->whereHas('sekunderJob.boxes')
            ->orderByRaw("(
                SELECT COUNT(*)
                FROM t_sekunder_boxes b
                JOIN t_sekunder j ON j.id = b.sekunder_job_id
                WHERE j.production_item_id = t_production_items.id
                  AND b.status_gudang IN ('draft', 'dikirim')
            ) = 0 ASC")
            ->orderByDesc('id');

        if ($request->filled('search.value')) {
            $keyword = $request->input('search.value');
            $query->where(function ($q) use ($keyword) {
                $q->where('batch_no', 'like', "%{$keyword}%")
                    ->orWhereHas('production.product', fn($pq) => $pq->where('name', 'like', "%{$keyword}%"))
                    ->orWhereHas('production.product.brand', fn($bq) => $bq->where('brand_name', 'like', "%{$keyword}%"));
            });
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('batch_no', function ($row) {
                return '<strong>' . e($row->batch_no) . '</strong>';
            })
            ->addColumn('produk', function ($row) use ($fmtQty) {
                $prod = $row->production;
                $namaProduk = trim(($prod?->product?->brand?->brand_name ?? '') . ' ' . ($prod?->product?->name ?? '-'));
                $nettoVal = $prod?->netto;
                $nettoFmt = ($nettoVal === null || $nettoVal === '') ? '' : $fmtQty($nettoVal);
                return '<div style="line-height:1.6">' .
                    '<strong>' . e($namaProduk) . ($nettoFmt ? ' ' . $nettoFmt . ' ' . e($prod?->uom?->symbol ?? '') : '') . '</strong>' .
                    '</div>';
            })
            ->addColumn('qty_dikerjakan', function ($row) {
                return number_format((float) ($row->sekunderJob?->qty_dikerjakan ?? 0), 0, ',', '.') . ' pcs';
            })
            ->addColumn('label_dus', function ($row) {
                $boxes = $row->sekunderJob ? $row->sekunderJob->boxes : collect();
                $dus = $boxes->count();
                $qty = (float) $boxes->sum('qty_dus');
                return '<strong>' . $dus . '</strong> dus / ' . number_format($qty, 0, ',', '.') . ' pcs';
            })
            ->addColumn('status_gudang', function ($row) {
                $boxes = $row->sekunderJob ? $row->sekunderJob->boxes : collect();
                $total = $boxes->count();
                $draftDus = $boxes->where('status_gudang', 'draft')->count();
                $dikirimDus = $boxes->where('status_gudang', 'dikirim')->count();
                $diterimaDus = $boxes->whereIn('status_gudang', ['diterima', 'dikeluarkan'])->count();

                // Semua dus sudah selesai (tidak ada draft / dikirim): tandai diterima gudang.
                if ($total > 0 && $draftDus === 0 && $dikirimDus === 0) {
                    return '<span class="label label-success"><i class="fa fa-check"></i> Diterima Gudang</span>' .
                        '<div class="text-muted" style="font-size:11px;margin-top:4px;">' . $diterimaDus . ' dus sudah diterima</div>';
                }

                $html = '<span class="label label-default">' . $draftDus . ' draft</span> ' .
                    '<span class="label label-primary">' . $dikirimDus . ' dikirim</span>';

                if ($diterimaDus > 0) {
                    $html .= ' <span class="label label-success">' . $diterimaDus . ' diterima</span>';
                }

                return $html;
            })
            ->addColumn('action', function ($row) {
                $dus = $row->sekunderJob ? $row->sekunderJob->boxes->count() : 0;
                $canView = auth()->user()->can('ppic.sekunder-label.view');
                $canEdit = auth()->user()->can('ppic.sekunder-label.edit');
                $canDelete = auth()->user()->can('ppic.sekunder-label.delete');
                $canPrint = auth()->user()->can('ppic.sekunder-label.print');

                if (!$canView && !$canEdit && !$canDelete && !$canPrint) {
                    return '-';
                }

                $html = '<div class="btn-group">';
                $html .= '<button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                $html .= '<i class="fa fa-gear"></i> Aksi <span class="caret"></span></button>';
                $html .= '<ul class="dropdown-menu dropdown-menu-right">';
                if ($canView) {
                    $html .= '<li><a href="' . route('ppic.sekunder-label.show', $row->id) . '"><i class="fa fa-eye"></i> Detail</a></li>';
                }
                if ($canPrint) {
                    $html .= '<li><a href="' . route('ppic.sekunder-label.print-label', $row->id) . '" target="_blank"><i class="fa fa-print"></i> Print Label</a></li>';
                }
                if ($canEdit) {
                    $html .= '<li><a href="' . route('ppic.sekunder-label.edit', $row->id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                }
                if ($canDelete) {
                    $html .= '<li class="divider"></li>';
                    $html .= '<li><a href="#" class="btn-delete-label" data-delete-url="' . route('ppic.sekunder-label.destroy', $row->id) . '" data-batch="' . e($row->batch_no) . '" data-dus="' . $dus . '"><i class="fa fa-trash text-danger"></i> <span class="text-danger">Hapus</span></a></li>';
                }
                $html .= '</ul></div>';
                return $html;
            })
            ->rawColumns(['batch_no', 'produk', 'qty_dikerjakan', 'label_dus', 'status_gudang', 'action'])
            ->make(true);
    }

    /**
     * Halaman create: operator input no batch -> data label terisi otomatis -> generate & simpan.
     */
    public function create(Request $request)
    {
        $batchNo = trim((string) $request->get('batch_no', ''));

        $page = 'PPIC - Sekunder Label';
        $pageTitle = 'Buat Label Sekunder';

        return view('pages.admin.ppic.sekunder-label.create', compact(
            'page', 'pageTitle', 'batchNo'
        ));
    }

    /**
     * Detail label per batch: daftar dus + kirim ke GPJ + print.
     * Non-AJAX: tampilkan view. AJAX (DataTables): balas data tabel Label Dus.
     */
    public function show(Request $request, $itemId)
    {
        if ($request->ajax() || $request->expectsJson() || $request->input('draw')) {
            return $this->showData($request, $itemId);
        }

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
     * Data serverSide Yajra DataTables untuk tabel Label Dus (halaman detail).
     */
    protected function showData(Request $request, $itemId)
    {
        $item = ProductionItem::with('sekunderJob')->findOrFail($itemId);
        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder, 404, 'Belum ada label untuk batch ini.');

        $query = SekunderBox::where('sekunder_job_id', $sekunder->id);

        if ($request->filled('search.value')) {
            $keyword = $request->input('search.value');
            $query->where(function ($q) use ($keyword) {
                $q->where('id_dus', 'like', "%{$keyword}%")
                    ->orWhere('no_dus', 'like', "%{$keyword}%")
                    ->orWhere('status_gudang', 'like', "%{$keyword}%");
            });
        }

        return DataTables::of($query)
            ->addColumn('check', function ($row) {
                $status = e($row->status_gudang);
                $title = $row->status_gudang === 'draft'
                    ? 'Pilih dus'
                    : 'Sudah dikirim ke Gudang Produk Jadi — tetap bisa dipilih untuk print';

                return '<div class="dus-check" title="' . $title . '"><input type="checkbox" class="box-check" value="' . $row->id . '" data-status="' . $status . '"><label></label></div>';
            })
            ->setRowClass(function ($row) {
                return $row->status_gudang === 'draft' ? '' : 'row-sent';
            })
            ->editColumn('id_dus', function ($row) {
                return '<strong>' . e($row->id_dus) . '</strong>';
            })
            ->editColumn('qty_dus', function ($row) {
                return number_format((float) $row->qty_dus, 0, ',', '.') . ' pcs';
            })
            ->editColumn('status_gudang', function ($row) {
                if ($row->status_gudang === 'draft') {
                    return '<span class="label label-default">Draft</span>';
                }
                if ($row->status_gudang === 'dikirim') {
                    return '<span class="label label-primary">Dikirim</span>';
                }
                return '<span class="label label-info">' . e($row->status_gudang) . '</span>';
            })
            ->rawColumns(['check', 'id_dus', 'qty_dus', 'status_gudang'])
            ->make(true);
    }

    /**
     * Detail dus hasil scan QR (portal): /portal/ppic/sekunder-label/dus/{uuid}.
     * Isi sama dengan halaman lama scan/detail — info box, stok GPJ, aksi QC & Gudang.
     */
    public function showDus($uuid)
    {
        $box = SekunderBox::with([
            'productionItem.production.product.brand',
            'productionItem.production.uom',
            'sekunderJob',
            'creator',
        ])->where('uuid', $uuid)->firstOrFail();

        $user = auth()->user();
        $canQc = $user && ($user->can('qc.process') || $user->can('ppic.produksi.update'));
        $canGudangTerima = $user && $user->can('gudang-pj.receiving.receive');
        $canGudangKeluar = $user && $user->can('gudang-pj.release');
        $canGudang = $canGudangTerima || $canGudangKeluar;

        $stocks = Stock::where('item_type', 'FinishGoodItem')
            ->where('item_id', $box->production_item_id)
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->get(['id', 'batch_number', 'qty_available', 'qty_total', 'status_qc']);

        $batchBoxes = SekunderBox::where('production_item_id', $box->production_item_id)
            ->get(['id', 'status_gudang']);
        $batchTotal = $batchBoxes->count();
        $batchTerkirim = $batchBoxes->where('status_gudang', '!=', 'draft')->count();
        $batchDraft = $batchBoxes->where('status_gudang', 'draft')->count();

        $page = 'PPIC - Sekunder Label';
        $pageTitle = 'Detail Dus - ' . ($box->id_dus ?? 'Dus');

        return view('pages.admin.ppic.sekunder-label.dus', compact(
            'box', 'canQc', 'canGudang', 'canGudangTerima', 'canGudangKeluar', 'stocks', 'page', 'pageTitle',
            'batchTotal', 'batchTerkirim', 'batchDraft'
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
            'brand_product' => trim(($item->production?->product?->brand?->brand_name ?? '') . ' ' . ($item->production?->product?->name ?? '-')),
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
        // Sisa kirim dihitung dari label dus (bukan stok GPJ) agar penyesuaian
        // stok manual di gudang tidak mengubah kuota kirim PPIC.
        $alreadySent = (float) SekunderBox::where('production_item_id', $item->id)
            ->whereIn('status_gudang', ['dikirim', 'diterima', 'dikeluarkan'])
            ->sum('qty_dus');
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
    public function destroy(Request $request, $itemId)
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

            if ($request->ajax() || $request->expectsJson()) {
                return response()->json(['success' => true, 'message' => "Label batch {$item->batch_no} berhasil dihapus ({$deleted} dus)."]);
            }

            return redirect()->route('ppic.sekunder-label.index')
                ->with('success', "Label batch {$item->batch_no} berhasil dihapus ({$deleted} dus).");
        } catch (\Exception $e) {
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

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

        $companyLogos = Company::query()
            ->whereNotNull('logo_path')
            ->pluck('logo_path', 'code')
            ->all();

        $pdf = new \App\Fpdf\SekunderLabelFpdf($boxes, $companyLogos);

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
        $terkirimBoxes = $boxes->where('status_gudang', '!=', 'draft');
        $terkirimDus = $terkirimBoxes->count();
        $terkirimQty = (float) $terkirimBoxes->sum('qty_dus');
        $draftBoxes = $boxes->where('status_gudang', 'draft');
        $qtyDikerjakan = (float) ($sekunder?->qty_dikerjakan ?? 0);
        $sampleValue = (int) preg_replace('/[^0-9]/', '', $sekunder?->sample_pertinggal ?? '0');

        return [
            'labeled_dus' => $boxes->count(),
            'labeled_qty' => $labeledQty,
            'terkirim_dus' => $terkirimDus,
            'terkirim_qty' => $terkirimQty,
            'draft_dus' => $draftBoxes->count(),
            'draft_qty' => (float) $draftBoxes->sum('qty_dus'),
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
