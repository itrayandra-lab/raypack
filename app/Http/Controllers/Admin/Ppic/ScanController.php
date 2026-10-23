<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\SekunderBox;
use App\Models\Stock;
use App\Services\SekunderBoxStockService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ScanController extends Controller
{
    public function __construct(
        private StockService $stockService,
        private SekunderBoxStockService $sekunderStock,
    ) {}

    public function showByUuid($uuid)
    {
        $box = SekunderBox::where('uuid', $uuid)->first();

        // QR tidak valid / dus tidak ditemukan → halaman publik yang jelas (bukan 404 polos).
        if (!$box) {
            return response()->view('pages.admin.ppic.scan.public_invalid', compact('uuid'), 404);
        }

        // Konsisten: user login diarahkan ke halaman portal; tanpa login → halaman verifikasi publik.
        if (auth()->check()) {
            return redirect()->route('ppic.sekunder-label.dus', ['uuid' => $box->uuid]);
        }

        return view('pages.admin.ppic.scan.public', compact('box'));
    }

    public function qcAction(Request $request, $uuid)
    {
        abort_unless(auth()->user()->can('qc.process') || auth()->user()->can('ppic.produksi.update'), 403);

        $request->validate([
            'qc_status' => 'required|in:qc_pass,qc_fail,karantina',
            'note' => 'nullable|string|max:500',
        ]);

        $box = SekunderBox::where('uuid', $uuid)->firstOrFail();
        $box->update([
            'qc_status' => $request->qc_status,
            'remarks' => $request->note ? ($box->remarks ? $box->remarks . "\n[QC] " . $request->note : '[QC] ' . $request->note) : $box->remarks,
            'updated_by' => Auth::id(),
        ]);

        return response()->json(['success' => true, 'message' => 'Status QC berhasil diperbarui.']);
    }

    public function gudangTerima($uuid)
    {
        abort_unless(auth()->user()->can('gudang-pj.receiving.receive'), 403);

        $box = SekunderBox::with('productionItem')->where('uuid', $uuid)->firstOrFail();

        try {
            DB::transaction(function () use ($box) {
                $locked = SekunderBox::lockForUpdate()->findOrFail($box->id);

                if ($locked->warehouse_status !== 'dikirim') {
                    throw new \Exception('Dus sudah tidak berstatus dikirim (kemungkinan sudah ditarik PPIC atau diterima).');
                }
                if ($locked->needs_reprint) {
                    throw new \Exception('Label dus sudah berubah. Minta PPIC print ulang sebelum diterima.');
                }

                $this->sekunderStock->createStockFromBox($locked);
                $locked->update([
                    'warehouse_status' => 'diterima',
                    'updated_by' => Auth::id(),
                ]);
            });

            return response()->json(['success' => true, 'message' => 'Barang berhasil diterima di gudang.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal menerima: ' . $e->getMessage()], 422);
        }
    }

    public function gudangKeluarkan(Request $request, $uuid)
    {
        abort_unless(auth()->user()->can('gudang-pj.release'), 403);

        $request->validate([
            'qty' => 'nullable|numeric|min:0.001',
            'note' => 'nullable|string|max:500',
        ]);

        $box = SekunderBox::with('productionItem')->where('uuid', $uuid)->firstOrFail();

        $qty = $request->filled('qty') ? (float) $request->qty : (float) $box->qty_sisa;

        try {
            DB::transaction(function () use ($box, $qty, $request) {
                $locked = SekunderBox::lockForUpdate()->findOrFail($box->id);

                if ($locked->warehouse_status !== 'diterima') {
                    throw new \Exception('Dus tidak dalam status diterima.');
                }

                $sisa = (float) $locked->qty_sisa;
                if ($qty <= 0 || $qty > $sisa + 0.005) {
                    throw new \Exception('Qty keluar melebihi sisa dus (' . $sisa . ' pcs).');
                }

                $stock = $this->sekunderStock->findStockForBox($locked, null, $qty);
                if (!$stock) {
                    throw new \Exception('Stok produk jadi untuk box ini tidak ditemukan atau habis.');
                }

                $stock = Stock::lockForUpdate()->findOrFail($stock->id);

                if (!$stock->canReleaseManually()) {
                    throw new \Exception("Stok belum bisa dikeluarkan (status QC: {$stock->qc_status_display}).");
                }

                if ($qty > (float) $stock->qty_available + 0.0001) {
                    throw new \Exception('Stok tersedia tidak cukup (' . $stock->qty_available . ' pcs).');
                }

                $this->stockService->directRelease(
                    $stock,
                    $qty,
                    'SCAN-' . ($locked->box_code ?? $locked->box_number),
                    Auth::id(),
                    $request->note ? ('Box: ' . ($locked->box_code ?? $locked->box_number) . ' | ' . $locked->batch_number . ' | ' . $request->note) : ('Box: ' . ($locked->box_code ?? $locked->box_number) . ' | ' . $locked->batch_number)
                );

                $locked->outgoing_quantity = (float) $locked->outgoing_quantity + $qty;
                if ($locked->qty_sisa <= 0) {
                    $locked->warehouse_status = 'dikeluarkan';
                }
                $locked->remarks = $request->note
                    ? ($locked->remarks ? $locked->remarks . "\n[Keluar] " . $request->note : '[Keluar] ' . $request->note)
                    : $locked->remarks;
                $locked->updated_by = Auth::id();
                $locked->save();
            });

            return response()->json(['success' => true, 'message' => 'Stok berhasil dikeluarkan (' . $qty . ' pcs).']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal mengeluarkan: ' . $e->getMessage()], 422);
        }
    }
}