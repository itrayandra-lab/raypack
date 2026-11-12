<?php

namespace App\Services;

use InvalidArgumentException;

class HppCalculator
{
    public static function parseAddition(string $input): array
    {
        $input = trim(str_replace(',', '.', $input));

        if (! preg_match('/^(?:x\s*)?(\d+(?:\.\d+)?)\s*(%)?$/i', $input, $matches)) {
            throw new InvalidArgumentException('Format pertambahan tidak valid. Masukkan faktor pengali, misalnya 2 atau 200%.');
        }

        $value = (float) $matches[1];
        $factor = ($matches[2] ?? '') === '%' ? $value / 100 : $value;
        if ($factor <= 0 || $factor > 99999999.9999) {
            throw new InvalidArgumentException('Faktor pertambahan harus lebih besar dari nol.');
        }

        return ['factor' => $factor];
    }

    public static function calculate(
        array $items,
        bool $isVat,
        float $vatPercentage,
        string $additionInput
    ): array {
        $materialsCost = 0.0;
        foreach ($items as $item) {
            $pricePerGram = ceil((float) $item['price_per_kg'] / 1000);
            $materialsCost += ceil(((float) $item['percentage'] / 100) * $pricePerGram);
        }

        $vatAmount = $isVat ? ceil($materialsCost * ($vatPercentage / 100)) : 0.0;
        $baseAmount = $materialsCost + $vatAmount;
        $addition = self::parseAddition($additionInput);

        $rawAdditionAmount = $baseAmount * ($addition['factor'] - 1);
        $roundingTolerance = PHP_FLOAT_EPSILON * max(1, abs($rawAdditionAmount)) * 4;
        $additionAmount = ceil($rawAdditionAmount - $roundingTolerance);
        $finalPrice = round($baseAmount + $additionAmount, 4);

        $maxStoredAmount = 99999999999.9999;
        if ($materialsCost > $maxStoredAmount || $vatAmount > $maxStoredAmount
            || abs($additionAmount) > $maxStoredAmount || $finalPrice > $maxStoredAmount) {
            throw new InvalidArgumentException('Hasil kalkulasi melebihi batas maksimum penyimpanan.');
        }

        return [
            'total_materials_cost' => $materialsCost,
            'total_vat_amount' => $vatAmount,
            'addition_amount' => $additionAmount,
            'final_price_per_gram' => $finalPrice,
        ];
    }
}
