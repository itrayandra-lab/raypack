<?php

namespace App\Console\Commands;

use App\Models\CostingParameter;
use Illuminate\Console\Command;

class ImportCostingParameters extends Command
{
    protected $signature = 'costing:import-parameters {--dry-run : Tampilkan tanpa menyimpan} {--update : Perbarui nilai parameter yang sudah ada}';

    protected $description = 'Import biaya operasional per MOQ (Filling, Pack, BN + Labelling, Shrink / Inner Box, Sterilisasi Kemasan, Master Box, Uji). Data yang sudah ada dilewati, kecuali dengan --update.';

    /** Kolom: [label nama, prefix kode, nilai per MOQ]. Urutan kolom sama dengan tabel sumber. */
    private array $columns = [
        ['Filling', 'FILLING'],
        ['Pack', 'PACK'],
        ['BN + Labelling', 'BN_LABELLING'],
        ['Shrink / Inner Box', 'SHRINK_INNER_BOX'],
        ['Sterilisasi Kemasan', 'STERILISASI_KEMASAN'],
        ['Master Box', 'MASTER_BOX'],
        ['Uji', 'UJI'],
    ];

    /** MOQ => nilai untuk setiap kolom (urutan sama dengan $columns). */
    private array $matrix = [
        100 => [1650, 600, 1200, 400, 300, 400, 500],
        250 => [1500, 450, 1000, 400, 300, 400, 500],
        500 => [1200, 450, 800, 400, 300, 400, 500],
        1000 => [1000, 200, 800, 400, 300, 400, 500],
        2000 => [1000, 200, 800, 400, 300, 400, 500],
        3000 => [700, 200, 800, 400, 300, 400, 500],
        5000 => [700, 200, 800, 400, 300, 400, 500],
        10000 => [500, 200, 400, 400, 300, 300, 500],
        20000 => [500, 200, 400, 300, 300, 300, 500],
        30000 => [500, 200, 400, 300, 300, 300, 500],
        50000 => [500, 200, 400, 300, 300, 300, 500],
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $update = (bool) $this->option('update');
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($this->matrix as $moq => $values) {
            foreach ($this->columns as $i => [$label, $prefix]) {
                $code = $prefix . '_' . $moq;
                $name = $label;

                $existing = CostingParameter::query()->where('code', $code)->first();
                if ($existing) {
                    if ($update && ((float) $existing->value !== (float) $values[$i] || $existing->name !== $name)) {
                        if (! $dryRun) {
                            $existing->update(['value' => $values[$i], 'name' => $name]);
                        }
                        $updated++;
                    } else {
                        $skipped++;
                    }
                    continue;
                }

                if (! $dryRun) {
                    CostingParameter::query()->create([
                        'code' => $code,
                        'name' => $name,
                        'parameter_type' => 'operational_cost',
                        'application_stage' => 'both',
                        'calculation_type' => 'fixed_amount',
                        'value' => $values[$i],
                        'value_text' => null,
                        'currency_code' => 'IDR',
                        'target_currency_code' => null,
                        'calculation_basis' => 'per_product',
                        'basis_quantity' => $moq,
                        'effective_from' => null,
                        'effective_to' => null,
                        'is_active' => true,
                    ]);
                }
                $created++;
            }
        }

        $this->info(($dryRun ? '[dry-run] ' : '') . "Parameter baru: {$created}, diperbarui: {$updated}, dilewati (sudah ada): {$skipped}.");

        return self::SUCCESS;
    }
}
