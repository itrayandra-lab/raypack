<?php

namespace App\Exports;

use App\Models\Customer;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerContactTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data PIC');

        $headers = ['Kode Customer', 'Sapaan', 'Nama PIC', 'Jabatan', 'Telepon'];
        
        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['CLI001', 'Bpk.', 'John Doe', 'Marketing Manager', '081234567890'],
            ['CLI002', 'Ibu', 'Jane Smith', 'Procurement Head', '081234567891'],
            ['CLI003', '', 'Bob Wilson', 'Director', '081234567892']
        ];
        
        $sheet->fromArray($sampleData, null, 'A2');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'dc3545']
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
                'startColor' => ['rgb' => 'F8D7DA']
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

        $customers = Customer::all();
        $customerCodes = $customers->pluck('code_cust')->toArray();
        
        if (!empty($customerCodes)) {
            $customerValidation = $sheet->getCell('A2')->getDataValidation();
            $customerValidation->setType(DataValidation::TYPE_LIST);
            $customerValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $customerValidation->setAllowBlank(false);
            $customerValidation->setShowInputMessage(true);
            $customerValidation->setShowErrorMessage(true);
            $customerValidation->setShowDropDown(true);
            $customerValidation->setErrorTitle('Input Error');
            $customerValidation->setError('Kode customer tidak valid. Pilih dari daftar yang tersedia.');
            $customerValidation->setPromptTitle('Kode Customer');
            $customerValidation->setPrompt('Pilih kode customer yang sesuai');
            $customerValidation->setFormula1('"' . implode(',', $customerCodes) . '"');

            for ($row = 2; $row <= 1000; $row++) {
                $sheet->getCell('A' . $row)->setDataValidation(clone $customerValidation);
            }
        }

        $salutationValidation = $sheet->getCell('B2')->getDataValidation();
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

        for ($row = 2; $row <= 1000; $row++) {
            $sheet->getCell('B' . $row)->setDataValidation(clone $salutationValidation);
        }

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi Data');

        $referenceSheet->setCellValue('A1', 'DAFTAR CUSTOMER');
        $referenceSheet->getStyle('A1')->applyFromArray($headerStyle);

        $row = 2;
        foreach ($customers as $customer) {
            $referenceSheet->setCellValue('A' . $row, $customer->code_cust . ' - ' . $customer->nama_customer);
            $row++;
        }

        $referenceSheet->getColumnDimension('A')->setWidth(60);

        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Petunjuk');

        $instructions = [
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT PIC'],
            [''],
            ['1. Kode Customer: Wajib diisi, pilih dari dropdown'],
            ['2. Sapaan: Opsional, pilih dari dropdown (Bpk., Ibu, Kak, Mas, Mbak)'],
            ['3. Nama PIC: Wajib diisi, nama lengkap person in charge'],
            ['4. Jabatan: Wajib diisi, posisi/jabatan PIC di perusahaan'],
            ['5. Telepon: Wajib diisi, nomor WhatsApp/telepon PIC'],
            [''],
            ['CATATAN PENTING:'],
            ['- Hapus data contoh sebelum mengisi data sebenarnya'],
            ['- Gunakan dropdown untuk kode customer dan sapaan'],
            ['- Customer harus sudah terdaftar dalam sistem'],
            ['- Lihat sheet "Referensi Data" untuk daftar lengkap customer'],
            ['- Maksimal 1000 baris data'],
            ['- Satu customer bisa memiliki beberapa PIC'],
            ['- Nomor telepon sebaiknya format: 08xxxxxxxxxx']
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]
                ]);
            } elseif (in_array($row, [9, 16])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']]
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(70);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'template_import_pic_eksternal_' . date('Y-m-d_H-i-s') . '.xlsx';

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