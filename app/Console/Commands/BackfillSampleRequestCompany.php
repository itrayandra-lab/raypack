<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillSampleRequestCompany extends Command
{
    protected $signature = 'sample-request:backfill-company
        {--dry-run : Hanya tampilkan rencana, jangan mengubah database}
        {--chunk=500 : Jumlah baris yang diproses per batch}
        {--force : Timpa company_id yang sudah ada (default: hanya yang kosong)}';

    protected $description = 'Isi t_sample_request.company_id dari prefix no_request (LCA->3, MYK->2, RND->3, dst.)';

    /** Awalan nomor yang bukan kode company, mengikuti aturan yang sama dengan model SampleRequest. */
    private const PREFIX_ALIAS = [
        'RND' => 'LCA',
        'CRP' => 'LCA',
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $chunkSize = max(1, (int) $this->option('chunk'));

        $this->info($dryRun
            ? 'MODE DRY-RUN — tidak ada data yang akan diubah.'
            : 'MODE UPDATE — company_id akan diisi.');
        if ($force) {
            $this->warn('--force aktif: company_id yang sudah ada akan ditimpa.');
        }

        // Rekap prefix sekaligus, bukan query per baris.
        $prefixes = DB::table('t_sample_request')
            ->whereNotNull('no_request')
            ->selectRaw('LEFT(no_request, 3) as prefix, COUNT(*) as total, SUM(CASE WHEN company_id IS NULL THEN 1 ELSE 0 END) as null_count')
            ->groupBy('prefix')
            ->orderBy('prefix')
            ->get();

        if ($prefixes->isEmpty()) {
            $this->warn('Tidak ada data sample request dengan no_request.');
            return Command::SUCCESS;
        }

        $companyRows = DB::table('m_company')->select('id', 'code', 'nama')->get();
        $companies = $companyRows->pluck('id', 'code');
        $companyNames = $companyRows->pluck('nama', 'id');
        $plan = [];
        $skipped = [];

        foreach ($prefixes as $row) {
            $prefix = strtoupper((string) $row->prefix);
            $code = self::PREFIX_ALIAS[$prefix] ?? $prefix;
            $companyId = $companies->get($code);

            $toUpdate = $force ? (int) $row->total : (int) $row->null_count;

            if (! $companyId) {
                $skipped[] = [
                    'prefix' => $prefix,
                    'total' => $row->total,
                    'null' => $row->null_count,
                    'alasan' => "Kode company '{$code}' tidak ditemukan di m_company",
                ];
                continue;
            }

            if ($toUpdate <= 0) {
                continue;
            }

            $plan[] = [
                'prefix' => $prefix,
                'code' => $code,
                'company_id' => (int) $companyId,
                'nama' => $companyNames->get($companyId) ?? '-',
                'total' => (int) $row->total,
                'kosong' => (int) $row->null_count,
                'akan_diisi' => $toUpdate,
            ];
        }

        $this->line('');
        $this->info('Rencana pengisian company_id:');
        $this->table(
            ['Prefix', 'Kode', 'company_id', 'Company', 'Total', 'Kosong', 'Akan diisi'],
            array_map(fn ($p) => [
                $p['prefix'],
                $p['code'],
                $p['company_id'],
                $p['nama'],
                $p['total'],
                $p['kosong'],
                $p['akan_diisi'],
            ], $plan)
        );

        if (! empty($skipped)) {
            $this->line('');
            $this->warn('Prefix yang dilewati:');
            $this->table(
                ['Prefix', 'Total', 'Kosong', 'Alasan'],
                array_map(fn ($s) => [$s['prefix'], $s['total'], $s['null'], $s['alasan']], $skipped)
            );
        }

        $planned = array_sum(array_column($plan, 'akan_diisi'));

        if ($dryRun) {
            $this->line('');
            $this->info("Dry-run selesai. {$planned} baris akan diisi.");
            $this->warn('Jalankan tanpa --dry-run untuk menyimpan perubahan.');
            return Command::SUCCESS;
        }

        $updated = 0;

        foreach ($plan as $item) {
            $query = DB::table('t_sample_request')
                ->whereRaw('LEFT(no_request, 3) = ?', [$item['prefix']]);

            if (! $force) {
                $query->whereNull('company_id');
            }

            $query->orderBy('id')->chunkById($chunkSize, function ($rows) use ($item, $force, &$updated) {
                $ids = $rows->pluck('id');

                $update = DB::table('t_sample_request')->whereIn('id', $ids);
                if (! $force) {
                    $update->whereNull('company_id');
                }

                $updated += $update->update([
                    'company_id' => $item['company_id'],
                    'updated_at' => now(),
                ]);
            }, 'id');
        }

        $this->line('');
        $this->info("Selesai. {$updated} dari {$planned} baris berhasil di-update.");

        return Command::SUCCESS;
    }
}
