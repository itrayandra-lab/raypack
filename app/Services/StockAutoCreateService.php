<?php

namespace App\Services;

use App\Models\IngredientsTechnical;
use App\Models\Stock;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StockAutoCreateService
{
    public function __construct() {}

    public function ensureStock(int $ingredientMasterId, float $requiredQty): void
    {
        $techs = IngredientsTechnical::where('ingredient_master_id', $ingredientMasterId)
            ->where('is_unlimited', true)
            ->get();

        if ($techs->isEmpty()) {
            return;
        }

        $today = Carbon::today()->toDateString();

        $stokGudang = (float) Stock::where('status_qc', 'Release')
            ->where('item_type', 'IngredientsTechnical')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->whereHas('ingredientTechnical', function ($q) use ($ingredientMasterId) {
                $q->where('ingredient_master_id', $ingredientMasterId);
            })
            ->sum('qty_available');

        if ($stokGudang >= $requiredQty) {
            return;
        }

        $shortage = $requiredQty - $stokGudang;
        $createQty = max($shortage * 2, $shortage + 100000);

        $tech = $techs->first();

        DB::transaction(function () use ($tech, $createQty, $ingredientMasterId) {
            $batchNumber = 'UNLIMITED/' . ($tech->ingredient_code ?? 'AUTO') . '/' . Carbon::now()->format('YmdHis');

            $stock = Stock::create([
                'batch_number'        => $batchNumber,
                'item_type'           => 'IngredientsTechnical',
                'item_id'             => $tech->id,
                'supplier_id'         => $tech->supplier_id,
                'warehouse_id'        => 1,
                'warehouses_category' => 'Gudang Bahan Baku',
                'item_category'       => 'Bahan Baku',
                'uom_id'              => 3,
                'original_uom_id'     => 3,
                'converted_uom_id'    => 3,
                'original_qty'        => $createQty,
                'converted_qty'       => $createQty,
                'date_in'             => Carbon::now()->toDateString(),
                'expiry_date'         => null,
                'qty_total'           => $createQty,
                'qty_available'       => $createQty,
                'qty_reserved'        => 0,
                'status_qc'           => 'Release',
                'note'                => 'Stok otomatis (unlimited)',
                'last_updated'        => now(),
                'created_by'          => 1,
            ]);

            StockMovement::create([
                'stock_id'         => $stock->id,
                'transaction_date' => Carbon::now()->toDateString(),
                'batch_number'     => $batchNumber,
                'movement_type'    => 'Masuk',
                'qty_change'       => $createQty,
                'original_uom_id'  => 3,
                'converted_uom_id' => 3,
                'original_qty'     => $createQty,
                'converted_qty'    => $createQty,
                'reference_no'     => 'AUTO/' . $batchNumber,
                'notes'            => 'Pembuatan stok otomatis untuk bahan unlimited',
                'created_by'       => 1,
            ]);
        });
    }
}
