<?php

namespace App\Services;

use App\Models\Formula;
use App\Models\PpicMaterialCheck;
use App\Models\PpicMaterialCheckDetail;
use App\Models\PurchaseOrderItem;
use App\Models\Stock;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MaterialRequirementService
{
    /**
     * Get paginated list of Purchase Orders with po_category = 'Finish Good'.
     *
     * Supports filters:
     *   - po_number      : partial match on t_purchase_orders.po_number
     *   - customer_name  : partial match on customer name (via join)
     *   - product_name   : partial match on product name (via join to items → product)
     *   - date_from      : po_date >= date_from
     *   - date_to        : po_date <= date_to
     *
     * Eager loads: customer, items.product
     *
     * Requirements: 1.1, 1.2, 1.4
     */
    public function getFinishGoodPos(Request $request): LengthAwarePaginator
    {
        $query = \App\Models\PurchaseOrder::query()
            ->whereHas('category', function ($q) {
                $q->where('name', 'Finish Good');
            })
            ->with(['customer', 'items.product', 'category']);

        // Filter: nomor PO
        if ($request->filled('po_number')) {
            $query->where('po_number', 'like', '%' . $request->input('po_number') . '%');
        }

        // Filter: nama customer (via join)
        if ($request->filled('customer_name')) {
            $query->whereHas('customer', function ($q) use ($request) {
                $q->where('nama_customer', 'like', '%' . $request->input('customer_name') . '%');
            });
        }

        // Filter: nama produk (via items → product)
        if ($request->filled('product_name')) {
            $query->whereHas('items.product', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->input('product_name') . '%');
            });
        }

        // Filter: rentang tanggal PO
        if ($request->filled('date_from')) {
            $query->whereDate('po_date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('po_date', '<=', $request->input('date_to'));
        }

        return $query->orderByDesc('po_date')->paginate(15)->withQueryString();
    }

    /**
     * Calculate total produksi based on qty, netto, and overhead settings.
     *
     * Rules:
     *   - overhead_type = 'None' OR overhead_value = 0 : total = qty × netto
     *   - overhead_type = 'Persentase'                 : total = (qty × netto) × (1 + overheadValue / 100)
     *   - overhead_type = 'Nominal'                    : total = (qty × netto) + overheadValue
     *
     * Requirements: 3.1, 3.2, 3.3, 3.4
     */
    public function calculateTotalProduksi(
        float $qty,
        float $netto,
        string $overheadType,
        float $overheadValue
    ): float {
        $base = $qty * $netto;

        if ($overheadType === 'None' || $overheadValue == 0) {
            return $base;
        }

        if ($overheadType === 'Persentase') {
            return $base * (1 + $overheadValue / 100);
        }

        if ($overheadType === 'Nominal') {
            return $base + $overheadValue;
        }

        // Fallback: no overhead
        return $base;
    }

    /**
     * Fetch a Formula by ID with eager-loaded details and ingredient masters.
     *
     * Throws \RuntimeException if:
     *   - Formula not found
     *   - Formula status is not 'release'
     *
     * Requirements: 1.5, 1.6, 4.1, 4.2
     */
    public function fetchFormula(int $formulaId): Formula
    {
        $formula = Formula::with('details.ingredientMaster')->find($formulaId);

        if ($formula === null) {
            throw new \RuntimeException(
                'Formula tidak ditemukan. Hubungi tim R&D untuk melengkapi data formulasi.'
            );
        }

        if ($formula->status !== 'release') {
            throw new \RuntimeException(
                'Formulasi produk ini belum berstatus Release. Pengecekan kebutuhan bahan baku tidak dapat dilakukan.'
            );
        }

        return $formula;
    }

    /**
     * Calculate material needs for each FormulaDetail given a total produksi value.
     *
     * For each FormulaDetail:
     *   qty_kebutuhan = (percentage / 100) × totalProduksi
     *
     * Returns a Collection of arrays with keys:
     *   ingredient_master_id, formula_detail_id, percentage, qty_kebutuhan
     *
     * Requirements: 5.1, 5.2, 5.3
     */
    public function calculateMaterialNeeds(Collection $formulaDetails, float $totalProduksi): Collection
    {
        return $formulaDetails->map(function ($detail) use ($totalProduksi) {
            return [
                'ingredient_master_id' => $detail->ingredient_master_id,
                'formula_detail_id'    => $detail->id,
                'percentage'           => (float) $detail->percentage,
                'qty_kebutuhan'        => ((float) $detail->percentage / 100) * $totalProduksi,
            ];
        });
    }

    /**
     * Check stock availability for each material need.
     *
     * For each ingredient, queries t_stock where:
     *   - status_qc = 'Release'
     *   - expiry_date IS NULL OR expiry_date >= today
     *
     * Sums qty_available from all matching batches as qty_tersedia.
     * Sets status_ketersediaan = 'CUKUP' if qty_tersedia >= qty_kebutuhan, else 'KURANG'.
     * Calculates selisih_kekurangan = max(0, qty_kebutuhan - qty_tersedia).
     *
     * Requirements: 6.1, 6.2, 6.3, 6.4, 6.8
     */
    public function checkStockAvailability(Collection $materialNeeds): Collection
    {
        $today = Carbon::today()->toDateString();

        return $materialNeeds->map(function ($need) use ($today) {
            $ingredientMasterId = $need['ingredient_master_id'];
            $qtyKebutuhan       = (float) $need['qty_kebutuhan'];

            // Sum qty_available from all valid batches for this ingredient.
            // t_stock.item_id references m_ingredients_technical.id,
            // which in turn references m_ingredient_master via ingredient_master_id.
            $qtyTersedia = Stock::where('status_qc', 'Release')
                ->where(function ($q) use ($today) {
                    $q->whereNull('expiry_date')
                      ->orWhere('expiry_date', '>=', $today);
                })
                ->whereHas('item', function ($q) use ($ingredientMasterId) {
                    $q->where('ingredient_master_id', $ingredientMasterId);
                })
                ->sum('qty_available');

            $qtyTersedia = (float) $qtyTersedia;

            $statusKetersediaan = $qtyTersedia >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';
            $selisihKekurangan  = max(0.0, $qtyKebutuhan - $qtyTersedia);

            return array_merge($need, [
                'qty_tersedia'        => $qtyTersedia,
                'status_ketersediaan' => $statusKetersediaan,
                'selisih_kekurangan'  => $selisihKekurangan,
            ]);
        });
    }

    /**
     * Orchestrate the full material requirement check process.
     *
     * Steps:
     *   1. Calculate total produksi
     *   2. Fetch formula (validates status = 'release')
     *   3. Calculate material needs per formula detail
     *   4. Check stock availability for each material
     *   5. Save PpicMaterialCheck header record
     *   6. Save all PpicMaterialCheckDetail records
     *
     * All wrapped in a DB::transaction().
     *
     * Returns PpicMaterialCheck with 'details' relation loaded.
     *
     * Requirements: 3.6, 5.5, 6.9, 9.1, 9.2, 10.5, 10.6
     */
    public function runCheck(
        PurchaseOrderItem $poItem,
        float $qtyProduksi,
        string $overheadType,
        float $overheadValue,
        int $userId
    ): PpicMaterialCheck {
        return DB::transaction(function () use ($poItem, $qtyProduksi, $overheadType, $overheadValue, $userId) {
            // Step 1: Calculate total produksi
            $nettoProduk   = (float) $poItem->netto;
            $totalProduksi = $this->calculateTotalProduksi($qtyProduksi, $nettoProduk, $overheadType, $overheadValue);

            // Step 2: Fetch formula (throws RuntimeException if not found or not release)
            $formula = $this->fetchFormula((int) $poItem->formula_id);

            // Step 3: Calculate material needs
            $materialNeeds = $this->calculateMaterialNeeds($formula->details, $totalProduksi);

            // Step 4: Check stock availability
            $materialNeeds = $this->checkStockAvailability($materialNeeds);

            // Step 5: Save header record
            $check = PpicMaterialCheck::create([
                'po_id'          => $poItem->purchase_orders_id,
                'po_item_id'     => $poItem->id,
                'formula_id'     => $formula->id,
                'qty_produksi'   => $qtyProduksi,
                'netto_produk'   => $nettoProduk,
                'overhead_type'  => $overheadType,
                'overhead_value' => $overheadValue,
                'total_produksi' => $totalProduksi,
                'uom_id'         => $poItem->uom_id,
                'created_by'     => $userId,
            ]);

            // Step 6: Save detail records
            foreach ($materialNeeds as $need) {
                PpicMaterialCheckDetail::create([
                    'check_id'             => $check->id,
                    'ingredient_master_id' => $need['ingredient_master_id'],
                    'formula_detail_id'    => $need['formula_detail_id'],
                    'percentage'           => $need['percentage'],
                    'qty_kebutuhan'        => $need['qty_kebutuhan'],
                    'qty_tersedia'         => $need['qty_tersedia'],
                    'status_ketersediaan'  => $need['status_ketersediaan'],
                    'selisih_kekurangan'   => $need['selisih_kekurangan'],
                ]);
            }

            // Return with details loaded
            return $check->load('details');
        });
    }
}
