<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IngredientFunctionTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Fungsi Bahan');

        $headers = ['Nama Fungsi', 'Kode Fungsi', 'Deskripsi'];
        
        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['Moisturizer', 'MOIST', 'Bahan yang berfungsi melembabkan kulit'],
            ['Emulsifier', 'EMULS', 'Bahan pengemulsi untuk mencampur air dan minyak'],
            ['Preservative', 'PRES', 'Bahan pengawet untuk mencegah pertumbuhan mikroba'],
            ['Antioxidant', 'ANTIOX', 'Bahan antioksidan untuk mencegah oksidasi'],
            ['Thickener', 'THICK', 'Bahan pengental untuk meningkatkan viskositas'],
            ['Fragrance', 'FRAG', 'Bahan pewangi untuk memberikan aroma'],
            ['Colorant', 'COLOR', 'Bahan pewarna untuk memberikan warna'],
            ['UV Filter', 'UVFILT', 'Bahan pelindung dari sinar UV']
        ];
        
        $sheet->fromArray($sampleData, null, 'A2');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '20c997']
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

        $sheet->getStyle('A1:C1')->applyFromArray($headerStyle);
        $sheet->getStyle('A2:C9')->applyFromArray($sampleStyle);

        foreach (range('A', 'C') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Petunjuk');

        $instructions = [
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT FUNGSI BAHAN'],
            [''],
            ['1. Nama Fungsi: Wajib diisi, nama fungsi bahan dalam kosmetik'],
            ['2. Kode Fungsi: Wajib diisi, kode unik fungsi (contoh: MOIST)'],
            ['3. Deskripsi: Opsional, penjelasan detail fungsi bahan'],
            [''],
            ['CATATAN PENTING:'],
            ['- Hapus data contoh sebelum mengisi data sebenarnya'],
            ['- Kode fungsi harus unik dan belum terdaftar'],
            ['- Kode fungsi akan otomatis diubah ke huruf besar'],
            ['- Maksimal 1000 baris data'],
            ['- Gunakan nama fungsi yang jelas dan mudah dipahami'],
            ['- Deskripsi membantu dalam pemilihan bahan yang tepat'],
            [''],
            ['CONTOH FUNGSI BAHAN KOSMETIK:'],
            ['- Moisturizer: Melembabkan kulit'],
            ['- Emulsifier: Mencampur fase air dan minyak'],
            ['- Preservative: Mengawetkan produk'],
            ['- Antioxidant: Mencegah oksidasi'],
            ['- Thickener: Mengental tekstur'],
            ['- Fragrance: Memberikan aroma'],
            ['- Colorant: Memberikan warna'],
            ['- UV Filter: Melindungi dari sinar UV']
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $row, $instruction[0]);
            if ($row == 1) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]
                ]);
            } elseif (in_array($row, [7, 14, 23])) {
                $instructionSheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']]
                ]);
            }
            $row++;
        }

        $instructionSheet->getColumnDimension('A')->setWidth(70);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'template_import_fungsi_bahan_' . date('Y-m-d_H-i-s') . '.xlsx';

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