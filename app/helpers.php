<?php

if (! function_exists('rp')) {
    // Format rupiah tanpa desimal: Rp 1.234.567
    function rp($amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('status_meta')) {
    // Label Indonesia dan warna badge untuk semua status dokumen.
    function status_meta(string $status): array
    {
        $slate = 'bg-slate-100 text-slate-700';
        $sky = 'bg-sky-100 text-sky-800';
        $amber = 'bg-amber-100 text-amber-800';
        $emerald = 'bg-emerald-100 text-emerald-800';
        $rose = 'bg-rose-100 text-rose-800';

        return [
            'DRAFT' => ['Draft', $slate],
            'SENT' => ['Terkirim', $sky],
            'APPROVED' => ['Disetujui', $emerald],
            'REJECTED' => ['Ditolak', $rose],
            'OPEN' => ['Baru', $sky],
            'PARTIAL_DELIVERED' => ['Dikirim sebagian', $amber],
            'COMPLETED' => ['Selesai', $emerald],
            'CANCELLED' => ['Dibatalkan', $rose],
            'ORDERED' => ['Dipesan', $sky],
            'RECEIVED' => ['Diterima', $emerald],
            'SHIPPED' => ['Dikirim', $sky],
            'DELIVERED' => ['Diterima customer', $emerald],
            'UNPAID' => ['Belum dibayar', $amber],
            'PARTIAL' => ['Dibayar sebagian', $amber],
            'PAID' => ['Lunas', $emerald],
            'OVERDUE' => ['Jatuh tempo', $rose],
        ][$status] ?? [$status, $slate];
    }
}

if (! function_exists('status_label')) {
    function status_label(string $status): string
    {
        return status_meta($status)[0];
    }
}
