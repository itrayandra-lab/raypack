<?php

namespace App\Services;

use App\Models\BpomProduct;
use App\Models\Formula;
use App\Models\PackagingType;
use App\Models\PpicPackagingCheck;
use App\Models\PpicPackagingCheckDetail;
use App\Models\PurchaseOrderItem;
use App\Models\Stock;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PackagingRequirementService
{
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

        return $base;
    }

    public function fetchPackagingTypes(Formula $formula): Collection
    {
        $bpomProduct = BpomProduct::where('formula_id', $formula->id)->first();

        if (!$bpomProduct) {
            throw new \RuntimeException(
                'Produk BPOM untuk formulasi ini tidak ditemukan.'
            );
        }

        $packagingTypes = $bpomProduct->packagingTypes;

        if ($packagingTypes->isEmpty()) {
            throw new \RuntimeException(
                'Data kemasan tidak ditemukan untuk produk ini. Hubungi tim R&D untuk melengkapi data kemasan.'
            );
        }

        return $packagingTypes;
    }

    public function calculatePackagingNeeds(Collection $packagingTypes, float $qtyProduksi): Collection
    {
        return $packagingTypes->map(function ($pt) use ($qtyProduksi) {
            return [
                'packaging_type_id' => $pt->id,
                'supplier_id'       => $pt->supplier_id,
                'qty_kebutuhan'     => $qtyProduksi,
            ];
        });
    }

    public function checkStockAvailability(Collection $packagingNeeds): Collection
    {
        $today = Carbon::today()->toDateString();

        return $packagingNeeds->map(function ($need) use ($today) {
            $packagingTypeId = $need['packaging_type_id'];
            $qtyKebutuhan    = (float) $need['qty_kebutuhan'];

            $stokGudang = Stock::where('status_qc', 'Release')
                ->where('item_type', 'PackagingType')
                ->where('warehouses_category', 'Gudang Bahan Pengemas')
                ->where(function ($q) use ($today) {
                    $q->whereNull('expiry_date')
                      ->orWhere('expiry_date', '>=', $today);
                })
                ->where('item_id', $packagingTypeId)
                ->sum('qty_available');

            $stokGudang = (float) $stokGudang;

            $statusKetersediaan = $stokGudang >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';
            $selisihKekurangan  = max(0.0, $qtyKebutuhan - $stokGudang);

            return array_merge($need, [
                'stok_gudang'         => $stokGudang,
                'status_ketersediaan' => $statusKetersediaan,
                'selisih_kekurangan'  => $selisihKekurangan,
            ]);
        });
    }

    public function runCheck(
        PurchaseOrderItem $poItem,
        float $qtyProduksi,
        string $overheadType,
        float $overheadValue,
        int $userId
    ): PpicPackagingCheck {
        return DB::transaction(function () use ($poItem, $qtyProduksi, $overheadType, $overheadValue, $userId) {
            $nettoProduk    = (float) $poItem->netto;
            $totalProduksi  = $this->calculateTotalProduksi($qtyProduksi, $nettoProduk, $overheadType, $overheadValue);

            if (!$poItem->formula) {
                throw new \RuntimeException('PO item tidak memiliki formula.');
            }

            $packagingTypes = $this->fetchPackagingTypes($poItem->formula);

            $packagingNeeds = $this->calculatePackagingNeeds($packagingTypes, $qtyProduksi);

            $packagingNeeds = $this->checkStockAvailability($packagingNeeds);

            $check = PpicPackagingCheck::create([
                'po_id'          => $poItem->purchase_orders_id,
                'po_item_id'     => $poItem->id,
                'qty_produksi'   => $qtyProduksi,
                'netto_produk'   => $nettoProduk,
                'overhead_type'  => $overheadType,
                'overhead_value' => $overheadValue,
                'total_produksi' => $totalProduksi,
                'uom_id'         => $poItem->uom_id,
                'created_by'     => $userId,
            ]);

            foreach ($packagingNeeds as $need) {
                PpicPackagingCheckDetail::create([
                    'check_id'            => $check->id,
                    'packaging_type_id'   => $need['packaging_type_id'],
                    'supplier_id'         => $need['supplier_id'],
                    'qty_kebutuhan'       => $need['qty_kebutuhan'],
                    'status_ketersediaan' => $need['status_ketersediaan'],
                    'selisih_kekurangan'  => $need['selisih_kekurangan'],
                ]);
            }

            return $check->load('details');
        });
    }
}
