<?php

namespace App\Support;

// Termin pembayaran, mis. 50% saat PO / 30% saat akan shipping / 20% saat barang sampai.
class PaymentSchedule
{
    public const DEFAULT = [
        ['percent' => 50, 'label' => 'Saat PO'],
        ['percent' => 30, 'label' => 'Saat akan shipping'],
        ['percent' => 20, 'label' => 'Saat barang sampai'],
    ];

    // Nominal tiap termin; termin terakhir menyerap selisih pembulatan.
    public static function amounts(?array $schedule, float $total): array
    {
        $rows = [];
        $used = 0;
        $schedule = array_values($schedule ?? []);
        foreach ($schedule as $i => $term) {
            $amount = $i === count($schedule) - 1 ? round($total - $used, 2) : round($total * $term['percent'] / 100, 2);
            $used += $amount;
            $rows[] = ['percent' => (float) $term['percent'], 'label' => $term['label'], 'amount' => $amount];
        }

        return $rows;
    }
}
