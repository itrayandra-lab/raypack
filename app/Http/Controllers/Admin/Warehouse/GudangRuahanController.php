<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\ProductionItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockReserve;
use App\Models\Uom;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GudangRuahanController extends Controller
{
    public function __construct(private StockService $stockService) {}

    public function index(Request $request)
    {
        $query = Stock::with(['item', 'uom', 'warehouse'])
            ->byWarehouseCategory('Gudang Ruahan')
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
                      $iq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $stocks = $query->paginate(20)->withQueryString();
        $page = 'Gudang Ruahan - Stok';

        return view('pages.admin.warehouse.gudang_ruahan.index', compact('stocks', 'page'));
    }

    public function show(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Ruahan', 404);

        $stock->load(['item', 'uom', 'warehouse']);

        $movements = $stock->movements()
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $activeReserves = $stock->reserves()
            ->where('status', 'Pending')
            ->with('requester')
            ->get();

        $page = 'Gudang Ruahan - Stok';

        return view('pages.admin.warehouse.gudang_ruahan.show', compact('stock', 'movements', 'activeReserves', 'page'));
    }

    public function pengeluaran(Request $request)
    {
        $reserves = StockReserve::with(['stock.item', 'stock.uom', 'requester'])
            ->whereHas('stock', fn($q) => $q->byWarehouseCategory('Gudang Ruahan'))
            ->where('status', 'Pending')
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        $stocks = Stock::with(['item', 'uom'])
            ->byWarehouseCategory('Gudang Ruahan')
            ->release()
            ->orderBy('batch_number')
            ->get();

        $page = 'Gudang Ruahan - Pengeluaran';

        return view('pages.admin.warehouse.gudang_ruahan.pengeluaran', compact('reserves', 'stocks', 'page'));
    }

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

            return redirect()->route('warehouse.gudang-ruahan.pengeluaran')
                ->with('success', 'Pengeluaran stok berhasil diproses.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }
}
