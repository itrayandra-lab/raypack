<?php

namespace App\Exports;

use Spatie\Permission\Models\Permission;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export seluruh permissions yang ada di database dengan format yang sama
 * persis seperti template import, sehingga hasilnya bisa langsung diedit
 * dan di-import kembali (PermissionImportSafe).
 */
class PermissionsExport
{
    public function export()
    {
        $permissions = Permission::select('name', 'tabel', 'guard_name')
            ->orderBy('tabel')
            ->orderBy('name')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Permissions');

        // Header sama persis dengan yang diharapkan import.
        $headers = ['Nama Permission', 'Tabel/Prefix', 'Guard Name'];
        $sheet->fromArray($headers, null, 'A1');

        $rows = [];
        foreach ($permissions as $permission) {
            $rows[] = [
                $permission->name,
                $permission->tabel ?? '',
                $permission->guard_name,
            ];
        }
        if (! empty($rows)) {
            $sheet->fromArray($rows, null, 'A2');
        }

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2c3e50'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ];

        $dataStyle = [
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'ECF0F1'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ];

        $lastDataRow = max(count($rows) + 1, 2);
        $sheet->getStyle('A1:C1')->applyFromArray($headerStyle);
        $sheet->getStyle('A2:C' . $lastDataRow)->applyFromArray($dataStyle);

        foreach (range('A', 'C') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Dropdown guard untuk baris data + 100 baris kosong (boleh tambah baru lalu import ulang).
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

        for ($row = 2; $row <= $lastDataRow + 100; $row++) {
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

        $prefixExamples = Permission::whereNotNull('tabel')
            ->where('tabel', '!=', '')
            ->distinct()
            ->orderBy('tabel')
            ->pluck('tabel')
            ->all();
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
            ['PETUNJUK PENGGUNAAN FILE EXPORT PERMISSIONS'],
            [''],
            ['File ini berisi SELURUH permissions yang ada di database dan siap di-import ulang.'],
            ['1. Nama Permission: Wajib diisi, harus unik (contoh: view users, create companies)'],
            ['2. Tabel/Prefix: Opsional, untuk mengelompokkan permissions (contoh: users, companies)'],
            ['3. Guard Name: Wajib diisi, pilih dari dropdown (biasanya "web")'],
            [''],
            ['ALUR IMPORT ULANG:'],
            ['- Edit / tambah / hapus baris di sheet Data Permissions sesuai kebutuhan'],
            ['- Baris kosong otomatis dilewati saat import'],
            ['- Permission yang namanya sudah ada akan dilewati, atau tabel-nya diperbarui bila berubah'],
            ['- Upload kembali via tombol Import di halaman Permissions'],
            [''],
            ['FORMAT NAMA PERMISSION:'],
            ['- CRUD Operations: view [table], create [table], edit [table], delete [table]'],
            ['- Special Actions: manage [module], import [table], export [table]'],
            ['- Workflow Actions: approve [module], review [module], monitor [module]'],
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']],
                ]);
            } elseif (in_array($row, [8, 14])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECF0F1']],
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(100);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'permissions_export_' . date('Y-m-d_H-i-s') . '.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
