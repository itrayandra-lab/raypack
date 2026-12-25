<?php

namespace App\Support;

// Pembagian karton seperti packing list Raypack: karton penuh, lalu satu karton sisa sebagai baris sendiri.
class Cartons
{
    /** @return list<array{qty:int, per:?int, cartons:?int}> */
    public static function split(int $qty, ?int $per): array
    {
        if (! $per) {
            return [['qty' => $qty, 'per' => null, 'cartons' => null]];
        }
        $full = intdiv($qty, $per);
        $rest = $qty % $per;
        $rows = [];
        if ($full > 0) {
            $rows[] = ['qty' => $full * $per, 'per' => $per, 'cartons' => $full];
        }
        if ($rest > 0) {
            $rows[] = ['qty' => $rest, 'per' => $rest, 'cartons' => 1];
        }

        return $rows;
    }

    public static function count(int $qty, ?int $per): int
    {
        return (int) array_sum(array_column(self::split($qty, $per), 'cartons'));
    }
}
