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

        $qcQuery = MixingQc::query()->where('type', 'BULK')->where(fn ($q) => $q->whereNull('checked_by')->orWhere('checked_by', '!=', $user->id));
        $recQuery = MixingQcRecord::query()->where('type', 'BULK')->where(fn ($q) => $q->whereNull('checked_by')->orWhere('checked_by', '!=', $user->id));
        $this->line('Record QC diubah checker  : ' . $qcQuery->count());
        $this->line('Riwayat round diubah      : ' . $recQuery->count());
        if (! $dryRun) {
            $qcQuery->update(['checked_by' => $user->id]);
            $recQuery->update(['checked_by' => $user->id]);
        }

        $points = ['Viscositas', 'Viskositas'];
        $items = MixingQcItem::query()->whereIn('check_point', $points)
            ->whereHas('mixingQc', fn ($q) => $q->where('type', 'BULK'));
        $history = MixingQcItemRecord::query()->whereIn('point_pengecekan', $points)
            ->whereHas('mixingQcRecord', fn ($q) => $q->where('type', 'BULK'));

        $rounded = 0;
        foreach ([$items, $history] as $query) {
            $query->get()->each(function ($item) use (&$rounded, $dryRun) {
                // Item berjalan memakai kolom result; riwayat round masih memakai kolom hasil.
                $col = $item instanceof MixingQcItem ? 'result' : 'hasil';
                $new = $this->roundHasil($item->{$col});
                if ($new !== null && $new !== $item->{$col}) {
                    $rounded++;
                    if (! $dryRun) {
                        $item->update([$col => $new]);
                    }
                }
            });
        }
        $this->line("Hasil Viscositas dibulatkan: {$rounded}");

        // pH "5-Jun" -> "5-6" dan standar Viscositas tanpa "mPa.s" (satuan hanya tampilan).
        $normalized = 0;
        $normalize = function ($item) use (&$normalized, $dryRun) {
            $changes = [];
            // field (nama logis untuk normalizeValue) => kolom di tabel item / riwayat
            $cols = $item instanceof MixingQcItem
                ? ['standar' => 'standard', 'hasil' => 'result']
                : ['standar' => 'standar', 'hasil' => 'hasil'];
            foreach ($cols as $field => $col) {
                if ($field === 'hasil' && in_array(strtolower(trim((string) $item->check_point)), ['viscositas', 'viskositas'], true)) {
                    continue; // sudah ditangani pembulatan di atas
                }
                $new = RuahanQcController::normalizeValue($item->check_point, $field, $item->{$col});
                if ($new !== $item->{$col}) {
                    $changes[$col] = $new;
                }
            }
            if ($changes) {
                $normalized++;
                if (! $dryRun) {
                    $item->update($changes);
                }
            }
        };
        MixingQcItem::query()->whereIn('check_point', ['pH', 'PH', 'ph', 'Viscositas', 'Viskositas'])
            ->whereHas('mixingQc', fn ($q) => $q->where('type', 'BULK'))->get()->each($normalize);
        MixingQcItemRecord::query()->whereIn('point_pengecekan', ['pH', 'PH', 'ph', 'Viscositas', 'Viskositas'])
            ->whereHas('mixingQcRecord', fn ($q) => $q->where('type', 'BULK'))->get()->each($normalize);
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
