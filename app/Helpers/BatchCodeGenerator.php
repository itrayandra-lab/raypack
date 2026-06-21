<?php

namespace App\Helpers;

use App\Models\Stock;
use Carbon\Carbon;

class BatchCodeGenerator
{
    /**
     * Generate an array of unique batch codes for a given prefix, number of packages, and date.
     *
     * Format: {prefix}{MMYY}-{NNN}{HurufKemasan}
     * Example: BB0426-001A, BB0426-001B
     *
     * @param  string  $prefix         e.g. 'BB' or 'BK'
     * @param  int     $jumlahKemasan  number of packages (≥ 1)
     * @param  Carbon  $tanggal        date used to derive MMYY
     * @return array                   array of unique batch code strings
     */
    public function generate(string $prefix, int $jumlahKemasan, Carbon $tanggal): array
    {
        $mmyy = $tanggal->format('my'); // e.g. "0426" for April 2026

        // Find the last sequence number used this month for this prefix
        $pattern = $prefix . $mmyy . '-%';

        $lastBatch = Stock::withTrashed()
            ->where('batch_number', 'LIKE', $pattern)
            ->orderByRaw('CAST(SUBSTRING(batch_number, ?, 3) AS UNSIGNED) DESC', [strlen($prefix . $mmyy) + 2])
            ->value('batch_number');

        $lastSeq = 0;
        if ($lastBatch) {
            // Extract the 3-digit sequence number after the dash
            $dashPos = strpos($lastBatch, '-');
            if ($dashPos !== false) {
                $afterDash = substr($lastBatch, $dashPos + 1); // e.g. "003AB"
                $lastSeq = (int) substr($afterDash, 0, 3);
            }
        }

        $seq = $lastSeq + 1;
        $codes = [];

        for ($i = 0; $i < $jumlahKemasan; $i++) {
            // If only 1 kemasan, no letter suffix needed (BB0426-005 not BB0426-005A)
            $letter = $jumlahKemasan === 1 ? '' : $this->indexToLetters($i);
            $candidate = $prefix . $mmyy . '-' . str_pad($seq, 3, '0', STR_PAD_LEFT) . $letter;

            // Ensure uniqueness: if code already exists in DB (including trashed), increment seq and retry
            while (Stock::withTrashed()->where('batch_number', $candidate)->exists()) {
                $seq++;
                $candidate = $prefix . $mmyy . '-' . str_pad($seq, 3, '0', STR_PAD_LEFT) . $letter;
            }

            $codes[] = $candidate;
        }

        return $codes;
    }

    /**
     * Convert a 0-based index to Excel-style column letters.
     * 0 → A, 1 → B, ..., 25 → Z, 26 → AA, 27 → AB, ...
     *
     * @param  int  $index  0-based index
     * @return string
     */
    public function indexToLetters(int $index): string
    {
        $letters = '';
        $n = $index;

        do {
            $letters = chr(65 + ($n % 26)) . $letters;
            $n = intdiv($n, 26) - 1;
        } while ($n >= 0);

        return $letters;
    }
}
