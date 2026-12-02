<?php

namespace App\Console\Commands;

use App\Models\MixingQc;
use App\Models\QcSpecification;
use App\Support\QcUnit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportRuahanQcSpecifications extends Command
{
    protected $signature = 'qc:ruahan:import-specifications
        {--dry-run : Tampilkan rencana import tanpa mengubah database}
        {--chunk=200 : Jumlah spesifikasi per batch tulis}';

    protected $description = 'Import spesifikasi QC ruahan dari standar QC terbaru, dengan fallback satu set penuh dari spesifikasi R&D.';

    private const CHECK_POINT_MAP = [
        'warna' => 'Warna',
        'bentuk' => 'Bentuk Sediaan',
        'bentuk sediaan' => 'Bentuk Sediaan',
        'bau' => 'Bau',
        'ph' => 'pH',
        'rotor' => 'Rotor',
        'revs' => 'Revs',
        'angel' => 'Angel',
        'angle' => 'Angel',
        'torq/angle' => 'Angel',
        'viscositas' => 'Viskositas',
        'viskositas' => 'Viskositas',
        'viscosity' => 'Viskositas',
        'berat jenis' => 'Berat Jenis',
        'homogenitas' => 'Homogenitas',
    ];

    public function handle(): int
    {
        $chunkSize = max(1, (int) $this->option('chunk'));
        $dryRun = (bool) $this->option('dry-run');
        $rndSpecifications = DB::table('t_formula_specification')
            ->orderBy('id')
            ->get()
            ->keyBy('formula_id');

        $candidates = $this->latestQcByProductAndFormula($chunkSize);

        $products = DB::table('m_products as product')
            ->join('t_formula as formula', 'formula.id', '=', 'product.formulation_id')
            ->whereNull('product.deleted_at')
            ->select([
                'product.id as product_id',
                'product.name as product_name',
                'formula.id as formula_id',
                'formula.formula_no',
            ])
            ->get();

        foreach ($products as $product) {
            $formulaId = (int) $product->formula_id;
            if (! $rndSpecifications->has($formulaId)) {
                continue;
            }

            $key = $this->pairKey($product->product_id, $formulaId);
            if (! isset($candidates[$key])) {
                $candidates[$key] = [
                    'product_id' => (int) $product->product_id,
                    'product_name' => $product->product_name,
                    'formula_id' => $formulaId,
                    'formula_no' => $product->formula_no,
                    'qc_id' => null,
                    'batch_no' => null,
                ];
            }
        }

        if ($candidates === []) {
            $this->info('Tidak ada pasangan produk/formulasi yang dapat di-import.');

            return self::SUCCESS;
        }

        $existingPairs = DB::table('t_qc_specification')
            ->where('type', QcSpecification::TYPE_BULK)
            ->get(['product_id', 'formula_id'])
            ->mapWithKeys(fn ($row) => [$this->pairKey($row->product_id, $row->formula_id) => true])
            ->all();

        $qcValues = $this->latestQcStandards($candidates, $chunkSize);
        $plan = [];
        $skippedExisting = 0;
        $skippedNoSource = 0;

        foreach ($candidates as $key => $candidate) {
            if (isset($existingPairs[$key])) {
                $skippedExisting++;
                continue;
            }

            $qcId = $candidate['qc_id'];
            $qcStandardValues = $qcId ? ($qcValues[$qcId] ?? $this->emptyValues()) : null;
            $hasQcStandards = $qcId && $this->hasAnyValue($qcStandardValues);

            if ($hasQcStandards) {
                $values = $qcStandardValues;
                $source = 'QC ' . $qcId;
            } else {
                $rnd = $candidate['formula_id'] !== null
                    ? $rndSpecifications->get((int) $candidate['formula_id'])
                    : null;
                $values = $this->valuesFromRnd($rnd);

                if (! $this->hasAnyValue($values)) {
                    $skippedNoSource++;
                    continue;
                }

                $source = 'R&D';
            }

            $plan[] = $candidate + [
                'source' => $source,
                'values' => $values,
            ];
        }

        $this->info($dryRun ? 'MODE DRY-RUN — tidak ada data yang diubah.' : 'MODE IMPORT.');
        $this->table(
            ['Produk', 'No. Formulasi', 'Sumber', 'QC Batch'],
            array_map(
                fn ($row) => [$row['product_name'] ?? '-', $row['formula_no'] ?? '-', $row['source'], $row['batch_no'] ?? '-'],
                array_slice($plan, 0, 25)
            )
        );
        if (count($plan) > 25) {
            $this->line('Menampilkan 25 dari ' . count($plan) . ' rencana import.');
        }

        $this->line('Akan di-import: ' . count($plan));
        $this->line('Dilewati (spesifikasi sudah ada): ' . $skippedExisting);
        $this->line('Dilewati (tidak ada nilai QC maupun R&D): ' . $skippedNoSource);

        if ($dryRun || $plan === []) {
            return self::SUCCESS;
        }

        $imported = 0;
        foreach (array_chunk($plan, $chunkSize) as $batch) {
            DB::transaction(function () use ($batch, &$imported) {
                $now = now();
                $headers = array_map(fn ($row) => [
                    'type' => QcSpecification::TYPE_BULK,
                    'product_id' => $row['product_id'],
                    'formula_id' => $row['formula_id'],
                    'company_id' => null,
                    'created_by' => null,
                    'updated_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $batch);

                DB::table('t_qc_specification')->insert($headers);

                $pairKeys = array_fill_keys(array_map(
                    fn ($row) => $this->pairKey($row['product_id'], $row['formula_id']),
                    $batch
                ), true);
                $productIds = array_values(array_unique(array_column($batch, 'product_id')));
                $specifications = DB::table('t_qc_specification')
                    ->where('type', QcSpecification::TYPE_BULK)
                    ->whereIn('product_id', $productIds)
                    ->get(['id', 'product_id', 'formula_id']);

                $specificationIds = [];
                foreach ($specifications as $specification) {
                    $key = $this->pairKey($specification->product_id, $specification->formula_id);
                    if (isset($pairKeys[$key])) {
                        $specificationIds[$key] = (int) $specification->id;
                    }
                }

                $items = [];
                foreach ($batch as $row) {
                    $key = $this->pairKey($row['product_id'], $row['formula_id']);
                    if (! isset($specificationIds[$key])) {
                        throw new \RuntimeException('Spesifikasi hasil insert tidak ditemukan untuk ' . $key);
                    }

                    foreach (QcSpecification::BULK_POINTS as $point) {
                        $items[] = [
                            'qc_specification_id' => $specificationIds[$key],
                            'specification_point' => $point,
                            'specification' => $row['values'][$point] ?? null,
                            'method' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                DB::table('t_qc_specification_item')->insert($items);
                $imported += count($batch);
            });
        }

        $this->info("Selesai. {$imported} spesifikasi QC ruahan berhasil dibuat.");

        return self::SUCCESS;
    }

    private function latestQcByProductAndFormula(int $chunkSize): array
    {
        $candidates = [];
        $query = DB::table('t_quality_check as qc')
            ->join('t_production_items as item', 'item.id', '=', 'qc.context_id')
            ->join('t_production as production', 'production.id', '=', 'item.production_id')
            ->leftJoin('t_ppic_material_check as check', 'check.id', '=', 'production.check_id')
            ->leftJoin('m_products as product', 'product.id', '=', 'production.product_id')
            ->leftJoin('t_formula as formula', 'formula.id', '=', 'production.formula_id')
            ->leftJoin('t_formula as checked_formula', 'checked_formula.id', '=', 'check.formula_id')
            ->where('qc.type', MixingQc::TYPE_BULK)
            ->where('qc.context_type', MixingQc::CONTEXT_PRODUCTION_ITEM)
            ->whereNotNull('product.id')
            ->select([
                'qc.id as qc_id',
                'qc.batch_no',
                'product.id as product_id',
                'product.name as product_name',
                DB::raw('COALESCE(production.formula_id, check.formula_id) as formula_id'),
                DB::raw('COALESCE(formula.formula_no, checked_formula.formula_no) as formula_no'),
            ])
            ->orderBy('qc.id');

        $query->chunkById($chunkSize, function ($rows) use (&$candidates) {
            foreach ($rows as $row) {
                $key = $this->pairKey($row->product_id, $row->formula_id);
                $candidates[$key] = [
                    'product_id' => (int) $row->product_id,
                    'product_name' => $row->product_name,
                    'formula_id' => $row->formula_id !== null ? (int) $row->formula_id : null,
                    'formula_no' => $row->formula_no,
                    'qc_id' => (int) $row->qc_id,
                    'batch_no' => $row->batch_no,
                ];
            }
        }, 'qc.id', 'qc_id');

        return $candidates;
    }

    private function latestQcStandards(array $candidates, int $chunkSize): array
    {
        $qcIds = array_values(array_unique(array_filter(array_column($candidates, 'qc_id'))));
        $values = [];

        foreach ($qcIds as $qcId) {
            $values[$qcId] = $this->emptyValues();
        }

        foreach (array_chunk($qcIds, $chunkSize) as $ids) {
            $items = DB::table('t_quality_check_item')
                ->whereIn('quality_check_id', $ids)
                ->orderBy('id')
                ->get(['quality_check_id', 'check_point', 'standard']);

            foreach ($items as $item) {
                $point = self::CHECK_POINT_MAP[strtolower(trim((string) $item->check_point))] ?? null;
                if ($point === null) {
                    continue;
                }

                $standard = $this->cleanValue($item->standard);
                if ($point === 'Viskositas' && $standard !== null) {
                    $standard = $this->cleanValue(QcUnit::normalize($point, $standard));
                }
                $values[$item->quality_check_id][$point] = $standard;
            }
        }

        return $values;
    }

    private function valuesFromRnd(?object $source): array
    {
        if (! $source) {
            return $this->emptyValues();
        }

        $values = [
            'Warna' => $source->color,
            'Bentuk Sediaan' => $source->form_types,
            'Bau' => $source->odor,
            'pH' => $source->ph_standard,
            'Rotor' => $source->viscosity_standard_rotor,
            'Revs' => $source->revs_standard,
            'Angel' => $source->angle_standard,
            'Viskositas' => $source->range_standard,
            'Berat Jenis' => $source->density_standard,
            'Homogenitas' => $source->homogeneity,
        ];

        foreach ($values as $point => $value) {
            $values[$point] = $this->cleanValue($point === 'Viskositas' && $value !== null
                ? QcUnit::normalize($point, (string) $value)
                : $value);
        }

        return $values;
    }

    private function emptyValues(): array
    {
        return array_fill_keys(QcSpecification::BULK_POINTS, null);
    }

    private function hasAnyValue(array $values): bool
    {
        foreach ($values as $value) {
            if ($value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }

    private function cleanValue($value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' || $value === '-' ? null : $value;
    }

    private function pairKey($productId, $formulaId): string
    {
        return (int) $productId . '|' . ($formulaId === null ? 'null' : (int) $formulaId);
    }
}
