<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\ProcurementOrder;
use App\Models\ProcurementOrderItem;
use App\Models\ReturBarang;
use App\Models\ReturBarangItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ReturBarangController extends Controller
{
    /**
     * Daftar retur barang.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = ReturBarang::with(['supplier', 'procurementOrder', 'dibuatOleh'])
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
                ->addColumn('nomor_retur_link', fn($r) => '<a href="' . route('warehouse.retur-barang.show', $r->id) . '" style="font-weight:bold;color:#1a73e8">' . $r->nomor_retur . '</a>')
                ->addColumn('po_number', fn($r) => $r->procurementOrder?->po_number ?? '-')
                ->addColumn('supplier_name', fn($r) => $r->supplier?->full_name ?? '-')
                ->addColumn('tanggal_retur_fmt', fn($r) => Carbon::parse($r->tanggal_retur)->format('d/m/Y'))
                ->addColumn('dibuat_oleh_name', fn($r) => $r->dibuatOleh?->name ?? '-')
                ->addColumn('action', function ($r) {
                    return '<a href="' . route('warehouse.retur-barang.show', $r->id) . '" class="btn btn-xs btn-info"><i class="fa fa-eye"></i></a>';
                })
                ->rawColumns(['nomor_retur_link', 'action'])
                ->make(true);
        }

        $suppliers = \App\Models\Supplier::orderBy('supplier_name')->get();
        $page = 'Gudang Bahan Baku - Retur Barang';
        return view('pages.admin.warehouse.retur_barang.index', compact('page', 'suppliers'));
    }

    /**
     * Form buat retur barang.
     */
    public function create(Request $request)
    {
        // Ambil PO yang sudah pernah diterima (status Partial atau Received)
        $pos = ProcurementOrder::with(['supplier', 'items.uom'])
            ->whereIn('status', ['Partial', 'Received'])
            ->orderByDesc('po_date')
            ->get();

        $page = 'Buat Retur Barang';
        return view('pages.admin.warehouse.retur_barang.create', compact('page', 'pos'));
    }

    /**
     * Simpan retur barang.
     */
    public function store(Request $request)
    {
        $request->validate([
            'procurement_order_id'              => 'required|exists:t_procurement_order,id',
            'tanggal_retur'                     => 'required|date',
            'no_invoice_retur'                  => 'required|string|max:100',
            'alasan'                            => 'required|string',
            'catatan'                           => 'nullable|string|max:500',
            'items'                             => 'required|array|min:1',
            'items.*.procurement_order_item_id' => 'required|exists:t_procurement_order_item,id',
            'items.*.qty_retur'                 => 'required|numeric|min:0.001',
            'items.*.alasan_item'               => 'nullable|string|max:500',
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
                ReturBarangItem::create([
                    'retur_barang_id'          => $retur->id,
                    'procurement_order_item_id'=> $item['procurement_order_item_id'],
                    'qty_retur'                => $item['qty_retur'],
                    'alasan_item'              => $item['alasan_item'] ?? null,
                ]);

                // Kurangi qty_received di PO item
                $poItem = ProcurementOrderItem::find($item['procurement_order_item_id']);
                if ($poItem) {
                    $poItem->decrement('qty_received', $item['qty_retur']);
                }
            }

            // Update status PO jadi Return
            $po->update(['status' => 'Return']);

            DB::commit();
            return redirect()->route('warehouse.retur-barang.show', $retur->id)
                ->with('success', 'Retur barang berhasil dibuat. Status PO diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    /**
     * Detail retur barang.
     */
    public function show(ReturBarang $returBarang)
    {
        $returBarang->load(['supplier', 'procurementOrder', 'dibuatOleh', 'items.procurementOrderItem.uom']);
        $page = 'Detail Retur — ' . $returBarang->nomor_retur;
        return view('pages.admin.warehouse.retur_barang.show', compact('page', 'returBarang'));
    }

    /**
     * API: Get items dari PO untuk form retur.
     */
    public function getPoItems(Request $request)
    {
        $po = ProcurementOrder::with(['items.uom'])->findOrFail($request->po_id);

        $items = $po->items->map(function ($item) {
            return [
                'id'           => $item->id,
                'item_name'    => $item->item_name,
                'quantity'     => (float) $item->quantity,
                'qty_received' => (float) $item->qty_received,
                'uom_symbol'   => $item->uom?->symbol ?? '-',
            ];
        });

        return response()->json(['items' => $items]);
    }
}
