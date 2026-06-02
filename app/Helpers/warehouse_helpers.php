<?php

if (!function_exists('fmt_qty')) {
    /**
     * Format qty with Indonesian locale: dot for thousands, comma for decimals.
     * Trailing zeros after decimal are stripped.
     * Examples: 1000 → "1.000", 2.5 → "2,5", 1000.5 → "1.000,5"
     */
    function fmt_qty(float|int|string|null $value): string
    {
        if ($value === null) return '-';
        $num = (float) $value;
        // Format with 3 decimal places, then strip trailing zeros
        $formatted = rtrim(rtrim(number_format($num, 3, ',', '.'), '0'), ',');
        return $formatted === '' ? '0' : $formatted;
    }
}

if (!function_exists('fmt_qty_input')) {
    /**
     * Format qty for input fields: Indonesian locale, max 4 decimals, ceil, strip trailing zeros.
     * Used to pre-fill edit form qty fields.
     */
    function fmt_qty_input(float|int|string|null $value): string
    {
        if ($value === null) return '';
        $num = (float) $value;
        // Ceil to 4 decimal places
        $factor = 10000;
        $num = ceil($num * $factor) / $factor;
        // Format with 4 decimal places, strip trailing zeros
        $formatted = rtrim(rtrim(number_format($num, 4, ',', '.'), '0'), ',');
        return $formatted === '' ? '0' : $formatted;
    }
}

if (!function_exists('uom_lowest_label')) {
    /**
     * Return the lowest-unit label for a UOM.
     * kg/gr → "gr", L/ml → "ml", pcs → "pcs", others → symbol or name.
     */
    function uom_lowest_label(?\App\Models\Uom $uom): string
    {
        if (!$uom) return '';
        $symbol = strtolower(trim($uom->symbol ?? ''));
        if (in_array($symbol, ['kg', 'gr', 'g', 'gram', 'kilogram'])) return 'gr';
        if (in_array($symbol, ['l', 'ml', 'liter', 'litre', 'milliliter'])) return 'ml';
        return $uom->symbol ?: $uom->name;
    }
}
