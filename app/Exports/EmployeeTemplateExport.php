<?php

namespace App\Exports;

use App\Models\Division;
use App\Models\Company;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Karyawan');

        $headers = ['Sapaan', 'NIK', 'Nama Lengkap', 'Kode Divisi', 'Kode Perusahaan', 'Email', 'Telepon', 'Tanggal Bergabung', 'Status'];
        
        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['Bpk.', 'EMP001', 'John Doe', 'MKT', 'MKY', 'john@example.com', '081234567890', '2024-01-15', 'Active'],
            ['Ibu', 'EMP002', 'Jane Smith', 'RND', 'LNR', 'jane@example.com', '081234567891', '2024-02-01', 'Active'],
            ['', 'EMP003', 'Bob Wilson', 'PRODEV', 'MKY', '', '081234567892', '', 'Active']
        ];
        
        $sheet->fromArray($sampleData, null, 'A2');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '007bff']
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
                'startColor' => ['rgb' => 'E3F2FD']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        ];

        $sheet->getStyle('A1:I1')->applyFromArray($headerStyle);
        $sheet->getStyle('A2:I4')->applyFromArray($sampleStyle);

        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $salutationValidation = $sheet->getCell('A2')->getDataValidation();
        $salutationValidation->setType(DataValidation::TYPE_LIST);
        $salutationValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $salutationValidation->setAllowBlank(true);
        $salutationValidation->setShowInputMessage(true);
        $salutationValidation->setShowErrorMessage(true);
        $salutationValidation->setShowDropDown(true);
        $salutationValidation->setErrorTitle('Input Error');
        $salutationValidation->setError('Pilih salah satu: Bpk., Ibu, Kak, Mas, Mbak');
        $salutationValidation->setPromptTitle('Sapaan');
        $salutationValidation->setPrompt('Pilih sapaan yang sesuai');
        $salutationValidation->setFormula1('"Bpk.,Ibu,Kak,Mas,Mbak"');

        $divisions = Division::all();
        $divisionCodes = $divisions->pluck('code_div')->toArray();
        $divisionValidation = $sheet->getCell('D2')->getDataValidation();
        $divisionValidation->setType(DataValidation::TYPE_LIST);
        $divisionValidation->setErrorStyle(DataValidation::STYLE_STOP);
        $divisionValidation->setAllowBlank(false);
        $divisionValidation->setShowInputMessage(true);
        $divisionValidation->setShowErrorMessage(true);
        $divisionValidation->setShowDropDown(true);
        $divisionValidation->setErrorTitle('Input Error');
        $divisionValidation->setError('Kode divisi tidak valid. Pilih dari daftar yang tersedia.');
        $divisionValidation->setPromptTitle('Kode Divisi');
        $divisionValidation->setPrompt('Pilih kode divisi yang sesuai');
        $divisionValidation->setFormula1('"' . implode(',', $divisionCodes) . '"');

        $companies = Company::all();
        $companyCodes = $companies->pluck('code')->toArray();
        $companyValidation = $sheet->getCell('E2')->getDataValidation();
        $companyValidation->setType(DataValidation::TYPE_LIST);
        $companyValidation->setErrorStyle(DataValidation::STYLE_STOP);
        $companyValidation->setAllowBlank(false);
        $companyValidation->setShowInputMessage(true);
        $companyValidation->setShowErrorMessage(true);
        $companyValidation->setShowDropDown(true);
        $companyValidation->setErrorTitle('Input Error');
        $companyValidation->setError('Kode perusahaan tidak valid. Pilih dari daftar yang tersedia.');
        $companyValidation->setPromptTitle('Kode Perusahaan');
        $companyValidation->setPrompt('Pilih kode perusahaan yang sesuai');
        $companyValidation->setFormula1('"' . implode(',', $companyCodes) . '"');

        $statusValidation = $sheet->getCell('I2')->getDataValidation();
        $statusValidation->setType(DataValidation::TYPE_LIST);
        $statusValidation->setErrorStyle(DataValidation::STYLE_STOP);
        $statusValidation->setAllowBlank(false);
        $statusValidation->setShowInputMessage(true);
        $statusValidation->setShowErrorMessage(true);
        $statusValidation->setShowDropDown(true);
        $statusValidation->setErrorTitle('Input Error');
        $statusValidation->setError('Status tidak valid. Pilih: Active, Resigned, atau Terminated');
        $statusValidation->setPromptTitle('Status Karyawan');
        $statusValidation->setPrompt('Pilih status karyawan');
        $statusValidation->setFormula1('"Active,Resigned,Terminated"');

        for ($row = 2; $row <= 1000; $row++) {
            $sheet->getCell('A' . $row)->setDataValidation(clone $salutationValidation);
            $sheet->getCell('D' . $row)->setDataValidation(clone $divisionValidation);
            $sheet->getCell('E' . $row)->setDataValidation(clone $companyValidation);
            $sheet->getCell('I' . $row)->setDataValidation(clone $statusValidation);
        }

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi Data');

        $referenceSheet->setCellValue('A1', 'DAFTAR DIVISI');
        $referenceSheet->setCellValue('B1', 'DAFTAR PERUSAHAAN');
        $referenceSheet->getStyle('A1:B1')->applyFromArray($headerStyle);

        $row = 2;
        foreach ($divisions as $division) {
            $referenceSheet->setCellValue('A' . $row, $division->code_div . ' - ' . $division->division_name);
            $row++;
        }

        $row = 2;
        foreach ($companies as $company) {
            $referenceSheet->setCellValue('B' . $row, $company->code . ' - ' . $company->nama);
            $row++;
        }

        $referenceSheet->getColumnDimension('A')->setWidth(40);
        $referenceSheet->getColumnDimension('B')->setWidth(40);

        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Petunjuk');

        $instructions = [
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT KARYAWAN'],
            [''],
            ['1. Sapaan: Opsional, pilih dari dropdown (Bpk., Ibu, Kak, Mas, Mbak)'],
            ['2. NIK: Wajib diisi, harus unik'],
            ['3. Nama Lengkap: Wajib diisi'],
            ['4. Kode Divisi: Wajib diisi, pilih dari dropdown'],
            ['5. Kode Perusahaan: Wajib diisi, pilih dari dropdown'],
            ['6. Email: Opsional, format email yang valid'],
            ['7. Telepon: Opsional'],
            ['8. Tanggal Bergabung: Opsional, format: YYYY-MM-DD atau DD/MM/YYYY'],
            ['9. Status: Wajib diisi, pilih dari dropdown (Active, Resigned, Terminated)'],
            [''],
            ['CATATAN PENTING:'],
            ['- Hapus data contoh sebelum mengisi data sebenarnya'],
            ['- Gunakan dropdown untuk memastikan data valid'],
            ['- Lihat sheet "Referensi Data" untuk daftar lengkap divisi dan perusahaan'],
            ['- Maksimal 1000 baris data'],
            ['- Format tanggal: YYYY-MM-DD (contoh: 2024-01-15)']
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]
                ]);
            } elseif (in_array($row, [13, 18])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']]
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(70);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'template_import_karyawan_' . date('Y-m-d_H-i-s') . '.xlsx';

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