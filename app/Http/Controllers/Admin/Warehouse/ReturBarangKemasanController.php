<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\ProcurementOrder;
use App\Models\ProcurementOrderItem;
use App\Models\ReturBarang;
use App\Models\ReturBarangItem;
use App\Models\Stock;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ReturBarangKemasanController extends Controller
{
    use \App\Http\Controllers\Concerns\HandlesReturnResolutions;

    public function __construct(private StockService $stockService) {}

    /**
     * Daftar retur barang kemasan.
     */
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('wh-bk.return.view'), 403);
        if ($request->ajax()) {
            $query = ReturBarang::with(['supplier', 'procurementOrder', 'dibuatOleh'])
                // Hanya retur yang terkait PO dengan item PACKAGING
                ->whereHas('items.procurementOrderItem', fn($q) => $q->where('item_type', 'PACKAGING'))
                ->orderByDesc('created_at');

            if ($request->filled('supplier_id')) {
                $query->where('supplier_id', $request->supplier_id);
            }
            if ($request->filled('date_from')) {
                $query->whereDate('tanggal_retur', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('tanggal_retur', '<=', $request->date_to);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('nomor_retur_link', fn($r) => '<a href="' . route('warehouse.retur-barang-kemasan.show', $r->id) . '" style="font-weight:bold;color:#1a73e8">' . $r->nomor_retur . '</a>')
                ->addColumn('po_number', fn($r) => $r->procurementOrder?->po_number ?? '-')
                ->addColumn('supplier_name', fn($r) => $r->supplier?->full_name ?? '-')
                ->addColumn('tanggal_retur_fmt', fn($r) => Carbon::parse($r->tanggal_retur)->format('d/m/Y'))
                ->addColumn('dibuat_oleh_name', fn($r) => $r->dibuatOleh?->name ?? '-')
                ->addColumn('action', function ($r) {
                    return '<a href="' . route('warehouse.retur-barang-kemasan.show', $r->id) . '" class="btn btn-xs btn-info"><i class="fa fa-eye"></i></a>';
                })
                ->rawColumns(['nomor_retur_link', 'action'])
                ->make(true);
        }

        $suppliers = \App\Models\Supplier::orderBy('supplier_name')->get();
        $page = 'Gudang Bahan Pengemas - Retur Barang';
        return view('pages.admin.warehouse.retur_barang_kemasan.index', compact('page', 'suppliers'));
    }

    /**
     * Form buat retur barang kemasan.
     */
    public function create(Request $request)
    {
        abort_unless(auth()->user()->can('wh-bk.return.create'), 403);
        // Ambil PO yang punya item PACKAGING dan sudah pernah diterima (status Partial atau Received)
        $pos = ProcurementOrder::with(['supplier', 'items.uom'])
            ->whereIn('status', ['Partial', 'Received', 'Return'])
            ->whereHas('items', fn($q) => $q->where('item_type', 'PACKAGING')->where('qty_received', '>', 0))
            ->orderByDesc('po_date')
            ->get();

        $page = 'Buat Retur Barang Kemasan';
        return view('pages.admin.warehouse.retur_barang_kemasan.create', compact('page', 'pos'));
    }

    /**
     * Simpan retur barang kemasan dengan integrasi Stock.
     */
    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('wh-bk.return.create'), 403);
        $request->validate([
            'procurement_order_id'                => 'required|exists:t_procurement_order,id',
            'tanggal_retur'                       => 'required|date',
            'no_invoice_retur'                    => 'nullable|string|max:100',
            'alasan'                              => 'required|string',
            'catatan'                             => 'nullable|string|max:500',
            'items'                               => 'required|array|min:1',
            'items.*.procurement_order_item_id'   => 'required|exists:t_procurement_order_item,id',
            'items.*.stocks'                      => 'required|array|min:1',
            'items.*.stocks.*.stock_id'           => 'nullable|exists:t_stock,id',
            'items.*.stocks.*.qty_retur'          => 'nullable|numeric|min:0',
            'items.*.alasan_item'                 => 'nullable|string|max:500',
        ]);

        $po = ProcurementOrder::findOrFail($request->procurement_order_id);

        DB::beginTransaction();
        try {
            $retur = ReturBarang::create([
                'nomor_retur'          => ReturBarang::generateNomorRetur(),
                'procurement_order_id' => $po->id,
                'supplier_id'          => $po->supplier_id,
                'tanggal_retur'        => $request->tanggal_retur,
                'no_invoice_retur'     => $request->no_invoice_retur,
                'alasan'               => $request->alasan,
                'catatan'              => $request->catatan,
                'dibuat_oleh'          => Auth::id(),
            ]);

            foreach ($request->items as $item) {
                $totalQtyRetur = 0;

                foreach ($item['stocks'] as $stockEntry) {
                    $qty = (float) ($stockEntry['qty_retur'] ?? 0);
                    if ($qty <= 0) continue;

                    $totalQtyRetur += $qty;

                    ReturBarangItem::create([
                        'retur_barang_id'          => $retur->id,
                        'procurement_order_item_id'=> $item['procurement_order_item_id'],
                        'stock_id'                 => !empty($stockEntry['stock_id']) ? $stockEntry['stock_id'] : null,
                        'qty_retur'                => $qty,
                        'alasan_item'              => $item['alasan_item'] ?? null,
                    ]);

                    if (!empty($stockEntry['stock_id'])) {
                        $stock = Stock::find($stockEntry['stock_id']);
                        if ($stock) {
                            try {
                                $this->stockService->returnStock(
                                    $stock,
                                    $qty,
                                    $retur->nomor_retur,
                                    $request->alasan . ($item['alasan_item'] ? ' | ' . $item['alasan_item'] : ''),
                                    Auth::id()
                                );
                            } catch (\Exception $e) {
                                throw new \Exception("Gagal mengurangi stok batch {$stock->batch_number}: " . $e->getMessage());
                            }
                        }
                    }
                }

                if ($totalQtyRetur > 0) {
                    $poItem = ProcurementOrderItem::find($item['procurement_order_item_id']);
                    if ($poItem) {
                        $poItem->decrement('qty_received', $totalQtyRetur);
                    }
                }
            }

            // Update status PO berdasarkan kondisi aktual
            $po->load('items');
            $totalQty     = $po->items->sum('quantity');
            $totalReceived = $po->items->sum('qty_received');
            $anyReceived  = $po->items->some(fn($i) => $i->qty_received > 0);
            $allReturned  = $po->items->every(fn($i) => $i->qty_received <= 0);
            $allFull      = $po->items->every(fn($i) => $i->qty_received >= $i->quantity);

            if ($allReturned) {
                // Semua qty_received = 0, semua barang dikembalikan
                $po->update(['status' => 'Return']);
            } elseif ($allFull) {
                // Semua item masih terpenuhi penuh
                $po->update(['status' => 'Received']);
            } elseif ($anyReceived) {
                // Ada yang diterima, ada yang diretur sebagian
                $po->update(['status' => 'Partial']);
            } else {
                $po->update(['status' => 'Sent']);
            }

            DB::commit();
            return redirect()->route('warehouse.retur-barang-kemasan.show', $retur->id)
                ->with('success', 'Retur barang kemasan berhasil dibuat. Stok dan status PO telah diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    /**
     * Detail retur barang kemasan.
     */
    public function show(ReturBarang $returBarang)
    {
        abort_unless(auth()->user()->can('wh-bk.return.view'), 403);
        $returBarang->load([
            'supplier', 'procurementOrder', 'dibuatOleh',
            'items.procurementOrderItem.uom', 'items.stock.convertedUom',
            'items.resolutions.replacementPo', 'resolutions',
        ]);
        $canDecide = auth()->user()->can('edit procurement orders');
        $page = 'Detail Retur Kemasan — ' . $returBarang->nomor_retur;
        return view('pages.admin.warehouse.retur_barang_kemasan.show', compact('page', 'returBarang', 'canDecide'));
    }

    /**
     * Hapus retur barang kemasan dan kembalikan qty_received ke PO item + reversal stock.
     */
    public function destroy(ReturBarang $returBarang)
    {
        abort_unless(auth()->user()->can('wh-bk.return.delete'), 403);
        DB::beginTransaction();
        try {
            $po = $returBarang->procurementOrder;

            // Kembalikan qty_received ke PO item dan reversal stock
            foreach ($returBarang->items as $item) {
                $poItem = ProcurementOrderItem::find($item->procurement_order_item_id);
                if ($poItem) {
                    $poItem->increment('qty_received', $item->qty_retur);
                }

                // Reversal stock jika ada stock_id
                if ($item->stock_id) {
                    $stock = Stock::find($item->stock_id);
                    if ($stock) {
                        try {
                            $this->stockService->reverseReturn(
                                $stock,
                                (float) $item->qty_retur,
                                'CANCEL-' . $returBarang->nomor_retur,
                                Auth::id()
                            );
                        } catch (\Exception $e) {
                            throw new \Exception("Gagal reversal stok batch {$stock->batch_number}: " . $e->getMessage());
                        }
                    }
                }
            }

            // Hapus items dan retur
            $returBarang->items()->delete();
            $returBarang->delete();

            // Recalculate status PO
            if ($po) {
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
            return redirect()->route('warehouse.retur-barang-kemasan.index')
                ->with('success', 'Retur berhasil dihapus. Qty PO dan stok telah dikembalikan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus: ' . $e->getMessage());
        }
    }

    /**
     * API: Get items dari PO untuk form retur dengan data stock (PACKAGING).
     */
    public function getPoItems(Request $request)
    {
        $po = ProcurementOrder::with(['items.uom'])->findOrFail($request->po_id);

        // Hanya item PACKAGING yang sudah pernah diterima
        $items = $po->items
            ->where('item_type', 'PACKAGING')
            ->where('qty_received', '>', 0)
            ->map(function ($item) use ($po) {
                // Ambil stock yang terkait dengan PO ini dan item ini
                $stocks = Stock::where('po_reference', $po->po_number)
                    ->where('item_id', $item->item_id)
                    ->where('item_type', 'PackagingType')
                    ->where('qty_total', '>', 0)
                    ->orderBy('date_in', 'desc')
                    ->get()
                    ->map(function ($stock) {
                        return [
                            'id'           => $stock->id,
                            'batch_number' => $stock->batch_number,
                            'qty_total'    => (float) $stock->qty_total,
                            'uom_symbol'   => $stock->uom?->symbol ?? '-',
                            'date_in'      => $stock->date_in?->format('d/m/Y'),
                        ];
                    });

                return [
                    'id'           => $item->id,
                    'item_name'    => $item->item_name,
                    'quantity'     => (float) $item->quantity,
                    'qty_received' => (float) $item->qty_received,
                    'uom_symbol'   => $item->uom?->symbol ?? '-',
                    'stocks'       => $stocks,
                ];
            })->values();

        return response()->json(['items' => $items]);
    }
}
