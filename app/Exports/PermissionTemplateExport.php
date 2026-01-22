<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PermissionTemplateExport
{
    public function download()
    {
        $permissionsData = $this->getPermissionsFromReference();
        
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Permissions');

        $headers = ['Nama Permission', 'Tabel/Prefix', 'Guard Name'];
        
        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [];
        foreach ($permissionsData as $permission) {
            $sampleData[] = [
                $permission['name'],
                $permission['tabel'],
                'web'
            ];
        }
        
        $sheet->fromArray($sampleData, null, 'A2');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2c3e50']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        ];

        $sampleStyle = [
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'ECF0F1']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        ];

        $lastRow = count($sampleData) + 1;
        $sheet->getStyle('A1:C1')->applyFromArray($headerStyle);
        $sheet->getStyle('A2:C' . $lastRow)->applyFromArray($sampleStyle);

        foreach (range('A', 'C') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $guardOptions = ['web', 'api'];
        $guardValidation = $sheet->getCell('C2')->getDataValidation();
        $guardValidation->setType(DataValidation::TYPE_LIST);
        $guardValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $guardValidation->setAllowBlank(false);
        $guardValidation->setShowInputMessage(true);
        $guardValidation->setShowErrorMessage(true);
        $guardValidation->setShowDropDown(true);
        $guardValidation->setErrorTitle('Input Error');
        $guardValidation->setError('Pilih guard name yang valid');
        $guardValidation->setPromptTitle('Guard Name');
        $guardValidation->setPrompt('Pilih guard name dari dropdown');
        $guardValidation->setFormula1('"' . implode(',', $guardOptions) . '"');

        for ($row = 2; $row <= $lastRow + 100; $row++) {
            $sheet->getCell('C' . $row)->setDataValidation(clone $guardValidation);
        }

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi');

        $referenceSheet->setCellValue('A1', 'GUARD NAME');
        $referenceSheet->setCellValue('B1', 'CONTOH TABEL/PREFIX');
        $referenceSheet->getStyle('A1:B1')->applyFromArray($headerStyle);

        $row = 2;
        foreach ($guardOptions as $guard) {
            $referenceSheet->setCellValue('A' . $row, $guard);
            $row++;
        }

        $prefixExamples = [
            'users', 'roles', 'permissions', 'companies', 'divisions', 'employees',
            'customers', 'brands', 'formulas', 'suppliers', 'warehouses',
            'packaging_types', 'resource_machines', 'ingredient_master'
        ];
        $row = 2;
        foreach ($prefixExamples as $prefix) {
            $referenceSheet->setCellValue('B' . $row, $prefix);
            $row++;
        }

        $referenceSheet->getColumnDimension('A')->setWidth(20);
        $referenceSheet->getColumnDimension('B')->setWidth(25);

        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Petunjuk');

        $instructions = [
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT PERMISSIONS'],
            [''],
            ['1. Nama Permission: Wajib diisi, nama lengkap permission (contoh: view users, create companies)'],
            ['2. Tabel/Prefix: Opsional, prefix untuk mengelompokkan permissions (contoh: users, companies)'],
            ['3. Guard Name: Wajib diisi, pilih dari dropdown (biasanya "web")'],
            [''],
            ['CATATAN PENTING:'],
            ['- Data sudah diisi dengan permissions dari referensi sistem'],
            ['- Anda dapat menambah, mengedit, atau menghapus permissions sesuai kebutuhan'],
            ['- Nama permission harus unik, tidak boleh duplikat'],
            ['- Gunakan format yang konsisten untuk nama permission'],
            ['- Tabel/Prefix digunakan untuk mengelompokkan permissions di interface'],
            ['- Guard Name "web" untuk aplikasi web, "api" untuk API'],
            ['- Maksimal 1000 baris data'],
            [''],
            ['FORMAT NAMA PERMISSION:'],
            ['- CRUD Operations: view [table], create [table], edit [table], delete [table]'],
            ['- Special Actions: manage [module], import [table], export [table]'],
            ['- Workflow Actions: approve [module], review [module], monitor [module]'],
            [''],
            ['CONTOH TABEL/PREFIX:'],
            ['- users: Untuk permissions terkait pengguna'],
            ['- companies: Untuk permissions terkait perusahaan'],
            ['- formulas: Untuk permissions terkait formulasi'],
            ['- sample_requests: Untuk permissions terkait sample request'],
            [''],
            ['CONTOH PERMISSIONS LENGKAP:'],
            ['Nama: view users | Tabel: users | Guard: web'],
            ['Nama: create companies | Tabel: companies | Guard: web'],
            ['Nama: manage roles | Tabel: roles | Guard: web'],
            ['Nama: approve sample requests | Tabel: sample_requests | Guard: web'],
            [''],
            ['TIPS PENGGUNAAN:'],
            ['- Gunakan nama yang deskriptif dan mudah dipahami'],
            ['- Kelompokkan permissions dengan tabel/prefix yang sama'],
            ['- Ikuti konvensi penamaan yang konsisten'],
            ['- Pertimbangkan kebutuhan role-based access control'],
            ['- Test permissions setelah import untuk memastikan berfungsi']
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]
                ]);
            } elseif (in_array($row, [7, 15, 21, 27, 33, 39])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECF0F1']]
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(100);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'template_import_permissions_' . date('Y-m-d_H-i-s') . '.xlsx';

        return new StreamedResponse(function() use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0'
        ]);
    }

    private function getPermissionsFromReference()
    {
        $jsonPath = base_path('permissions_reference.json');
        
        if (!file_exists($jsonPath)) {
            return [];
        }

        $jsonContent = file_get_contents($jsonPath);
        $data = json_decode($jsonContent, true);

        if (!isset($data['permissions'])) {
            return [];
        }

        $permissions = [];
        foreach ($data['permissions'] as $group) {
            if (isset($group['permissions'])) {
                foreach ($group['permissions'] as $permission) {
                    $permissions[] = [
                        'name' => $permission['name'],
                        'tabel' => $permission['tabel']
                    ];
                }
            }
        }

        return $permissions;
    }
}