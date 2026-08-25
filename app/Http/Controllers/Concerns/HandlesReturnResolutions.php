<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Controllers\Admin\Purchasing\ProcurementOrderController;
use App\Models\ProcurementOrder;
use App\Models\ProcurementOrderItem;
use App\Models\ReturnResolution;
use App\Models\ReturBarang;
use App\Models\ReturBarangItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan supplier atas barang yang diretur (refund / penggantian)
 * dan pembuatan PO pengganti — dipakai modul retur Bahan Baku & Kemasan
 * (keduanya menyimpan data di tabel t_retur_barang yang sama).
 */
trait HandlesReturnResolutions
{
    /**
     * Catat keputusan supplier untuk satu item retur.
     */
    public function storeResolution(Request $request, ReturBarang $returBarang)
    {
        abort_unless(auth()->user()->can('edit procurement orders'), 403);

        $validated = $request->validate([
            'retur_barang_item_id' => 'required|exists:t_retur_barang_item,id',
            'resolution_type'      => 'required|in:Replacement,Refund,NoAction',
            'qty'                  => 'nullable|numeric|min:0.0001',
            'refund_amount'        => 'nullable|numeric|min:0',
            'notes'                => 'nullable|string|max:500',
        ]);

        // Pastikan item benar milik retur ini
        $item = ReturBarangItem::where('retur_barang_id', $returBarang->id)
            ->findOrFail($validated['retur_barang_item_id']);

        // Refund wajib punya nominal uang
        if ($validated['resolution_type'] === 'Refund' && (float) ($validated['refund_amount'] ?? 0) <= 0) {
            return back()->with('error', 'Nilai uang kembali (Rp) wajib diisi untuk resolusi Uang Kembali.');
        }

        $qty = (float) ($validated['qty'] ?? 0);
        if ($qty <= 0) {
            // Default: seluruh sisa yang belum selesai
            $qty = $item->sisaBelumSelesai();
        }
        if ($qty <= 0) {
            return back()->with('error', 'Item ini sudah sepenuhnya ada keputusannya.');
        }

        // Total penyelesaian tidak boleh melebihi qty yang diretur
        if ($qty > $item->sisaBelumSelesai() + 0.0001) {
            return back()->with('error', 'Qty keputusan melebihi sisa yang belum diselesaikan (' . rtrim(rtrim(number_format($item->sisaBelumSelesai(), 4, '.', ','), '0'), '.') . ').');
        }

        ReturnResolution::create([
            'retur_barang_id'      => $returBarang->id,
            'retur_barang_item_id' => $item->id,
            'resolution_type'      => $validated['resolution_type'],
            'qty'                  => $qty,
            'refund_amount'        => $validated['resolution_type'] === 'Refund' ? ($validated['refund_amount'] ?? 0) : null,
            'replacement_po_id'    => null,
            'notes'                => $validated['notes'] ?? null,
            'decided_by'           => Auth::id(),
            'decided_at'           => now(),
        ]);

        return back()->with('success', 'Keputusan supplier berhasil dicatat.');
    }

    /**
     * Hapus catatan keputusan (hanya jika belum terhubung PO pengganti).
     */
    public function destroyResolution(ReturnResolution $resolution)
    {
        abort_unless(auth()->user()->can('edit procurement orders'), 403);

        if ($resolution->replacement_po_id) {
            return response()->json(['success' => false, 'message' => 'Keputusan sudah dituangkan menjadi PO pengganti dan tidak dapat dihapus.'], 422);
        }

        $resolution->delete();
        return response()->json(['success' => true, 'message' => 'Keputusan berhasil dihapus.']);
    }

    /**
     * Buat PO pengganti dari resolusi Replacement yang belum dituangkan.
     * PO baru berstatus Draft dan terhubung ke PO asal + return ini.
     */
    public function storeReplacement(Request $request, ReturBarang $returBarang)
    {
        abort_unless(auth()->user()->can('create procurement orders'), 403);

        $validated = $request->validate([
            'resolution_ids'   => 'required|array|min:1',
            'resolution_ids.*' => 'integer',
        ]);

        /** @var ProcurementOrder $originalPo */
        $originalPo = $returBarang->procurementOrder;
        if (!$originalPo) {
            return back()->with('error', 'PO asal tidak ditemukan.');
        }

        // Kumpulkan resolusi Replacement yang valid & belum punya PO
        $resolutions = ReturnResolution::whereIn('id', $validated['resolution_ids'])
            ->where('retur_barang_id', $returBarang->id)
            ->where('resolution_type', ReturnResolution::TYPE_REPLACEMENT)
            ->whereNull('replacement_po_id')
            ->get();

        if ($resolutions->isEmpty()) {
            return back()->with('error', 'Tidak ada resolusi penggantian yang bisa dituangkan.');
        }

        DB::beginTransaction();
        try {
            $poNumber = app(ProcurementOrderController::class)->generatePoNumber();

            $newPo = ProcurementOrder::create([
                'po_number'        => $poNumber,
                'po_date'          => now()->toDateString(),
                'supplier_id'      => $originalPo->supplier_id,
                'status'           => 'Draft',
                'is_ppn'           => $originalPo->is_ppn,
                'tax_rate'         => $originalPo->tax_rate,
                'discount_mode'    => 'nominal',
                'note'             => 'PO pengganti dari retur ' . $returBarang->nomor_retur . ' (PO asal ' . $originalPo->po_number . ')',
                'created_by'       => Auth::id(),
                'subtotal'         => 0,
                'tax_amount'       => 0,
                'grand_total'      => 0,
                'original_po_id'   => $originalPo->id,
                'source_return_id' => $returBarang->id,
            ]);

            foreach ($resolutions as $resolution) {
                $srcItem = $resolution->returBarItem->procurementOrderItem;
                if (!$srcItem) continue;

                // Konversi qty dari satuan batch stok (mis. gr) ke satuan PO (mis. kg).
                // Untuk PACKAGING tanpa konversi, qty dipakai apa adanya.
                $qtyPo = $resolution->returBarItem->konversiKeSatuanPo((float) $resolution->qty);
                if ($qtyPo <= 0) continue;

                $calc = ProcurementOrderItem::calcTotals([
                    'kurs'             => $srcItem->kurs,
                    'price_foreign'    => $srcItem->price_foreign,
                    'price_idr'        => $srcItem->price_idr,
                    'quantity'         => $qtyPo,
                    'discount_percent' => $srcItem->discount_percent,
                ]);

                ProcurementOrderItem::create([
                    'procurement_order_id'     => $newPo->id,
                    'purchase_request_item_id' => null,
                    'item_type'                => $srcItem->item_type,
                    'item_id'                  => $srcItem->item_id,
                    'item_name'                => $srcItem->item_name,
                    'quantity'                 => $qtyPo,
                    'qty_received'             => 0,
                    'uom_id'                   => $srcItem->uom_id,
                    'currency_code'            => $srcItem->currency_code,
                    'kurs'                     => $srcItem->kurs,
                    'price_foreign'            => $srcItem->price_foreign,
                    'price_idr'                => $srcItem->price_idr,
                    'idr_result'               => $calc['idr_result'],
                    'discount_percent'         => $srcItem->discount_percent,
                    'total_price'              => $calc['total_price'],
                    'note'                     => 'Pengganti retur ' . $returBarang->nomor_retur,
                ]);

                $resolution->update(['replacement_po_id' => $newPo->id]);
            }

            $newPo->recalculateTotals();

            // Notify Purchasing division bahwa PO pengganti sudah dibuat
            $purDiv = \App\Models\Division::where('code_div', 'PUR')->first();
            if ($purDiv) {
                \App\Models\Notification::create([
                    'title'          => 'PO Pengganti Dibuat',
                    'message'        => Auth::user()->name . ' membuat PO pengganti <strong>' . $newPo->po_number . '</strong> dari retur <strong>' . $returBarang->nomor_retur . '</strong> (PO asal ' . $originalPo->po_number . '). Status masih Draft — silakan review lalu kirim ke supplier.',
                    'type'           => 'info',
                    'redirect_url'   => route('procurement-orders.show', $newPo->id),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $purDiv->id,
                ]);
            }

            DB::commit();

            return redirect()->route('procurement-orders.show', $newPo->id)
                ->with('success', 'PO pengganti ' . $newPo->po_number . ' berhasil dibuat sebagai Draft dan terhubung ke retur ' . $returBarang->nomor_retur . '.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat PO pengganti: ' . $e->getMessage());
        }
    }
}
