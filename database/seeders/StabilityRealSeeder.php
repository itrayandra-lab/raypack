<?php

namespace Database\Seeders;

use App\Models\Formula;
use App\Models\FormulaSpecification;
use App\Models\Product;
use App\Models\StabilityHeader;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StabilityRealSeeder extends Seeder
{
    private const FORMULA_NO = 'LCA/9001/001/090524';
    private const DATA_NO = 'LCA24-9001';
    private const DEV_DATE = '2024-05-09';

    private const TEMPERATURES = ['Suhu Ruangan', 'Climatic Chamber', 'Suhu Matahari'];

    private const OBSERVED = [
        ['label' => '1 minggu',  'weeks' => 1,  'date' => '2024-05-09'],
        ['label' => '2 minggu',  'weeks' => 2,  'date' => '2024-05-16'],
        ['label' => '3 minggu',  'weeks' => 3,  'date' => '2024-05-30'],
        ['label' => '5 minggu',  'weeks' => 5,  'date' => '2024-06-13'],
        ['label' => '7 minggu',  'weeks' => 7,  'date' => '2024-06-27'],
        ['label' => '11 minggu', 'weeks' => 11, 'date' => '2024-07-25'],
        ['label' => '24 minggu', 'weeks' => 24, 'date' => '2024-10-24'],
    ];

    private const PLANNED = [
        ['label' => '9 bulan',  'weeks' => 36],
        ['label' => '12 bulan', 'weeks' => 48],
        ['label' => '18 bulan', 'weeks' => 72],
        ['label' => '24 bulan', 'weeks' => 96],
        ['label' => '36 bulan', 'weeks' => 144],
    ];

    private const DAYS_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public function run(): void
    {
        $userId = DB::table('users')->min('id');
        $requestId = DB::table('t_sample_request')->min('id');
        $customerId = DB::table('m_customer')->min('id');
        $employeeId = DB::table('m_employee')->min('id');
        $devDate = Carbon::parse(self::DEV_DATE);

        $formula = Formula::updateOrCreate(
            ['formula_no' => self::FORMULA_NO],
            [
                'trial_no'          => 1,
                'sequence_no'       => 9001,
                'trial_date'        => self::DEV_DATE,
                'sample_request_id' => $requestId,
                'customer_id'       => $customerId,
                'product_name'      => 'Hand Body Cream Pink',
                'sales_id'          => null,
                'formulator_id'     => $employeeId,
                'operator_id'       => $employeeId,
                'netto'             => 100,
                'unit'              => 'gram',
                'total_percentage'  => 100,
                'status'            => 'release',
                'created_by'        => $userId,
                'updated_by'        => $userId,
            ]
        );

        FormulaSpecification::updateOrCreate(
            ['formula_id' => $formula->id],
            [
                'dev_rnd_date' => self::DEV_DATE,
                'form_types'   => 'krim',
                'color'        => 'pink',
                'odor'         => 'Khas',
                'homogeneity'  => 'homogen',
                'status'       => 'FINISH',
            ]
        );

        Product::updateOrCreate(
            ['formulation_id' => $formula->id],
            [
                'brand_id' => DB::table('m_brand')->where('customer_id', $customerId)->value('id')
                    ?: DB::table('m_brand')->min('id'),
                'name'     => 'Hand Body Cream Pink',
                'status'   => 'active',
            ]
        );

        $header = StabilityHeader::updateOrCreate(
            ['data_no' => self::DATA_NO],
            [
                'formula_id'       => $formula->id,
                'request_id'       => $requestId,
                'dev_date'         => self::DEV_DATE,
                'day'              => self::DAYS_ID[$devDate->dayOfWeek],
                'overall_status'   => 'Stabil',
                'final_conclusion' => 'Berdasarkan hasil pengujian, produk stabil pada seluruh titik pengujian.',
                'rnd_note'         => null,
                'completion_date'  => null,
                'created_by'       => $userId,
                'updated_by'       => $userId,
            ]
        );

        DB::table('t_stability_details')->where('stability_id', $header->id)->delete();

        $rows = [];

        foreach (self::TEMPERATURES as $temperature) {
            foreach (self::OBSERVED as $point) {
                $rows[] = $this->detailRow($header->id, $temperature, $point['weeks'], $point['label'], $point['date'], true, $userId);
            }
        }

        foreach (self::PLANNED as $point) {
            $rows[] = $this->detailRow($header->id, 'Suhu Ruangan', $point['weeks'], $point['label'], null, false, $userId);
        }

        DB::table('t_stability_details')->insert($rows);

        $this->command->info('StabilityRealSeeder: header #' . $header->id . ' (' . self::DATA_NO . ') dengan ' . count($rows) . ' detail.');
    }

    private function detailRow(int $headerId, string $temperature, int $weeks, string $label, ?string $date, bool $observed, int $userId): array
    {
        return [
            'stability_id'              => $headerId,
            'actual_date'               => $date,
            'point_type'                => $label,
            'point_type_weeks'          => $weeks,
            'week'                      => $observed ? $weeks : null,
            'color'                     => $observed ? 'pink' : null,
            'odor'                      => $observed ? 'khas' : null,
            'texture'                   => $observed ? 'krim' : null,
            'ph_result'                 => null,
            'physical_test_result'      => null,
            'temperature'               => $temperature,
            'visual_observation_status' => $observed ? 'Stabil' : null,
            'homogeneity'               => $observed ? 'homogen' : null,
            'remarks_status'            => null,
            'remarks'                   => null,
            'created_by'                => $userId,
            'updated_by'                => $userId,
            'created_at'                => now(),
            'updated_at'                => now(),
        ];
    }
}
