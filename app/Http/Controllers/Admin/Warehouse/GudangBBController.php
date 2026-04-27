<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\IngredientsTechnical;
use App\Models\ProcurementOrder;
use App\Models\Stock;
use App\Models\StockReserve;
use App\Models\Supplier;
use App\Models\Uom;
use App\Models\Warehouse;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class GudangBBController extends Controller
{
    public function __construct(private StockService $stockService) {}

    /**
     * Detail PO untuk Warehouse (view only untuk keperluan gudang).
     */
    public function showPembelian($id)
    {
        $po = ProcurementOrder::with([
            'supplier',
            'items.uom',
            'createdBy'
        ])->findOrFail($id);

        // Load relationships berdasarkan item_type
        $po->items->each(function ($item) {
            if ($item->item_type === 'INGREDIENT' && $item->item_id) {
                $item->load('ingredientMaster');
            } elseif ($item->item_type === 'PACKAGING' && $item->item_id) {
                $item->load('packagingType');
            }
        });

        // Urutkan: INGREDIENT dulu, baru PACKAGING, OTHER
        $typeOrder = ['INGREDIENT' => 0, 'PACKAGING' => 1, 'OTHER' => 2];
        $po->setRelation('items', $po->items->sortBy(fn($i) => $typeOrder[$i->item_type] ?? 9)->values());

        // Cek apakah masih ada item INGREDIENT yang belum lunas
        $hasIngredientPending = $po->items
            ->where('item_type', 'INGREDIENT')
            ->filter(fn($i) => $i->qty_received < $i->quantity)
            ->isNotEmpty();

        $page = 'Detail Pesanan Pembelian - Gudang';
        return view('pages.admin.warehouse.gudang_bb.show_pembelian', compact('po', 'page', 'hasIngredientPending'));
    }

    /**
     * Tampilkan daftar PO dari modul Purchasing dengan filter kategori Bahan Baku.
     */
    public function pembelian(Request $request)
    {
        if ($request->ajax()) {
            $query = ProcurementOrder::with(['supplier', 'createdBy', 'items'])
                ->orderByDesc('updated_at')
                // Hanya PO yang punya item bahan baku (INGREDIENT)
                ->whereHas('items', function($q) {
                    $q->where('item_type', 'INGREDIENT');
                });

            // Filter status untuk gudang (tidak tampilkan Draft & Cancelled)
            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                if ($request->status_filter === 'Received') {
                    // "Diterima" = semua item INGREDIENT sudah penuh
                    $query->whereDoesntHave('items', fn($q) => $q->where('item_type', 'INGREDIENT')
                        ->whereColumn('qty_received', '<', 'quantity'))
                        ->whereIn('status', ['Sent', 'Partial', 'Received', 'Return']);
                } elseif ($request->status_filter === 'Partial') {
                    // "Sebagian" = ada item INGREDIENT yang belum penuh, status Partial
                    $query->where('status', 'Partial')
                        ->whereHas('items', fn($q) => $q->where('item_type', 'INGREDIENT')
                            ->whereColumn('qty_received', '<', 'quantity'));
                } else {
                    $query->where('status', $request->status_filter);
                }
            } else {
                // Default: hanya tampilkan yang relevan untuk gudang
                $query->whereIn('status', ['Sent', 'Partial', 'Received', 'Return']);
            }

            if ($request->filled('supplier_id')) {
                $query->where('supplier_id', $request->supplier_id);
            }
            if ($request->filled('date_from')) {
                $query->whereDate('po_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('po_date', '<=', $request->date_to);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('po_number_link', fn($r) => '<a href="' . route('warehouse.gudang-bb.show-pembelian', $r->id) . '" style="font-weight:bold;color:#1a73e8">' . $r->po_number . '</a>')
                ->addColumn('supplier_name', fn($r) => $r->supplier?->full_name ?? '-')
                ->addColumn('created_by_name', fn($r) => $r->createdBy?->name ?? '-')
                ->addColumn('po_date_fmt', fn($r) => Carbon::parse($r->po_date)->format('d/m/Y'))
                ->addColumn('grand_total_fmt', fn($r) => 'Rp ' . number_format($r->grand_total, 0, ',', '.'))
                ->addColumn('status_badge', function ($r) {
                    // Status map khusus untuk perspektif gudang
                    $warehouseStatusMap = [
                        'Draft'     => ['label' => 'Draft',                    'color' => 'default'],
                        'Sent'      => ['label' => 'Dalam Pengiriman',         'color' => 'info'],
                        'Partial'   => ['label' => 'Diterima Sebagian',        'color' => 'primary'],
                        'Received'  => ['label' => 'Diterima',                 'color' => 'success'],
                        'Return'    => ['label' => 'Retur',                    'color' => 'warning'],
                        'Cancelled' => ['label' => 'Dibatalkan',               'color' => 'danger'],
                    ];
                    
                    $e = $warehouseStatusMap[$r->status] ?? ['label' => $r->status, 'color' => 'default'];
                    
                    // Hitung status khusus berdasarkan item INGREDIENT saja
                    $ingredientItems = $r->items->where('item_type', 'INGREDIENT');
                    if ($ingredientItems->isNotEmpty()) {
                        $allFull     = $ingredientItems->every(fn($i) => $i->qty_received >= $i->quantity);
                        $anyReceived = $ingredientItems->some(fn($i) => $i->qty_received > 0);
                        $allZero     = $ingredientItems->every(fn($i) => $i->qty_received <= 0);

                        if ($allFull) {
                            $badge = '<span class="badge badge-success">Diterima (BB)</span>';
                        } elseif ($anyReceived) {
                            $badge = '<span class="badge badge-' . $e['color'] . '">' . $e['label'] . '</span>';
                        } else {
                            $badge = '<span class="badge badge-' . $e['color'] . '">' . $e['label'] . '</span>';
                        }
                    } else {
                        $badge = '<span class="badge badge-' . $e['color'] . '">' . $e['label'] . '</span>';
                    }

                    // Tampilkan badge "Ada Retur" hanya jika status Partial tapi pernah ada retur
                    if ($r->status === 'Partial') {
                        $hasRetur = \App\Models\ReturBarang::where('procurement_order_id', $r->id)->exists();
                        if ($hasRetur) {
                            $badge .= ' <span class="badge badge-warning" title="PO ini pernah ada retur barang"><i class="fa fa-undo"></i> Ada Retur</span>';
                        }
                    }
                    return $badge;
                })
                ->addColumn('action', function ($r) {
                    // Cek apakah masih ada item INGREDIENT yang belum lunas
                    $ingredientItems = $r->items->where('item_type', 'INGREDIENT');
                    $allIngredientFull = $ingredientItems->isNotEmpty() &&
                        $ingredientItems->every(fn($i) => $i->qty_received >= $i->quantity);

                    $btn = '';
                    // Tombol Terima hanya jika masih ada INGREDIENT yang belum lunas
                    if (!$allIngredientFull && in_array($r->status, ['Sent', 'Partial', 'Return'])) {
                        $label = $r->status === 'Return' ? '<i class="fa fa-inbox"></i> Terima Pengganti' : '<i class="fa fa-inbox"></i> Terima';
                        $btnClass = $r->status === 'Return' ? 'btn-warning' : 'btn-primary';
                        $btn .= '<a href="' . route('warehouse.penerimaan-po.create', ['po_id' => $r->id]) . '" class="btn btn-xs ' . $btnClass . '">';
                        $btn .= $label . '</a> ';
                    }
                    // Tampilkan tombol Lihat Retur hanya jika status bukan Received
                    if ($r->status !== 'Received') {
                        $retur = \App\Models\ReturBarang::where('procurement_order_id', $r->id)->latest()->first();
                        if ($retur) {
                            $btn .= '<a href="' . route('warehouse.retur-barang.show', $retur->id) . '" class="btn btn-xs btn-warning">';
                            $btn .= '<i class="fa fa-undo"></i> Retur</a> ';
                        }
                    }
                    $btn .= '<a href="' . route('warehouse.gudang-bb.show-pembelian', $r->id) . '" class="btn btn-xs btn-info">';
                    $btn .= '<i class="fa fa-eye"></i></a>';
                    return $btn;
                })
                ->rawColumns(['po_number_link', 'status_badge', 'action'])
                ->make(true);
        }

        // Status counts - hanya PO yang punya item INGREDIENT
        $baseQuery = fn() => ProcurementOrder::whereHas('items', fn($q) => $q->where('item_type', 'INGREDIENT'));

        // "Diterima BB" = semua item INGREDIENT sudah qty_received >= quantity
        $diterimaBB = ProcurementOrder::whereHas('items', fn($q) => $q->where('item_type', 'INGREDIENT'))
            ->whereDoesntHave('items', fn($q) => $q->where('item_type', 'INGREDIENT')
                ->whereColumn('qty_received', '<', 'quantity'))
            ->whereIn('status', ['Sent', 'Partial', 'Received', 'Return'])
            ->count();

        $counts = [
            'all'      => $baseQuery()->whereIn('status', ['Sent', 'Partial', 'Received', 'Return'])->count(),
            'Sent'     => $baseQuery()->where('status', 'Sent')->count(),
            'Partial'  => $baseQuery()->where('status', 'Partial')
                            ->whereHas('items', fn($q) => $q->where('item_type', 'INGREDIENT')
                                ->whereColumn('qty_received', '<', 'quantity'))
                            ->count(),
            'Received' => $diterimaBB,
            'Return'   => $baseQuery()->where('status', 'Return')->count(),
        ];

        $suppliers = Supplier::orderBy('supplier_name')->get();
        $page = 'Gudang Bahan Baku - Pembelian';
        return view('pages.admin.warehouse.gudang_bb.pembelian', compact('page', 'counts', 'suppliers'));
    }

    /**
     * Daftar stok Gudang Bahan Baku dengan filter.
     */
    public function index(Request $request)
    {
        $query = Stock::with(['item', 'supplier', 'uom', 'warehouse'])
            ->byWarehouseCategory('Gudang Bahan Baku')
            ->orderBy('date_in', 'desc');

        if ($request->filled('status_qc')) {
            $query->where('status_qc', $request->status_qc);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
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
                  ->orWhereHas('item', function ($iq) use ($search) {
                      $iq->where('ingredient_name', 'like', "%{$search}%");
                  });
            });
        }

        $stocks = $query->paginate(20)->withQueryString();
        $suppliers = Supplier::orderBy('supplier_name')->get();
        $page = 'Gudang Bahan Baku - Stok';

        return view('pages.admin.warehouse.gudang_bb.index', compact('stocks', 'suppliers', 'page'));
    }

    /**
     * API: Get suppliers by ingredient master ID (for dynamic dropdown).
     */
    public function getSuppliersByIngredient(Request $request)
    {
        $ingredientMasterId = $request->ingredient_master_id;

        $technicals = IngredientsTechnical::with('supplier')
            ->where('ingredient_master_id', $ingredientMasterId)
            ->whereNotNull('supplier_id')
            ->get();

        $suppliers = $technicals->map(function ($tech) {
            return [
                'id'             => $tech->supplier->id,
                'supplier_name'  => $tech->supplier->full_name,
                'technical_id'   => $tech->id,
                'ingredient_name'=> $tech->ingredient_name,
            ];
        })->unique('id')->values();

        return response()->json($suppliers);
    }

    /**
     * Form penerimaan baru.
     */
    public function create()
    {
        $ingredientMasters = \App\Models\IngredientMaster::orderBy('name')->get();
        $uoms       = Uom::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('wh_name')->get();
        $page = 'Gudang Bahan Baku - Penerimaan';

        return view('pages.admin.warehouse.gudang_bb.create', compact('ingredientMasters', 'uoms', 'warehouses', 'page'));
    }

    /**
     * Simpan penerimaan baru ke Gudang Bahan Baku.
     */
    public function store(Request $request)
    {
        $request->validate([
            'item_id'        => 'required|exists:m_ingredients_technical,id',
            'supplier_id'    => 'required|exists:m_supplier,id',
            'warehouse_id'   => 'required|exists:m_warehouse,id',
            'uom_id'         => 'required|exists:m_uom,id',
            'date_in'        => 'required|date',
            'expiry_date'    => 'nullable|date|after_or_equal:date_in',
            'qty_input'      => 'required|numeric|min:0.001',
            'jumlah_kemasan' => 'required|integer|min:1',
            'item_category'  => 'required|string',
        ]);

        $userId = Auth::id();
        $uomSymbol = Uom::find($request->uom_id)?->symbol ?? 'pcs';

        try {
            $this->stockService->receiveStock([
                'prefix'              => 'BB',
                'item_type'           => 'IngredientsTechnical',
                'item_id'             => $request->item_id,
                'supplier_id'         => $request->supplier_id,
                'warehouse_id'        => $request->warehouse_id,
                'warehouses_category' => 'Gudang Bahan Baku',
                'item_category'       => $request->item_category,
                'uom_id'              => $request->uom_id,
                'uom_name'            => $uomSymbol,
                'date_in'             => $request->date_in,
                'expiry_date'         => $request->expiry_date,
                'qty_input'           => $request->qty_input,
                'jumlah_kemasan'      => (int) $request->jumlah_kemasan,
                'po_reference'        => $request->po_reference,
                'note'                => $request->note,
            ], $userId);

            return redirect()->route('warehouse.gudang-bb.index')
                ->with('success', 'Penerimaan barang berhasil disimpan. ' . $request->jumlah_kemasan . ' kemasan dibuat.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    /**
     * Form edit stok — semua field yang relevan.
     */
    public function edit(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Bahan Baku', 404);
        $suppliers  = Supplier::orderBy('supplier_name')->get();
        $items      = IngredientsTechnical::orderBy('ingredient_name')->get();
        $uoms       = Uom::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('wh_name')->get();
        $page = 'Gudang Bahan Baku - Edit Stok';
        return view('pages.admin.warehouse.gudang_bb.edit', compact('stock', 'suppliers', 'items', 'uoms', 'warehouses', 'page'));
    }

    /**
     * Simpan perubahan stok.
     */
    public function update(Request $request, Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Bahan Baku', 404);

        $request->validate([
            'item_id'       => 'required|exists:m_ingredients_technical,id',
            'supplier_id'   => 'required|exists:m_supplier,id',
            'warehouse_id'  => 'required|exists:m_warehouse,id',
            'uom_id'        => 'required|exists:m_uom,id',
            'date_in'       => 'required|date',
            'expiry_date'   => 'nullable|date',
            'qty_total'     => 'required|numeric|min:0',
            'item_category' => 'required|string',
            'po_reference'  => 'nullable|string|max:100',
            'note'          => 'nullable|string',
        ]);

        $stock->update([
            'item_id'       => $request->item_id,
            'supplier_id'   => $request->supplier_id,
            'warehouse_id'  => $request->warehouse_id,
            'uom_id'        => $request->uom_id,
            'date_in'       => $request->date_in,
            'expiry_date'   => $request->expiry_date ?: null,
            'qty_total'     => $request->qty_total,
            'item_category' => $request->item_category,
            'po_reference'  => $request->po_reference,
            'note'          => $request->note,
            'last_updated'  => now(),
        ]);

        return redirect()->route('warehouse.gudang-bb.show', $stock)
            ->with('success', 'Data stok berhasil diperbarui.');
    }

    /**
     * Hapus stok beserta movements dan reserves.
     */
    public function destroy(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Bahan Baku', 404);

        $batchNumber = $stock->batch_number;
        $stock->movements()->delete();
        $stock->reserves()->delete();
        if ($stock->coa) $stock->coa()->delete();
        $stock->delete();

        return redirect()->route('warehouse.gudang-bb.index')
            ->with('success', "Stok batch {$batchNumber} berhasil dihapus.");
    }

    /**
     * Detail stok + riwayat StockMovement + booking aktif.
     */
    public function show(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Bahan Baku', 404);

        $stock->load(['item', 'supplier', 'uom', 'warehouse', 'coa']);

        $movements = $stock->movements()
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $activeReserves = $stock->reserves()
            ->where('status', 'Pending')
            ->with('requester')
            ->get();

        $page = 'Gudang Bahan Baku - Stok';

        return view('pages.admin.warehouse.gudang_bb.show', compact('stock', 'movements', 'activeReserves', 'page'));
    }

    /**
     * Daftar booking Pending untuk Gudang BB + form pengeluaran langsung RND.
     */
    public function pengeluaran(Request $request)
    {
        $reserves = StockReserve::with(['stock.item', 'stock.supplier', 'stock.uom', 'requester'])
            ->whereHas('stock', fn($q) => $q->byWarehouseCategory('Gudang Bahan Baku'))
            ->where('status', 'Pending')
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        $stocks = Stock::with(['item', 'supplier', 'uom'])
            ->byWarehouseCategory('Gudang Bahan Baku')
            ->release()
            ->orderBy('batch_number')
            ->get();

        $page = 'Gudang Bahan Baku - Pengeluaran';

        return view('pages.admin.warehouse.gudang_bb.pengeluaran', compact('reserves', 'stocks', 'page'));
    }

    /**
     * Proses pengeluaran stok (dari booking atau langsung RND).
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

            return redirect()->route('warehouse.gudang-bb.pengeluaran')
                ->with('success', 'Pengeluaran stok berhasil diproses.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }
}
