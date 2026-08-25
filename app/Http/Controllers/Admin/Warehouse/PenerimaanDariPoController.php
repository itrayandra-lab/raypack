<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\ProcurementOrder;
use App\Models\ProcurementOrderItem;
use App\Models\Uom;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class PenerimaanDariPoController extends Controller
{
    /*
     * UNUSED METHODS - Commented out because we removed the index/list page
     * Only create() and store() are used now
     */

    /*
    /**
     * Daftar semua penerimaan barang dari PO (history).
     * UNUSED - Route removed
     *
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = GoodsReceipt::with(['supplier', 'procurementOrder', 'creator'])
                ->whereNotNull('procurement_order_id')
                ->orderByDesc('created_at');

            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                $query->where('status', $request->status_filter);
            }
            if ($request->filled('supplier_id')) {
                $query->where('supplier_id', $request->supplier_id);
            }
            if ($request->filled('po_number')) {
                $query->whereHas('procurementOrder', function($q) use ($request) {
                    $q->where('po_number', 'like', '%' . $request->po_number . '%');
                });
            }
            if ($request->filled('date_from')) {
                $query->whereDate('received_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('received_date', '<=', $request->date_to);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('receipt_number_link', fn($r) => '<a href="' . route('warehouse.penerimaan-po.show', $r->id) . '" style="font-weight:bold;color:#1a73e8">' . $r->receipt_number . '</a>')
                ->addColumn('po_number', fn($r) => $r->procurementOrder?->po_number ?? '-')
                ->addColumn('supplier_name', fn($r) => $r->supplier?->full_name ?? '-')
                ->addColumn('received_date_fmt', fn($r) => Carbon::parse($r->received_date)->format('d/m/Y'))
                ->addColumn('created_by_name', fn($r) => $r->creator?->name ?? '-')
                ->addColumn('status_badge', function ($r) {
                    $color = $r->status === 'confirmed' ? 'success' : 'warning';
                    $label = $r->status === 'confirmed' ? 'Dikonfirmasi' : 'Draft';
                    return '<span class="badge badge-' . $color . '">' . $label . '</span>';
                })
                ->addColumn('action', function ($r) {
                    $btn = '<a href="' . route('warehouse.penerimaan-po.show', $r->id) . '" class="btn btn-xs btn-info"><i class="fa fa-eye"></i></a> ';
                    if ($r->status === 'draft') {
                        $btn .= '<a href="' . route('warehouse.penerimaan-po.edit', $r->id) . '" class="btn btn-xs btn-warning"><i class="fa fa-edit"></i></a>';
                    }
                    return $btn;
                })
                ->rawColumns(['receipt_number_link', 'status_badge', 'action'])
                ->make(true);
        }

        $suppliers = \App\Models\Supplier::orderBy('supplier_name')->get();
        $page = 'Riwayat Penerimaan Barang dari PO';
        return view('pages.admin.warehouse.penerimaan_po.index', compact('page', 'suppliers'));
    }
    */

    /**
     * Generate batch codes via AJAX untuk ditampilkan di form create.
     */
    public function generateBatchCodes(Request $request)
    {
        $prefix = $request->input('prefix', 'BB');
        $jumlah = (int) $request->input('jumlah', 1);
        $dateIn = $request->filled('date_in') ? Carbon::parse($request->date_in) : Carbon::today();

        $generator = app(\App\Helpers\BatchCodeGenerator::class);
        $codes = $generator->generate($prefix, max(1, $jumlah), $dateIn);

        return response()->json(['codes' => $codes]);
    }

    /**
     * Form penerimaan barang dari PO tertentu.
     */
    public function create(Request $request)
    {
        $po = ProcurementOrder::with(['supplier', 'items.uom', 'items.ingredientTechnical.ingredientMaster', 'items.packagingType.product.brand', 'items.packagingType.uom', 'items.packagingType.supplier'])
            ->findOrFail($request->po_id);
        // PO Return tidak bisa diterima langsung — barang pengganti harus lewat PO pengganti baru
        abort_unless(
            in_array($po->status, ['Sent', 'InDelivery', 'Partial']),
            403,
            "PO {$po->po_number} berstatus {$po->status} dan tidak dapat menerima barang. Barang pengganti harus dibuatkan PO pengganti dari menu Retur."
        );

        // Jika ada item_id, filter hanya item tersebut
        if ($request->filled('item_id')) {
            $selectedItemId = $request->item_id;
            $po->setRelation('items', $po->items->filter(fn($item) => $item->id == $selectedItemId)->values());
            
            if ($po->items->isEmpty()) {
                return back()->with('error', 'Item tidak ditemukan dalam PO ini.');
            }
        }

        // Hitung qty yang sudah diterima per item + ambil catatan
        foreach ($po->items as $item) {
            $receivedItems = GoodsReceiptItem::whereHas('goodsReceipt', function ($q) use ($po) {
                    $q->where('procurement_order_id', $po->id)->where('status', 'confirmed');
                })
                ->where('procurement_order_item_id', $item->id)
                ->get();

            $item->qty_sudah_diterima = $receivedItems->sum('qty');

            // qty_sisa pakai qty_received dari PO item (sudah dikurangi retur)
            // sehingga setelah retur, sisa akan bertambah kembali
            $item->qty_sisa = max(0, $item->quantity - $item->qty_received);
            
            // Kumpulkan catatan dari penerimaan sebelumnya
            $item->previous_notes = $receivedItems->filter(function($ri) {
                return !empty($ri->notes);
            })->map(function($ri) {
                return [
                    'date' => $ri->goodsReceipt->received_date->format('d/m/Y'),
                    'qty' => $ri->qty,
                    'notes' => $ri->notes
                ];
            })->values();
        }

        $uoms = Uom::orderBy('name')->get();
        $warehouses = \App\Models\Warehouse::orderBy('wh_name')->get();
        
        // Auto-select warehouse berdasarkan item type
        $firstItem = $po->items->first();
        $defaultWarehouseId = null;
        
        if ($firstItem) {
            if ($firstItem->item_type === 'INGREDIENT') {
                // Untuk Bahan Baku, pilih "Gudang Bahan Baku"
                $defaultWarehouseId = \App\Models\Warehouse::where('wh_name', 'like', '%Bahan Baku%')
                    ->where('status', 'Active')
                    ->first()?->id;
            } elseif ($firstItem->item_type === 'PACKAGING') {
                // Untuk Bahan Pengemas, pilih "Gudang Kemasan"
                $defaultWarehouseId = \App\Models\Warehouse::where('wh_name', 'like', '%Kemasan%')
                    ->where('status', 'Active')
                    ->first()?->id;
            }
        }
        
        // Kategori item dari controller
        $ingredientCategories = form_types();
        $packagingCategories = \App\Http\Controllers\Admin\Warehouse\GudangBKController::ITEM_CATEGORIES;
        
        $page = 'Terima Barang — ' . $po->po_number;

        // Urutkan: INGREDIENT dulu, baru PACKAGING, OTHER
        $typeOrder = ['INGREDIENT' => 0, 'PACKAGING' => 1, 'OTHER' => 2];
        $po->setRelation('items', $po->items->sortBy(fn($i) => $typeOrder[$i->item_type] ?? 9)->values());

        return view('pages.admin.warehouse.penerimaan_po.create', compact('po', 'uoms', 'warehouses', 'defaultWarehouseId', 'ingredientCategories', 'packagingCategories', 'page'));
    }

    /**
     * Simpan penerimaan barang dari PO.
     */
    public function store(Request $request)
    {
        $request->validate([
            'procurement_order_id'              => 'required|exists:t_procurement_order,id',
            'warehouse_id'                      => 'required|exists:m_warehouse,id',
            'date_in'                           => 'required|date',
            'items'                             => 'required|array|min:1',
            'items.*.procurement_order_item_id' => 'required|exists:t_procurement_order_item,id',
            'items.*.item_type'                 => 'required|string',
            'items.*.item_id'                   => 'required|integer',
            'items.*.item_name'                 => 'required|string',
            'items.*.item_category'             => 'required|string',
            'items.*.kemasan'                   => 'required|array|min:1',
            'items.*.kemasan.*.qty'             => 'required|numeric|min:0.001',
            'items.*.kemasan.*.batch_number'    => 'nullable|string|max:50',
            'items.*.qty_total'                 => 'required|numeric|min:0.001',
            'items.*.uom_id'                    => 'required|exists:m_uom,id',
            'items.*.uom_symbol'                => 'required|string',
            'items.*.expired_date'              => 'nullable|date',
            'items.*.coa_file'                  => 'nullable|file|mimes:pdf,jpeg,jpg,png|max:10240',
            'items.*.notes'                     => 'nullable|string|max:500',
        ], [
            'items.*.kemasan.required' => 'Daftar kemasan wajib diisi.',
            'items.*.kemasan.min' => 'Minimal 1 kemasan.',
            'items.*.kemasan.*.qty.required' => 'Qty per kemasan wajib diisi.',
            'items.*.kemasan.*.qty.min' => 'Qty per kemasan minimal 0.001.',
            'items.*.coa_file.mimes' => 'File COA harus berupa PDF, JPG, JPEG, atau PNG',
            'items.*.coa_file.max' => 'File COA maksimal 10MB',
        ]);

        $po = ProcurementOrder::with('items')->findOrFail($request->procurement_order_id);
        // Guard status: PO Return tidak bisa diterima langsung — pengganti harus lewat PO baru
        if (!in_array($po->status, ['Sent', 'InDelivery', 'Partial'])) {
            return back()->withInput()->with('error', "PO dengan status {$po->status} tidak dapat menerima barang. Barang pengganti harus dibuatkan PO pengganti dari retur.");
        }
        $userId = Auth::id();


        DB::beginTransaction();
        try {
            // 1. Create GoodsReceipt untuk log/tracking
            $receipt = GoodsReceipt::create([
                'procurement_order_id' => $po->id,
                'receipt_number'       => GoodsReceipt::generateReceiptNumber(),
                'destination'          => 'Gudang Bahan Baku',
                'received_date'        => $request->date_in,
                'delivery_note'        => $po->delivery_note,
                'supplier_id'          => $po->supplier_id,
                'sender_name'          => $po->sender_name,
                'notes'                => null,
                'status'               => 'confirmed',
                'created_by_id'        => $userId,
            ]);

            // 2. Loop setiap item yang diterima
            foreach ($request->items as $idx => $itemData) {
                // Skip jika qty = 0
                if (empty($itemData['qty_total']) || (float)$itemData['qty_total'] <= 0) continue;

                // Validasi item type harus INGREDIENT atau PACKAGING
                if (!in_array($itemData['item_type'], ['INGREDIENT', 'PACKAGING'])) continue;

                $poItem = ProcurementOrderItem::find($itemData['procurement_order_item_id']);
                if (!$poItem) continue;

                // Validasi qty tidak melebihi sisa
                $qtySisa = max(0, $poItem->quantity - $poItem->qty_received);
                if ((float)$itemData['qty_total'] > $qtySisa) {
                    throw new \Exception("Qty terima untuk item '{$itemData['item_name']}' melebihi sisa yang belum diterima.");
                }

                // 3. Upload COA file
                $coaPath = null;
                if (isset($itemData['coa_file']) && $itemData['coa_file'] instanceof \Illuminate\Http\UploadedFile) {
                    $file = $itemData['coa_file'];
                    if (!$file->isValid()) {
                        throw new \Exception("File COA tidak valid. Pastikan ukuran file tidak melebihi 10MB.");
                    }
                    $coaPath = FileHelper::saveFile(
                        $itemData['coa_file'],
                        'stock/coa',
                        'coa_' . time() . '_' . $idx
                    );
                }

                // 4. Get converted UOM (hanya untuk INGREDIENT)
                $convertedUomId = $itemData['uom_id']; 
                
                if ($itemData['item_type'] === 'INGREDIENT') {
                    // Untuk Bahan Baku, konversi kg→gr, L→ml
                    $uomSymbol = strtolower($itemData['uom_symbol']);
                    if ($uomSymbol === 'kg') {
                        $convertedUom = Uom::where('symbol', 'gr')->first();
                        $convertedUomId = $convertedUom?->id ?? $itemData['uom_id'];
                    } elseif ($uomSymbol === 'l') {
                        $convertedUom = Uom::where('symbol', 'ml')->first();
                        $convertedUomId = $convertedUom?->id ?? $itemData['uom_id'];
                    }
                }
                // Untuk PACKAGING, tidak ada konversi (tetap menggunakan satuan asli)

                // 5. Determine prefix, model type, and warehouse category based on item type
                if ($itemData['item_type'] === 'INGREDIENT') {
                    $prefix = 'BB';
                    $modelType = 'IngredientsTechnical';
                    $warehouseCategory = 'Gudang Bahan Baku';
                } else { // PACKAGING
                    $prefix = 'BK';
                    $modelType = 'PackagingType';
                    $warehouseCategory = 'Gudang Bahan Pengemas';
                }

                // 6. Create Stock menggunakan StockService
                $stockService = app(\App\Services\StockService::class);

                // Resolve item_id yang benar untuk t_stock
                // PO bisa dibuat dari PR (item_id = IngredientsTechnical.id) 
                // atau dari Master (item_id = IngredientMaster.id)
                // t_stock.item_id harus selalu merujuk ke m_ingredients_technical.id
                $resolvedItemId = $itemData['item_id'];
                if ($itemData['item_type'] === 'INGREDIENT') {
                    // Cek apakah item_id ini ada di m_ingredients_technical
                    $techExists = \App\Models\IngredientsTechnical::find($resolvedItemId);
                    if (!$techExists) {
                        // item_id adalah IngredientMaster.id, cari IngredientsTechnical yang sesuai
                        // Prioritas: yang punya supplier sama dengan PO
                        $tech = \App\Models\IngredientsTechnical::where('ingredient_master_id', $resolvedItemId)
                            ->where('supplier_id', $po->supplier_id)
                            ->first();
                        // Fallback: ambil yang pertama
                        if (!$tech) {
                            $tech = \App\Models\IngredientsTechnical::where('ingredient_master_id', $resolvedItemId)
                                ->first();
                        }
                        if ($tech) {
                            $resolvedItemId = $tech->id;
                        }
                    }
                }
                
                // Ekstrak daftar qty dan batch_number per kemasan
                $kemasanList = $itemData['kemasan'] ?? [];
                $allQty = array_map(fn($k) => (float)($k['qty'] ?? 0), $kemasanList);
                $allBatch = array_map(fn($k) => trim($k['batch_number'] ?? ''), $kemasanList);

                // Filter hanya yang qty > 0, pertahankan pairing qty ↔ batch_number
                $qtyList = [];
                $batchList = [];
                foreach ($allQty as $i => $qty) {
                    if ($qty > 0) {
                        $qtyList[] = $qty;
                        $batchList[] = $allBatch[$i] ?? '';
                    }
                }
                if (empty($qtyList)) {
                    throw new \Exception("Qty kemasan untuk item '{$itemData['item_name']}' tidak valid.");
                }

                $stockParams = [
                    'prefix'              => $prefix,
                    'item_type'           => $modelType,
                    'item_id'             => $resolvedItemId,
                    'supplier_id'         => $po->supplier_id,
                    'warehouse_id'        => $request->warehouse_id,
                    'warehouses_category' => $warehouseCategory,
                    'item_category'       => $itemData['item_category'],
                    'uom_id'              => $itemData['uom_id'],
                    'uom_name'            => $itemData['uom_symbol'],
                    'date_in'             => $request->date_in,
                    'expiry_date'         => $itemData['expired_date'] ?? null,
                    'qty_list'            => $qtyList,
                    'po_reference'        => $po->po_number,
                    'note'                => $itemData['notes'] ?? null,
                    'coa_file_path'       => $coaPath,
                    'converted_uom_id'    => $convertedUomId,
                ];

                // Only pass batch_numbers if user actually modified any (non-empty)
                $hasCustomBatch = !empty(array_filter($batchList, fn($b) => $b !== ''));
                if ($hasCustomBatch) {
                    $stockParams['batch_numbers'] = $batchList;
                }

                $stocks = $stockService->receiveStock($stockParams, $userId);

                // 7. Create GoodsReceiptItem untuk log
                $batchNumbers = collect($stocks)->pluck('batch_number')->implode(', ');
                
                GoodsReceiptItem::create([
                    'goods_receipt_id'          => $receipt->id,
                    'procurement_order_item_id' => $itemData['procurement_order_item_id'],
                    'description'               => $itemData['item_name'],
                    'qty'                       => $itemData['qty_total'],
                    'netto'                     => null,
                    'unit_id'                   => $itemData['uom_id'],
                    'batch_number'              => $batchNumbers,
                    'expired_date'              => $itemData['expired_date'] ?? null,
                    'coa_file'                  => $coaPath ?? null,
                    'notes'                     => $itemData['notes'] ?? null,
                ]);

                // 8. Update qty_received di ProcurementOrderItem
                $poItem->increment('qty_received', (float)$itemData['qty_total']);
            }

            // 9. Update status PO (check both INGREDIENT and PACKAGING)
            $po->refresh();
            $relevantItems = $po->items->whereIn('item_type', ['INGREDIENT', 'PACKAGING']);
            
            $allItemsFull = $relevantItems->every(fn($i) => $i->qty_received >= $i->quantity);
            $anyItemReceived = $relevantItems->some(fn($i) => $i->qty_received > 0);

            if ($allItemsFull) {
                $po->update(['status' => 'Received']);
            } elseif ($anyItemReceived) {
                $po->update(['status' => 'Partial']);
            }

            // Notify Purchasing division (PUR) that goods have been received
            $purDiv = \App\Models\Division::where('code_div', 'PUR')->first();
            if ($purDiv) {
                $supplierName = $po->supplier?->supplier_name ?? '-';
                $totalItems = count($request->items);
                \App\Models\Notification::create([
                    'title'          => 'Barang Diterima',
                    'message'        => Auth::user()->name . ' telah menerima <strong>' . $totalItems . ' item</strong> dari PO <strong>' . ($po->po_number ?? '-') . '</strong> supplier <strong>' . $supplierName . '</strong>.',
                    'type'           => 'success',
                    'redirect_url'   => url('portal/procurement-orders'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $purDiv->id,
                ]);
            }

            // Notify Quality Control division (QC) for incoming stock
            $qcDiv = \App\Models\Division::where('code_div', 'QC')->first();
            if ($qcDiv) {
                $supplierName = $po->supplier?->supplier_name ?? '-';
                $totalItems = count($request->items);
                \App\Models\Notification::create([
                    'title'          => 'Stok Baru — Perlu QC',
                    'message'        => 'Stok baru telah diterima dari PO <strong>' . ($po->po_number ?? '-') . '</strong> supplier <strong>' . $supplierName . '</strong>. Silakan lakukan pengecekan QC.',
                    'type'           => 'info',
                    'redirect_url'   => route('warehouse.qc.bahan-baku'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $qcDiv->id,
                ]);
            }

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Penerimaan barang berhasil disimpan dan stok telah dibuat.',
                    'redirect' => route('warehouse.penerimaan-po.show', $receipt->id)
                ]);
            }

            return redirect()->route('warehouse.penerimaan-po.show', $receipt->id)
                ->with('success', 'Penerimaan barang berhasil disimpan dan stok telah dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            
            // Return JSON error untuk AJAX request
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withInput()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    /**
     * Detail penerimaan barang.
     */
    public function show(GoodsReceipt $penerimaanPo)
    {
        $penerimaanPo->load(['supplier', 'procurementOrder.items.uom', 'creator', 'items.unit', 'items.procurementOrderItem']);

        // Load Stock records for each item's batch numbers
        foreach ($penerimaanPo->items as $item) {
            $batchNums = array_filter(array_map('trim', explode(',', $item->batch_number ?? '')));
            $item->stocks = !empty($batchNums)
                ? \App\Models\Stock::whereIn('batch_number', $batchNums)->orderBy('batch_number')->get()
                : collect();
        }

        $page = 'Detail Penerimaan — ' . $penerimaanPo->receipt_number;
        return view('pages.admin.warehouse.penerimaan_po.show', compact('page', 'penerimaanPo'));
    }

    /**
     * Hapus penerimaan PO — kembalikan qty_received, hapus stock + movement + coa, dan recalculate status PO.
     */
    public function destroy(GoodsReceipt $penerimaanPo)
    {
        abort_unless(auth()->user()->can('wh-ing.purchase.view'), 403);

        DB::beginTransaction();
        try {
            $po = $penerimaanPo->procurementOrder;

            // Load items dengan relasi yang dibutuhkan
            $penerimaanPo->load('items.procurementOrderItem');

            // 1. Kumpulkan semua stock dari batch_number di goods_receipt_items
            $allStocks = collect();
            foreach ($penerimaanPo->items as $item) {
                $batchNums = array_filter(array_map('trim', explode(',', $item->batch_number ?? '')));
                if (!empty($batchNums)) {
                    $stocks = \App\Models\Stock::whereIn('batch_number', $batchNums)->get();
                    $allStocks = $allStocks->concat($stocks);
                }
            }

            // 2. CEK KEAMANAN — tolak jika ada aktivitas pada stock
            foreach ($allStocks as $stock) {
                // Ada booking aktif
                if ($stock->qty_reserved > 0) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Stok batch {$stock->batch_number} masih memiliki booking aktif. Batalkan booking terlebih dahulu.",
                    ], 422);
                }
                // Sudah ada pengeluaran (qty_available < qty_total setelah Release)
                if ($stock->status_qc === 'Release' && $stock->qty_available < $stock->qty_total) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Stok batch {$stock->batch_number} sudah pernah ada pengeluaran. Tidak dapat menghapus penerimaan ini.",
                    ], 422);
                }
                // Sudah di-sampling
                if ($stock->qty_total < $stock->converted_qty) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Stok batch {$stock->batch_number} sudah pernah di-sampling. Tidak dapat menghapus penerimaan ini.",
                    ], 422);
                }
            }

            // 3. Decrement qty_received di PO items
            foreach ($penerimaanPo->items as $item) {
                if ($item->procurement_order_item_id && $item->qty > 0) {
                    $poItem = $item->procurementOrderItem;
                    if ($poItem) {
                        $newQtyReceived = max(0, $poItem->qty_received - $item->qty);
                        $poItem->update(['qty_received' => $newQtyReceived]);
                    }
                }
            }

            // 4. Hapus semua stock (cascade: movement, coa, reserve ikut terhapus)
            foreach ($allStocks as $stock) {
                // Hapus file COA dari filesystem
                if ($stock->coa && $stock->coa->file_path) {
                    $coaPath = storage_path('app/public/' . $stock->coa->file_path);
                    if (file_exists($coaPath)) {
                        @unlink($coaPath);
                    }
                }
                $stock->delete();
            }

            // 5. Hapus COA files dari goods_receipt_items
            foreach ($penerimaanPo->items as $item) {
                if ($item->coa_file) {
                    $coaPath = storage_path('app/public/' . $item->coa_file);
                    if (file_exists($coaPath)) {
                        @unlink($coaPath);
                    }
                }
            }

            // 6. Hapus goods_receipt_items dan goods_receipts
            $penerimaanPo->items()->delete();
            $penerimaanPo->delete();

            // 7. Recalculate status PO
            if ($po) {
                $po->refresh();
                $po->load('items');
                $allFull     = $po->items->every(fn($i) => $i->qty_received >= $i->quantity);
                $anyReceived = $po->items->some(fn($i) => $i->qty_received > 0);

                if ($allFull) {
                    $po->update(['status' => 'Received']);
                } elseif ($anyReceived) {
                    $po->update(['status' => 'Partial']);
                } else {
                    $po->update(['status' => 'Sent']);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Penerimaan berhasil dihapus. Qty PO dan stok telah dikembalikan.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus penerimaan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tampilkan form edit batch.
     */
    public function editBatch(GoodsReceipt $penerimaanPo)
    {
        $penerimaanPo->load(['supplier', 'procurementOrder.items.uom', 'creator', 'items.unit', 'items.procurementOrderItem']);

        foreach ($penerimaanPo->items as $item) {
            $batchNums = array_filter(array_map('trim', explode(',', $item->batch_number ?? '')));
            $item->stocks = !empty($batchNums)
                ? \App\Models\Stock::whereIn('batch_number', $batchNums)->orderBy('batch_number')->get()
                : collect();
        }

        $page = 'Edit Batch — ' . $penerimaanPo->receipt_number;
        return view('pages.admin.warehouse.penerimaan_po.edit_batch', compact('page', 'penerimaanPo'));
    }

    /**
     * Simpan perubahan batch.
     */
    public function updateBatch(Request $request, GoodsReceipt $penerimaanPo)
    {
        $request->validate([
            'batches'                         => 'required|array',
            'batches.*.stock_id'              => 'required|exists:t_stock,id',
            'batches.*.batch_number'          => 'required|string|max:50',
            'batches.*.original_qty'          => 'required|numeric|min:0.001',
            'batches.*.expiry_date'           => 'nullable|date',
        ]);

        DB::beginTransaction();
        try {
            foreach ($request->batches as $data) {
                $stock = \App\Models\Stock::findOrFail($data['stock_id']);

                // Cek uniqueness batch_number (kecuali dirinya sendiri)
                $exists = \App\Models\Stock::where('batch_number', $data['batch_number'])
                    ->where('id', '!=', $stock->id)
                    ->exists();
                if ($exists) {
                    throw new \Exception("Batch number '{$data['batch_number']}' sudah digunakan.");
                }

                $oldBatch = $stock->batch_number;
                $stock->update([
                    'batch_number'  => $data['batch_number'],
                    'original_qty'  => $data['original_qty'],
                    'converted_qty' => $data['original_qty'], // converted_qty follows original for PACKAGING, for INGREDIENT it should be converted
                    'qty_total'     => $data['original_qty'],
                    'qty_available' => $data['original_qty'],
                    'expiry_date'   => $data['expiry_date'] ?? null,
                    'last_updated'  => now(),
                ]);

                // Update StockMovement batch_number
                \App\Models\StockMovement::where('stock_id', $stock->id)
                    ->update(['batch_number' => $data['batch_number']]);

                // Update batch_number in GoodsReceiptItem (comma-separated string)
                foreach ($penerimaanPo->items as $item) {
                    $batchNums = array_map('trim', explode(',', $item->batch_number ?? ''));
                    $changed = false;
                    foreach ($batchNums as $i => $bn) {
                        if ($bn === $oldBatch) {
                            $batchNums[$i] = $data['batch_number'];
                            $changed = true;
                        }
                    }
                    if ($changed) {
                        $item->update(['batch_number' => implode(', ', $batchNums)]);
                    }
                }
            }

            DB::commit();

            return redirect()->route('warehouse.penerimaan-po.show', $penerimaanPo->id)
                ->with('success', 'Batch berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    /*
    /**
     * Update penerimaan (hanya draft).
     * UNUSED - Route removed
     *
    public function update(Request $request, GoodsReceipt $penerimaanPo)
    {
        abort_if($penerimaanPo->status === 'confirmed', 403);

        $request->validate([
            'received_date'                     => 'required|date',
            'delivery_note'                     => 'nullable|string|max:100',
            'sender_name'                       => 'nullable|string|max:255',
            'notes'                             => 'nullable|string',
            'items'                             => 'required|array|min:1',
            'items.*.procurement_order_item_id' => 'required|exists:t_procurement_order_item,id',
            'items.*.description'               => 'required|string|max:500',
            'items.*.qty'                       => 'required|numeric|min:0.001',
            'items.*.netto'                     => 'nullable|numeric|min:0',
            'items.*.unit_id'                   => 'required|exists:m_uom,id',
            'items.*.notes'                     => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $penerimaanPo->update([
                'received_date' => $request->received_date,
                'delivery_note' => $request->delivery_note,
                'sender_name'   => $request->sender_name,
                'notes'         => $request->notes,
                'updated_by_id' => Auth::id(),
            ]);

            foreach ($penerimaanPo->items as $old) {
                if ($old->attachment) FileHelper::deleteFile($old->attachment);
            }
            $penerimaanPo->items()->delete();

            foreach ($request->items as $idx => $item) {
                $itemData = [
                    'goods_receipt_id'          => $penerimaanPo->id,
                    'procurement_order_item_id' => $item['procurement_order_item_id'],
                    'description'               => $item['description'],
                    'qty'                       => $item['qty'],
                    'netto'                     => $item['netto'] ?? null,
                    'unit_id'                   => $item['unit_id'],
                    'notes'                     => $item['notes'] ?? null,
                ];
                if (isset($item['attachment']) && $item['attachment'] instanceof \Illuminate\Http\UploadedFile) {
                    $itemData['attachment'] = FileHelper::saveFile(
                        $item['attachment'], 'goods_receipts/items', 'gr_item_' . time() . '_' . $idx
                    );
                }
                GoodsReceiptItem::create($itemData);
            }

            DB::commit();
            return redirect()->route('warehouse.penerimaan-po.show', $penerimaanPo->id)
                ->with('success', 'Penerimaan berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    /**
     * Konfirmasi penerimaan → update qty_received di PO item, update status PO.
     * UNUSED - Route removed
     *
    public function confirm(GoodsReceipt $penerimaanPo)
    {
        abort_if($penerimaanPo->status === 'confirmed', 403);

        DB::beginTransaction();
        try {
            $penerimaanPo->update(['status' => 'confirmed', 'updated_by_id' => Auth::id()]);

            $po = $penerimaanPo->procurementOrder;
            if ($po) {
                // Update qty_received per item PO
                foreach ($penerimaanPo->items as $grItem) {
                    if ($grItem->procurement_order_item_id) {
                        $poItem = ProcurementOrderItem::find($grItem->procurement_order_item_id);
                        if ($poItem) {
                            $poItem->increment('qty_received', $grItem->qty);
                        }
                    }
                }

                // Reload PO items dan tentukan status PO
                $po->load('items');
                $allFull    = $po->items->every(fn($i) => $i->qty_received >= $i->quantity);
                $anyReceived = $po->items->some(fn($i) => $i->qty_received > 0);

                if ($allFull) {
                    $po->update(['status' => 'Received']);
                } elseif ($anyReceived) {
                    $po->update(['status' => 'Partial']);
                }
            }

            DB::commit();

            $poId = $penerimaanPo->procurement_order_id;
            return redirect()->route('warehouse.gudang-bb.show-pembelian', $poId)
                ->with('success', 'Penerimaan dikonfirmasi. Status PO diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal konfirmasi: ' . $e->getMessage());
        }
    }
    */

    /**
     * Hapus semua penerimaan untuk 1 item PO — kembalikan qty_received, hapus semua stock, dan recalculate status PO.
     */
    public function destroyAllForItem($poItemId)
    {
        abort_unless(auth()->user()->can('wh-ing.purchase.view'), 403);

        DB::beginTransaction();
        try {
            $poItem = ProcurementOrderItem::with('procurementOrder')->findOrFail($poItemId);
            $po = $poItem->procurementOrder;

            // 1. Cari semua goods_receipt_items untuk item ini
            $receiptItems = GoodsReceiptItem::where('procurement_order_item_id', $poItemId)->get();

            if ($receiptItems->isEmpty()) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada penerimaan untuk item ini.',
                ], 404);
            }

            // 2. Kumpulkan semua goods_receipt_ids
            $receiptIds = $receiptItems->pluck('goods_receipt_id')->unique();

            // 3. Kumpulkan semua stock terkait
            $stockItemType = $poItem->item_type === 'PACKAGING' ? 'PackagingType' : 'IngredientsTechnical';
            $allStocks = \App\Models\Stock::where('po_reference', $po->po_number)
                ->where('item_id', $poItem->item_id)
                ->where('item_type', $stockItemType)
                ->get();

            // 4. CEK KEAMANAN — tolak jika ada aktivitas
            foreach ($allStocks as $stock) {
                if ($stock->qty_reserved > 0) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Stok batch {$stock->batch_number} masih memiliki booking aktif.",
                    ], 422);
                }
                if ($stock->status_qc === 'Release' && $stock->qty_available < $stock->qty_total) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Stok batch {$stock->batch_number} sudah pernah ada pengeluaran.",
                    ], 422);
                }
                if ($stock->qty_total < $stock->converted_qty) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Stok batch {$stock->batch_number} sudah pernah di-sampling.",
                    ], 422);
                }
            }

            // 5. Decrement qty_received di PO item
            $totalReceived = $receiptItems->sum('qty');
            $newQtyReceived = max(0, $poItem->qty_received - $totalReceived);
            $poItem->update(['qty_received' => $newQtyReceived]);

            // 6. Hapus semua stock (cascade: movement, coa, reserve)
            foreach ($allStocks as $stock) {
                if ($stock->coa && $stock->coa->file_path) {
                    $coaPath = storage_path('app/public/' . $stock->coa->file_path);
                    if (file_exists($coaPath)) {
                        @unlink($coaPath);
                    }
                }
                $stock->delete();
            }

            // 7. Hapus receipt items (COA files)
            foreach ($receiptItems as $ri) {
                if ($ri->coa_file) {
                    $coaPath = storage_path('app/public/' . $ri->coa_file);
                    if (file_exists($coaPath)) {
                        @unlink($coaPath);
                    }
                }
            }
            $receiptItems->each->delete();

            // 8. Hapus goods_receipts yang sudah kosong
            foreach ($receiptIds as $rid) {
                $gr = GoodsReceipt::find($rid);
                if ($gr && $gr->items()->count() === 0) {
                    $gr->delete();
                }
            }

            // 9. Recalculate status PO
            if ($po) {
                $po->refresh();
                $po->load('items');
                $allFull     = $po->items->every(fn($i) => $i->qty_received >= $i->quantity);
                $anyReceived = $po->items->some(fn($i) => $i->qty_received > 0);

                if ($allFull) {
                    $po->update(['status' => 'Received']);
                } elseif ($anyReceived) {
                    $po->update(['status' => 'Partial']);
                } else {
                    $po->update(['status' => 'Sent']);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Semua penerimaan untuk item ini berhasil dihapus. Qty PO dikembalikan.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus penerimaan: ' . $e->getMessage(),
            ], 500);
        }
    }
}
