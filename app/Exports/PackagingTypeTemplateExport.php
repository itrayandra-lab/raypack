<?php

namespace App\Exports;

use App\Models\Material;
use App\Models\Uom;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PackagingTypeTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Master Kemasan');

        $headers = ['Nama Kemasan', 'Material', 'Nilai Kapasitas', 'Satuan', 'Kapasitas Lama', 'Tipe'];
        
        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['Botol Pump 30ml', 'Plastik PP', '30', 'Mililiter', '30ml', 'Primary Master'],
            ['Tube Aluminium 50g', 'Aluminium', '50', 'Gram', '50g', 'Primary Master'],
            ['Kardus Outer Box', 'Karton', '', '', '12 pcs', 'Secondary Master'],
            ['Jar Kaca 15ml', 'Kaca', '15', 'Mililiter', '15ml', 'Primary Master']
        ];
        
        $sheet->fromArray($sampleData, null, 'A2');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'f39c12']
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
                'startColor' => ['rgb' => 'FCF3CF']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        ];

        $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);
        $sheet->getStyle('A2:F5')->applyFromArray($sampleStyle);

        foreach (range('A', 'F') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi');

        $materials = Material::orderBy('name')->get();
        $uoms = Uom::orderBy('name')->get();
        $typeOptions = ['Primary Master', 'Secondary Master'];

        $referenceSheet->setCellValue('A1', 'MATERIAL');
        $referenceSheet->setCellValue('B1', 'SATUAN');
        $referenceSheet->setCellValue('C1', 'TIPE KEMASAN');
        $referenceSheet->getStyle('A1:C1')->applyFromArray($headerStyle);

        $row = 2;
        foreach ($materials as $material) {
            $referenceSheet->setCellValue('A' . $row, $material->name);
            $row++;
        }

        $row = 2;
        foreach ($uoms as $uom) {
            $referenceSheet->setCellValue('B' . $row, $uom->name);
            $row++;
        }

        $row = 2;
        foreach ($typeOptions as $type) {
            $referenceSheet->setCellValue('C' . $row, $type);
            $row++;
        }

        $referenceSheet->getColumnDimension('A')->setWidth(25);
        $referenceSheet->getColumnDimension('B')->setWidth(25);
        $referenceSheet->getColumnDimension('C')->setWidth(20);

        $materialCount = $materials->count();
        $uomCount = $uoms->count();
        
        if ($materialCount > 0) {
            $materialValidation = $sheet->getCell('B2')->getDataValidation();
            $materialValidation->setType(DataValidation::TYPE_LIST);
            $materialValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
            $materialValidation->setAllowBlank(false);
            $materialValidation->setShowInputMessage(true);
            $materialValidation->setShowErrorMessage(true);
            $materialValidation->setShowDropDown(true);
            $materialValidation->setErrorTitle('Input Error');
            $materialValidation->setError('Pilih material yang valid dari dropdown');
            $materialValidation->setPromptTitle('Material');
            $materialValidation->setPrompt('Pilih material dari dropdown');
            $materialValidation->setFormula1('Referensi!$A$2:$A$' . ($materialCount + 1));

            for ($row = 2; $row <= 1000; $row++) {
                $sheet->getCell('B' . $row)->setDataValidation(clone $materialValidation);
            }
        }

        if ($uomCount > 0) {
            $uomValidation = $sheet->getCell('D2')->getDataValidation();
            $uomValidation->setType(DataValidation::TYPE_LIST);
            $uomValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
            $uomValidation->setAllowBlank(true);
            $uomValidation->setShowInputMessage(true);
            $uomValidation->setShowErrorMessage(true);
            $uomValidation->setShowDropDown(true);
            $uomValidation->setErrorTitle('Input Error');
            $uomValidation->setError('Pilih satuan yang valid dari dropdown');
            $uomValidation->setPromptTitle('Satuan');
            $uomValidation->setPrompt('Pilih satuan dari dropdown (opsional)');
            $uomValidation->setFormula1('Referensi!$B$2:$B$' . ($uomCount + 1));

            for ($row = 2; $row <= 1000; $row++) {
                $sheet->getCell('D' . $row)->setDataValidation(clone $uomValidation);
            }
        }

        $typeValidation = $sheet->getCell('F2')->getDataValidation();
        $typeValidation->setType(DataValidation::TYPE_LIST);
        $typeValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $typeValidation->setAllowBlank(false);
        $typeValidation->setShowInputMessage(true);
        $typeValidation->setShowErrorMessage(true);
        $typeValidation->setShowDropDown(true);
        $typeValidation->setErrorTitle('Input Error');
        $typeValidation->setError('Pilih tipe kemasan yang valid');
        $typeValidation->setPromptTitle('Tipe Kemasan');
        $typeValidation->setPrompt('Pilih tipe kemasan dari dropdown');
        $typeValidation->setFormula1('Referensi!$C$2:$C$3');

        for ($row = 2; $row <= 1000; $row++) {
            $sheet->getCell('F' . $row)->setDataValidation(clone $typeValidation);
        }

        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Petunjuk');

        $instructions = [
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT MASTER KEMASAN'],
            [''],
            ['1. Nama Kemasan: Wajib diisi, nama lengkap kemasan produk'],
            ['2. Material: Wajib diisi, pilih dari dropdown material yang tersedia'],
            ['3. Nilai Kapasitas: Opsional, nilai numerik kapasitas (contoh: 30, 50, 100)'],
            ['4. Satuan: Opsional, pilih dari dropdown satuan yang tersedia'],
            ['5. Kapasitas Lama: Opsional, format lama kapasitas (contoh: 30ml, 50g)'],
            ['6. Tipe: Wajib diisi, pilih dari dropdown (Primary atau Secondary)'],
            [''],
            ['CATATAN PENTING:'],
            ['- Hapus data contoh sebelum mengisi data sebenarnya'],
            ['- Gunakan dropdown untuk Material, Satuan, dan Tipe'],
            ['- Material dan Tipe wajib diisi'],
            ['- Nilai Kapasitas dan Satuan sebaiknya diisi bersamaan'],
            ['- Kapasitas Lama untuk kompatibilitas data lama'],
            ['- Lihat sheet "Referensi" untuk daftar lengkap pilihan'],
            ['- Maksimal 1000 baris data'],
            [''],
            ['TIPE KEMASAN:'],
            ['- Primary: Kemasan yang langsung bersentuhan dengan produk'],
            ['- Secondary: Kemasan pelindung atau kemasan luar'],
            [''],
            ['MATERIAL:'],
            ['- Pilih dari dropdown material yang sudah terdaftar'],
            ['- Jika material belum ada, tambahkan dulu di Master Material'],
            ['- Material wajib dipilih dari dropdown, tidak boleh diketik manual'],
            [''],
            ['SATUAN (UOM):'],
            ['- Pilih dari dropdown satuan yang sudah terdaftar'],
            ['- Jika satuan belum ada, tambahkan dulu di Master UOM'],
            ['- Satuan bersifat opsional, boleh dikosongkan'],
            ['- Jika mengisi Nilai Kapasitas, sebaiknya pilih Satuan juga'],
            [''],
            ['KAPASITAS:'],
            ['- Nilai Kapasitas: angka saja (contoh: 30, 50, 100)'],
            ['- Satuan: pilih dari dropdown (contoh: Mililiter, Gram)'],
            ['- Kapasitas Lama: format bebas untuk data lama (contoh: 30ml, 50g)'],
            [''],
            ['CONTOH DATA LENGKAP:'],
            ['Nama: Botol Pump Airless 30ml | Material: Plastik PP | Nilai: 30 | Satuan: Mililiter | Tipe: Primary'],
            ['Nama: Kardus Display Box | Material: Karton | Nilai: - | Satuan: - | Kapasitas Lama: 12 pcs | Tipe: Secondary']
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]
                ]);
            } elseif (in_array($row, [10, 18, 23, 28, 34, 40])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']]
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(100);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'template_import_master_kemasan_' . date('Y-m-d_H-i-s') . '.xlsx';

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