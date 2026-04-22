<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\IngredientsTechnical;
use App\Models\PurchaseOrder;
use App\Models\Stock;
use App\Models\StockReserve;
use App\Models\Supplier;
use App\Models\Uom;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GudangBKController extends Controller
{
    /**
     * Sub-kategori item untuk Gudang Bahan Pengemas (Req 9.4).
     */
    public const ITEM_CATEGORIES = [
        'Case Botol',
        'Tube',
        'Pot',
        'Pouch',
        'Sachet',
        'Jerigen',
        'Dus',
        'Stiker',
        'Sheet Mask',
        'Plastik Shrink',
        'Spons',
    ];

    public function __construct(private StockService $stockService) {}

    /**
     * Tampilkan daftar PO dari modul Purchasing dengan filter kategori Bahan Pengemas.
     */
    public function pembelian(Request $request)
    {
        $query = PurchaseOrder::with(['supplier', 'items.uom', 'statusOrder'])
            ->where('type', 'in')
            ->orderBy('po_date', 'desc');

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('po_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('po_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $query->where('po_number', 'like', '%' . $request->search . '%');
        }

        $pos = $query->paginate(20)->withQueryString();
        $suppliers = Supplier::orderBy('supplier_name')->get();
        $page = 'Gudang Bahan Pengemas - Pembelian';

        return view('pages.admin.warehouse.gudang_bk.pembelian', compact('pos', 'suppliers', 'page'));
    }

    /**
     * Daftar stok Gudang Bahan Pengemas dengan filter.
     */
    public function index(Request $request)
    {
        $query = Stock::with(['item', 'supplier', 'uom', 'warehouse'])
            ->byWarehouseCategory('Gudang Bahan Pengemas')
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
        $page = 'Gudang Bahan Pengemas - Stok';

        return view('pages.admin.warehouse.gudang_bk.index', compact('stocks', 'suppliers', 'page'));
    }

    /**
     * Form penerimaan baru.
     */
    public function create()
    {
        $suppliers      = Supplier::orderBy('supplier_name')->get();
        $items          = IngredientsTechnical::orderBy('ingredient_name')->get();
        $uoms           = Uom::orderBy('name')->get();
        $warehouses     = Warehouse::orderBy('wh_name')->get();
        $itemCategories = self::ITEM_CATEGORIES;
        $page = 'Gudang Bahan Pengemas - Penerimaan';

        return view('pages.admin.warehouse.gudang_bk.create', compact('suppliers', 'items', 'uoms', 'warehouses', 'itemCategories', 'page'));
    }

    /**
     * Simpan penerimaan baru ke Gudang Bahan Pengemas.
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
            'item_category'  => 'required|string|in:' . implode(',', self::ITEM_CATEGORIES),
        ]);

        $userId = Auth::id();
        $uomSymbol = Uom::find($request->uom_id)?->symbol ?? 'pcs';

        try {
            $this->stockService->receiveStock([
                'prefix'              => 'BK',
                'item_type'           => 'IngredientsTechnical',
                'item_id'             => $request->item_id,
                'supplier_id'         => $request->supplier_id,
                'warehouse_id'        => $request->warehouse_id,
                'warehouses_category' => 'Gudang Bahan Pengemas',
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

            return redirect()->route('warehouse.gudang-bk.index')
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
        abort_if($stock->warehouses_category !== 'Gudang Bahan Pengemas', 404);
        $suppliers      = Supplier::orderBy('supplier_name')->get();
        $items          = IngredientsTechnical::orderBy('ingredient_name')->get();
        $uoms           = Uom::orderBy('name')->get();
        $warehouses     = Warehouse::orderBy('wh_name')->get();
        $itemCategories = self::ITEM_CATEGORIES;
        $page = 'Gudang Bahan Pengemas - Edit Stok';
        return view('pages.admin.warehouse.gudang_bk.edit', compact('stock', 'suppliers', 'items', 'uoms', 'warehouses', 'itemCategories', 'page'));
    }

    /**
     * Simpan perubahan stok.
     */
    public function update(Request $request, Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Bahan Pengemas', 404);

        $request->validate([
            'item_id'       => 'required|exists:m_ingredients_technical,id',
            'supplier_id'   => 'required|exists:m_supplier,id',
            'warehouse_id'  => 'required|exists:m_warehouse,id',
            'uom_id'        => 'required|exists:m_uom,id',
            'date_in'       => 'required|date',
            'expiry_date'   => 'nullable|date',
            'qty_total'     => 'required|numeric|min:0',
            'item_category' => 'required|string|in:' . implode(',', self::ITEM_CATEGORIES),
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

        return redirect()->route('warehouse.gudang-bk.show', $stock)
            ->with('success', 'Data stok berhasil diperbarui.');
    }

    /**
     * Hapus stok beserta movements dan reserves.
     */
    public function destroy(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Bahan Pengemas', 404);

        $batchNumber = $stock->batch_number;
        $stock->movements()->delete();
        $stock->reserves()->delete();
        if ($stock->coa) $stock->coa()->delete();
        $stock->delete();

        return redirect()->route('warehouse.gudang-bk.index')
            ->with('success', "Stok batch {$batchNumber} berhasil dihapus.");
    }

    /**
     * Detail stok + riwayat StockMovement + booking aktif.
     */
    public function show(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Bahan Pengemas', 404);

        $stock->load(['item', 'supplier', 'uom', 'warehouse', 'coa']);

        $movements = $stock->movements()
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $activeReserves = $stock->reserves()
            ->where('status', 'Pending')
            ->with('requester')
            ->get();

        $page = 'Gudang Bahan Pengemas - Stok';

        return view('pages.admin.warehouse.gudang_bk.show', compact('stock', 'movements', 'activeReserves', 'page'));
    }

    /**
     * Daftar booking Pending untuk Gudang BK + form pengeluaran langsung RND.
     */
    public function pengeluaran(Request $request)
    {
        $reserves = StockReserve::with(['stock.item', 'stock.supplier', 'stock.uom', 'requester'])
            ->whereHas('stock', fn($q) => $q->byWarehouseCategory('Gudang Bahan Pengemas'))
            ->where('status', 'Pending')
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        $stocks = Stock::with(['item', 'supplier', 'uom'])
            ->byWarehouseCategory('Gudang Bahan Pengemas')
            ->release()
            ->orderBy('batch_number')
            ->get();

        $page = 'Gudang Bahan Pengemas - Pengeluaran';

        return view('pages.admin.warehouse.gudang_bk.pengeluaran', compact('reserves', 'stocks', 'page'));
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

            return redirect()->route('warehouse.gudang-bk.pengeluaran')
                ->with('success', 'Pengeluaran stok berhasil diproses.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }
}
