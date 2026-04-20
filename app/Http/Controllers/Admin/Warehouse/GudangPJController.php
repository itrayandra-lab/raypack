<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\IngredientsTechnical;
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
        $query = Stock::with(['item', 'uom', 'warehouse'])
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
                  ->orWhereHas('item', function ($iq) use ($search) {
                      $iq->where('ingredient_name', 'like', "%{$search}%");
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
        $items      = IngredientsTechnical::orderBy('ingredient_name')->get();
        $uoms       = Uom::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('wh_name')->get();
        $page = 'Gudang Produk Jadi - Edit Stok';
        return view('pages.admin.warehouse.gudang_pj.edit', compact('stock', 'items', 'uoms', 'warehouses', 'page'));
    }

    /**
     * Simpan perubahan stok produk jadi.
     */
    public function update(Request $request, Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);

        $request->validate([
            'item_id'      => 'required|exists:m_ingredients_technical,id',
            'warehouse_id' => 'required|exists:m_warehouse,id',
            'uom_id'       => 'required|exists:m_uom,id',
            'date_in'      => 'required|date',
            'expiry_date'  => 'nullable|date',
            'qty_total'    => 'required|numeric|min:0',
            'note'         => 'nullable|string',
        ]);

        $stock->update([
            'item_id'      => $request->item_id,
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
     * Hapus stok produk jadi.
     */
    public function destroy(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);

        $batchNumber = $stock->batch_number;
        $stock->movements()->delete();
        $stock->reserves()->delete();
        if ($stock->coa) $stock->coa()->delete();
        $stock->delete();

        return redirect()->route('warehouse.gudang-pj.index')
            ->with('success', "Stok batch {$batchNumber} berhasil dihapus.");
    }

    /**
     * Detail stok produk jadi + riwayat StockMovement.
     * Requirements: 10.1
     */
    public function show(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);

        $stock->load(['item', 'uom', 'warehouse', 'coa']);

        $movements = $stock->movements()
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $activeReserves = $stock->reserves()
            ->where('status', 'Pending')
            ->with('requester')
            ->get();

        $page = 'Gudang Produk Jadi - Stok';

        return view('pages.admin.warehouse.gudang_pj.show', compact('stock', 'movements', 'activeReserves', 'page'));
    }

    /**
     * Daftar booking Pending untuk Gudang PJ + form pengeluaran langsung.
     * Requirements: 10.1
     */
    public function pengeluaran(Request $request)
    {
        $reserves = StockReserve::with(['stock.item', 'stock.uom', 'requester'])
            ->whereHas('stock', fn($q) => $q->byWarehouseCategory('Gudang Produk Jadi'))
            ->where('status', 'Pending')
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        $stocks = Stock::with(['item', 'uom'])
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

            return redirect()->route('warehouse.gudang-pj.pengeluaran')
                ->with('success', 'Pengeluaran stok berhasil diproses.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }
}
