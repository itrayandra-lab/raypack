<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Models\StockReserve;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PpicBookingController extends Controller
{
    public function __construct(private StockService $stockService) {}

    /**
     * Tampilkan daftar stok Release (untuk form booking) + daftar booking aktif (Pending)
     * milik user yang login. Support filter warehouses_category (BB/BK).
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        $stockQuery = Stock::with(['item', 'supplier', 'uom', 'warehouse'])
            ->where('status_qc', 'Release')
            ->where('qty_available', '>', 0)
            ->orderBy('date_in', 'asc');

        if ($request->filled('warehouses_category')) {
            $stockQuery->where('warehouses_category', $request->warehouses_category);
        }

        $stocks = $stockQuery->paginate(20, ['*'], 'stocks_page')->withQueryString();

        $bookings = StockReserve::with(['stock.item', 'stock.uom'])
            ->where('requester_id', $userId)
            ->where('status', 'Pending')
            ->orderBy('created_at', 'desc')
            ->paginate(20, ['*'], 'bookings_page')
            ->withQueryString();

        $page = 'PPIC Booking';

        return view('pages.admin.warehouse.ppic.booking', compact('stocks', 'bookings', 'page'));
    }

    /**
     * Validasi input dan buat booking baru via StockService::bookStock().
     */
    public function store(Request $request)
    {
        $request->validate([
            'stock_id'     => 'required|exists:t_stock,id',
            'qty'          => 'required|numeric|min:0.001',
            'reference_no' => 'required|string',
            'keterangan'   => 'nullable|string',
        ]);

        $stock  = Stock::findOrFail($request->stock_id);
        $userId = Auth::id();

        try {
            $this->stockService->bookStock(
                $stock,
                (float) $request->qty,
                $request->reference_no,
                $request->keterangan ?? '',
                $userId
            );
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal membuat booking: ' . $e->getMessage());
        }

        return redirect()->route('warehouse.ppic.booking')
            ->with('success', 'Booking stok batch ' . $stock->batch_number . ' berhasil dibuat.');
    }

    /**
     * Batalkan booking. Hanya bisa dilakukan oleh pemilik booking atau admin.
     */
    public function cancel(StockReserve $reserve)
    {
        $user = Auth::user();

        if ($reserve->requester_id !== $user->id && !$user->hasRole('admin')) {
            return back()->with('error', 'Anda tidak memiliki izin untuk membatalkan booking ini.');
        }

        try {
            $this->stockService->cancelBooking($reserve, $user->id);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal membatalkan booking: ' . $e->getMessage());
        }

        return redirect()->route('warehouse.ppic.booking')
            ->with('success', 'Booking berhasil dibatalkan.');
    }
}
