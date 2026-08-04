<?php

namespace App\Services;

use App\Models\Formula;
use App\Models\PpicMaterialCheck;
use App\Models\PpicMaterialCheckDetail;
use App\Models\PurchaseOrderItem;
use App\Models\Stock;
use App\Services\StockAutoCreateService;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MaterialRequirementService
{
    protected StockAutoCreateService $stockAutoCreate;

    public function __construct(StockAutoCreateService $stockAutoCreate)
    {
        $this->stockAutoCreate = $stockAutoCreate;
    }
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
                $q->where('code', 'LIKE', '%FG%')
                  ->orWhere('name', 'LIKE', '%Finish Good%');
            })
            ->whereHas('statusOrder', function ($q) {
                $q->where('code', 'PROCESS_PO');
            })
            ->with(['customer', 'brand', 'items.product.brand', 'items.uom', 'category', 'statusOrder']);

        // Search: nomor PO, nama customer, atau nama produk dalam satu input
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('po_number', 'like', '%' . $search . '%')
                  ->orWhereHas('customer', function ($q2) use ($search) {
                      $q2->where('nama_customer', 'like', '%' . $search . '%');
                  })
                  ->orWhereHas('items.product', function ($q2) use ($search) {
                      $q2->where('name', 'like', '%' . $search . '%');
                  });
            });
        }

        return $query->orderByDesc('po_date')->paginate(20)->withQueryString();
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
      * Sums qty_available from all matching batches as stok_gudang.
      * Sets status_ketersediaan = 'CUKUP' if stok_gudang >= qty_kebutuhan, else 'KURANG'.
      * Calculates selisih_kekurangan = max(0, qty_kebutuhan - stok_gudang).
      *
      * Requirements: 6.1, 6.2, 6.3, 6.4, 6.8
      */
    public function checkStockAvailability(Collection $materialNeeds): Collection
    {
        $today = Carbon::today()->toDateString();

        return $materialNeeds->map(function ($need) use ($today) {
            $ingredientMasterId = $need['ingredient_master_id'];
            $qtyKebutuhan       = (float) $need['qty_kebutuhan'];

            $stokGudang = Stock::where('status_qc', 'Release')
                ->where('item_type', 'IngredientsTechnical')
                ->where(function ($q) use ($today) {
                    $q->whereNull('expiry_date')
                      ->orWhere('expiry_date', '>=', $today);
                })
                ->whereHas('ingredientTechnical', function ($q) use ($ingredientMasterId) {
                    $q->where('ingredient_master_id', $ingredientMasterId);
                })
                ->sum('qty_available');

            $stokGudang = (float) $stokGudang;

            if ($stokGudang < $qtyKebutuhan) {
                $this->stockAutoCreate->ensureStock($ingredientMasterId, $qtyKebutuhan);

                $stokGudang = Stock::where('status_qc', 'Release')
                    ->where('item_type', 'IngredientsTechnical')
                    ->where(function ($q) use ($today) {
                        $q->whereNull('expiry_date')
                          ->orWhere('expiry_date', '>=', $today);
                    })
                    ->whereHas('ingredientTechnical', function ($q) use ($ingredientMasterId) {
                        $q->where('ingredient_master_id', $ingredientMasterId);
                    })
                    ->sum('qty_available');

                $stokGudang = (float) $stokGudang;
            }

            $statusKetersediaan = $stokGudang >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';
            $selisihKekurangan  = max(0.0, $qtyKebutuhan - $stokGudang);

            return array_merge($need, [
                'stok_gudang'         => $stokGudang,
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
        int $userId,
        ?string $notes = null
    ): PpicMaterialCheck {
        return DB::transaction(function () use ($poItem, $qtyProduksi, $overheadType, $overheadValue, $userId, $notes) {
            // Step 1: Calculate total produksi
            $nettoProduk   = (float) $poItem->netto;
            $uomId = $poItem->uom_id
                ?? $poItem->product?->variants()?->where('netto', $nettoProduk)?->value('uom_id')
                ?? $poItem->product?->variants()?->value('uom_id');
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
                'uom_id'         => $uomId,
                'created_by'     => $userId,
                'notes'          => $notes,
            ]);

// Step 6: Save detail records
             foreach ($materialNeeds as $need) {
                 PpicMaterialCheckDetail::create([
                     'check_id'             => $check->id,
                     'ingredient_master_id' => $need['ingredient_master_id'],
                     'formula_detail_id'    => $need['formula_detail_id'],
                     'percentage'           => $need['percentage'],
                     'qty_kebutuhan'        => $need['qty_kebutuhan'],
                     'status_ketersediaan'  => $need['status_ketersediaan'],
                     'selisih_kekurangan'   => $need['selisih_kekurangan'],
                 ]);
             }

            // Return with details loaded
            return $check->load('details');
        });
    }
}
