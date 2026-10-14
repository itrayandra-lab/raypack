<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StabilityTestSeeder extends Seeder
{
    private const TOTAL = 2000;

    private const WEEKS = [
        '1 minggu' => 1,
        '2 minggu' => 2,
        '3 minggu' => 3,
        '4 minggu' => 4,
        '5 minggu' => 5,
        '6 minggu' => 6,
        '7 minggu' => 7,
        '8 minggu' => 8,
        '3 bulan'  => 12,
        '6 bulan'  => 24,
    ];

    private const STATUS_WEIGHTS = [
        'Proses'            => 60,
        'Stabil'            => 14,
        'Stabil dg Catatan' => 10,
        'Tidak Stabil'      => 8,
        'Masih Doc Aja'     => 5,
        'Tidak Lanjut'      => 3,
    ];

    private const TEMPERATURES = ['Suhu Ruangan', 'Climatic Chamber', 'Suhu Matahari', 'Suhu Kulkas'];

    private const COLORS = ['Bening', 'Putih', 'Kuning', 'Coklat', 'Keruh', 'Bening kekuningan'];

    private const ODORS = ['Tidak berbau', 'Khas', 'Tidak khas', 'Sedikit berbau', 'Berbau tengik'];

    private const TEXTURES = ['Cair', 'Kental', 'Gel', 'Lotion', 'Spray'];

    public function run(): void
    {
        $formulaIds = DB::table('t_formula')->pluck('id')->all();
        $requestIds = DB::table('t_sample_request')->pluck('id')->all();

        if (empty($formulaIds)) {
            $this->command->error('Tidak ada data t_formula. Jalankan seeder formula terlebih dahulu.');

            return;
        }

        $createdBy = DB::table('users')->min('id');
        $start = Carbon::create(2025, 6, 1)->startOfDay();
        $end = Carbon::create(2026, 10, 13)->startOfDay();

        $headerId = ((int) DB::table('t_stability_headers')->max('id')) + 1;
        $detailId = ((int) DB::table('t_stability_details')->max('id')) + 1;

        $headers = [];
        $details = [];

        for ($i = 0; $i < self::TOTAL; $i++) {
            $devDate = Carbon::createFromTimestamp(mt_rand($start->timestamp, $end->timestamp))->startOfDay();
            $status = $this->weightedStatus();

            $pointCount = mt_rand(1, 5);
            $points = $this->pickPoints($pointCount, $status !== 'Proses');

            $lastDate = null;
            $lastRemarks = null;

            foreach ($points as $pointLabel) {
                $weeks = self::WEEKS[$pointLabel];
                $actualDate = $devDate->copy()->addDays(($weeks - 1) * 7);
                $week = max(1, (int) floor($actualDate->diffInDays($devDate) / 7) + 1);

                $visualStatus = $status === 'Tidak Stabil' && $pointLabel === end($points)
                    ? 'Tidak Stabil'
                    : (mt_rand(1, 100) <= 90 ? 'Stabil' : 'Tidak Stabil');

                $remarksStatus = $visualStatus === 'Stabil'
                    ? 'Hasil stabil, tidak ada perubahan signifikan.'
                    : 'Terjadi perubahan warna/aroma pada titik ini.';

                $details[] = [
                    'id'                        => $detailId++,
                    'stability_id'              => $headerId,
                    'actual_date'               => $actualDate->toDateString(),
                    'point_type'                => $pointLabel,
                    'point_type_weeks'          => $weeks,
                    'week'                      => $week,
                    'color'                     => self::COLORS[array_rand(self::COLORS)],
                    'odor'                      => self::ODORS[array_rand(self::ODORS)],
                    'texture'                   => self::TEXTURES[array_rand(self::TEXTURES)],
                    'ph_result'                 => (string) mt_rand(45, 75) / 10,
                    'physical_test_result'      => mt_rand(1, 100) <= 85 ? 'Sesuai' : 'Tidak sesuai',
                    'temperature'               => self::TEMPERATURES[array_rand(self::TEMPERATURES)],
                    'visual_observation_status' => $visualStatus,
                    'homogeneity'               => mt_rand(1, 100) <= 90 ? 'Homogen' : 'Tidak homogen',
                    'remarks_status'            => $remarksStatus,
                    'remarks'                   => $remarksStatus,
                    'created_by'                => $createdBy,
                    'updated_by'                => $createdBy,
                    'created_at'                => $actualDate->copy()->addHours(mt_rand(8, 16)),
                    'updated_at'                => $actualDate->copy()->addHours(mt_rand(8, 16)),
                ];

                $lastDate = $actualDate;
                $lastRemarks = $remarksStatus;
            }

            $completionDate = null;
            if ($status !== 'Proses' && $lastDate) {
                $completionDate = $lastDate->copy()->addDays(mt_rand(1, 21))->toDateString();
            }

            $headers[] = [
                'id'               => $headerId,
                'formula_id'       => $formulaIds[array_rand($formulaIds)],
                'request_id'       => !empty($requestIds) && mt_rand(1, 100) <= 80 ? $requestIds[array_rand($requestIds)] : null,
                'data_no'          => sprintf('LCA%s-%04d', $devDate->format('y'), $headerId),
                'dev_date'         => $devDate->toDateString(),
                'day'              => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][$devDate->dayOfWeekIso - 1],
                'overall_status'   => $status,
                'final_conclusion' => $lastRemarks,
                'rnd_note'         => mt_rand(1, 100) <= 40 ? 'Perlu monitoring lanjutan.' : null,
                'completion_date'  => $completionDate,
                'created_by'       => $createdBy,
                'updated_by'       => $createdBy,
                'created_at'       => $devDate->copy()->addHours(mt_rand(8, 16)),
                'updated_at'       => $lastDate ? $lastDate->copy()->addHours(mt_rand(8, 16)) : $devDate->copy()->addHours(mt_rand(8, 16)),
            ];

            $headerId++;
        }

        foreach (array_chunk($headers, 500) as $chunk) {
            DB::table('t_stability_headers')->insert($chunk);
        }

        foreach (array_chunk($details, 1000) as $chunk) {
            DB::table('t_stability_details')->insert($chunk);
        }

        $this->command->info('Seeded ' . count($headers) . ' stability headers and ' . count($details) . ' details.');
    }

    private function weightedStatus(): string
    {
        $total = array_sum(self::STATUS_WEIGHTS);
        $roll = mt_rand(1, $total);

        foreach (self::STATUS_WEIGHTS as $status => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return $status;
            }
        }

        return 'Proses';
    }

    private function pickPoints(int $count, bool $completed): array
    {
        $sequence = ['1 minggu', '2 minggu', '4 minggu', '6 minggu', '8 minggu', '3 bulan'];
        $count = min($count, count($sequence));
        $points = array_slice($sequence, 0, $count);

        $extras = ['3 minggu', '5 minggu', '7 minggu'];
        if (mt_rand(1, 100) <= 35) {
            $points[] = $extras[array_rand($extras)];
            sort($points, SORT_NATURAL);
        }

        if ($completed) {
            $points[] = '6 bulan';
        }

        return array_values(array_unique($points));
    }
}
