<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PembelianReportExport
{
    public function download($pos, $topItems, $topSuppliers, $topBb, $items, $costs, $dateFrom, $dateTo)
    {
        $spreadsheet = new Spreadsheet();

        $styles = [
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

        // ── Sheet 1: Daftar PO ────────────────────────────────────────────────
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Daftar PO');
        $hdrCols = ['No', 'PO Number', 'Tanggal PO', 'Supplier', 'Status', 'PPN', 'Biaya Tambahan', 'Grand Total'];
        $this->writeHeader($hs, $hdrCols, $styles);

        $row = 2;
        $no  = 1;
        foreach ($pos as $p) {
            $this->writeRow($hs, [
                $no++,
                $p['po_number'],
                $p['po_date'],
                $p['supplier'],
                $p['status'],
                $p['ppn'] ?? 0,
                $p['biaya_tambahan'] ?? 0,
                $p['grand_total'],
            ], $row, $styles);
            $row++;
        }
        $this->finishSheet($hs, 'Grand Total', count($hdrCols), $row - 2, $pos);
        $this->autosize($hs, count($hdrCols));

        // ── Sheet 2: Top Barang ──────────────────────────────────────────────
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Top Barang');
        $cols2 = ['No', 'Nama Barang', 'Tipe', 'Total Qty', 'Total Nilai'];
        $this->writeHeader($sheet2, $cols2, $styles);
        $row = 2;
        $no  = 1;
        foreach ($topItems as $r) {
            $this->writeRow($sheet2, [
                $no++,
                $r['name'],
                $r['type_label'],
                $r['qty'],
                $r['value'],
            ], $row, $styles);
            $row++;
        }
        $this->autosize($sheet2, count($cols2));

        // ── Sheet 3: Top Supplier ────────────────────────────────────────────
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Top Supplier');
        $cols3 = ['No', 'Supplier', 'Jumlah PO', 'Total Nominal'];
        $this->writeHeader($sheet3, $cols3, $styles);
        $row = 2;
        $no  = 1;
        foreach ($topSuppliers as $r) {
            $this->writeRow($sheet3, [
                $no++,
                $r['supplier'],
                $r['po'],
                $r['nominal'],
            ], $row, $styles);
            $row++;
        }
        $this->autosize($sheet3, count($cols3));

        // ── Sheet 4: Top Bahan Baku ──────────────────────────────────────────
        $sheet4 = $spreadsheet->createSheet();
        $sheet4->setTitle('Top Bahan Baku');
        $cols4 = ['No', 'Nama Bahan Baku', 'Total Qty', 'Total Nilai'];
        $this->writeHeader($sheet4, $cols4, $styles);
        $row = 2;
        $no  = 1;
        foreach ($topBb as $r) {
            $this->writeRow($sheet4, [
                $no++,
                $r['name'],
                $r['qty'],
                $r['value'],
            ], $row, $styles);
            $row++;
        }
        $this->autosize($sheet4, count($cols4));

        // ── Sheet 4: Daftar Item ─────────────────────────────────────────────
        $sheet5 = $spreadsheet->createSheet();
        $sheet5->setTitle('Item');
        $cols5 = ['No', 'PO Number', 'Tanggal PO', 'Item Nama', 'Tipe', 'Supplier', 'Qty', 'Harga Satuan', 'Total', 'PPN', 'Biaya Tambahan'];
        $this->writeHeader($sheet5, $cols5, $styles);
        $row = 2;
        $no  = 1;
        foreach ($items as $r) {
            $this->writeRow($sheet5, [
                $no++,
                $r['po_number'],
                $r['po_date'],
                $r['item_name'],
                $r['item_type'],
                $r['supplier'],
                $r['qty_unit'],
                $r['price'],
                $r['total'],
                $r['ppn'] ?? 0,
                $r['biaya_tambahan'] ?? 0,
            ], $row, $styles);
            $row++;
        }
        $this->finishSheet($sheet5, 'Total', count($cols5), $row - 2, $items);
        $this->autosize($sheet5, count($cols5));

        // ── Sheet 5: Biaya Internal & Eksternal ─────────────────────────────
        $sheet6 = $spreadsheet->createSheet();
        $sheet6->setTitle('Biaya');
        $cols6 = ['No', 'PO Number', 'Tanggal PO', 'Tipe', 'Deskripsi', 'Jumlah'];
        $this->writeHeader($sheet6, $cols6, $styles);
        $row = 2;
        $no  = 1;
        foreach ($costs as $r) {
            $this->writeRow($sheet6, [
                $no++,
                $r['po_number'],
                $r['po_date'],
                $r['type'],
                $r['description'],
                $r['amount'],
            ], $row, $styles);
            $row++;
        }
        $this->finishSheet($sheet6, 'Total', count($cols6), $row - 2, $costs);
        $this->autosize($sheet6, count($cols6));

        // ── Filename ─────────────────────────────────────────────────────────
        $filenameParts = ['pembelian_report'];
        if ($dateFrom) {
            $filenameParts[] = $dateFrom;
        }
        if ($dateTo && $dateTo !== $dateFrom) {
            $filenameParts[] = $dateTo;
        }
        $filename = implode('_', $filenameParts) . '.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function writeHeader($sheet, array $cols, array $styles): void
    {
        foreach ($cols as $i => $title) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($col . '1', $title);
            $sheet->getStyle($col . '1')->applyFromArray($styles['header']);
        }
        $sheet->freezePane('A2');
    }

    private function writeRow($sheet, array $data, int $row, array $styles): void
    {
        $useAlt = ($row % 2 == 0);
        foreach ($data as $j => $val) {
            $col  = Coordinate::stringFromColumnIndex($j + 1);
            $cell = $col . $row;
            $sheet->setCellValue($cell, $val);
            $sheet->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
        }
    }

    private function autosize($sheet, int $colCount): void
    {
        foreach (range(1, $colCount) as $ci) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }
    }

    private function finishSheet($sheet, string $label, int $colCount, int $dataRows, array $rows): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->setAutoFilter('A1:' . $lastCol . '1');

        if ($dataRows < 2) {
            return;
        }

        $sumCell = $lastCol . ($dataRows + 2);
        $sheet->setCellValue($sumCell, $label);
        $sheet->getStyle($sumCell)->getFont()->setBold(true);

        $firstCell = $lastCol . '2';
        $lastData  = $lastCol . ($dataRows + 1);
        $sheet->setCellValue($sumCell, '=SUM(' . $firstCell . ':' . $lastData . ')');
    }
}