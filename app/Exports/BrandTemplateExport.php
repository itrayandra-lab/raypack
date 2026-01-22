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

class BrandTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Brand');

        $headers = ['Kode Customer', 'Nama Brand', 'Kode Brand', 'Nomor HAKI'];
        
        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['CLI001', 'Beautify Pro', 'BFP001', 'IDM000123456'],
            ['CLI002', 'Glow Natural', 'GLN002', 'IDM000789012'],
            ['CLI003', 'Pure Essence', 'PES003', '']
        ];
        
        $sheet->fromArray($sampleData, null, 'A2');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '6f42c1']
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
                'startColor' => ['rgb' => 'E8E3F3']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        ];

        $sheet->getStyle('A1:D1')->applyFromArray($headerStyle);
        $sheet->getStyle('A2:D4')->applyFromArray($sampleStyle);

        foreach (range('A', 'D') as $column) {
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
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT BRAND'],
            [''],
            ['1. Kode Customer: Wajib diisi, pilih dari dropdown'],
            ['2. Nama Brand: Wajib diisi, nama brand produk'],
            ['3. Kode Brand: Wajib diisi, kode unik brand (contoh: BFP001)'],
            ['4. Nomor HAKI: Opsional, nomor hak kekayaan intelektual'],
            [''],
            ['CATATAN PENTING:'],
            ['- Hapus data contoh sebelum mengisi data sebenarnya'],
            ['- Gunakan dropdown untuk kode customer'],
            ['- Kode brand harus unik dan belum terdaftar'],
            ['- Kode brand akan otomatis diubah ke huruf besar'],
            ['- Customer harus sudah terdaftar dalam sistem'],
            ['- Lihat sheet "Referensi Data" untuk daftar lengkap customer'],
            ['- Maksimal 1000 baris data'],
            ['- Satu customer bisa memiliki beberapa brand'],
            ['- Nomor HAKI format: IDM000xxxxxx (opsional)']
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]
                ]);
            } elseif (in_array($row, [8, 17])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']]
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(70);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'template_import_brand_' . date('Y-m-d_H-i-s') . '.xlsx';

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