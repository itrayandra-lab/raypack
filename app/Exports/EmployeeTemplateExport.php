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

        $headers = [
            'Sapaan', 'NIK', 'Nama Lengkap', 'Jenis Kelamin', 'Agama', 'Tempat Lahir', 'Tanggal Lahir', 'Alamat',
            'NIK KTP', 'NPWP', 'BPJS Ketenagakerjaan', 'BPJS Kesehatan', 'Pendidikan',
            'Kode Divisi', 'Kode Perusahaan', 'Email', 'Telepon', 'Tanggal Bergabung', 'Tanggal Selesai Kontrak', 'Status'
        ];

        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['Bpk.', 'EMP001', 'John Doe', 'L', 'Islam', 'Jakarta', '1990-01-15', 'Jl. Merdeka No. 1, Jakarta', '3171011501900001', '00.000.000.0-000.000', '0100000001', '0000000001', 'S1', 'MKT', 'MKY', 'john@example.com', '081234567890', '2024-01-15', '2025-01-14', 'Active'],
            ['Ibu', 'EMP002', 'Jane Smith', 'P', 'Kristen', 'Bandung', '1992-02-01', 'Jl. Sudirman No. 2, Bandung', '3273010102920002', '', '0200000002', '0000000002', 'S2', 'RND', 'LNR', 'jane@example.com', '081234567891', '2024-02-01', '', 'Active'],
            ['', 'EMP003', 'Bob Wilson', 'L', '', 'Surabaya', '', '', '', '', '', '', '', 'PRODEV', 'MKY', '', '081234567892', '', '', 'Active']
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

        $sheet->getStyle('A1:T1')->applyFromArray($headerStyle);
        $sheet->getStyle('A2:T4')->applyFromArray($sampleStyle);

        foreach (range('A', 'T') as $column) {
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

        $genderValidation = $sheet->getCell('D2')->getDataValidation();
        $genderValidation->setType(DataValidation::TYPE_LIST);
        $genderValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $genderValidation->setAllowBlank(true);
        $genderValidation->setShowInputMessage(true);
        $genderValidation->setShowErrorMessage(true);
        $genderValidation->setShowDropDown(true);
        $genderValidation->setErrorTitle('Input Error');
        $genderValidation->setError('Pilih salah satu: L (Laki-laki) atau P (Perempuan)');
        $genderValidation->setPromptTitle('Jenis Kelamin');
        $genderValidation->setPrompt('Pilih L untuk Laki-laki atau P untuk Perempuan');
        $genderValidation->setFormula1('"L,P"');

        $religionValidation = $sheet->getCell('E2')->getDataValidation();
        $religionValidation->setType(DataValidation::TYPE_LIST);
        $religionValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $religionValidation->setAllowBlank(true);
        $religionValidation->setShowInputMessage(true);
        $religionValidation->setShowErrorMessage(true);
        $religionValidation->setShowDropDown(true);
        $religionValidation->setErrorTitle('Input Error');
        $religionValidation->setError('Pilih salah satu agama yang tersedia');
        $religionValidation->setPromptTitle('Agama');
        $religionValidation->setPrompt('Pilih agama yang sesuai');
        $religionValidation->setFormula1('"Islam,Kristen,Katolik,Hindu,Buddha,Konghucu,Lainnya"');

        $educationValidation = $sheet->getCell('M2')->getDataValidation();
        $educationValidation->setType(DataValidation::TYPE_LIST);
        $educationValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $educationValidation->setAllowBlank(true);
        $educationValidation->setShowInputMessage(true);
        $educationValidation->setShowErrorMessage(true);
        $educationValidation->setShowDropDown(true);
        $educationValidation->setErrorTitle('Input Error');
        $educationValidation->setError('Pilih salah satu jenjang pendidikan');
        $educationValidation->setPromptTitle('Pendidikan');
        $educationValidation->setPrompt('Pilih pendidikan terakhir');
        $educationValidation->setFormula1('"SD,SMP,SMA/SMK,D1,D2,D3,D4,S1,S2,S3"');

        $divisions = Division::all();
        $divisionCodes = $divisions->pluck('code_div')->toArray();
        $divisionValidation = $sheet->getCell('N2')->getDataValidation();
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
        $companyValidation = $sheet->getCell('O2')->getDataValidation();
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

        $statusValidation = $sheet->getCell('T2')->getDataValidation();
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
            $sheet->getCell('D' . $row)->setDataValidation(clone $genderValidation);
            $sheet->getCell('E' . $row)->setDataValidation(clone $religionValidation);
            $sheet->getCell('M' . $row)->setDataValidation(clone $educationValidation);
            $sheet->getCell('N' . $row)->setDataValidation(clone $divisionValidation);
            $sheet->getCell('O' . $row)->setDataValidation(clone $companyValidation);
            $sheet->getCell('T' . $row)->setDataValidation(clone $statusValidation);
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
            ['4. Jenis Kelamin: Opsional, isi L (Laki-laki) atau P (Perempuan)'],
            ['5. Agama: Opsional, pilih dari dropdown'],
            ['6. Tempat Lahir: Opsional'],
            ['7. Tanggal Lahir: Opsional, format: YYYY-MM-DD atau DD/MM/YYYY'],
            ['8. Alamat: Opsional'],
            ['9. NIK KTP: Opsional'],
            ['10. NPWP: Opsional'],
            ['11. BPJS Ketenagakerjaan: Opsional'],
            ['12. BPJS Kesehatan: Opsional'],
            ['13. Pendidikan: Opsional, pilih dari dropdown'],
            ['14. Kode Divisi: Wajib diisi, pilih dari dropdown'],
            ['15. Kode Perusahaan: Wajib diisi, pilih dari dropdown'],
            ['16. Email: Opsional, format email yang valid'],
            ['17. Telepon: Opsional'],
            ['18. Tanggal Bergabung: Opsional, format: YYYY-MM-DD atau DD/MM/YYYY'],
            ['19. Tanggal Selesai Kontrak: Opsional, format: YYYY-MM-DD atau DD/MM/YYYY'],
            ['20. Status: Wajib diisi, pilih dari dropdown (Active, Resigned, Terminated)'],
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
            } elseif (in_array($row, [23, 28])) {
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