<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Models\StockCoa;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QcController extends Controller
{
    public function __construct(private StockService $stockService) {}

    /**
     * Daftar stok dengan status_qc IN ('Check QC', 'Karantina') dari semua gudang.
     * Support filter warehouses_category dan search batch/item.
     */
    public function antrian(Request $request)
    {
        $query = Stock::with(['item', 'supplier', 'uom', 'warehouse'])
            ->whereIn('status_qc', ['Check QC', 'Karantina'])
            ->orderBy('date_in', 'asc');

        if ($request->filled('warehouses_category')) {
            $query->where('warehouses_category', $request->warehouses_category);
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
        $page = 'QC - Antrian';

        return view('pages.admin.warehouse.qc.antrian', compact('stocks', 'page'));
    }

    /**
     * Tampilkan form proses QC untuk satu batch.
     */
    public function prosesQc(Stock $stock)
    {
        $stock->load(['item', 'supplier', 'uom', 'warehouse', 'coa']);
        $page = 'QC - Antrian';

        return view('pages.admin.warehouse.qc.proses', compact('stock', 'page'));
    }

    /**
     * Validasi input dan proses QC:
     * - Jika ada qty_sampling > 0: panggil StockService::processSampling()
     * - Panggil StockService::updateQcStatus() dengan status yang dipilih
     * - Jika ada file COA: simpan file dan buat/update StockCoa record
     */
    public function updateQc(Request $request, Stock $stock)
    {
        $request->validate([
            'status'       => 'required|in:Release,Tolak,Karantina',
            'qty_sampling' => 'nullable|numeric|min:0',
            'coa_file'     => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $userId = Auth::id();

        try {
            // Proses sampling jika ada qty > 0
            if ($request->filled('qty_sampling') && (float) $request->qty_sampling > 0) {
                $this->stockService->processSampling(
                    $stock,
                    (float) $request->qty_sampling,
                    $userId
                );
                // Reload stock setelah sampling agar qty_total terupdate
                $stock->refresh();
            }

            // Update status QC
            $this->stockService->updateQcStatus($stock, $request->status, $userId);

            // Upload COA jika ada file
            if ($request->hasFile('coa_file')) {
                $filePath = $request->file('coa_file')->store('coa', 'public');

                StockCoa::updateOrCreate(
                    ['stock_id' => $stock->id],
                    [
                        'file_path'  => $filePath,
                        'created_by' => $userId,
                    ]
                );
            }
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses QC: ' . $e->getMessage());
        }

        return redirect()->route('warehouse.qc.antrian')
            ->with('success', 'Status QC batch ' . $stock->batch_number . ' berhasil diperbarui menjadi ' . $request->status . '.');
    }

    /**
     * Daftar stok yang sudah diproses QC (status_qc IN ('Release', 'Tolak')).
     * Support filter dan pagination.
     */
    public function riwayat(Request $request)
    {
        $query = Stock::with(['item', 'supplier', 'uom', 'warehouse', 'coa'])
            ->whereIn('status_qc', ['Release', 'Tolak'])
            ->orderBy('last_updated', 'desc');

        if ($request->filled('warehouses_category')) {
            $query->where('warehouses_category', $request->warehouses_category);
        }

        if ($request->filled('status_qc')) {
            $query->where('status_qc', $request->status_qc);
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

        if ($request->filled('date_from')) {
            $query->whereDate('last_updated', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('last_updated', '<=', $request->date_to);
        }

        $stocks = $query->paginate(20)->withQueryString();
        $page = 'QC - Riwayat';

        return view('pages.admin.warehouse.qc.riwayat', compact('stocks', 'page'));
    }
}
