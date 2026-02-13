<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Supplier');

        $headers = ['Prefix', 'Nama Supplier', 'Kode Supplier', 'Tipe Supplier', 'Alamat', 'Telepon', 'Email', 'Contact Person', 'Status'];

        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['PT', 'Supplier Kemasan Utama', 'SUP001', 'Kemasan', 'Jl. Industri No. 123, Jakarta', '021-1234567', 'info@supplierku.com', 'John Doe', 'Active'],
            ['CV', 'Bahan Baku Prima', 'SUP002', 'Bahan baku', 'Jl. Kimia No. 456, Bandung', '022-7654321', 'sales@bahanprima.com', 'Jane Smith', 'Active'],
            ['', 'Multi Supplier Indonesia', 'SUP003', 'Kemasan & Bahan baku', 'Jl. Lengkap No. 789, Surabaya', '031-9876543', 'contact@multi.co.id', 'Bob Wilson', 'Inactive']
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
                'startColor' => ['rgb' => 'E8D5F2']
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

        $supplierAttributes = \App\Models\MasterData\Attribute::whereHas('group', function ($q) {
            $q->where('code', 'TYP_SUPPLIER');
        })->get();

        $supplierTypes = $supplierAttributes->pluck('name')->toArray();
        $supplierTypeCodes = $supplierAttributes->map(function ($attr) {
            return $attr->name . ': ' . $attr->description;
        })->toArray();

        $sampleData = [
            ['PT', 'Supplier Kemasan Utama', 'SUP001', 'Kemasan', 'Jl. Industri No. 123, Jakarta', '021-1234567', 'info@supplierku.com', 'John Doe', 'Active'],
            ['CV', 'Bahan Baku Prima', 'SUP002', 'Bahan Baku', 'Jl. Kimia No. 456, Bandung', '022-7654321', 'sales@bahanprima.com', 'Jane Smith', 'Active'],
            ['', 'Multi Supplier Indonesia', 'SUP003', 'Kemasan & Bahan baku', 'Jl. Lengkap No. 789, Surabaya', '031-9876543', 'contact@multi.co.id', 'Bob Wilson', 'Inactive']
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
                'startColor' => ['rgb' => 'E8D5F2']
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

        $typeValidation = $sheet->getCell('D2')->getDataValidation();
        $typeValidation->setType(DataValidation::TYPE_LIST);
        $typeValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $typeValidation->setAllowBlank(false);
        $typeValidation->setShowInputMessage(true);
        $typeValidation->setShowErrorMessage(true);
        $typeValidation->setShowDropDown(true);
        $typeValidation->setErrorTitle('Input Error');
        $typeValidation->setError('Pilih tipe supplier yang valid');
        $typeValidation->setPromptTitle('Tipe Supplier');
        $typeValidation->setPrompt('Pilih tipe supplier dari dropdown');
        $typeValidation->setFormula1('"' . implode(',', $supplierTypes) . '"');

        $statusOptions = ['Active', 'Inactive'];
        $statusValidation = $sheet->getCell('I2')->getDataValidation();
        $statusValidation->setType(DataValidation::TYPE_LIST);
        $statusValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $statusValidation->setAllowBlank(false);
        $statusValidation->setShowInputMessage(true);
        $statusValidation->setShowErrorMessage(true);
        $statusValidation->setShowDropDown(true);
        $statusValidation->setErrorTitle('Input Error');
        $statusValidation->setError('Pilih status yang valid');
        $statusValidation->setPromptTitle('Status Supplier');
        $statusValidation->setPrompt('Pilih status supplier dari dropdown');
        $statusValidation->setFormula1('"' . implode(',', $statusOptions) . '"');

        for ($row = 2; $row <= 1000; $row++) {
            $sheet->getCell('D' . $row)->setDataValidation(clone $typeValidation);
            $sheet->getCell('I' . $row)->setDataValidation(clone $statusValidation);
        }

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi Data');

        $referenceSheet->setCellValue('A1', 'TIPE SUPPLIER');
        $referenceSheet->setCellValue('B1', 'STATUS');
        $referenceSheet->getStyle('A1:B1')->applyFromArray($headerStyle);

        $row = 2;
        foreach ($supplierTypes as $type) {
            $referenceSheet->setCellValue('A' . $row, $type);
            $row++;
        }

        $row = 2;
        foreach ($statusOptions as $status) {
            $referenceSheet->setCellValue('B' . $row, $status);
            $row++;
        }

        $referenceSheet->getColumnDimension('A')->setWidth(30);
        $referenceSheet->getColumnDimension('B')->setWidth(20);

        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Petunjuk');

        $instructions = [
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT SUPPLIER'],
            [''],
            ['1. Prefix: Opsional, awalan nama perusahaan (PT, CV, dll)'],
            ['2. Nama Supplier: Wajib diisi, nama lengkap supplier'],
            ['3. Kode Supplier: Wajib diisi, kode unik supplier (tidak boleh duplikat)'],
            ['4. Tipe Supplier: Wajib diisi, pilih dari dropdown'],
            ['5. Alamat: Wajib diisi, alamat lengkap supplier'],
            ['6. Telepon: Opsional, nomor telepon supplier'],
            ['7. Email: Opsional, alamat email supplier (format email valid)'],
            ['8. Contact Person: Opsional, nama person in charge'],
            ['9. Status: Wajib diisi, pilih dari dropdown'],
            [''],
            ['CATATAN PENTING:'],
            ['- Hapus data contoh sebelum mengisi data sebenarnya'],
            ['- Kode supplier harus unik dan tidak boleh duplikat'],
            ['- Gunakan dropdown untuk tipe supplier dan status'],
            ['- Format email harus valid jika diisi'],
            ['- Maksimal 1000 baris data'],
            ['- Kolom yang wajib diisi: Nama Supplier, Kode Supplier, Tipe Supplier, Alamat, Status'],
            [''],
            ['TIPE SUPPLIER:'],
        ];

        foreach ($supplierAttributes as $attr) {
            $instructions[] = ['- ' . $attr->name . ': ' . $attr->description];
        }

        $instructions = array_merge($instructions, [
            [''],
            ['STATUS:'],
            ['- Active: Supplier aktif dan dapat digunakan'],
            ['- Inactive: Supplier tidak aktif'],
            [''],
            ['CONTOH KODE SUPPLIER:'],
            ['- SUP001, SUP002, SUP003'],
            ['- KEMASAN001, BAHAN001'],
            ['- Gunakan format yang konsisten']
        ]);

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]
                ]);
            }
            elseif (in_array($row, [13, 20, 26, 30, 35])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']]
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(80);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'template_import_supplier_' . date('Y-m-d_H-i-s') . '.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0'
        ]);
    }
}