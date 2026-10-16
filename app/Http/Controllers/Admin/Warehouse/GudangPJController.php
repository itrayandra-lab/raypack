<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use App\Models\IngredientsTechnical;
use App\Models\ProductionItem;
use App\Models\SekunderBox;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockReserve;
use App\Models\Uom;
use App\Models\Warehouse;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GudangPJController extends Controller
{
    public function __construct(private StockService $stockService) {}

    /**
     * Daftar stok Gudang Produk Jadi dengan filter.
     * Requirements: 1.2, 10.1
     */
    public function index(Request $request)
    {
        // NOTE: Stock::item() dinamis per item_type sehingga tidak aman untuk
        // eager-load koleksi campuran (IngredientsTechnical + FinishGoodItem).
        // Eager-load relasi spesifik agar tidak crash:
        // "Call to undefined relationship [production] on IngredientsTechnical".
        $query = Stock::with([
                'uom',
                'warehouse',
                'qcFinishGoods',
                'ingredientTechnical',
                'productionItem.production.product.brand',
                'productionItem.production.uom',
            ])
            ->byWarehouseCategory('Gudang Produk Jadi')
            ->orderBy('date_in', 'desc');

        if ($request->filled('status_qc')) {
            $query->where('status_qc', $request->status_qc);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date_in', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date_in', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                  // Stok lama manual (IngredientsTechnical)
                  ->orWhereHas('ingredientTechnical', function ($iq) use ($search) {
                      $iq->where('ingredient_name', 'like', "%{$search}%");
                  })
                  // Stok finish-good dari sekunder (ProductionItem)
                  ->orWhereHas('productionItem', function ($iq) use ($search) {
                      $iq->where('batch_no', 'like', "%{$search}%");
                  })
                  ->orWhereHas('productionItem.production.product', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('productionItem.production.product.brand', function ($bq) use ($search) {
                      $bq->where('brand_name', 'like', "%{$search}%");
                  });
            });
        }

        $stocks = $query->paginate(20)->withQueryString();
        $page = 'Gudang Produk Jadi - Stok';

        return view('pages.admin.warehouse.gudang_pj.index', compact('stocks', 'page'));
    }

    /**
     * Form penerimaan produk jadi baru.
     * Requirements: 10.1, 10.2
     */
    public function create()
    {
        $items      = IngredientsTechnical::orderBy('ingredient_name')->get();
        $uoms       = Uom::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('wh_name')->get();
        $page = 'Gudang Produk Jadi - Penerimaan';

        return view('pages.admin.warehouse.gudang_pj.create', compact('items', 'uoms', 'warehouses', 'page'));
    }

    /**
     * Simpan penerimaan produk jadi baru.
     *
     * - batch_number diinput manual oleh user (nomor batch produksi)
     * - Validasi duplikasi batch di Gudang Produk Jadi
     * - Jika duplikat, tampilkan warning dan minta konfirmasi via confirm_duplicate
     * - Buat Stock dan StockMovement langsung via DB::transaction (tidak pakai BatchCodeGenerator)
     * - Set warehouses_category = 'Gudang Produk Jadi' otomatis
     * - status_qc = 'Check QC', qty_available = 0
     *
     * Requirements: 10.1, 10.2, 10.3, 10.4, 10.5
     */
    public function store(Request $request)
    {
        $request->validate([
            'batch_number'     => 'required|string|max:100',
            'item_id'          => 'required|exists:m_ingredients_technical,id',
            'warehouse_id'     => 'required|exists:m_warehouse,id',
            'uom_id'           => 'required|exists:m_uom,id',
            'date_in'          => 'required|date',
            'expiry_date'      => 'nullable|date|after_or_equal:date_in',
            'qty_total'        => 'required|numeric|min:0.001',
            'note'             => 'nullable|string',
            'confirm_duplicate'=> 'nullable|boolean',
        ]);

        $batchNumber = trim($request->batch_number);

        // Cek duplikasi batch_number di Gudang Produk Jadi (Req 10.5)
        $duplicate = Stock::where('batch_number', $batchNumber)
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->exists();

        if ($duplicate && !$request->boolean('confirm_duplicate')) {
            return back()
                ->withInput()
                ->with('warning_duplicate', "Nomor batch produksi '{$batchNumber}' sudah ada di Gudang Produk Jadi. Apakah Anda yakin ingin menyimpan duplikasi ini?");
        }

        $userId = Auth::id();

        try {
            DB::transaction(function () use ($request, $batchNumber, $userId) {
                $dateIn   = Carbon::parse($request->date_in);
                $qtyTotal = (float) $request->qty_total;

                // Buat Stock (Req 10.2, 10.3)
                $stock = Stock::create([
                    'batch_number'        => $batchNumber,
                    'item_type'           => 'IngredientsTechnical',
                    'item_id'             => $request->item_id,
                    'supplier_id'         => null,
                    'warehouse_id'        => $request->warehouse_id,
                    'warehouses_category' => 'Gudang Produk Jadi',
                    'item_category'       => null,
                    'uom_id'              => $request->uom_id,
                    'date_in'             => $dateIn->toDateString(),
                    'expiry_date'         => $request->filled('expiry_date')
                                                ? Carbon::parse($request->expiry_date)->toDateString()
                                                : null,
                    'qty_total'           => $qtyTotal,
                    'qty_available'       => 0,
                    'qty_reserved'        => 0,
                    'status_qc'           => 'Check QC',
                    'po_reference'        => null,
                    'note'                => $request->note,
                    'last_updated'        => now(),
                    'created_by'          => $userId,
                ]);

                // Buat StockMovement 'Masuk' (Req 10.4)
                StockMovement::create([
                    'stock_id'         => $stock->id,
                    'transaction_date' => $dateIn->toDateString(),
                    'batch_number'     => $batchNumber,
                    'movement_type'    => 'Masuk',
                    'qty_change'       => $qtyTotal,
                    'reference_no'     => null,
                    'notes'            => $request->note,
                    'created_by'       => $userId,
                ]);
            });

            return redirect()->route('warehouse.gudang-pj.index')
                ->with('success', "Produk jadi dengan batch '{$batchNumber}' berhasil disimpan.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    /**
     * Form edit stok produk jadi.
     */
    public function edit(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);
        $stock->load('item');
        $uoms       = Uom::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('wh_name')->get();
        $page = 'Gudang Produk Jadi - Edit Stok';
        return view('pages.admin.warehouse.gudang_pj.edit', compact('stock', 'uoms', 'warehouses', 'page'));
    }

    /**
     * Simpan perubahan stok produk jadi.
     */
    public function update(Request $request, Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);

        $request->validate([
            'warehouse_id' => 'required|exists:m_warehouse,id',
            'uom_id'       => 'required|exists:m_uom,id',
            'date_in'      => 'required|date',
            'expiry_date'  => 'nullable|date',
            'qty_total'    => 'required|numeric|min:0',
            'note'         => 'nullable|string',
        ]);

        $stock->update([
            'warehouse_id' => $request->warehouse_id,
            'uom_id'       => $request->uom_id,
            'date_in'      => $request->date_in,
            'expiry_date'  => $request->expiry_date ?: null,
            'qty_total'    => $request->qty_total,
            'note'         => $request->note,
            'last_updated' => now(),
        ]);

        return redirect()->route('warehouse.gudang-pj.show', $stock)
            ->with('success', 'Data stok berhasil diperbarui.');
    }

    /**
     * Hapus stok produk jadi (soft delete) - data tidak benar-benar terhapus.
     */
    public function destroy(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);

        $batchNumber = $stock->batch_number;

        // Soft delete - data tidak benar-benar terhapus, hanya ditandai deleted_at.
        // Movements, reserves, dan COA tetap ada untuk audit trail (sama seperti Gudang BB/BK).
        $stock->delete();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Stok batch {$batchNumber} berhasil dihapus (soft delete).",
            ]);
        }

        return redirect()->route('warehouse.gudang-pj.index')
            ->with('success', "Stok batch {$batchNumber} berhasil dihapus.");
    }

    public function receiving()
    {
        $items = ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'sekunderJob.boxes' => fn($q) => $q->where('status_gudang', 'dikirim'),
            'sekunderJob.boxes.creator',
        ])
            ->whereHas('sekunderJob.boxes', fn($q) => $q->where('status_gudang', 'dikirim'))
            ->orderBy('batch_no')
            ->get();

        $page = 'Gudang Produk Jadi - Penerimaan';
        return view('pages.admin.warehouse.gudang_pj.receiving', compact('items', 'page'));
    }

    public function receivingDetail(ProductionItem $item)
    {
        $boxes = SekunderBox::with('creator')
            ->where('production_item_id', $item->id)
            ->where('status_gudang', 'dikirim')
            ->orderBy('no_dus')
            ->get();

        // Dus terakhir baru saja diterima (terimaBox → back ke sini):
        // alihkan ke daftar penerimaan, bukan 404.
        if ($boxes->isEmpty()) {
            return redirect()->route('warehouse.gudang-pj.receiving')
                ->with('success', "Tidak ada dus batch {$item->batch_no} yang menunggu penerimaan.");
        }

        $page = 'Gudang Produk Jadi - Detail Penerimaan';
        return view('pages.admin.warehouse.gudang_pj.receiving_detail', compact('item', 'boxes', 'page'));
    }

    public function terimaBox(Request $request, SekunderBox $box)
    {
        // Submit ganda / refresh setelah terima: dus sudah tidak berstatus
        // dikirim → alihkan ke daftar, bukan 404.
        if ($box->status_gudang !== 'dikirim') {
            return redirect()->route('warehouse.gudang-pj.receiving')
                ->with('success', 'Dus ' . ($box->id_dus ?? $box->no_dus) . ' sudah diterima sebelumnya.');
        }

        DB::transaction(function () use ($box) {
            $this->createStockFromBox($box);
            $box->update(['status_gudang' => 'diterima', 'updated_by' => Auth::id()]);
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Dus berhasil diterima.']);
        }

        return back()->with('success', 'Dus berhasil diterima.');
    }

    public function terimaBatch(Request $request)
    {
        $request->validate([
            'box_ids'   => 'required|array|min:1',
            'box_ids.*' => 'exists:t_sekunder_boxes,id',
        ]);

        $boxes = SekunderBox::whereIn('id', $request->box_ids)
            ->where('status_gudang', 'dikirim')
            ->get();

        if ($boxes->isEmpty()) {
            return back()->with('error', 'Tidak ada dus yang dapat diterima.');
        }

        DB::transaction(function () use ($boxes) {
            foreach ($boxes as $box) {
                $this->createStockFromBox($box);
                $box->update(['status_gudang' => 'diterima', 'updated_by' => Auth::id()]);
            }
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => count($boxes) . ' dus berhasil diterima.']);
        }

        return redirect()->route('warehouse.gudang-pj.receiving')
            ->with('success', count($boxes) . ' dus berhasil diterima.');
    }

    private function createStockFromBox(SekunderBox $box)
    {
        $warehouse = Warehouse::where('type', 'Finished Goods')->first();
        if (!$warehouse) {
            throw new \Exception('Warehouse Gudang Produk Jadi belum dikonfigurasi.');
        }

        $uomPcs = Uom::where('symbol', 'pcs')->orWhere('name', 'PCS')->first();
        if (!$uomPcs) {
            throw new \Exception('Satuan pcs belum dikonfigurasi.');
        }

        $item = $box->productionItem;

        $existing = Stock::where('item_type', 'FinishGoodItem')
            ->where('item_id', $item->id)
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->where('warehouse_id', $warehouse->id)
            ->where('uom_id', $uomPcs->id)
            ->first();

        $qty = (float) $box->qty_dus;

        if ($existing) {
            $existing->increment('qty_total', $qty);
            $existing->increment('qty_available', $qty);
            $existing->increment('original_qty', $qty);
            $existing->increment('converted_qty', $qty);
            $existing->update(['updated_by' => Auth::id()]);
            $stock = $existing;
        } else {
            $stock = Stock::create([
                'batch_number'        => $item->batch_no,
                'item_type'           => 'FinishGoodItem',
                'item_id'             => $item->id,
                'warehouse_id'        => $warehouse->id,
                'warehouses_category' => 'Gudang Produk Jadi',
                'uom_id'              => $uomPcs->id,
                'original_uom_id'     => $uomPcs->id,
                'original_qty'        => $qty,
                'converted_uom_id'    => $uomPcs->id,
                'converted_qty'       => $qty,
                'date_in'             => now()->toDateString(),
                'expiry_date'         => $item->expired_date,
                'qty_total'           => $qty,
                'qty_available'       => $qty,
                'qty_reserved'        => 0,
                // Finish good langsung release (tanpa QC gudang).
                'status_qc'           => 'Release',
                'note'                => $item->batch_no,
                'created_by'          => Auth::id(),
            ]);
        }

        StockMovement::create([
            'stock_id'         => $stock->id,
            'transaction_date' => now()->toDateString(),
            'batch_number'     => $item->batch_no,
            'movement_type'    => 'Masuk',
            'qty_change'       => $qty,
            'original_uom_id'  => $uomPcs->id,
            'converted_uom_id' => $uomPcs->id,
            'original_qty'     => $qty,
            'converted_qty'    => $qty,
            'reference_no'     => 'SEKUNDER-' . $item->id,
            'notes'            => 'Box: ' . ($box->id_dus ?? $box->no_dus) . ' | ' . $item->batch_no,
            'created_by'       => Auth::id(),
        ]);
    }

    /**
     * Detail stok produk jadi + riwayat StockMovement.
     * Requirements: 10.1
     */
    public function show(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);

        $stock->load(['uom', 'warehouse', 'coa']);

        $movements = $stock->movements()
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $activeReserves = $stock->reserves()
            ->where('status', 'Pending')
            ->with('requester')
            ->get();

        $boxes = ($stock->item_type === 'FinishGoodItem')
            ? SekunderBox::where('production_item_id', $stock->item_id)
                // Hanya dus yang sudah diterima gudang. Dus masih draft (sekunder)
                // atau baru dikirim belum menambah stok, jadi jangan ditampilkan.
                ->where('status_gudang', 'diterima')
                ->whereRaw('qty_dus > qty_keluar')
                ->orderBy('no_dus')
                ->get(['id', 'id_dus', 'no_dus', 'qty_dus', 'qty_keluar', 'status_qc', 'status_gudang', 'keterangan'])
            : collect();

        $page = 'Gudang Produk Jadi - Stok';

        return view('pages.admin.warehouse.gudang_pj.show', compact('stock', 'movements', 'activeReserves', 'boxes', 'page'));
    }

    /**
     * Daftar booking Pending untuk Gudang PJ + form pengeluaran langsung.
     * Requirements: 10.1
     */
    public function pengeluaran(Request $request)
    {
        $reserves = StockReserve::with(['stock.uom', 'stock.ingredientTechnical', 'stock.productionItem.production.product', 'requester'])
            ->whereHas('stock', fn($q) => $q->byWarehouseCategory('Gudang Produk Jadi'))
            ->where('status', 'Pending')
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        $stocks = Stock::with(['uom', 'ingredientTechnical', 'productionItem.production.product'])
            ->byWarehouseCategory('Gudang Produk Jadi')
            ->release()
            ->orderBy('batch_number')
            ->get();

        $page = 'Gudang Produk Jadi - Pengeluaran';

        return view('pages.admin.warehouse.gudang_pj.pengeluaran', compact('reserves', 'stocks', 'page'));
    }

    /**
     * Proses pengeluaran stok produk jadi (dari booking atau langsung).
     * Requirements: 10.1
     */
    public function prosesKeluar(Request $request)
    {
        $request->validate([
            'qty'          => 'required|numeric|min:0.001',
            'reference_no' => 'required|string|max:255',
            'reserve_id'   => 'nullable|exists:t_stock_reserve,id',
            'stock_id'     => 'required_without:reserve_id|exists:t_stock,id',
        ]);

        $userId = Auth::id();

        try {
            if ($request->filled('reserve_id')) {
                $reserve = StockReserve::findOrFail($request->reserve_id);
                $this->stockService->releaseStock(
                    $reserve,
                    (float) $request->qty,
                    $request->reference_no,
                    $userId
                );
            } else {
                $stock = Stock::findOrFail($request->stock_id);
                $this->stockService->directRelease(
                    $stock,
                    (float) $request->qty,
                    $request->reference_no,
                    $userId
                );
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Pengeluaran stok berhasil diproses.']);
            }

            return redirect()->route('warehouse.gudang-pj.pengeluaran')
                ->with('success', 'Pengeluaran stok berhasil diproses.');
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }

    /**
     * Halaman pengeluaran manual per dus.
     * Operator gudang menyebut no dus (mis. "1-4" atau "2,4") lalu tabel dus muncul.
     * Requirements: 10.1
     */
    public function pengeluaranDus(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);
        abort_if($stock->item_type !== 'FinishGoodItem', 404);

        $stock->load(['uom', 'warehouse', 'productionItem.production.product']);

        $productId = $stock->productionItem?->production?->product_id;
        $suratJalans = collect();
        if ($productId) {
            $suratJalans = DeliveryNote::with(['items', 'customer'])
                ->whereIn('status', ['draft', 'released'])
                ->whereHas('items', fn($q) => $q->where('product_id', $productId)
                    ->whereRaw('qty > qty_dispatched'))
                ->orderBy('sj_no')
                ->get()
                ->map(function ($sj) use ($productId) {
                    $item = $sj->items->first(fn($i) => (int) $i->product_id === (int) $productId);
                    return [
                        'id'        => $sj->id,
                        'sj_no'     => $sj->sj_no,
                        'customer'  => $sj->customer?->nama_customer ?? '-',
                        'qty_po'    => (float) $item->qty_po,
                        'qty'       => (float) $item->qty,
                        'qty_sisa'  => max((float) $item->qty - (float) $item->qty_dispatched, 0),
                    ];
                });
        }

        $page = 'Gudang Produk Jadi - Pengeluaran Manual (Dus)';

        return view('pages.admin.warehouse.gudang_pj.keluar_dus', compact('stock', 'page', 'suratJalans'));
    }

    /**
     * Ambil daftar dus yang tersedia untuk pengeluaran manual berdasarkan no dus.
     * Format input: "1-3", "1,3,5", atau kombinasi (sama seperti di sekunder).
     */
    public function getBoxesDus(Request $request, Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);
        abort_if($stock->item_type !== 'FinishGoodItem', 404);

        $request->validate([
            'dus' => 'required|string',
        ]);

        $isAll = strtolower(trim($request->dus)) === 'all';
        $noDusList = $isAll ? [] : $this->parseNoDusInput($request->dus);

        $query = SekunderBox::where('production_item_id', $stock->item_id)
            ->where('status_gudang', 'diterima')
            ->whereRaw('qty_dus > qty_keluar');

        if (!$isAll) {
            $query->whereIn('no_dus', $noDusList);
        }

        $boxes = $query->orderBy('no_dus')->get(['id', 'id_dus', 'no_dus', 'qty_dus', 'qty_keluar']);

        return response()->json([
            'success' => true,
            'boxes'   => $boxes->map(fn ($b) => [
                'id'      => $b->id,
                'id_dus'  => $b->id_dus,
                'no_dus'  => $b->no_dus,
                'qty_dus' => (float) $b->qty_dus,
                'qty_sisa' => $b->qty_sisa,
            ]),
        ]);
    }

    /**
     * Proses pengeluaran manual per dus.
     * - Setiap dus hanya boleh dikeluarkan maksimal sesuai sisa (qty_dus - qty_keluar).
     * - Qty penuh (sama dengan sisa): dus lama lunas, status_gudang menjadi 'dikeluarkan'.
     * - Qty parsial (sebagian): dibuatkan DUS BARU (repacking) sebesar qty keluar
     *   dengan status langsung 'dikeluarkan'; dus lama tetap 'diterima' menyimpan sisa.
     */
    public function prosesKeluarDus(Request $request)
    {
        $request->validate([
            'stock_id'       => 'required|exists:t_stock,id',
            'reference_no'   => 'nullable|string|max:255',
            'surat_jalan_id' => 'nullable|exists:t_delivery_note,id',
            'items'          => 'required|array|min:1',
            'items.*.box_id' => 'required|exists:t_sekunder_boxes,id',
            'items.*.qty'    => 'required|numeric|min:0.001',
        ]);

        $stock = Stock::findOrFail($request->stock_id);
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);
        abort_if($stock->item_type !== 'FinishGoodItem', 404);

        $userId = Auth::id();
        $referenceNo = trim($request->reference_no) ?: 'DUS-MANUAL';
        $repackCount = 0;

        try {
            DB::transaction(function () use ($request, $stock, $userId, $referenceNo, &$repackCount) {
                $locked = Stock::lockForUpdate()->findOrFail($stock->id);
                $locked->load('productionItem.production.product');

                if (!$locked->canReleaseManually()) {
                    throw new \Exception("Stok tidak dapat dikeluarkan karena hasil QC: {$locked->qc_status_display}.");
                }

                $items = $request->input('items');
                $totalQty = 0;

                foreach ($items as $item) {
                    $box = SekunderBox::lockForUpdate()->findOrFail($item['box_id']);

                    if ($box->production_item_id !== $locked->item_id) {
                        throw new \Exception("Dus {$box->id_dus} bukan milik stok ini.");
                    }

                    if ($box->status_gudang !== 'diterima') {
                        throw new \Exception("Dus {$box->id_dus} tidak dalam status diterima.");
                    }

                    $qty = (float) $item['qty'];
                    $sisa = $box->qty_sisa;
                    if ($qty > $sisa) {
                        throw new \Exception("Qty keluar dus {$box->id_dus} melebihi sisa ({$sisa} pcs).");
                    }

                    $totalQty += $qty;
                }

                if ($totalQty > $locked->qty_available) {
                    throw new \Exception("Total qty ({$totalQty}) melebihi stok tersedia ({$locked->qty_available}).");
                }

                // ─── Realisasi atas Surat Jalan (jika dipilih) ───
                $sj = null;
                $sjItem = null;
                if ($request->filled('surat_jalan_id')) {
                    $sj = DeliveryNote::lockForUpdate()->with('items')->find($request->surat_jalan_id);
                    if (!$sj) {
                        throw new \Exception('Surat jalan tidak ditemukan.');
                    }

                    $productId = $locked->productionItem?->production?->product_id;
                    $sjItem = $sj->items->first(fn($i) => (int) $i->product_id === (int) $productId);

                    if (!$sjItem) {
                        throw new \Exception("Surat Jalan {$sj->sj_no} tidak memuat produk stok ini.");
                    }

                    $sjRemaining = (float) $sjItem->qty - (float) $sjItem->qty_dispatched;
                    if ($totalQty > $sjRemaining) {
                        throw new \Exception("Qty keluar ({$totalQty}) melebihi sisa Surat Jalan {$sj->sj_no} ({$sjRemaining} pcs).");
                    }

                    $referenceNo = $sj->sj_no;
                }

                // Nomor dus berikutnya untuk dus baru hasil repacking.
                $nextNo = ((int) SekunderBox::where('production_item_id', $locked->item_id)->max('no_dus')) + 1;
                $repackCount = 0;

                foreach ($items as $item) {
                    $box = SekunderBox::findOrFail($item['box_id']);
                    $qty = (float) $item['qty'];
                    $sisaBefore = $box->qty_sisa;

                    // Parsial (sisa > toleransi pembulatan): pecah ke dus baru (repacking).
                    // Dus baru langsung keluar, dus lama menyimpan sisa.
                    $newBox = null;
                    if (($sisaBefore - $qty) > 0.005) {
                        $newBox = $this->createRepackBox($box, $qty, $nextNo, $userId);
                        $nextNo++;
                    }

                    $box->qty_keluar = (float) $box->qty_keluar + $qty;
                    if ($box->qty_sisa <= 0) {
                        $box->status_gudang = 'dikeluarkan';
                    }
                    $box->updated_by = $userId;
                    $box->save();

                    if ($newBox) {
                        $repackCount++;
                    }

                    StockMovement::create([
                        'stock_id'         => $locked->id,
                        'transaction_date' => now()->toDateString(),
                        'batch_number'     => $locked->batch_number,
                        'movement_type'    => 'Keluar',
                        'qty_change'       => -$qty,
                        'original_uom_id'  => $locked->uom_id,
                        'converted_uom_id' => $locked->uom_id,
                        'original_qty'     => $qty,
                        'converted_qty'    => $qty,
                        'reference_no'     => $referenceNo,
                        'product_id'       => $locked->productionItem?->production?->product_id,
                        'notes'            => $newBox
                            ? 'Repacking: ' . $box->id_dus . ' -> ' . $newBox->id_dus . ' | ' . $locked->batch_number
                            : 'Manual Dus: ' . $box->id_dus . ' | ' . $locked->batch_number,
                        'created_by'       => $userId,
                        'surat_jalan_id'   => $sj ? $sj->id : null,
                    ]);
                }

                $locked->qty_available -= $totalQty;
                $locked->qty_total -= $totalQty;
                $locked->last_updated = now();
                $locked->save();

                // ─── Perbarui realisasi & status Surat Jalan ───
                if ($sj) {
                    if ($sjItem) {
                        $newDispatched = (float) $sjItem->qty_dispatched + $totalQty;
                        $sjItem->update(['qty_dispatched' => $newDispatched]);
                    }

                    $remaining = $sj->items
                        ->filter(fn($i) => (float) $i->qty > 0)
                        ->sum(fn($i) => max((float) $i->qty - (float) $i->qty_dispatched, 0));

                    $sj->update(['status' => $remaining > 0 ? 'released' : 'sent']);
                }
            });

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Pengeluaran per dus berhasil diproses.' . ($repackCount > 0 ? " {$repackCount} dus baru (repacking) dibuat." : ''), 'repack_count' => $repackCount]);
            }

            return back()->with('success', 'Pengeluaran per dus berhasil diproses.' . ($repackCount > 0 ? " {$repackCount} dus baru (repacking) dibuat." : ''));
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }

    /**
     * Buat dus baru hasil repacking (pengeluaran parsial).
     * Dus baru langsung berstatus 'dikeluarkan' sebesar qty keluar;
     * dus lama tetap 'diterima' menyimpan sisa.
     */
    private function createRepackBox(SekunderBox $box, float $qty, int $noDus, int $userId): SekunderBox
    {
        $prefix = preg_replace('/[^A-Za-z0-9]/', '', $box->no_batch ?? '');
        $date = date('dmy');

        // id_dus unik, maks 20 karakter (kolom t_sekunder_boxes.id_dus).
        $n = $noDus;
        do {
            $suffix = '-' . $date . '-' . str_pad($n, 3, '0', STR_PAD_LEFT);
            $idDus = substr($prefix, 0, max(0, 20 - strlen($suffix))) . $suffix;
            $n++;
        } while (SekunderBox::where('id_dus', $idDus)->exists());

        return SekunderBox::create([
            'sekunder_job_id'    => $box->sekunder_job_id,
            'production_item_id' => $box->production_item_id,
            'id_dus'             => $idDus,
            'no_batch'           => $box->no_batch,
            'nama_produk'        => $box->nama_produk,
            'qty_dus'            => round($qty, 2),
            'qty_keluar'         => round($qty, 2),
            'no_dus'             => $noDus,
            'keterangan'         => 'Repacking dari ' . $box->id_dus,
            'status_qc'          => $box->status_qc,
            'status_gudang'      => 'dikeluarkan',
            'created_by'         => $userId,
            'updated_by'         => $userId,
        ]);
    }

    private function parseNoDusInput(string $input): array
    {
        $nos = [];
        foreach (explode(',', $input) as $part) {
            $part = trim($part);
            if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $part, $m)) {
                $start = (int) $m[1];
                $end   = (int) $m[2];
                for ($i = $start; $i <= $end; $i++) {
                    $nos[] = $i;
                }
            } elseif (is_numeric($part)) {
                $nos[] = (int) $part;
            }
        }
        return array_values(array_unique($nos));
    }
}
