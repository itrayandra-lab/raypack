<?php

namespace App\Console\Commands;

use App\Models\SampleRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FillSampleRequestCompany extends Command
{
    protected $signature = 'sample-request:fill-company {--all : Isi ulang semua baris, bukan hanya yang company_id-nya kosong}';
    protected $description = 'Isi t_sample_request.company_id dari awalan no_request (RND/CRP/LCA -> PT Lunaray Cahaya Abadi, MYK -> Myklon, DIA -> CV Dian Indah Abadi, dst.)';

    public function handle()
    {
        $query = DB::table('t_sample_request')->whereNotNull('no_request');
        if (! $this->option('all')) {
            $query->whereNull('company_id');
        }

        $prefixes = $query->selectRaw('LEFT(no_request, 3) as prefix, COUNT(*) as total')->groupBy('prefix')->get();

        $filled = 0;
        foreach ($prefixes as $row) {
            $companyId = SampleRequest::companyIdForPrefix($row->prefix);

            if (! $companyId) {
                $this->warn("Awalan '{$row->prefix}' ({$row->total} data) tidak cocok dengan kode company, dilewati.");
                continue;
            }

            $update = DB::table('t_sample_request')->whereRaw('LEFT(no_request, 3) = ?', [$row->prefix]);
            if (! $this->option('all')) {
                $update->whereNull('company_id');
            }

            $count = $update->update(['company_id' => $companyId]);
            $filled += $count;
            $this->info("{$row->prefix}: {$count} data -> company_id {$companyId}");
        }

        $this->info("Selesai. {$filled} data diisi company_id.");
    }
}
