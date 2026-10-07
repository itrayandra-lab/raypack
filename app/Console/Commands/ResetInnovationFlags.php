<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetInnovationFlags extends Command
{
    protected $signature = 'innovation:reset-flags';
    protected $description = 'Set semua is_innovation=false, lalu tandai formula inovasi cosmobeaute (formulator_id=98) beserta sample request terkait jadi true';

    public function handle()
    {
        $formulaReset = DB::table('t_formula')->update(['is_innovation' => false]);
        $requestReset = DB::table('t_sample_request')->update(['is_innovation' => false]);
        $this->info("Reset: {$formulaReset} formula, {$requestReset} sample request menjadi tidak inovasi.");

        $innovationIds = DB::table('t_formula')
            ->where('formulator_id', 98)
            ->where('notes', 'like', '%inovasi cosmobeaute%')
            ->pluck('id');

        $formulaUpdated = DB::table('t_formula')->whereIn('id', $innovationIds)->update(['is_innovation' => true]);

        $sampleRequestIds = DB::table('t_formula')
            ->whereIn('id', $innovationIds)
            ->pluck('sample_request_id')
            ->filter()
            ->unique();

        $requestUpdated = DB::table('t_sample_request')->whereIn('id', $sampleRequestIds)->update(['is_innovation' => true]);

        $this->info("Tandai inovasi: {$formulaUpdated} formula, {$requestUpdated} sample request.");
        $this->info('Selesai.');
    }
}
