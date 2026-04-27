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
use Yajra\DataTables\Facades\DataTables;

class PenerimaanDariPoController extends Controller
{
    /**
     * Daftar semua penerimaan barang dari PO (history).
     */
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

    /**
     * Form penerimaan barang dari PO tertentu.
     */
    public function create(Request $request)
    {
        $po = ProcurementOrder::with(['supplier', 'items.uom'])->findOrFail($request->po_id);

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
        $page = 'Terima Barang — ' . $po->po_number;

        // Urutkan: INGREDIENT dulu, baru PACKAGING, OTHER
        $typeOrder = ['INGREDIENT' => 0, 'PACKAGING' => 1, 'OTHER' => 2];
        $po->setRelation('items', $po->items->sortBy(fn($i) => $typeOrder[$i->item_type] ?? 9)->values());

        return view('pages.admin.warehouse.penerimaan_po.create', compact('po', 'uoms', 'page'));
    }

    /**
     * Simpan penerimaan barang dari PO.
     */
    public function store(Request $request)
    {
        $request->validate([
            'procurement_order_id'              => 'required|exists:t_procurement_order,id',
            'received_date'                     => 'required|date',
            'delivery_note'                     => 'nullable|string|max:100',
            'sender_name'                       => 'nullable|string|max:255',
            'notes'                             => 'nullable|string',
            'attachment_file'                   => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:10240',
            'items'                             => 'required|array|min:1',
            'items.*.procurement_order_item_id' => 'required|exists:t_procurement_order_item,id',
            'items.*.description'               => 'required|string|max:500',
            'items.*.qty'                       => 'required|numeric|min:0',
            'items.*.netto'                     => 'nullable|numeric|min:0',
            'items.*.unit_id'                   => 'required|exists:m_uom,id',
            'items.*.notes'                     => 'nullable|string|max:500',
        ]);

        $po = ProcurementOrder::with('items')->findOrFail($request->procurement_order_id);

        DB::beginTransaction();
        try {
            $data = [
                'procurement_order_id' => $po->id,
                'receipt_number'       => GoodsReceipt::generateReceiptNumber(),
                'destination'          => 'Gudang Bahan Baku',
                'received_date'        => $request->received_date,
                'delivery_note'        => $request->delivery_note,
                'supplier_id'          => $po->supplier_id,
                'sender_name'          => $request->sender_name,
                'notes'                => $request->notes,
                'status'               => 'draft',
                'created_by_id'        => Auth::id(),
            ];

            if ($request->hasFile('attachment_file')) {
                $data['attachment_file'] = FileHelper::saveFile(
                    $request->file('attachment_file'), 'goods_receipts/header', 'gr_' . time()
                );
            }

            $receipt = GoodsReceipt::create($data);

            foreach ($request->items as $idx => $item) {
                // Skip item yang qty = 0 atau tidak ada qty (non-INGREDIENT atau sudah selesai)
                if (empty($item['qty']) || (float)$item['qty'] <= 0) continue;

                // Double-check: pastikan item ini memang INGREDIENT
                $poItem = ProcurementOrderItem::find($item['procurement_order_item_id']);
                if (!$poItem || $poItem->item_type !== 'INGREDIENT') continue;

                $itemData = [
                    'goods_receipt_id'          => $receipt->id,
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
            return redirect()->route('warehouse.penerimaan-po.show', $receipt->id)
                ->with('success', 'Penerimaan barang berhasil disimpan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    /**
     * Detail penerimaan barang.
     */
    public function show(GoodsReceipt $penerimaanPo)
    {
        $penerimaanPo->load(['supplier', 'procurementOrder.items.uom', 'creator', 'items.unit', 'items.procurementOrderItem']);
        $page = 'Detail Penerimaan — ' . $penerimaanPo->receipt_number;
        return view('pages.admin.warehouse.penerimaan_po.show', compact('page', 'penerimaanPo'));
    }

    /**
     * Form edit penerimaan (hanya draft).
     */
    public function edit(GoodsReceipt $penerimaanPo)
    {
        abort_if($penerimaanPo->status === 'confirmed', 403, 'Sudah dikonfirmasi, tidak bisa diedit.');

        $penerimaanPo->load(['procurementOrder.items.uom', 'items.unit', 'items.procurementOrderItem']);
        $po   = $penerimaanPo->procurementOrder;
        $uoms = Uom::orderBy('name')->get();
        $page = 'Edit Penerimaan — ' . $penerimaanPo->receipt_number;
        return view('pages.admin.warehouse.penerimaan_po.edit', compact('page', 'penerimaanPo', 'po', 'uoms'));
    }

    /**
     * Update penerimaan (hanya draft).
     */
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
     */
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
}
