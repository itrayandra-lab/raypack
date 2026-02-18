<?php

namespace App\Exports;

use App\Models\User;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Customer');

        $headers = ['Nama Customer', 'Kode Customer', 'Alamat', 'No. Telepon', 'NIK Sales PIC'];
        
        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['PT Contoh Client', 'CLI001', 'Jl. Sudirman No. 123, Jakarta Pusat', '021-1234567', 'EMP001'],
            ['CV Maju Jaya', 'CLI002', 'Jl. Gatot Subroto No. 456, Jakarta Selatan', '08123456789', 'EMP002'],
            ['PT Global Solutions', 'CLI003', 'Jl. Thamrin No. 789, Jakarta Pusat', '021-9876543', 'EMP001']
        ];
        
        $sheet->fromArray($sampleData, null, 'A2');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '28a745']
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
                'startColor' => ['rgb' => 'E8F5E8']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        ];

        $sheet->getStyle('A1:E1')->applyFromArray($headerStyle);
        $sheet->getStyle('A2:E4')->applyFromArray($sampleStyle);

        foreach (range('A', 'E') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $users = User::whereHas('employee')->with('employee')->get();
        $salesNiks = $users->pluck('employee.employee_id')->toArray();
        
        if (!empty($salesNiks)) {
            $salesValidation = $sheet->getCell('E2')->getDataValidation();
            $salesValidation->setType(DataValidation::TYPE_LIST);
            $salesValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $salesValidation->setAllowBlank(false);
            $salesValidation->setShowInputMessage(true);
            $salesValidation->setShowErrorMessage(true);
            $salesValidation->setShowDropDown(true);
            $salesValidation->setErrorTitle('Input Error');
            $salesValidation->setError('NIK Sales PIC tidak valid. Pilih dari daftar yang tersedia.');
            $salesValidation->setPromptTitle('NIK Sales PIC');
            $salesValidation->setPrompt('Pilih NIK Sales PIC yang sesuai');
            $salesValidation->setFormula1('"' . implode(',', $salesNiks) . '"');

            for ($row = 2; $row <= 1000; $row++) {
                $sheet->getCell('E' . $row)->setDataValidation(clone $salesValidation);
            }
        }

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi Data');

        $referenceSheet->setCellValue('A1', 'DAFTAR SALES PIC (KARYAWAN)');
        $referenceSheet->getStyle('A1')->applyFromArray($headerStyle);

        $row = 2;
        foreach ($users as $user) {
            if ($user->employee) {
                $referenceSheet->setCellValue('A' . $row, $user->employee->employee_id . ' - ' . $user->name);
                $row++;
            }
        }

        $referenceSheet->getColumnDimension('A')->setWidth(50);

        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Petunjuk');

        $instructions = [
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT CUSTOMER'],
            [''],
            ['1. Nama Customer: Wajib diisi, nama PT/CV atau perorangan'],
            ['2. Kode Customer: Wajib diisi, harus unik (contoh: CLI001)'],
            ['3. Alamat: Wajib diisi, alamat lengkap customer'],
            ['4. No. Telepon: Opsional, nomor telepon customer (contoh: 021-1234567 atau 08123456789)'],
            ['5. NIK Sales PIC: Wajib diisi, pilih dari dropdown NIK karyawan'],
            [''],
            ['CATATAN PENTING:'],
            ['- Hapus data contoh sebelum mengisi data sebenarnya'],
            ['- Gunakan dropdown untuk NIK Sales PIC'],
            ['- Kode customer akan otomatis diubah ke huruf besar'],
            ['- Lihat sheet "Referensi Data" untuk daftar lengkap sales PIC'],
            ['- Maksimal 1000 baris data'],
            ['- Sales PIC harus sudah terdaftar sebagai karyawan']
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]
                ]);
            } elseif (in_array($row, [8, 15])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']]
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(70);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'template_import_customer_' . date('Y-m-d_H-i-s') . '.xlsx';

        return new StreamedResponse(function() use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0'
        ]);
    }
}