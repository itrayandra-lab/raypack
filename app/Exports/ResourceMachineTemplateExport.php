<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceMachineTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Mesin Produksi');

        $headers = ['Nama Mesin', 'Kode Mesin', 'Tipe Proses', 'Kapasitas Max (Kg)', 'Status', 'Deskripsi', 'Maintenance Terakhir', 'Maintenance Berikutnya'];
        
        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['Mixer Planetary 50L', 'MX-001', 'Mixing', '50', 'Active', 'Mixer untuk produk krim dan lotion', '2024-01-15', '2024-07-15'],
            ['Filling Machine Semi Auto', 'FL-002', 'Filling', '25', 'Active', 'Mesin pengisian botol dan tube', '2024-02-10', '2024-08-10'],
            ['Sealing Machine Manual', 'PK-003', 'Packaging', '10', 'Maintenance', 'Mesin penyegelan kemasan', '2024-01-20', '2024-07-20'],
            ['Homogenizer High Speed', 'HM-004', 'Homogenizing', '100', 'Active', 'Homogenizer untuk emulsi', '', '2024-06-01']
        ];
        
        $sheet->fromArray($sampleData, null, 'A2');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '9b59b6']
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
                'startColor' => ['rgb' => 'E8DAEF']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        ];

        $sheet->getStyle('A1:H1')->applyFromArray($headerStyle);
        $sheet->getStyle('A2:H5')->applyFromArray($sampleStyle);

        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi');

        $processTypes = ['Mixing', 'Filling', 'Packaging', 'Heating', 'Cooling', 'Homogenizing'];
        $statusOptions = ['Active', 'Maintenance', 'Inactive'];

        $referenceSheet->setCellValue('A1', 'TIPE PROSES');
        $referenceSheet->setCellValue('B1', 'STATUS');
        $referenceSheet->getStyle('A1:B1')->applyFromArray($headerStyle);

        $row = 2;
        foreach ($processTypes as $type) {
            $referenceSheet->setCellValue('A' . $row, $type);
            $row++;
        }

        $row = 2;
        foreach ($statusOptions as $status) {
            $referenceSheet->setCellValue('B' . $row, $status);
            $row++;
        }

        $referenceSheet->getColumnDimension('A')->setWidth(20);
        $referenceSheet->getColumnDimension('B')->setWidth(15);

        $processValidation = $sheet->getCell('C2')->getDataValidation();
        $processValidation->setType(DataValidation::TYPE_LIST);
        $processValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $processValidation->setAllowBlank(false);
        $processValidation->setShowInputMessage(true);
        $processValidation->setShowErrorMessage(true);
        $processValidation->setShowDropDown(true);
        $processValidation->setErrorTitle('Input Error');
        $processValidation->setError('Pilih tipe proses yang valid dari dropdown');
        $processValidation->setPromptTitle('Tipe Proses');
        $processValidation->setPrompt('Pilih tipe proses dari dropdown');
        $processValidation->setFormula1('Referensi!$A$2:$A$7');

        for ($row = 2; $row <= 1000; $row++) {
            $sheet->getCell('C' . $row)->setDataValidation(clone $processValidation);
        }

        $statusValidation = $sheet->getCell('E2')->getDataValidation();
        $statusValidation->setType(DataValidation::TYPE_LIST);
        $statusValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $statusValidation->setAllowBlank(false);
        $statusValidation->setShowInputMessage(true);
        $statusValidation->setShowErrorMessage(true);
        $statusValidation->setShowDropDown(true);
        $statusValidation->setErrorTitle('Input Error');
        $statusValidation->setError('Pilih status yang valid dari dropdown');
        $statusValidation->setPromptTitle('Status Mesin');
        $statusValidation->setPrompt('Pilih status mesin dari dropdown');
        $statusValidation->setFormula1('Referensi!$B$2:$B$4');

        for ($row = 2; $row <= 1000; $row++) {
            $sheet->getCell('E' . $row)->setDataValidation(clone $statusValidation);
        }

        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Petunjuk');

        $instructions = [
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT MESIN PRODUKSI'],
            [''],
            ['1. Nama Mesin: Wajib diisi, nama lengkap mesin produksi'],
            ['2. Kode Mesin: Wajib diisi, kode unik mesin (tidak boleh duplikat)'],
            ['3. Tipe Proses: Wajib diisi, pilih dari dropdown yang tersedia'],
            ['4. Kapasitas Max (Kg): Wajib diisi, kapasitas maksimal dalam kilogram'],
            ['5. Status: Wajib diisi, pilih dari dropdown (Active/Maintenance/Inactive)'],
            ['6. Deskripsi: Opsional, deskripsi detail mesin'],
            ['7. Maintenance Terakhir: Opsional, tanggal maintenance terakhir (YYYY-MM-DD)'],
            ['8. Maintenance Berikutnya: Opsional, tanggal maintenance berikutnya (YYYY-MM-DD)'],
            [''],
            ['CATATAN PENTING:'],
            ['- Hapus data contoh sebelum mengisi data sebenarnya'],
            ['- Gunakan dropdown untuk Tipe Proses dan Status'],
            ['- Kode Mesin harus unik, tidak boleh sama dengan yang sudah ada'],
            ['- Kapasitas harus berupa angka positif'],
            ['- Format tanggal: YYYY-MM-DD (contoh: 2024-12-31)'],
            ['- Maintenance berikutnya harus setelah maintenance terakhir'],
            ['- Lihat sheet "Referensi" untuk pilihan dropdown'],
            ['- Maksimal 1000 baris data'],
            [''],
            ['TIPE PROSES:'],
            ['- Mixing: Pencampuran bahan baku'],
            ['- Filling: Pengisian produk ke kemasan'],
            ['- Packaging: Pengemasan dan penyegelan'],
            ['- Heating: Pemanasan dalam proses produksi'],
            ['- Cooling: Pendinginan produk'],
            ['- Homogenizing: Homogenisasi dan emulsifikasi'],
            [''],
            ['STATUS MESIN:'],
            ['- Active: Mesin dalam kondisi siap operasi'],
            ['- Maintenance: Mesin sedang dalam perawatan'],
            ['- Inactive: Mesin tidak aktif atau rusak'],
            [''],
            ['CONTOH DATA LENGKAP:'],
            ['Nama: Mixer Planetary 50L | Kode: MX-001 | Tipe: Mixing | Kapasitas: 50 | Status: Active'],
            ['Nama: Filling Machine Auto | Kode: FL-005 | Tipe: Filling | Kapasitas: 100 | Status: Active'],
            [''],
            ['TIPS PENGISIAN:'],
            ['- Gunakan nama yang deskriptif untuk memudahkan identifikasi'],
            ['- Kode mesin sebaiknya menggunakan format yang konsisten'],
            ['- Isi kapasitas sesuai spesifikasi teknis mesin'],
            ['- Jadwalkan maintenance secara berkala untuk menjaga performa'],
            ['- Deskripsi dapat berisi informasi teknis tambahan']
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]
                ]);
            } elseif (in_array($row, [12, 21, 28, 34, 40, 45])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8DAEF']]
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(100);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'template_import_mesin_produksi_' . date('Y-m-d_H-i-s') . '.xlsx';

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