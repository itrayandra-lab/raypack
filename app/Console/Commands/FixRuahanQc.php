<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\Ppic\RuahanQcController;
use App\Models\MixingQc;
use App\Models\MixingQcItem;
use App\Models\MixingQcItemRecord;
use App\Models\MixingQcRecord;
use App\Models\User;
use Illuminate\Console\Command;

class FixRuahanQc extends Command
{
    protected $signature = 'ruahan-qc:fix
        {--checker=RIMA HAIFA NANDINI : Nama user (users.name) yang dijadikan checker}
        {--dry-run : Tampilkan jumlah perubahan tanpa menyimpan}';

    protected $description = 'Checking Ruahan: set checker semua record (dan riwayat round) ke satu user, dan jadikan hasil Viscositas angka bulat tanpa satuan mPa.s.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $name = trim((string) $this->option('checker'));

        $users = User::query()->where('name', 'like', $name . '%')->get();
        if ($users->count() !== 1) {
            $this->error($users->isEmpty()
                ? "User \"{$name}\" tidak ditemukan. Gunakan --checker=\"nama persis\"."
                : 'Ada lebih dari satu user cocok: ' . $users->pluck('name')->implode(', ') . '. Gunakan --checker dengan nama lebih lengkap.');

            return self::FAILURE;
        }
        $user = $users->first();
        $this->info("Checker: {$user->name} (id {$user->id})");

        $qcQuery = MixingQc::query()->whereNull('mixing_id')->where(fn ($q) => $q->whereNull('checked_by')->orWhere('checked_by', '!=', $user->id));
        $recQuery = MixingQcRecord::query()->whereNull('mixing_id')->where(fn ($q) => $q->whereNull('checked_by')->orWhere('checked_by', '!=', $user->id));
        $this->line('Record QC diubah checker  : ' . $qcQuery->count());
        $this->line('Riwayat round diubah      : ' . $recQuery->count());
        if (! $dryRun) {
            $qcQuery->update(['checked_by' => $user->id]);
            $recQuery->update(['checked_by' => $user->id]);
        }

        $points = ['Viscositas', 'Viskositas'];
        $items = MixingQcItem::query()->whereIn('point_pengecekan', $points)
            ->whereHas('mixingQc', fn ($q) => $q->whereNull('mixing_id'));
        $history = MixingQcItemRecord::query()->whereIn('point_pengecekan', $points)
            ->whereHas('mixingQcRecord', fn ($q) => $q->whereNull('mixing_id'));

        $rounded = 0;
        foreach ([$items, $history] as $query) {
            $query->get()->each(function ($item) use (&$rounded, $dryRun) {
                $new = $this->roundHasil($item->hasil);
                if ($new !== null && $new !== $item->hasil) {
                    $rounded++;
                    if (! $dryRun) {
                        $item->update(['hasil' => $new]);
                    }
                }
            });
        }
        $this->line("Hasil Viscositas dibulatkan: {$rounded}");

        // pH "5-Jun" -> "5-6" dan standar Viscositas tanpa "mPa.s" (satuan hanya tampilan).
        $normalized = 0;
        $normalize = function ($item) use (&$normalized, $dryRun) {
            $changes = [];
            foreach (['standar', 'hasil'] as $field) {
                if ($field === 'hasil' && in_array(strtolower(trim((string) $item->point_pengecekan)), ['viscositas', 'viskositas'], true)) {
                    continue; // sudah ditangani pembulatan di atas
                }
                $new = RuahanQcController::normalizeValue($item->point_pengecekan, $field, $item->{$field});
                if ($new !== $item->{$field}) {
                    $changes[$field] = $new;
                }
            }
            if ($changes) {
                $normalized++;
                if (! $dryRun) {
                    $item->update($changes);
                }
            }
        };
        MixingQcItem::query()->whereIn('point_pengecekan', ['pH', 'PH', 'ph', 'Viscositas', 'Viskositas'])
            ->whereHas('mixingQc', fn ($q) => $q->whereNull('mixing_id'))->get()->each($normalize);
        MixingQcItemRecord::query()->whereIn('point_pengecekan', ['pH', 'PH', 'ph', 'Viscositas', 'Viskositas'])
            ->whereHas('mixingQcRecord', fn ($q) => $q->whereNull('mixing_id'))->get()->each($normalize);
        $this->line("pH / standar Viscositas dirapikan: {$normalized}");

        $this->info($dryRun ? 'Dry-run: tidak ada yang disimpan.' : 'Selesai.');

        return self::SUCCESS;
    }

    /** "36.789,333 mPa.s" / "36.789,333" -> "36.789" (tanpa satuan); teks lain dibiarkan (null). */
    private function roundHasil(?string $hasil): ?string
    {
        if ($hasil === null || ! preg_match('/^\s*([\d.,]+)\s*(?:mPa\.s)?\s*$/i', $hasil, $m)) {
            return null;
        }
        $n = (float) str_replace(',', '.', str_replace('.', '', $m[1]));

        return number_format(round($n), 0, ',', '.');
    }
}
