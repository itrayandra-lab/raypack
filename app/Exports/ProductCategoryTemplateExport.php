<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductCategoryTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Kategori Produk');

        $headers = ['Nama Kategori', 'Kode Kategori', 'Kategori BPOM', 'Deskripsi'];
        
        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['Skincare', 'SKC001', 'Kosmetik', 'Produk perawatan kulit'],
            ['Haircare', 'HRC002', 'Kosmetik', 'Produk perawatan rambut'],
            ['Makeup', 'MKP003', 'Kosmetik', 'Produk tata rias'],
            ['Bodycare', 'BDC004', 'Kosmetik', 'Produk perawatan tubuh'],
            ['Supplement', 'SPL005', 'Suplemen', 'Produk suplemen kesehatan']
        ];
        
        $sheet->fromArray($sampleData, null, 'A2');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'fd7e14']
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
                'startColor' => ['rgb' => 'FFF3E0']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        ];

        $sheet->getStyle('A1:D1')->applyFromArray($headerStyle);
        $sheet->getStyle('A2:D6')->applyFromArray($sampleStyle);

        foreach (range('A', 'D') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Petunjuk');

        $instructions = [
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT KATEGORI PRODUK'],
            [''],
            ['1. Nama Kategori: Wajib diisi, nama kategori produk'],
            ['2. Kode Kategori: Wajib diisi, kode unik kategori (contoh: SKC001)'],
            ['3. Kategori BPOM: Opsional, kategori sesuai BPOM'],
            ['4. Deskripsi: Opsional, deskripsi kategori produk'],
            [''],
            ['CATATAN PENTING:'],
            ['- Hapus data contoh sebelum mengisi data sebenarnya'],
            ['- Kode kategori harus unik dan belum terdaftar'],
            ['- Kode kategori akan otomatis diubah ke huruf besar'],
            ['- Template ini hanya untuk kategori utama (parent)'],
            ['- Sub-kategori dapat ditambahkan melalui form manual'],
            ['- Maksimal 1000 baris data'],
            ['- Format kode: 3 huruf + 3 angka (contoh: SKC001)'],
            ['- Kategori BPOM umum: Kosmetik, Suplemen, Obat Tradisional']
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]
                ]);
            } elseif (in_array($row, [8, 16])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']]
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(70);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'template_import_kategori_produk_' . date('Y-m-d_H-i-s') . '.xlsx';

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