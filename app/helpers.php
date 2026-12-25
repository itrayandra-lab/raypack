<?php

if (! function_exists('rp')) {
    // Format rupiah tanpa desimal: Rp 1.234.567
    function rp($amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}
