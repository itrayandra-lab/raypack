<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\SekunderBox;
use App\Models\Stock;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ScanController extends Controller
{
    public function __construct(private StockService $stockService) {}

    public function scanPage()
    {
        abort_unless(auth()->user()?->can('ppic.produksi.view') || auth()->user()?->can('qc.view') || auth()->user()?->can('gudang-pj.view'), 403);

        $pageTitle = 'Scan QR Label Dus';
        $page = 'PPIC - Scan QR';

        return view('pages.admin.ppic.scan.index', compact('pageTitle', 'page'));
    }

    public function showByUuid($uuid)
    {
        $box = SekunderBox::with([
            'productionItem.production.product.brand',
            'productionItem.production.uom',
            'sekunderJob',
            'creator',
        ])->where('uuid', $uuid)->first();

        // QR tidak valid / dus tidak ditemukan → halaman publik yang jelas (bukan 404 polos).
        if (!$box) {
            return response()->view('pages.admin.ppic.scan.public_invalid', compact('uuid'), 404);
        }

        $user = auth()->user();

        $canQc = $user && ($user->can('qc.process') || $user->can('ppic.produksi.update'));
        $canGudang = $user && $user->can('gudang-pj.view');

        if ($user) {
            $stocks = Stock::where('item_type', 'FinishGoodItem')
                ->where('item_id', $box->production_item_id)
                ->where('warehouses_category', 'Gudang Produk Jadi')
                ->get(['id', 'batch_number', 'qty_available', 'qty_total', 'status_qc']);
            return view('pages.admin.ppic.scan.detail', compact('box', 'canQc', 'canGudang', 'stocks'));
        }

        return view('pages.admin.ppic.scan.public', compact('box'));
    }

    public function qcAction(Request $request, $uuid)
    {
        abort_unless(auth()->user()->can('qc.process') || auth()->user()->can('ppic.produksi.update'), 403);

        $request->validate([
            'status_qc' => 'required|in:qc_pass,qc_fail,karantina',
            'note' => 'nullable|string|max:500',
        ]);

        $box = SekunderBox::where('uuid', $uuid)->firstOrFail();
        $box->update([
            'status_qc' => $request->status_qc,
            'keterangan' => $request->note ? ($box->keterangan ? $box->keterangan . "\n[QC] " . $request->note : '[QC] ' . $request->note) : $box->keterangan,
            'updated_by' => Auth::id(),
        ]);

        return response()->json(['success' => true, 'message' => 'Status QC berhasil diperbarui.']);
    }

    public function gudangTerima($uuid)
    {
        abort_unless(auth()->user()->can('gudang-pj.view'), 403);

        $box = SekunderBox::where('uuid', $uuid)->where('status_gudang', 'dikirim')->firstOrFail();
        $box->update([
            'status_gudang' => 'diterima',
            'updated_by' => Auth::id(),
        ]);

        return response()->json(['success' => true, 'message' => 'Barang berhasil diterima di gudang.']);
    }

    public function gudangKeluarkan(Request $request, $uuid)
    {
        abort_unless(auth()->user()->can('gudang-pj.view'), 403);

        $request->validate([
            'qty' => 'nullable|numeric|min:0.001',
            'note' => 'nullable|string|max:500',
        ]);

        $box = SekunderBox::with('productionItem')
            ->where('uuid', $uuid)
            ->where('status_gudang', 'diterima')
            ->firstOrFail();

        $qty = $request->filled('qty') ? (float) $request->qty : (float) $box->qty_dus;

        try {
            DB::transaction(function () use ($box, $qty, $request) {
                $item = $box->productionItem;

                $stock = Stock::where('item_type', 'FinishGoodItem')
                    ->where('item_id', $item->id)
                    ->where('warehouses_category', 'Gudang Produk Jadi')
                    ->where('qty_available', '>', 0)
                    ->orderBy('id')
                    ->first();

                if (!$stock) {
                    throw new \Exception('Stok produk jadi untuk box ini tidak ditemukan atau habis.');
                }

                if ($stock->status_qc !== 'Release') {
                    throw new \Exception("Stok belum berstatus QC Release (saat ini: {$stock->status_qc}).");
                }

                $this->stockService->directRelease(
                    $stock,
                    $qty,
                    'SCAN-' . ($box->id_dus ?? $box->no_dus),
                    Auth::id(),
                    $request->note ? ('Box: ' . ($box->id_dus ?? $box->no_dus) . ' | ' . $item->batch_no . ' | ' . $request->note) : ('Box: ' . ($box->id_dus ?? $box->no_dus) . ' | ' . $item->batch_no)
                );

                $box->update([
                    'status_gudang' => 'dikeluarkan',
                    'keterangan' => $request->note ? ($box->keterangan ? $box->keterangan . "\n[Keluar] " . $request->note : '[Keluar] ' . $request->note) : $box->keterangan,
                    'updated_by' => Auth::id(),
                ]);
            });

            return response()->json(['success' => true, 'message' => 'Stok berhasil dikeluarkan (' . $qty . ' pcs).']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal mengeluarkan: ' . $e->getMessage()], 422);
        }
    }
}