<?php

namespace App\Services;

use App\Models\CostingParameter;
use Illuminate\Support\Collection;

/**
 * Rincian harga quotation per MOQ.
 *
 * - Biaya per MOQ diambil dari parameter operational_cost (basis_quantity = MOQ, value = biaya).
 * - Jumlah netto   = HPP per gram x (netto (mL) / nilai loss); nilai loss default NETTO_DIVISOR (0.9).
 * - Harga          = jumlah netto + biaya per MOQ yang tahapnya quotation/both.
 * - Extra total    = jumlah harga tambahan (extra cost) yang netto-nya sama dengan baris.
 * - Total price    = harga + extra total.
 * - Offer price    = total price dibulatkan ke atas ke ratusan.
 * - VAT amount     = offer price x persentase VAT (hanya jika VAT aktif).
 * - Offer + VAT    = offer price + VAT amount (hanya jika VAT aktif).
 */
class HppQuotationCalculator
{
    /** Pembagi netto: jumlah netto = HPP per gram x (netto / 0.9). */
    public const NETTO_DIVISOR = 0.9;

    /** Toleransi kecil agar hasil float yang sudah bulat tidak naik 1 saat dibulatkan ke atas. */
    public const ROUNDING_TOLERANCE = 1e-9;

    /** Tahap parameter biaya yang ikut dijumlahkan ke harga quotation. */
    public const PRICED_STAGES = ['quotation', 'both'];

    public function operationalCosts(): Collection
    {
        $costs = CostingParameter::query()
            ->where('parameter_type', 'operational_cost')
            ->where('is_active', true)
            ->whereNotNull('basis_quantity')
            ->orderBy('basis_quantity')
            ->orderBy('id')
            ->get();

        // Nama kolom = nama biaya tanpa angka MOQ di belakang ("Filling 100" -> "Filling").
        // Nilai tetap dipilih per baris berdasarkan basis_quantity (MOQ).
        return $costs->each(fn (CostingParameter $cost) => $cost->setAttribute('name', self::costLabel($cost->name)));
    }

    public static function costLabel(string $name): string
    {
        return trim(preg_replace('/\s+[\d.,]+$/', '', $name));
    }

    public function moqs(Collection $costs): array
    {
        return $costs->pluck('basis_quantity')
            ->map(fn ($value) => (float) $value)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{moq: float|int|string, netto_ml: float|int|string}>  $rows
     * @param  array<int, array{name: string, price: float|int|string, qty: float|int|string, netto_ml: float|int|string}>  $extras
     * @param  float|null  $vatPercentage  null = tanpa VAT
     * @return array<int, array<string, mixed>>
     */
    public function calculate(array $rows, float $hppPerGram, Collection $costs, array $extras = [], ?float $vatPercentage = null, float $lossValue = self::NETTO_DIVISOR): array
    {
        $extras = array_values($extras);

        return array_values(array_map(function (array $row) use ($hppPerGram, $costs, $extras, $vatPercentage, $lossValue) {
            $moq = (float) $row['moq'];
            $netto = (float) $row['netto_ml'];
            $tolerance = self::ROUNDING_TOLERANCE;
            $jumlahNetto = ceil($hppPerGram * ($netto / $lossValue) - $tolerance);

            $breakdown = [];
            $pricedCosts = 0.0;
            foreach ($costs as $cost) {
                if (abs((float) $cost->basis_quantity - $moq) > 0.0001) {
                    continue;
                }
                $value = ceil((float) $cost->value - $tolerance);
                $breakdown[$cost->name] = $value;
                if (in_array($cost->application_stage, self::PRICED_STAGES, true)) {
                    $pricedCosts += $value;
                }
            }
            $harga = ceil($jumlahNetto + $pricedCosts - $tolerance);

            $extraPrices = [];
            $extraTotal = 0.0;
            foreach ($extras as $index => $extra) {
                $applies = abs((float) $extra['netto_ml'] - $netto) < 0.0001;
                $price = $applies ? ceil((float) $extra['price'] - $tolerance) : 0.0;
                $extraPrices[$index] = $price;
                $extraTotal += $price;
            }

            $totalPrice = $harga + $extraTotal;
            $offerPrice = ceil(($totalPrice - $tolerance) / 100) * 100;

            $vatAmount = null;
            $offerPriceWithVat = null;
            if ($vatPercentage !== null) {
                $vatAmount = ceil($offerPrice * ($vatPercentage / 100) - $tolerance);
                $offerPriceWithVat = $offerPrice + $vatAmount;
            }

            return [
                'moq' => $moq,
                'netto_ml' => $netto,
                'loss_value' => $lossValue,
                'hpp_per_gram' => $hppPerGram,
                'jumlah_netto' => $jumlahNetto,
                'costs' => $breakdown,
                'harga' => $harga,
                'extra_prices' => $extraPrices,
                'extra_total' => $extraTotal,
                'total_price' => $totalPrice,
                'offer_price' => $offerPrice,
                'vat_amount' => $vatAmount,
                'offer_price_with_vat' => $offerPriceWithVat,
            ];
        }, $rows));
    }
}
