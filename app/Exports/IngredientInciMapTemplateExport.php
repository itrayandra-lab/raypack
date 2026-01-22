<?php

namespace App\Exports;

use App\Models\IngredientMaster;
use App\Models\Supplier;
use App\Models\IngredientFunction;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IngredientInciMapTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data INCI Name Mapping');

        $headers = ['Nama Bahan', 'Supplier', 'INCI Name', 'Persentase Breakdown', 'Fungsi'];
        
        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['Aqua', 'PT Supplier Kemasan Utama', 'Water', '100.00', 'Solvent'],
            ['Glycerin', 'CV Bahan Baku Prima', 'Glycerin', '98.50', 'Moisturizer'],
            ['Cetyl Alcohol', 'Multi Supplier Indonesia', 'Cetyl Alcohol', '95.00', 'Emulsifier']
        ];
        
        $sheet->fromArray($sampleData, null, 'A2');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'e74c3c']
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
                'startColor' => ['rgb' => 'FADBD8']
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

        $ingredients = IngredientMaster::pluck('name')->toArray();
        $suppliers = Supplier::pluck('supplier_name')->toArray();  
        $functions = IngredientFunction::pluck('function_name')->toArray();

        $cleanIngredients = [];
        $cleanSuppliers = [];
        $cleanFunctions = [];

        if (!empty($ingredients)) {
            if (count($ingredients) > 50) {
                $ingredients = array_slice($ingredients, 0, 50);
            }
            
            $cleanIngredients = array_map(function($item) {
                return str_replace(['"', ',', '\n', '\r'], ['', ' ', ' ', ' '], trim($item));
            }, $ingredients);
            
            $ingredientValidation = $sheet->getCell('A2')->getDataValidation();
            $ingredientValidation->setType(DataValidation::TYPE_LIST);
            $ingredientValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
            $ingredientValidation->setAllowBlank(false);
            $ingredientValidation->setShowInputMessage(true);
            $ingredientValidation->setShowErrorMessage(true);
            $ingredientValidation->setShowDropDown(true);
            $ingredientValidation->setErrorTitle('Input Error');
            $ingredientValidation->setError('Pilih nama bahan yang valid dari dropdown');
            $ingredientValidation->setPromptTitle('Nama Bahan');
            $ingredientValidation->setPrompt('Pilih nama bahan dari dropdown');
            $ingredientValidation->setFormula1('Referensi!$A$2:$A$' . (count($cleanIngredients) + 1));
        }

        if (!empty($suppliers)) {
            if (count($suppliers) > 50) {
                $suppliers = array_slice($suppliers, 0, 50);
            }
            
            $cleanSuppliers = array_map(function($item) {
                return str_replace(['"', ',', '\n', '\r'], ['', ' ', ' ', ' '], trim($item));
            }, $suppliers);
            
            $supplierValidation = $sheet->getCell('B2')->getDataValidation();
            $supplierValidation->setType(DataValidation::TYPE_LIST);
            $supplierValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
            $supplierValidation->setAllowBlank(false);
            $supplierValidation->setShowInputMessage(true);
            $supplierValidation->setShowErrorMessage(true);
            $supplierValidation->setShowDropDown(true);
            $supplierValidation->setErrorTitle('Input Error');
            $supplierValidation->setError('Pilih supplier yang valid dari dropdown');
            $supplierValidation->setPromptTitle('Supplier');
            $supplierValidation->setPrompt('Pilih supplier dari dropdown');
            $supplierValidation->setFormula1('Referensi!$B$2:$B$' . (count($cleanSuppliers) + 1));
        }

        if (!empty($functions)) {
            $cleanFunctions = array_map(function($item) {
                return str_replace(['"', ',', '\n', '\r'], ['', ' ', ' ', ' '], trim($item));
            }, $functions);
            
            $functionValidation = $sheet->getCell('E2')->getDataValidation();
            $functionValidation->setType(DataValidation::TYPE_LIST);
            $functionValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
            $functionValidation->setAllowBlank(false);
            $functionValidation->setShowInputMessage(true);
            $functionValidation->setShowErrorMessage(true);
            $functionValidation->setShowDropDown(true);
            $functionValidation->setErrorTitle('Input Error');
            $functionValidation->setError('Pilih fungsi yang valid dari dropdown');
            $functionValidation->setPromptTitle('Fungsi Bahan');
            $functionValidation->setPrompt('Pilih fungsi bahan dari dropdown');
            $functionValidation->setFormula1('Referensi!$C$2:$C$' . (count($cleanFunctions) + 1));
        }

        for ($row = 2; $row <= 1000; $row++) {
            if (!empty($cleanIngredients)) {
                $sheet->getCell('A' . $row)->setDataValidation(clone $ingredientValidation);
            }
            if (!empty($cleanSuppliers)) {
                $sheet->getCell('B' . $row)->setDataValidation(clone $supplierValidation);
            }
            if (!empty($cleanFunctions)) {
                $sheet->getCell('E' . $row)->setDataValidation(clone $functionValidation);
            }
        }

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi');

        $referenceSheet->setCellValue('A1', 'NAMA BAHAN');
        $referenceSheet->setCellValue('B1', 'SUPPLIER');
        $referenceSheet->setCellValue('C1', 'FUNGSI BAHAN');
        $referenceSheet->getStyle('A1:C1')->applyFromArray($headerStyle);

        if (!empty($cleanIngredients)) {
            $row = 2;
            foreach ($cleanIngredients as $ingredient) {
                $referenceSheet->setCellValue('A' . $row, $ingredient);
                $row++;
            }
        } else {
            $referenceSheet->setCellValue('A2', 'Tidak ada data bahan - silakan tambah data bahan terlebih dahulu');
        }

        if (!empty($cleanSuppliers)) {
            $row = 2;
            foreach ($cleanSuppliers as $supplier) {
                $referenceSheet->setCellValue('B' . $row, $supplier);
                $row++;
            }
        } else {
            $referenceSheet->setCellValue('B2', 'Tidak ada data supplier - silakan tambah data supplier terlebih dahulu');
        }

        if (!empty($cleanFunctions)) {
            $row = 2;
            foreach ($cleanFunctions as $function) {
                $referenceSheet->setCellValue('C' . $row, $function);
                $row++;
            }
        } else {
            $referenceSheet->setCellValue('C2', 'Tidak ada data fungsi - silakan tambah data fungsi terlebih dahulu');
        }

        $referenceSheet->getColumnDimension('A')->setWidth(40);
        $referenceSheet->getColumnDimension('B')->setWidth(40);
        $referenceSheet->getColumnDimension('C')->setWidth(30);

        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Petunjuk');

        $instructions = [
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT INCI NAME MAPPING'],
            [''],
            ['1. Nama Bahan: Wajib diisi, pilih dari dropdown (harus sudah ada dalam sistem)'],
            ['2. Supplier: Wajib diisi, pilih dari dropdown (harus sudah ada dalam sistem)'],
            ['3. INCI Name: Wajib diisi, nama INCI sesuai standar internasional'],
            ['4. Persentase Breakdown: Wajib diisi, angka 0-100 (gunakan titik untuk desimal)'],
            ['5. Fungsi: Wajib diisi, pilih dari dropdown (harus sudah ada dalam sistem)'],
            [''],
            ['CATATAN PENTING:'],
            ['- Hapus data contoh sebelum mengisi data sebenarnya'],
            ['- Nama bahan, supplier, dan fungsi harus sudah terdaftar dalam sistem'],
            ['- Kombinasi bahan + supplier + INCI name harus unik'],
            ['- Persentase breakdown menggunakan format desimal (contoh: 98.50)'],
            ['- Gunakan dropdown untuk memudahkan input'],
            ['- Lihat sheet "Referensi" untuk daftar lengkap'],
            ['- Maksimal 1000 baris data'],
            [''],
            ['FORMAT PERSENTASE:'],
            ['- Gunakan titik (.) sebagai pemisah desimal'],
            ['- Contoh yang benar: 98.50, 100.00, 75.25'],
            ['- Contoh yang salah: 98,50 atau 98.5%'],
            ['- Rentang nilai: 0.00 - 100.00'],
            [''],
            ['INCI NAME GUIDELINES:'],
            ['- Gunakan nama INCI yang standar dan resmi'],
            ['- Contoh: Water, Glycerin, Cetyl Alcohol'],
            ['- Hindari nama dagang atau nama lokal'],
            ['- Pastikan ejaan sesuai dengan standar INCI'],
            [''],
            ['VALIDASI SISTEM:'],
            ['- Sistem akan memvalidasi keberadaan bahan, supplier, dan fungsi'],
            ['- Kombinasi yang sudah ada akan ditolak'],
            ['- Persentase harus dalam rentang 0-100'],
            ['- INCI name tidak boleh kosong'],
            [''],
            ['CONTOH DATA VALID:'],
            ['Nama Bahan: Aqua | Supplier: PT ABC | INCI: Water | Persentase: 100.00 | Fungsi: Solvent'],
            ['Nama Bahan: Glycerin | Supplier: CV XYZ | INCI: Glycerin | Persentase: 98.50 | Fungsi: Moisturizer']
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]
                ]);
            } elseif (in_array($row, [9, 17, 23, 29, 35, 41])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']]
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(100);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'template_import_inci_name_mapping_' . date('Y-m-d_H-i-s') . '.xlsx';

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