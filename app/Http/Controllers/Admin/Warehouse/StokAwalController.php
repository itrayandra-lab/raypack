<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\IngredientsTechnical;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Uom;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StokAwalController extends Controller
{
    /**
     * Form input stok awal.
     * Requirements: 11.1, 11.2
     */
    public function create()
    {
        $suppliers  = Supplier::orderBy('supplier_name')->get();
        $items      = IngredientsTechnical::orderBy('ingredient_name')->get();
        $uoms       = Uom::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('wh_name')->get();
        $page = 'Input Stok Awal';

        return view('pages.admin.warehouse.stok_awal.create', compact(
            'suppliers',
            'items',
            'uoms',
            'warehouses',
            'page'
        ));
    }

    /**
     * Simpan stok awal baru.
     * Hanya untuk Role_Admin (Requirement 11.4).
     * Requirements: 11.1, 11.2, 11.3, 11.4
     */
    public function store(Request $request)
    {
        // Batasi hanya untuk Role_Admin (Req 11.4)
        if (! Auth::user()?->hasRole('Role_Admin')) {
            abort(403, 'Hanya Role_Admin yang dapat menginput stok awal.');
        }

        $validated = $request->validate([
            'batch_number'        => 'required|string|unique:t_stock,batch_number',
            'item_id'             => 'required|exists:m_ingredients_technical,id',
            'supplier_id'         => 'required|exists:m_supplier,id',
            'warehouse_id'        => 'required|exists:m_warehouse,id',
            'uom_id'              => 'required|exists:m_uom,id',
            'warehouses_category' => 'required|string',
            'date_in'             => 'required|date',
            'qty_total'           => 'required|numeric|min:0.001',
            'status_qc'           => 'required|in:Check QC,Release',
            'expiry_date'         => 'nullable|date',
        ]);

        $userId = Auth::id();

        // Hitung qty_available berdasarkan status_qc (Req 11.2, 11.3)
        $qtyAvailable = $validated['status_qc'] === 'Release'
            ? (float) $validated['qty_total']
            : 0;

        DB::transaction(function () use ($validated, $qtyAvailable, $userId) {
            // Buat record Stock
            $stock = Stock::create([
                'batch_number'        => $validated['batch_number'],
                'item_type'           => 'IngredientsTechnical',
                'item_id'             => $validated['item_id'],
                'supplier_id'         => $validated['supplier_id'],
                'warehouse_id'        => $validated['warehouse_id'],
                'uom_id'              => $validated['uom_id'],
                'warehouses_category' => $validated['warehouses_category'],
                'date_in'             => $validated['date_in'],
                'expiry_date'         => $validated['expiry_date'] ?? null,
                'qty_total'           => (float) $validated['qty_total'],
                'qty_available'       => $qtyAvailable,
                'qty_reserved'        => 0,
                'status_qc'           => $validated['status_qc'],
                'created_by'          => $userId,
                'last_updated'        => now(),
            ]);

            // Buat StockMovement dengan movement_type = 'Stok Awal' (Req 11.1)
            StockMovement::create([
                'stock_id'         => $stock->id,
                'transaction_date' => $validated['date_in'],
                'batch_number'     => $stock->batch_number,
                'movement_type'    => 'Stok Awal',
                'qty_change'       => (float) $validated['qty_total'],
                'reference_no'     => null,
                'notes'            => 'Input stok awal',
                'created_by'       => $userId,
            ]);
        });

        return redirect()->route('warehouse.stok-awal.create')
            ->with('success', 'Stok awal berhasil disimpan.');
    }
}
