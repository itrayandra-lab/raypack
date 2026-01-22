<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DivisionTemplateExport
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['Nama Divisi', 'Kode Divisi'];
        
        $sheet->fromArray($headers, null, 'A1');

        $sampleData = [
            ['Creative', 'CRT'],
            ['Design', 'DSN'],
            ['Production', 'PRD'],
            ['Administration', 'ADM'],
            ['Marketing', 'MKT'],
            ['Personal Assistant GA', 'PAGA'],
            ['Warehouse', 'WHS'],
            ['Regulation', 'REG'],
            ['Direktur', 'DIR'],
            ['Product Development Manager', 'PDM'],
            ['PJT', 'PJT'],
            ['QA Manager', 'QAM'],
            ['Business Development', 'BDV'],
            ['GA Support', 'GAS'],
            ['Quality Control', 'QC'],
            ['Beauty Laboratory Staff', 'BLS'],
            ['Apotek', 'APT'],
            ['Purchasing', 'PUR'],
            ['Finance', 'FIN'],
            ['Human Resource Manager', 'HRM']
        ];
        
        $sheet->fromArray($sampleData, null, 'A2');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '28a745']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ];

        $sampleStyle = [
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E8F5E8']
            ]
        ];

        $sheet->getStyle('A1:B1')->applyFromArray($headerStyle);
        $sheet->getStyle('A2:B21')->applyFromArray($sampleStyle);

        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(15);

        $filename = 'template_import_divisi_' . date('Y-m-d_H-i-s') . '.xlsx';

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