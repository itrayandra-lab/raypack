<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\Ppic\RuahanQcController;
use App\Models\MixingQc;
use App\Models\MixingQcItem;
use App\Models\MixingQcItemRecord;
use App\Models\MixingQcRecord;
use App\Models\ProductionItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SplitRuahanQcRotorRevs extends Command
{
    protected $signature = 'ruahan-qc:split-rotor-revs {--dry-run : Tampilkan jumlah perubahan tanpa menyimpan}';

    protected $description = 'Checking Ruahan: pecah poin "Rotor visco/rpm" (mis. "R3, 6 rpm") menjadi poin "Rotor" (R3) dan "Revs" (6 rpm), status Sesuai.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $done = 0;
        $skipped = 0;

        $run = function () use (&$done, &$skipped, $dryRun) {
            // Record berjalan
            MixingQc::query()->where('type', 'BULK')->with('items')->get()->each(function (MixingQc $qc) use (&$done, &$skipped, $dryRun) {
                $old = $qc->items->firstWhere('point_pengecekan', 'Rotor visco/rpm');
                if (! $old) {
                    return;
                }
                if ($qc->items->firstWhere('point_pengecekan', 'Rotor') && $qc->items->firstWhere('point_pengecekan', 'Revs')?->standar) {
                    $skipped++;

                    return;
                }
                [$rotorS, $revsS] = $this->split($old->standar);
                [$rotorH, $revsH] = $this->split($old->hasil);
                if ($rotorS === null && $rotorH === null) {
                    $skipped++;

                    return;
                }
                $done++;
                if ($dryRun) {
                    return;
                }
                $old->update([
                    'point_pengecekan' => 'Rotor',
                    'standar' => $rotorS ?? $rotorH,
                    'hasil' => $rotorH ?? $rotorS,
                    'status' => 'sesuai',
                ]);
                $revs = $qc->items->firstWhere('point_pengecekan', 'Revs');
                $revsData = [
                    'standar' => $revsS ?? $revsH,
                    'hasil' => $revsH ?? $revsS,
                    'status' => 'sesuai',
                ];
                if ($revs) {
                    $revs->update($revsData);
                } else {
                    MixingQcItem::create(['quality_check_id' => $qc->id, 'point_pengecekan' => 'Revs'] + $revsData);
                }
            });

            // Riwayat round
            MixingQcRecord::query()->where('type', 'BULK')->with('items')->get()->each(function (MixingQcRecord $rec) use ($dryRun) {
                $old = $rec->items->firstWhere('point_pengecekan', 'Rotor visco/rpm');
                if (! $old) {
                    return;
                }
                [$rotorS, $revsS] = $this->split($old->standar);
                [$rotorH, $revsH] = $this->split($old->hasil);
                if ($rotorS === null && $rotorH === null) {
                    return;
                }
                if ($dryRun) {
                    return;
                }
                $old->update([
                    'point_pengecekan' => 'Rotor',
                    'standar' => $rotorS ?? $rotorH,
                    'hasil' => $rotorH ?? $rotorS,
                    'status' => 'sesuai',
                ]);
                $revs = $rec->items->firstWhere('point_pengecekan', 'Revs');
                $revsData = ['standar' => $revsS ?? $revsH, 'hasil' => $revsH ?? $revsS, 'status' => 'sesuai'];
                if ($revs) {
                    $revs->update($revsData);
                } else {
                    MixingQcItemRecord::create(['mixing_qc_record_id' => $rec->id, 'point_pengecekan' => 'Revs'] + $revsData);
                }
            });
        };

        DB::transaction($run);

        // Poin Revs yang masih kosong (data lama hanya berisi "R3" tanpa revs): isi dari spesifikasi formula batch.
        $filled = 0;
        MixingQc::query()->where('type', 'BULK')->with('items')->get()->each(function (MixingQc $qc) use (&$filled, $dryRun) {
            $revs = $qc->items->firstWhere('point_pengecekan', 'Revs');
            if (! $revs || trim((string) $revs->standar) !== '') {
                return;
            }
            $spec = ProductionItem::with(['production.formula.specification', 'production.check.formula.specification'])
                ->where('batch_no', $qc->batch_no)->first();
            $spec = $spec?->production?->formula?->specification ?? $spec?->production?->check?->formula?->specification;
            $value = RuahanQcController::withRpm($spec?->revs_standard ?? '');
            if ($value === '') {
                return;
            }
            $filled++;
            if (! $dryRun) {
                $revs->update(['standar' => $value, 'hasil' => $revs->hasil ?: $value, 'status' => 'sesuai']);
            }
        });
        $this->line("Revs kosong diisi dari spesifikasi: {$filled}");

        $this->line("Record dipecah  : {$done}");
        $this->line("Dilewati        : {$skipped} (sudah terpecah / format tidak dikenali)");
        $this->info($dryRun ? 'Dry-run: tidak ada yang disimpan.' : 'Selesai.');

        return self::SUCCESS;
    }

    /** "R3, 6  rpm" -> ['R3', '6 rpm']; tanpa koma -> [teks, null]; kosong -> [null, null]. */
    private function split(?string $text): array
    {
        $text = trim((string) $text);
        if ($text === '') {
            return [null, null];
        }
        $parts = array_map('trim', explode(',', $text, 2));
        $rotor = preg_replace('/\s+/', ' ', $parts[0]);
        $revs = isset($parts[1]) && $parts[1] !== '' ? RuahanQcController::withRpm(preg_replace('/\s+/', ' ', $parts[1])) : null;

        return [$rotor !== '' ? $rotor : null, $revs];
    }
}
