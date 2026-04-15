<?php

namespace App\Helpers;

use InvalidArgumentException;

class UnitConverter
{
    /**
     * Conversion factors: unit => multiplier to reach the lowest unit.
     * kg → gr (×1000), L → ml (×1000), gr/ml/pcs → ×1 (no conversion)
     */
    private const FACTORS = [
        'kg'  => 1000.0,
        'gr'  => 1.0,
        'L'   => 1000.0,
        'ml'  => 1.0,
        'pcs' => 1.0,
    ];

    /**
     * Convert a value from the given UOM to its lowest unit.
     *
     * kg  → gr  (×1000)
     * L   → ml  (×1000)
     * gr  → gr  (×1)
     * ml  → ml  (×1)
     * pcs → pcs (×1)
     *
     * @throws InvalidArgumentException if the UOM is not recognised
     */
    public function toLowest(float $value, string $uom): float
    {
        $factor = $this->getFactor($uom);

        return $value * $factor;
    }

    /**
     * Convert a value from the lowest unit back to the given display UOM.
     *
     * gr  → kg  (÷1000)
     * ml  → L   (÷1000)
     * gr  → gr  (÷1)
     * ml  → ml  (÷1)
     * pcs → pcs (÷1)
     *
     * @throws InvalidArgumentException if the UOM is not recognised
     */
    public function fromLowest(float $value, string $uom): float
    {
        $factor = $this->getFactor($uom);

        return $value / $factor;
    }

    /**
     * @throws InvalidArgumentException
     */
    private function getFactor(string $uom): float
    {
        if (!array_key_exists($uom, self::FACTORS)) {
            throw new InvalidArgumentException("Satuan tidak dikenali: '{$uom}'");
        }

        return self::FACTORS[$uom];
    }
}
