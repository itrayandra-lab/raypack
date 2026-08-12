<?php

namespace App\Helpers;

class QuantityFormatter
{
    /**
     * Membulatkan quantity ke 2 desimal (ceil hanya jika ada digit ke-3)
     * 
     * Contoh:
     * - 0.420 → 0.42 (sudah 2 desimal, tidak perlu ceil)
     * - 64.575 → 64.58 (ada digit ke-3, ceil)
     * - 2.153 → 2.16 (ada digit ke-3, ceil)
     * - 0.998 → 1.00 (ada digit ke-3, ceil)
     * - 100 → 100.00
     * 
     * @param float|int|string $value
     * @return float
     */
    public static function roundToTwoDecimals($value): float
    {
        $value = (float) $value;
        
        // Cek apakah nilai sudah pas 2 desimal (tidak ada digit ke-3 dst)
        $rounded = round($value, 2);
        if (abs($value - $rounded) < 0.00001) {
            // Sudah pas 2 desimal, tidak perlu ceil
            return $rounded;
        }
        
        // Ada digit ke-3 atau lebih, bulatkan ke atas (ceil)
        return ceil($value * 100) / 100;
    }

    /**
     * Format quantity dengan pembulatan ke 2 desimal dan format Indonesia
     * Mengikuti pola Google Sheet: bulatkan ke atas, tampilkan 2 desimal, hapus trailing zero
     * 
     * Contoh:
     * - 0.998 → "1,00" → "1" (jika removeTrailingZeros=true)
     * - 1.575 → "1,58"
     * - 0.315 → "0,32"
     * - 21.000 → "21,00" → "21" (jika removeTrailingZeros=true)
     * - 64.575 → "64,58"
     * 
     * @param float|int|string $value
     * @param bool $removeTrailingZeros Hapus trailing zeros (default: true untuk Google Sheet style)
     * @return string
     */
    public static function formatRounded($value, bool $removeTrailingZeros = true): string
    {
        $rounded = self::roundToTwoDecimals($value);
        $formatted = number_format($rounded, 2, ',', '.');
        
        if ($removeTrailingZeros) {
            // Hapus trailing zeros: "21,00" → "21", "1,50" → "1,5"
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }
        
        return $formatted;
    }
    
    /**
     * Format quantity Google Sheet style (smart rounding)
     * - Jika nilai < 10: tampilkan 2 desimal dengan trailing zeros (0,42 tetap 0,42)
     * - Jika nilai >= 10: hapus trailing zeros (21,00 → 21)
     * - Semua dibulatkan ke atas (ceil) ke 2 desimal
     * 
     * @param float|int|string $value
     * @return string
     */
    public static function formatGoogleSheet($value): string
    {
        $rounded = self::roundToTwoDecimals($value);
        
        // Jika nilai bulat (tidak ada desimal), tampilkan tanpa desimal
        if ($rounded == floor($rounded)) {
            return number_format($rounded, 0, ',', '.');
        }
        
        // Format dengan 2 desimal
        $formatted = number_format($rounded, 2, ',', '.');
        
        // Hapus trailing zeros tapi minimal 1 desimal jika ada desimal
        $formatted = rtrim($formatted, '0');
        if (substr($formatted, -1) === ',') {
            $formatted = rtrim($formatted, ',');
        }
        
        return $formatted;
    }

    /**
     * Membulatkan ke bawah (floor) untuk 2 desimal
     * 
     * Contoh:
     * - 64.575 → 64.57
     * - 2.153 → 2.15
     * 
     * @param float|int|string $value
     * @return float
     */
    public static function floorToTwoDecimals($value): float
    {
        $value = (float) $value;
        return floor($value * 100) / 100;
    }
}
