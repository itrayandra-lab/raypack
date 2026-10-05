<?php

namespace Database\Seeders;

use App\Models\KopBatchRecord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KopBatchRecordSeeder extends Seeder
{
    public function run(): void
    {
        $signatories = [
            'prepared_by_id'   => 13, // NOLINA FETTIE IRLIANDINI S.Ip
            'reviewed_by_id'   => 29, // apt. RINA SUSANTI S.Farm
            'approved_by_id'   => 42, // Ir. AB Adikusumah, M.M
        ];

        // 2 records per type: older (inactive) + newer (active, replaces older)
        $records = [
            // raw_material = Catatan Pengolahan Batch
            [
                'number'         => 'Lamp.PD.144.1.R3',
                'type'           => 'raw_material',
                'effective_date' => '2026-07-21',
                'is_active'      => false,
                'replaces_id'    => null,
            ],
            [
                'number'         => 'Lamp.PD.144.1.R4',
                'type'           => 'raw_material',
                'effective_date' => '2026-07-21',
                'is_active'      => true,
                'replaces_number'=> 'Lamp.PD.144.1.R3',
            ],

            // packaging = Catatan Pengemasan Batch
            [
                'number'         => 'Lamp.PD.145.1.R2',
                'type'           => 'packaging',
                'effective_date' => '2024-10-10',
                'is_active'      => false,
                'replaces_id'    => null,
            ],
            [
                'number'         => 'Lamp.PD.145.1.R3',
                'type'           => 'packaging',
                'effective_date' => '2024-10-10',
                'is_active'      => true,
                'replaces_number'=> 'Lamp.PD.145.1.R2',
            ],

            // batch_weighing_record = Catatan Penimbangan Batch
            [
                'number'         => 'Lamp.PD.144.1.R3',
                'type'           => 'batch_weighing_record',
                'effective_date' => '2026-07-21',
                'is_active'      => false,
                'replaces_id'    => null,
            ],
            [
                'number'         => 'Lamp.PD.144.1.R4',
                'type'           => 'batch_weighing_record',
                'effective_date' => '2026-07-21',
                'is_active'      => true,
                'replaces_number'=> 'Lamp.PD.144.1.R3',
            ],

            // facility_readiness_checklist = Daftar Pemeriksaan Kesiapan Sarana
            [
                'number'         => 'Lamp.PD.147.1.R2',
                'type'           => 'facility_readiness_checklist',
                'effective_date' => '2025-08-06',
                'is_active'      => false,
                'replaces_id'    => null,
            ],
            [
                'number'         => 'Lamp.PD.147.1.R3',
                'type'           => 'facility_readiness_checklist',
                'effective_date' => '2025-08-06',
                'is_active'      => true,
                'replaces_number'=> 'Lamp.PD.147.1.R2',
            ],

            // packaging_line_inspection = Catatan Inspeksi Jalur Pengemasan
            [
                'number'         => 'Lamp.PD.148.1.R2',
                'type'           => 'packaging_line_inspection',
                'effective_date' => '2025-03-11',
                'is_active'      => false,
                'replaces_id'    => null,
            ],
            [
                'number'         => 'Lamp.PD.148.1.R3',
                'type'           => 'packaging_line_inspection',
                'effective_date' => '2025-03-11',
                'is_active'      => true,
                'replaces_number'=> 'Lamp.PD.148.1.R2',
            ],

            // batch_review_record = Catatan Pengkajian Batch
            [
                'number'         => 'Lamp.PD.147.2.R2',
                'type'           => 'batch_review_record',
                'effective_date' => '2025-04-10',
                'is_active'      => false,
                'replaces_id'    => null,
            ],
            [
                'number'         => 'Lamp.PD.147.2.R3',
                'type'           => 'batch_review_record',
                'effective_date' => '2025-04-10',
                'is_active'      => true,
                'replaces_number'=> 'Lamp.PD.147.2.R2',
            ],
        ];

        DB::transaction(function () use ($records, $signatories) {
            // First pass: create all older records (with explicit replaces_id = null)
            foreach ($records as $data) {
                if (!isset($data['replaces_number'])) {
                    $insertData = array_merge($data, $signatories, [
                        'prepared_at'   => $data['effective_date'],
                        'reviewed_at'   => $data['effective_date'],
                        'approved_at'   => $data['effective_date'],
                        'created_by'    => $signatories['prepared_by_id'],
                        'updated_by'    => $signatories['prepared_by_id'],
                        'replaces_id'   => null,
                    ]);
                    unset($insertData['replaces_number']);
                    
                    KopBatchRecord::updateOrCreate(
                        ['number' => $data['number'], 'type' => $data['type']],
                        $insertData
                    );
                }
            }

            // Second pass: create newer records, resolve replaces_id from older
            foreach ($records as $data) {
                if (isset($data['replaces_number'])) {
                    $older = KopBatchRecord::where('number', $data['replaces_number'])
                        ->where('type', $data['type'])
                        ->first();

                    $insertData = array_merge($data, $signatories, [
                        'prepared_at'   => $data['effective_date'],
                        'reviewed_at'   => $data['effective_date'],
                        'approved_at'   => $data['effective_date'],
                        'created_by'    => $signatories['prepared_by_id'],
                        'updated_by'    => $signatories['prepared_by_id'],
                        'replaces_id'   => $older?->id,
                    ]);
                    unset($insertData['replaces_number']);
                    
                    KopBatchRecord::updateOrCreate(
                        ['number' => $data['number'], 'type' => $data['type']],
                        $insertData
                    );
                }
            }
        });

        $this->command->info('KopBatchRecordSeeder: 12 records created (6 types × 2 revisions).');
    }
}