<?php

namespace App\Exports;

use App\Models\IngredientFunction;
use App\Models\IngredientInciMap;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IngredientMasterTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Master Bahan Global');

        $headers = ['Nama Bahan', 'CAS Number', 'Persentase Penggunaan', 'Bentuk Sediaan', 'Kode Fungsi', 'INCI Names', 'Pernyataan Keamanan'];
        
        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['Aqua', '7732-18-5', '60-80%', 'Cair', 'SOLV', 'Water,Aqua', 'Aman untuk penggunaan topikal'],
            ['Glycerin', '56-81-5', '3-5%', 'Cairan Kental', 'MOIST,HUMID', 'Glycerin,Glycerol', 'Humektan yang aman'],
            ['Cetyl Alcohol', '36653-82-4', '2-4%', 'Padat', 'EMULS,THICK', 'Cetyl Alcohol', 'Emulsifier non-ionik'],
            ['Phenoxyethanol', '122-99-6', '0.5-1%', 'Cair', 'PRES', 'Phenoxyethanol', 'Pengawet spektrum luas']
        ];
        
        $sheet->fromArray($sampleData, null, 'A2');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '17a2b8']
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
                'startColor' => ['rgb' => 'D1ECF1']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        ];

        $sheet->getStyle('A1:G1')->applyFromArray($headerStyle);
        $sheet->getStyle('A2:G5')->applyFromArray($sampleStyle);

        foreach (range('A', 'G') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Dropdown validation untuk Bentuk Sediaan
        $dosageForms = ['2 Phase', 'Padat', 'Cair', 'Cairan Kental', 'Serbuk', 'Serbuk Compact', 'Krim', 'Lotion', 'Krim Foam', 'Krim Gel', 'Gel', 'Paste', 'Clay', 'Oil'];
        $dosageValidation = $sheet->getCell('D2')->getDataValidation();
        $dosageValidation->setType(DataValidation::TYPE_LIST);
        $dosageValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $dosageValidation->setAllowBlank(true);
        $dosageValidation->setShowInputMessage(true);
        $dosageValidation->setShowErrorMessage(true);
        $dosageValidation->setShowDropDown(true);
        $dosageValidation->setErrorTitle('Input Error');
        $dosageValidation->setError('Pilih bentuk sediaan yang valid');
        $dosageValidation->setPromptTitle('Bentuk Sediaan');
        $dosageValidation->setPrompt('Pilih bentuk sediaan produk');
        $dosageValidation->setFormula1('"' . implode(',', $dosageForms) . '"');

        // Dropdown validation untuk Kode Fungsi
        $functions = IngredientFunction::all();
        $functionCodes = $functions->pluck('function_code')->toArray();
        $functionValidation = $sheet->getCell('E2')->getDataValidation();
        $functionValidation->setType(DataValidation::TYPE_LIST);
        $functionValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $functionValidation->setAllowBlank(false);
        $functionValidation->setShowInputMessage(true);
        $functionValidation->setShowErrorMessage(true);
        $functionValidation->setShowDropDown(true);
        $functionValidation->setErrorTitle('Input Error');
        $functionValidation->setError('Pilih kode fungsi yang valid. Untuk multiple fungsi, pisahkan dengan koma (contoh: MOIST,HUMID)');
        $functionValidation->setPromptTitle('Kode Fungsi Bahan');
        $functionValidation->setPrompt('Pilih kode fungsi. Untuk multiple fungsi, ketik manual dengan koma sebagai pemisah (contoh: MOIST,HUMID)');
        $functionValidation->setFormula1('"' . implode(',', $functionCodes) . '"');

        // Dropdown validation untuk INCI Names
        $inciNames = IngredientInciMap::distinct()->pluck('inci_name')->filter()->toArray();
        if (!empty($inciNames)) {
            $inciValidation = $sheet->getCell('F2')->getDataValidation();
            $inciValidation->setType(DataValidation::TYPE_LIST);
            $inciValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
            $inciValidation->setAllowBlank(true);
            $inciValidation->setShowInputMessage(true);
            $inciValidation->setShowErrorMessage(true);
            $inciValidation->setShowDropDown(true);
            $inciValidation->setErrorTitle('Input Error');
            $inciValidation->setError('Pilih INCI name yang valid. Untuk multiple INCI, pisahkan dengan koma');
            $inciValidation->setPromptTitle('INCI Names');
            $inciValidation->setPrompt('Pilih INCI name. Untuk multiple INCI, ketik manual dengan koma sebagai pemisah');
            // Batasi hanya 50 INCI names pertama untuk menghindari error Excel
            $limitedInciNames = array_slice($inciNames, 0, 50);
            $inciValidation->setFormula1('"' . implode(',', $limitedInciNames) . '"');
        }

        // Apply validation ke semua baris
        for ($row = 2; $row <= 1000; $row++) {
            $sheet->getCell('D' . $row)->setDataValidation(clone $dosageValidation);
            $sheet->getCell('E' . $row)->setDataValidation(clone $functionValidation);
            if (!empty($inciNames)) {
                $sheet->getCell('F' . $row)->setDataValidation(clone $inciValidation);
            }
        }

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi Data');

        $referenceSheet->setCellValue('A1', 'DAFTAR KODE FUNGSI BAHAN');
        $referenceSheet->setCellValue('B1', 'BENTUK SEDIAAN');
        $referenceSheet->setCellValue('C1', 'INCI NAMES (CONTOH)');
        $referenceSheet->getStyle('A1:C1')->applyFromArray($headerStyle);

        $functions = IngredientFunction::all();
        $row = 2;
        foreach ($functions as $function) {
            $referenceSheet->setCellValue('A' . $row, $function->function_code . ' - ' . $function->function_name);
            $row++;
        }

        $row = 2;
        foreach ($dosageForms as $form) {
            $referenceSheet->setCellValue('B' . $row, $form);
            $row++;
        }

        // Tambahkan contoh INCI names
        $row = 2;
        $sampleInciNames = ['Water', 'Aqua', 'Glycerin', 'Glycerol', 'Cetyl Alcohol', 'Phenoxyethanol', 'Sodium Chloride', 'Citric Acid'];
        foreach ($sampleInciNames as $inci) {
            $referenceSheet->setCellValue('C' . $row, $inci);
            $row++;
        }

        $referenceSheet->getColumnDimension('A')->setWidth(50);
        $referenceSheet->getColumnDimension('B')->setWidth(30);
        $referenceSheet->getColumnDimension('C')->setWidth(30);

        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Petunjuk');

        $instructions = [
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT MASTER BAHAN GLOBAL'],
            [''],
            ['1. Nama Bahan: Wajib diisi, nama bahan dalam bahasa Indonesia/Inggris'],
            ['2. CAS Number: Opsional, nomor Chemical Abstracts Service'],
            ['3. Persentase Penggunaan: Opsional, rentang penggunaan (contoh: 3-5%)'],
            ['4. Bentuk Sediaan: Opsional, pilih dari dropdown'],
            ['5. Kode Fungsi: Wajib diisi, pilih dari dropdown atau ketik manual (pisahkan dengan koma untuk multiple)'],
            ['6. INCI Names: Opsional, pilih dari dropdown atau ketik manual (pisahkan dengan koma untuk multiple)'],
            ['7. Pernyataan Keamanan: Opsional, informasi keamanan bahan'],
            [''],
            ['CATATAN PENTING:'],
            ['- Hapus data contoh sebelum mengisi data sebenarnya'],
            ['- Kode fungsi harus sudah terdaftar dalam sistem'],
            ['- Untuk multiple fungsi, pisahkan dengan koma (contoh: MOIST,HUMID)'],
            ['- Untuk multiple INCI names, pisahkan dengan koma (contoh: Water,Aqua)'],
            ['- Gunakan dropdown untuk memudahkan input'],
            ['- Lihat sheet "Referensi Data" untuk daftar lengkap'],
            ['- Maksimal 1000 baris data'],
            ['- CAS Number format: XXXXX-XX-X'],
            [''],
            ['CARA MENGGUNAKAN DROPDOWN MULTIPLE:'],
            ['- Klik dropdown untuk melihat pilihan yang tersedia'],
            ['- Untuk multiple selection, ketik manual dengan koma sebagai pemisah'],
            ['- Contoh Fungsi: MOIST,HUMID,EMULS'],
            ['- Contoh INCI: Water,Aqua,H2O'],
            ['- Jangan gunakan spasi setelah koma'],
            [''],
            ['CONTOH KODE FUNGSI:'],
            ['- MOIST: Moisturizer (Pelembab)'],
            ['- EMULS: Emulsifier (Pengemulsi)'],
            ['- PRES: Preservative (Pengawet)'],
            ['- SOLV: Solvent (Pelarut)'],
            ['- THICK: Thickener (Pengental)'],
            ['- HUMID: Humectant (Humektan)'],
            [''],
            ['CONTOH BENTUK SEDIAAN:'],
            ['- Cair: Bahan berbentuk cairan'],
            ['- Padat: Bahan berbentuk padat'],
            ['- Serbuk: Bahan berbentuk bubuk'],
            ['- Krim: Bahan berbentuk krim'],
            ['- Gel: Bahan berbentuk gel'],
            [''],
            ['CONTOH INCI NAMES:'],
            ['- Water, Aqua: Air'],
            ['- Glycerin, Glycerol: Gliserin'],
            ['- Sodium Chloride: Garam'],
            ['- Citric Acid: Asam sitrat']
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]
                ]);
            } elseif (in_array($row, [10, 18, 25, 31])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']]
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(80);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'template_import_master_bahan_global_' . date('Y-m-d_H-i-s') . '.xlsx';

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