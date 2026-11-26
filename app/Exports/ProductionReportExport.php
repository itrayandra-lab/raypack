<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductionReportExport
{
    private const HEADERS = [
        'No', 'Tgl Produksi', 'No. Produksi', 'No Batch', 'No PO', 'Kategori',
        'Produk', 'Netto', 'Formula', 'Qty Produksi', 'Total Lot', 'Mesin',
        'Kemasan', 'Status', 'ED', 'Keterangan',
    ];

    public function download(array $rows, array $filters = [])
    {
        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Rekap Produksi');

        $styles = [
            'kopTitle' => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1F4E79']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ],
            'kopSub' => [
                'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '333333']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ],
            'kopInfo' => [
                'font' => ['size' => 10, 'color' => ['rgb' => '555555']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ],
            'header' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cell' => [
                'font' => ['size' => 10],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cellAlt' => [
                'font' => ['size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F7FB']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
        ];

        $headers = self::HEADERS;
        $colCount = count($headers);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        $hs->mergeCells('A1:' . $lastCol . '1');
        $hs->setCellValue('A1', 'REKAP PRODUKSI');
        $hs->getStyle('A1')->applyFromArray($styles['kopTitle']);
        $hs->getRowDimension(1)->setRowHeight(24);

        $hs->mergeCells('A2:' . $lastCol . '2');
        $hs->setCellValue('A2', 'PPIC - Produksi');
        $hs->getStyle('A2')->applyFromArray($styles['kopSub']);
        $hs->getRowDimension(2)->setRowHeight(18);

        $infoParts = ['Periode: ' . $this->periodLabel($filters)];
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $infoParts[] = 'Status: ' . $filters['status'];
        }
        if (!empty($filters['category']) && $filters['category'] !== 'all') {
            $infoParts[] = 'Kategori: ' . $filters['category'];
        }
        if (!empty($filters['product'])) {
            $infoParts[] = 'Produk: ' . $filters['product'];
        }
        if (!empty($filters['po_number'])) {
            $infoParts[] = 'PO: ' . $filters['po_number'];
        }
        if (!empty($filters['batch'])) {
            $infoParts[] = 'Batch: ' . $filters['batch'];
        }
        $infoParts[] = 'Tanggal Cetak: ' . date('d/m/Y H:i');

        $hs->mergeCells('A3:' . $lastCol . '3');
        $hs->setCellValue('A3', implode('   |   ', $infoParts));
        $hs->getStyle('A3')->applyFromArray($styles['kopInfo']);
        $hs->getRowDimension(3)->setRowHeight(16);

        $hdrRow = 5;
        foreach ($headers as $i => $title) {
            $cell = Coordinate::stringFromColumnIndex($i + 1) . $hdrRow;
            $hs->setCellValue($cell, $title);
            $hs->getStyle($cell)->applyFromArray($styles['header']);
        }
        $hs->freezePane('A' . ($hdrRow + 1));

        $row = $hdrRow + 1;
        $no = 1;
        foreach ($rows as $r) {
            $useAlt = ($row % 2 == 0);
            $data = array_values($this->mapRow($r));

            foreach ($data as $j => $val) {
                $col = Coordinate::stringFromColumnIndex($j + 1);
                $cell = $col . $row;
                $hs->setCellValue($cell, $j === 0 ? $no : $val);
                $hs->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
            }
            $row++;
            $no++;
        }

        foreach (range(1, $colCount) as $ci) {
            $hs->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }
        $hs->setAutoFilter('A' . $hdrRow . ':' . $lastCol . $hdrRow);

        $filename = 'report_produksi_rekap_' . date('Y-m-d_His') . '.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function mapRow(array $r): array
    {
        return [
            '',
            $r['production_date'] ?? '-',
            $r['production_no'] ?? '-',
            $r['batch_no'] ?? '-',
            $r['po_numbers'] ?? '-',
            $r['category'] ?? '-',
            $r['product_name'] ?? '-',
            $r['netto'] ?? '-',
            $r['formula_no'] ?? '-',
            $r['qty'] ?? '-',
            $r['total_lot'] ?? '-',
            $r['machine'] ?? '-',
            $r['packaging'] ?? '-',
            $r['status'] ?? '-',
            $r['expired_date'] ?? '-',
            $r['notes'] ?? '-',
        ];
    }

    private function periodLabel(array $filters): string
    {
        $from = $filters['date_from'] ?? null;
        $to = $filters['date_to'] ?? null;

        if ($from && $to) {
            return date('d/m/Y', strtotime($from)) . ' s/d ' . date('d/m/Y', strtotime($to));
        }
        if ($from) {
            return '>= ' . date('d/m/Y', strtotime($from));
        }
        if ($to) {
            return '<= ' . date('d/m/Y', strtotime($to));
        }
        return 'Semua';
    }
}
