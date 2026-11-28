<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ProductionItem;
use App\Models\SekunderBox;
use App\Models\SekunderJob;
use App\Models\Stock;
use App\Services\SekunderBoxMergeService;
use App\Services\SekunderBoxStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

/**
 * Halaman ringkas "Sekunder Label" untuk operator sekunder.
 * Alur: input no batch -> data label terisi otomatis -> generate & simpan label dus
 * -> kirim ke Gudang Produk Jadi (warehouse_status draft -> dikirim, sama seperti alur sekunder).
 */
class SekunderLabelController extends Controller
{
    public function __construct(
        private SekunderBoxStockService $sekunderStock,
        private SekunderBoxMergeService $sekunderMerge,
    ) {}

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
            'sekunderJob.boxes' => fn($q) => $q->orderBy('box_number'),
        ])
            ->whereHas('sekunderJob.boxes')
            ->orderByRaw("(
                SELECT COUNT(*)
                FROM t_sekunder_boxes b
                JOIN t_sekunder j ON j.id = b.secondary_job_id
                WHERE j.production_item_id = t_production_items.id
                  AND b.warehouse_status IN ('draft', 'dikirim', 'dikembalikan')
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
                $qty = (float) $boxes->sum('total_units');
                return '<strong>' . $dus . '</strong> dus / ' . number_format($qty, 0, ',', '.') . ' pcs';
            })
            ->addColumn('warehouse_status', function ($row) {
                $boxes = $row->sekunderJob ? $row->sekunderJob->boxes : collect();
                $total = $boxes->count();
                $draftDus = $boxes->where('warehouse_status', 'draft')->count();
                $dikirimDus = $boxes->where('warehouse_status', 'dikirim')->count();
                $diterimaDus = $boxes->whereIn('warehouse_status', ['diterima', 'dikeluarkan'])->count();
                $returnedDus = $boxes->where('warehouse_status', 'dikembalikan')->count();

                // Semua dus sudah selesai (tidak ada draft / dikirim / return).
                if ($total > 0 && $draftDus === 0 && $dikirimDus === 0 && $returnedDus === 0) {
                    return '<span class="label label-success"><i class="fa fa-check"></i> Diterima Gudang</span>' .
                        '<div class="text-muted" style="font-size:11px;margin-top:4px;">' . $diterimaDus . ' dus sudah diterima</div>';
                }

                $html = '<span class="label label-default">' . $draftDus . ' draft</span> ' .
                    '<span class="label label-primary">' . $dikirimDus . ' dikirim</span>';

                if ($diterimaDus > 0) {
                    $html .= ' <span class="label label-success">' . $diterimaDus . ' diterima</span>';
                }
                if ($returnedDus > 0) {
                    $html .= ' <span class="label label-warning">' . $returnedDus . ' return</span>';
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
            ->rawColumns(['batch_no', 'produk', 'qty_dikerjakan', 'label_dus', 'warehouse_status', 'action'])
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
            'sekunderJob.boxes' => fn($q) => $q->orderBy('box_number'),
        ])->findOrFail($itemId);

        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder || $sekunder->boxes->isEmpty(), 404, 'Belum ada label untuk batch ini.');
        $boxes = $sekunder->boxes->sortBy('box_number')->values();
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

        $query = SekunderBox::where('secondary_job_id', $sekunder->id);

        if ($request->filled('search.value')) {
            $keyword = $request->input('search.value');
            $query->where(function ($q) use ($keyword) {
                $q->where('box_code', 'like', "%{$keyword}%")
                    ->orWhere('box_number', 'like', "%{$keyword}%")
                    ->orWhere('warehouse_status', 'like', "%{$keyword}%");
            });
        }

        // Jika stok batch sudah ada di GPJ, dus yang masih dikirim seharusnya
        // diretur dari GPJ, bukan ditarik kembali oleh PPIC.
        $sampleBox = (clone $query)->first();
        $batchStock = $sampleBox ? $this->sekunderStock->findStockForBox($sampleBox) : null;
        $hasStockForBatch = $batchStock && (float) $batchStock->qty_available > 0;

        return DataTables::of($query)
            ->addColumn('check', function ($row) {
                $status = e($row->warehouse_status);
                $title = match ($row->warehouse_status) {
                    'draft' => 'Pilih dus',
                    'dikembalikan' => 'Dus Return — print ulang bila qty berubah, lalu centang untuk kirim ulang',
                    default => 'Sudah dikirim ke Gudang Produk Jadi — tetap bisa dipilih untuk print',
                };

                return '<div class="dus-check" title="' . $title . '"><input type="checkbox" class="box-check" value="' . $row->id . '" data-status="' . $status . '" data-needs-reprint="' . ($row->needs_reprint ? '1' : '0') . '"><label></label></div>';
            })
            ->setRowClass(function ($row) {
                if ($row->warehouse_status === 'dikembalikan') {
                    return 'row-returned';
                }

                return $row->warehouse_status === 'draft' ? '' : 'row-sent';
            })
            ->editColumn('box_code', function ($row) {
                $html = '<strong>' . e($row->box_code) . '</strong>';
                if ($row->needs_reprint) {
                    $html .= ' <span class="label label-danger" title="Qty berubah, wajib print ulang">Print ulang</span>';
                }

                return $html;
            })
            ->editColumn('total_units', function ($row) {
                return number_format((float) $row->total_units, 0, ',', '.') . ' pcs';
            })
            ->addColumn('packaging', function ($row) {
                return '<span class="text-muted" style="font-size:12px;">' . e($row->packaging_summary) . '</span>';
            })
            ->editColumn('warehouse_status', function ($row) {
                if ($row->warehouse_status === 'draft') {
                    return '<span class="label label-default">Draft</span>';
                }
                if ($row->warehouse_status === 'dikirim') {
                    return '<span class="label label-primary">Dikirim</span>';
                }
                if ($row->warehouse_status === 'dikembalikan') {
                    return '<span class="label label-warning">Return</span>';
                }
                if ($row->warehouse_status === 'dikeluarkan') {
                    return '<span class="label label-danger">Dikeluarkan</span>';
                }

                return '<span class="label label-success">Diterima</span>';
            })
            ->addColumn('action', function ($row) use ($hasStockForBatch) {
                if ($row->warehouse_status === 'dikirim' && !$row->stock_id && !$hasStockForBatch && auth()->user()->can('ppic.sekunder-label.edit')) {
                    return '<button type="button" class="btn btn-warning btn-xs btn-tarik-kembali" ' .
                        'data-url="' . route('ppic.sekunder-label.tarik-kembali', $row->id) . '" ' .
                        'data-dus="' . e($row->box_code) . '"><i class="fa fa-reply"></i> Tarik Kembali</button>';
                }

                return '-';
            })
            ->rawColumns(['check', 'box_code', 'total_units', 'packaging', 'warehouse_status', 'action'])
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
        $canPpicEdit = $user && $user->can('ppic.sekunder-label.edit');
        $canGudang = $canGudangTerima || $canGudangKeluar;

        $productId = optional(optional($box->productionItem)->production)->product_id;
        $stocks = Stock::where('item_type', 'FinishGoodItem')
            ->where('item_id', $productId)
            ->where('batch_number', $box->batch_number)
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->get(['id', 'batch_number', 'qty_available', 'qty_total', 'status_qc']);
        $stockForBox = $this->sekunderStock->findStockForBox($box);

        $batchBoxes = SekunderBox::where('production_item_id', $box->production_item_id)
            ->get(['id', 'warehouse_status']);
        $batchTotal = $batchBoxes->count();
        $batchTerkirim = $batchBoxes->whereIn('warehouse_status', ['dikirim', 'diterima', 'dikeluarkan'])->count();
        $batchDraft = $batchBoxes->where('warehouse_status', 'draft')->count();
        $batchReturned = $batchBoxes->where('warehouse_status', 'dikembalikan')->count();

        $page = 'PPIC - Sekunder Label';
        $pageTitle = 'Detail Dus - ' . ($box->box_code ?? 'Dus');

        return view('pages.admin.ppic.sekunder-label.dus', compact(
            'box', 'canQc', 'canGudang', 'canGudangTerima', 'canGudangKeluar', 'canPpicEdit', 'stocks', 'stockForBox', 'page', 'pageTitle',
            'batchTotal', 'batchTerkirim', 'batchDraft', 'batchReturned'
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
            'sekunderJob.boxes' => fn($q) => $q->orderBy('box_number'),
        ])->findOrFail($itemId);

        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder || $sekunder->boxes->isEmpty(), 404, 'Belum ada label untuk batch ini.');
        $boxes = $sekunder->boxes->sortBy('box_number')->values();
        $stats = $this->buildStats($item, $sekunder, $boxes);
        $nextNo = ((int) $boxes->max('box_number')) + 1;

        $page = 'PPIC - Sekunder Label';
        $pageTitle = 'Edit Label - ' . $item->batch_no;

        return view('pages.admin.ppic.sekunder-label.edit', compact(
            'page', 'pageTitle', 'item', 'sekunder', 'boxes', 'stats', 'nextNo'
        ));
    }

    /**
     * Update label per batch:
     * - qty_dikerjakan / qty_per_dus boleh naik (untuk penambahan qty),
     * - qty dus Draft dan dus Return boleh diubah,
     * - dus Return yang qty-nya berubah wajib print ulang sebelum dikirim,
     * - dus yang sudah dikirim/diterima/dikeluarkan dikunci.
     */
    public function update(Request $request, $itemId)
    {
        $request->validate([
            'qty_dikerjakan' => 'nullable|integer|min:0',
            'qty_per_dus' => 'nullable|integer|min:1',
            'boxes' => 'nullable|array',
            'boxes.*.id' => 'required|integer|exists:t_sekunder_boxes,id',
            'boxes.*.total_units' => 'nullable|numeric|min:0.01',
            'boxes.*.packaging_type' => 'nullable|in:direct,inner_box',
            'boxes.*.units_per_inner_box' => 'nullable|integer|min:1',
            'boxes.*.inner_box_quantity' => 'nullable|integer|min:1',
        ]);

        $item = ProductionItem::with('sekunderJob')->findOrFail($itemId);
        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder, 404);

        try {
            DB::transaction(function () use ($request, $sekunder) {
                $locked = SekunderJob::lockForUpdate()->findOrFail($sekunder->id);

                $qtyDikerjakan = $request->filled('qty_dikerjakan')
                    ? (int) $request->qty_dikerjakan
                    : (int) ($locked->qty_dikerjakan ?? 0);
                $qtyPerDus = $request->filled('qty_per_dus')
                    ? (int) $request->qty_per_dus
                    : (int) ($locked->qty_per_dus ?? 0);

                $rows = (array) $request->input('boxes', []);
                $prepared = [];
                $maxInnerTotal = 0.0;

                foreach ($rows as $row) {
                    $box = SekunderBox::lockForUpdate()->findOrFail($row['id']);
                    if ((int) $box->production_item_id !== (int) $locked->production_item_id) {
                        throw new \Exception("Dus {$box->box_code} bukan milik batch ini.");
                    }
                    if (!in_array($box->warehouse_status, ['draft', 'dikembalikan'], true)) {
                        throw new \Exception("Dus {$box->box_code} sudah {$box->warehouse_status}, tidak bisa diubah.");
                    }

                    $fallbackQty = (float) $box->total_units;
                    $submittedQty = $row['total_units'] ?? null;
                    if ($submittedQty === '' || $submittedQty === null) {
                        $submittedQty = $fallbackQty;
                    }
                    $attrs = SekunderBox::packagingAttributes(
                        (string) ($row['packaging_type'] ?? $box->packaging_type ?? 'direct'),
                        $row['units_per_inner_box'] ?? null,
                        $row['inner_box_quantity'] ?? null,
                        $submittedQty
                    );

                    if (
                        $attrs['packaging_type'] === 'direct'
                        && $qtyPerDus > 0
                        && $attrs['total_units'] > $qtyPerDus + 0.005
                    ) {
                        throw new \Exception(
                            "Total units dus {$box->box_code} tidak boleh melebihi Qty per Dus ({$qtyPerDus} pcs)."
                        );
                    }

                    if ($attrs['packaging_type'] === 'inner_box') {
                        $maxInnerTotal = max($maxInnerTotal, (float) $attrs['total_units']);
                    }

                    $prepared[] = [
                        'box' => $box,
                        'old_qty' => $fallbackQty,
                        'attrs' => $attrs,
                    ];
                }

                $effectiveQtyPerDus = max($qtyPerDus, (int) ceil($maxInnerTotal));
                $returnedAddedQty = 0;

                foreach ($prepared as $row) {
                    /** @var SekunderBox $box */
                    $box = $row['box'];
                    $attrs = $row['attrs'];
                    $oldQty = (float) $row['old_qty'];
                    $newQty = (float) $attrs['total_units'];
                    $packagingChanged = $this->packagingChanged($box, $attrs);

                    if (
                        $box->warehouse_status === 'dikembalikan'
                        && (abs($newQty - $oldQty) > 0.005 || $packagingChanged)
                    ) {
                        $box->needs_reprint = true;
                        $returnedAddedQty += max(0, $newQty - $oldQty);
                    }

                    $box->fill($attrs);
                    $box->updated_by = Auth::id();
                    $box->save();
                }

                $labeledQty = (float) SekunderBox::where('secondary_job_id', $locked->id)->sum('total_units');

                // Qty yang ditambahkan lewat edit dus Return otomatis menambah
                // qty_dikerjakan, supaya PPIC tidak perlu menghitung manual.
                if ($returnedAddedQty > 0) {
                    $qtyDikerjakan = max($qtyDikerjakan, (int) ceil((float) ($locked->qty_dikerjakan ?? 0) + $returnedAddedQty));
                }

                if ($labeledQty > $qtyDikerjakan) {
                    throw new \Exception('Total qty label (' . number_format($labeledQty, 0, ',', '.') . ' pcs) melebihi Qty Dikerjakan (' . number_format($qtyDikerjakan, 0, ',', '.') . ' pcs). Naikkan dulu Qty Dikerjakan.');
                }

                $locked->qty_dikerjakan = $qtyDikerjakan;
                if ($qtyPerDus > 0) {
                    $locked->qty_per_dus = $effectiveQtyPerDus;
                }
                $locked->updated_by = Auth::id();
                $locked->save();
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
            'sekunderJob.boxes' => fn($q) => $q->orderBy('box_number'),
        ])
            ->where('batch_no', $batchNo)
            ->orderByDesc('id')
            ->first();

        if (!$item) {
            return response()->json(['success' => false, 'message' => "Batch '{$batchNo}' tidak ditemukan."], 404);
        }

        $sekunder = $item->sekunderJob;
        $boxes = $sekunder ? $sekunder->boxes->sortBy('box_number')->values() : collect();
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
                'box_code' => $b->box_code,
                'box_number' => $b->box_number,
                'total_units' => (float) $b->total_units,
                'packaging_type' => $b->packaging_type,
                'units_per_inner_box' => $b->units_per_inner_box,
                'inner_box_quantity' => $b->inner_box_quantity,
                'qc_status' => $b->qc_status,
                'warehouse_status' => $b->warehouse_status,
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
            'remarks' => 'nullable|string|max:255',
            'labels' => 'nullable',
        ]);

        $item = ProductionItem::with(['production.product.brand', 'production.uom', 'sekunderJob'])
            ->findOrFail($request->item_id);

        $labels = $request->input('labels', []);
        if (is_string($labels)) {
            $labels = json_decode($labels, true) ?? [];
        }

        $perDus = max(1, (int) $request->qty_per_dus);
        $defaultRemarks = $request->input('remarks');

        // Jika frontend hanya kirim qty_label + qty_per_dus, generate rincian di server.
        if (empty($labels)) {
            $qtyLabel = (float) $request->qty_label;
            $jumlah = (int) ceil($qtyLabel / $perDus);
            $sisa = $qtyLabel - (($jumlah - 1) * $perDus);
            for ($i = 0; $i < $jumlah; $i++) {
                $labels[] = [
                    'total_units' => ($i === $jumlah - 1) ? $sisa : $perDus,
                    'packaging_type' => 'direct',
                    'remarks' => $defaultRemarks,
                ];
            }
        }

        try {
            $normalizedLabels = [];
            $newQty = 0.0;
            $maxInnerTotal = 0.0;

            foreach ((array) $labels as $label) {
                if (!is_array($label)) {
                    throw new \Exception('Format label tidak valid.');
                }

                $type = (string) ($label['packaging_type'] ?? 'direct');
                $totalUnits = $label['total_units'] ?? null;
                if ($totalUnits === '' || $totalUnits === null) {
                    $totalUnits = $type === 'inner_box' ? null : $perDus;
                }
                $attrs = SekunderBox::packagingAttributes(
                    $type,
                    $label['units_per_inner_box'] ?? null,
                    $label['inner_box_quantity'] ?? null,
                    $totalUnits
                );

                if (
                    $attrs['packaging_type'] === 'direct'
                    && $attrs['total_units'] > $perDus + 0.005
                ) {
                    throw new \Exception(
                        "Qty per dus tidak boleh melebihi {$perDus} pcs. Gunakan inner box untuk komposisi yang lebih besar."
                    );
                }

                if ($attrs['packaging_type'] === 'inner_box') {
                    $maxInnerTotal = max($maxInnerTotal, (float) $attrs['total_units']);
                }

                $requestedNo = (int) ($label['box_number'] ?? 0);
                $normalizedLabels[] = [
                    'attrs' => $attrs,
                    'box_number' => $requestedNo > 0 ? $requestedNo : null,
                    'box_code' => trim((string) ($label['box_code'] ?? '')),
                    'remarks' => $label['remarks'] ?? $defaultRemarks,
                ];
                $newQty += (float) $attrs['total_units'];
            }

            if ($newQty < 1) {
                throw new \Exception('Qty label tidak valid.');
            }

            $effectiveQtyPerDus = max($perDus, (int) ceil($maxInnerTotal));
            $saved = DB::transaction(function () use ($item, $normalizedLabels, $newQty, $effectiveQtyPerDus) {
                $sekunder = $item->sekunderJob;
                if (!$sekunder) {
                    $sekunder = SekunderJob::create([
                        'production_item_id' => $item->id,
                        'filling_id' => $item->filling?->id,
                        'status' => 'proses',
                        'tanggal_mulai' => now(),
                        'qty_per_dus' => $effectiveQtyPerDus,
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
                    $labeledQty = (float) $sekunder->boxes()->sum('total_units');
                    $needTotal = $labeledQty + $newQty;
                    $update = ['updated_by' => Auth::id()];
                    if ((float) ($sekunder->qty_dikerjakan ?? 0) < $needTotal) {
                        $update['qty_dikerjakan'] = (int) ceil($needTotal);
                    }
                    if ((int) ($sekunder->qty_per_dus ?? 0) < $effectiveQtyPerDus) {
                        $update['qty_per_dus'] = $effectiveQtyPerDus;
                    }
                    if (in_array($sekunder->status, ['draft', 'pending'], true)) {
                        $update['status'] = 'proses';
                    }
                    $sekunder->update($update);
                }

                $sekunder->refresh();
                $labeledQty = (float) $sekunder->boxes()->sum('total_units');
                $qtyDikerjakan = (float) ($sekunder->qty_dikerjakan ?? 0);
                if ($labeledQty + $newQty > $qtyDikerjakan) {
                    throw new \Exception('Qty label melebihi Total Qty Dikerjakan. Sisa: ' . number_format(max(0, $qtyDikerjakan - $labeledQty), 0, ',', '.') . ' pcs.');
                }

                $lastBox = $sekunder->boxes()->latest('box_number')->first();
                $nextNo = $lastBox ? ((int) $lastBox->box_number + 1) : 1;
                $usedNumbers = $sekunder->boxes()->pluck('box_number')->map(fn ($n) => (int) $n)->all();
                $usedCodes = $sekunder->boxes()->pluck('box_code')->all();
                $idDusPrefix = preg_replace('/[^A-Za-z0-9]/', '', $item->batch_no ?? '');
                $namaProduk = $this->produkLabel($item);

                $result = [];
                foreach ($normalizedLabels as $label) {
                    $no = $label['box_number'];

                    if ($no === null) {
                        while (in_array($nextNo, $usedNumbers, true)) {
                            $nextNo++;
                        }
                        $no = $nextNo;
                    } elseif (in_array($no, $usedNumbers, true)) {
                        throw new \Exception("No dus {$no} sudah digunakan pada batch ini.");
                    }

                    $code = $label['box_code'];
                    if ($code !== '') {
                        if (mb_strlen($code) > 20) {
                            throw new \Exception('Kode dus maksimal 20 karakter.');
                        }
                        if (in_array($code, $usedCodes, true) || SekunderBox::where('box_code', $code)->exists()) {
                            throw new \Exception("Kode dus {$code} sudah digunakan.");
                        }
                    } else {
                        do {
                            $suffix = '-' . date('dmy') . '-' . str_pad((string) $no, 3, '0', STR_PAD_LEFT);
                            $code = substr($idDusPrefix, 0, max(0, 20 - strlen($suffix))) . $suffix;

                            if (in_array($code, $usedCodes, true) || SekunderBox::where('box_code', $code)->exists()) {
                                $no++;
                                while (in_array($no, $usedNumbers, true)) {
                                    $no++;
                                }
                            } else {
                                break;
                            }
                        } while (true);
                    }

                    $usedNumbers[] = $no;
                    $usedCodes[] = $code;
                    $nextNo = max($nextNo, $no + 1);

                    $result[] = SekunderBox::create([
                        'secondary_job_id' => $sekunder->id,
                        'production_item_id' => $item->id,
                        'box_code' => $code,
                        'batch_number' => $item->batch_no ?? '-',
                        'product_name' => $namaProduk,
                        'packaging_type' => $label['attrs']['packaging_type'],
                        'units_per_inner_box' => $label['attrs']['units_per_inner_box'],
                        'inner_box_quantity' => $label['attrs']['inner_box_quantity'],
                        'total_units' => $label['attrs']['total_units'],
                        'outgoing_quantity' => 0,
                        'box_number' => $no,
                        'remarks' => $label['remarks'],
                        'qc_status' => 'check_qc',
                        'warehouse_status' => 'draft',
                        'created_by' => Auth::id(),
                        'updated_by' => Auth::id(),
                    ]);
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
            ->whereIn('warehouse_status', ['draft', 'dikembalikan'])
            ->get();

        if ($boxes->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Tidak ada label yang dapat dikirim (hanya status Draft/Return).'], 422);
        }

        $needsReprint = $boxes->filter(fn($box) => (bool) $box->needs_reprint);
        if ($needsReprint->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Dus berikut wajib dicetak ulang karena qty berubah: ' .
                    $needsReprint->pluck('box_code')->implode(', ') .
                    '. Print ulang dulu, lalu kirim lagi.',
            ], 422);
        }

        $selectedQty = (float) $boxes->sum('total_units');
        // Dus Return adalah label yang sudah pernah dikirim. Kirim ulang tidak
        // boleh terhambat oleh sisa kuota label baru, apalagi jika data lama
        // sudah over-label. Qty tambahan hasil edit sudah masuk qty_dikerjakan.
        $returnedQty = (float) $boxes->where('warehouse_status', 'dikembalikan')->sum('total_units');
        $newLabelQty = max(0, $selectedQty - $returnedQty);

        $sampleValue = (int) preg_replace('/[^0-9]/', '', $sekunder->sample_pertinggal ?? '0');
        $maxTotal = (float) $sekunder->qty_dikerjakan - $sampleValue;
        // Sisa kirim dihitung dari label dus (bukan stok GPJ) agar penyesuaian
        // stok manual di gudang tidak mengubah kuota kirim PPIC.
        $alreadySent = (float) SekunderBox::where('production_item_id', $item->id)
            ->whereIn('warehouse_status', ['dikirim', 'diterima', 'dikeluarkan'])
            ->sum('total_units');
        $remaining = $maxTotal - $alreadySent;

        if ($newLabelQty > $remaining) {
            return response()->json([
                'success' => false,
                'message' => 'Qty label baru melebihi sisa kirim (' . number_format(max(0, $remaining), 0, ',', '.') . ' pcs).',
            ], 422);
        }

        SekunderBox::whereIn('id', $boxes->pluck('id'))->update([
            'warehouse_status' => 'dikirim',
            'stock_id'      => null,
            'updated_by'    => Auth::id(),
        ]);

        return response()->json(['success' => true, 'message' => count($boxes) . ' label dus berhasil dikirim ke Gudang Produk Jadi.']);
    }

    /**
     * Tarik kembali dus yang masih dikirim dan belum diterima gudang.
     * Setelah ditarik, dus kembali Draft sehingga GPJ tidak bisa menerimanya.
     */
    public function tarikKembali(Request $request, SekunderBox $box)
    {
        abort_unless(auth()->user()->can('ppic.sekunder-label.edit'), 403);

        try {
            DB::transaction(function () use ($box) {
                $locked = SekunderBox::lockForUpdate()->findOrFail($box->id);

                if ($locked->warehouse_status !== 'dikirim') {
                    throw new \Exception(
                        'Dus ' . ($locked->box_code ?? $locked->box_number) .
                        ' tidak bisa ditarik karena statusnya ' . $locked->warehouse_status_label . '.'
                    );
                }

                if ($locked->stock_id) {
                    throw new \Exception('Dus sudah tercatat di stok GPJ. Gunakan Retur dari Gudang Produk Jadi.');
                }

                // Sesuai alur: dus yang stoknya sudah ada di GPJ harus diretur
                // lewat Gudang Produk Jadi, bukan ditarik kembali oleh PPIC.
                $existingStock = $this->sekunderStock->findStockForBox($locked);
                if ($existingStock && (float) $existingStock->qty_available > 0) {
                    throw new \Exception(
                        'Stok batch ini sudah ada di GPJ. Gunakan Retur dari Gudang Produk Jadi, bukan Tarik Kembali.'
                    );
                }

                $locked->warehouse_status = 'draft';
                $locked->remarks = trim(
                    ($locked->remarks ? $locked->remarks . "\n" : '') .
                    '[Tarik Kembali] ' . now()->format('d/m/Y H:i') . ' oleh ' . (Auth::user()?->name ?? 'PPIC')
                );
                $locked->updated_by = Auth::id();
                $locked->save();
            });

            $message = 'Dus ' . ($box->box_code ?? $box->box_number) . ' berhasil ditarik kembali ke Draft.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $message]);
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Gabungkan beberapa dus menjadi satu dus target (nomor dus terkecil).
     */
    public function mergeDus(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.sekunder-label.edit'), 403);

        $request->validate([
            'box_ids'   => 'required|array|min:2',
            'box_ids.*' => 'required|integer|exists:t_sekunder_boxes,id',
        ]);

        try {
            $result = $this->sekunderMerge->merge((array) $request->input('box_ids'), Auth::id());
            $box = $result['box'];
            $message = 'Dus ' . ($box->box_code ?? $box->box_number) . ' berhasil digabung menjadi ' .
                fmt_qty($result['total_qty']) . ' pcs. ' .
                count($result['sources']) . ' dus lain dihapus. Print ulang label dus ini sebelum dikirim.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success'   => true,
                    'message'   => $message,
                    'box_id'    => $box->id,
                    'total_qty' => $result['total_qty'],
                ]);
            }

            return redirect()->route('ppic.sekunder-label.edit', $box->production_item_id)
                ->with('success', $message);
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', 'Gagal menggabung dus: ' . $e->getMessage());
        }
    }

    /**
     * Hapus satu dus. Hanya dus Draft/Return yang belum punya pengeluaran.
     */
    public function destroyBox(Request $request, SekunderBox $box)
    {
        abort_unless(auth()->user()->canAny([
            'ppic.sekunder-label.view',
            'ppic.sekunder-label.create',
            'ppic.sekunder-label.edit',
            'ppic.sekunder-label.delete',
        ]), 403);

        try {
            $label = DB::transaction(function () use ($box) {
                $locked = SekunderBox::lockForUpdate()->findOrFail($box->id);
                $label = $locked->box_code ?? $locked->box_number;

                if (!in_array($locked->warehouse_status, ['draft', 'dikembalikan'], true)) {
                    throw new \Exception("Dus {$label} berstatus {$locked->warehouse_status_label}, tidak bisa dihapus.");
                }
                if ((float) $locked->outgoing_quantity > 0 || $locked->stock_id) {
                    throw new \Exception("Dus {$label} sudah tercatat di stok/pengeluaran, tidak bisa dihapus.");
                }

                $deletedQty = (float) $locked->total_units;
                $jobId = $locked->secondary_job_id;
                $locked->delete();

                // Qty Dikerjakan ikut turun sebesar qty dus yang dihapus,
                // tapi tidak di bawah total qty label yang tersisa.
                $job = SekunderJob::lockForUpdate()->find($jobId);
                if ($job) {
                    $labeled = (float) SekunderBox::where('secondary_job_id', $jobId)->sum('total_units');
                    $job->qty_dikerjakan = (int) max($labeled, ceil((float) $job->qty_dikerjakan - $deletedQty));
                    $job->updated_by = Auth::id();
                    $job->save();
                    $qtyDikerjakan = (int) $job->qty_dikerjakan;
                }

                return [$label, $qtyDikerjakan ?? null];
            });

            [$label, $qtyDikerjakan] = $label;
            $message = "Dus {$label} berhasil dihapus.";

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $message, 'qty_dikerjakan' => $qtyDikerjakan]);
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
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
                $sent = SekunderBox::where('secondary_job_id', $sekunder->id)
                    ->where('warehouse_status', '!=', 'draft')
                    ->count();
                if ($sent > 0) {
                    throw new \Exception("Tidak bisa dihapus: {$sent} dus sudah dikirim ke gudang. Penghapusan hanya untuk label yang masih Draft.");
                }

                return SekunderBox::where('secondary_job_id', $sekunder->id)->delete();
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
        $request->validate([
            'template' => ['sometimes', 'in:default,zap'],
        ]);

        $boxIds = $request->input('box_ids', []);
        $query = SekunderBox::with([
            'productionItem.production.product.brand',
            'productionItem.production.uom',
            'productionItem.production.poItems.purchaseOrder.supplier',
        ])->where('production_item_id', $itemId);

        if (!empty($boxIds)) {
            $query->whereIn('id', is_array($boxIds) ? $boxIds : [$boxIds]);
        }

        $boxes = $query->orderBy('box_number')->get();

        if ($boxes->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada label dus yang dipilih.');
        }

        $template = $request->input('template', 'default');
        if ($template === 'zap') {
            $pdf = new \App\Fpdf\LabelZapFpdf($boxes);
        } else {
            $companyLogos = Company::query()
                ->whereNotNull('logo_path')
                ->pluck('logo_path', 'code')
                ->all();
            $pdf = new \App\Fpdf\SekunderLabelFpdf($boxes, $companyLogos);
        }
        $pdfContent = $pdf->build();

        // Tandai sudah dicetak. Ini juga membuka izin kirim ulang untuk dus
        // Return yang qty-nya berubah.
        SekunderBox::whereIn('id', $boxes->pluck('id'))->update([
            'last_printed_at' => now(),
            'needs_reprint'   => false,
            'updated_by'      => Auth::id(),
        ]);

        $filename = $template === 'zap' ? 'label-zap.pdf' : 'label-dus-sekunder.pdf';

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    private function findItem(string $batchNo)
    {
        return ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'filling',
            'sekunderJob.boxes' => fn($q) => $q->orderBy('box_number'),
        ])
            ->where('batch_no', $batchNo)
            ->orderByDesc('id')
            ->first();
    }

    private function packagingChanged(SekunderBox $box, array $attrs): bool
    {
        return (string) ($box->packaging_type ?? 'direct') !== (string) $attrs['packaging_type']
            || (int) ($box->units_per_inner_box ?? 0) !== (int) ($attrs['units_per_inner_box'] ?? 0)
            || (int) ($box->inner_box_quantity ?? 0) !== (int) ($attrs['inner_box_quantity'] ?? 0);
    }

    private function buildStats($item, $sekunder, $boxes): array
    {
        $labeledQty = (float) $boxes->sum('total_units');
        $terkirimBoxes = $boxes->whereIn('warehouse_status', ['dikirim', 'diterima', 'dikeluarkan']);
        $terkirimDus = $terkirimBoxes->count();
        $terkirimQty = (float) $terkirimBoxes->sum('total_units');
        $draftBoxes = $boxes->where('warehouse_status', 'draft');
        $returnedBoxes = $boxes->where('warehouse_status', 'dikembalikan');
        $qtyDikerjakan = (float) ($sekunder?->qty_dikerjakan ?? 0);
        $sampleValue = (int) preg_replace('/[^0-9]/', '', $sekunder?->sample_pertinggal ?? '0');

        return [
            'labeled_dus' => $boxes->count(),
            'labeled_qty' => $labeledQty,
            'terkirim_dus' => $terkirimDus,
            'terkirim_qty' => $terkirimQty,
            'draft_dus' => $draftBoxes->count(),
            'draft_qty' => (float) $draftBoxes->sum('total_units'),
            'returned_dus' => $returnedBoxes->count(),
            'returned_qty' => (float) $returnedBoxes->sum('total_units'),
            'packaging_direct_dus' => $boxes->where('packaging_type', 'direct')->count(),
            'packaging_inner_dus' => $boxes->where('packaging_type', 'inner_box')->count(),
            'packaging_inner_qty' => (float) $boxes->where('packaging_type', 'inner_box')->sum('total_units'),
            'remaining_label' => max(0, $qtyDikerjakan - $labeledQty),
            // Dus Return belum dianggap terkirim, jadi qty-nya bisa dikirim ulang.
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
