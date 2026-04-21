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

class GudangBBController extends Controller
{
    public function __construct(private StockService $stockService) {}

    /**
     * Tampilkan daftar PO dari modul Purchasing dengan filter kategori Bahan Baku.
     */
    public function pembelian(Request $request)
    {
        // PO dengan item bahan baku: item yang memiliki description atau product_id
        // (PO IN dari supplier untuk kebutuhan bahan baku)
        $query = PurchaseOrder::with(['supplier', 'items.uom', 'statusOrder'])
            ->where('type', 'in')
            ->orderBy('po_date', 'desc');

        // Filter berdasarkan supplier
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // Filter berdasarkan tanggal PO
        if ($request->filled('date_from')) {
            $query->whereDate('po_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('po_date', '<=', $request->date_to);
        }

        // Filter berdasarkan nomor PO
        if ($request->filled('search')) {
            $query->where('po_number', 'like', '%' . $request->search . '%');
        }

        $pos = $query->paginate(20)->withQueryString();
        $suppliers = Supplier::orderBy('supplier_name')->get();
        $page = 'Gudang Bahan Baku - Pembelian';

        return view('pages.admin.warehouse.gudang_bb.pembelian', compact('pos', 'suppliers', 'page'));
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
