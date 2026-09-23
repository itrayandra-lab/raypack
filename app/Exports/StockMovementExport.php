<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockMovementExport
{
    public function download($movements, $stock)
    {
        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Riwayat Pergerakan Stok');

        $styles = [
            'kopCompany' => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1F4E79']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ],
            'kopTitle' => [
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '333333']],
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
            'infoLabel' => [
                'font' => ['bold' => true, 'size' => 10],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'infoValue' => [
                'font' => ['size' => 10],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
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

        $headers = ['No', 'Tanggal', 'Jenis Movement', 'Qty Perubahan', 'Sisa', 'No. Referensi', 'Catatan'];
        $colCount = count($headers);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        // ── Kop / identitas stok ─────────────────────────────────────────────
        $hs->mergeCells('A1:' . $lastCol . '1');
        $hs->setCellValue('A1', $stock->batch_number ?? 'RIWAYAT PERGERAKAN STOK');
        $hs->getStyle('A1')->applyFromArray($styles['kopCompany']);
        $hs->getRowDimension(1)->setRowHeight(22);

        $hs->mergeCells('A2:' . $lastCol . '2');
        $hs->setCellValue('A2', 'RIWAYAT PERGERAKAN STOK');
        $hs->getStyle('A2')->applyFromArray($styles['kopTitle']);
        $hs->getRowDimension(2)->setRowHeight(20);

        $hs->mergeCells('A3:' . $lastCol . '3');
        $hs->setCellValue('A3', 'Tanggal Cetak: ' . date('d/m/Y H:i'));
        $hs->getStyle('A3')->applyFromArray($styles['kopInfo']);
        $hs->getRowDimension(3)->setRowHeight(16);

        $infoRows = [
            'Batch Number' => $stock->batch_number ?? '-',
            'Nama Item' => optional($stock->item)->ingredient_name ?? '-',
            'Kategori Item' => $stock->item_category ?? '-',
            'Supplier' => optional($stock->supplier)->supplier_name ?? optional($stock->supplier)->full_name ?? '-',
            'Lokasi Gudang' => optional($stock->warehouse)->wh_name ?? '-',
            'Satuan' => uom_lowest_label($stock->uom) ?: ($stock->uom_name ?? '-'),
            'Qty Total' => fmt_qty($stock->qty_total),
            'Qty Tersedia' => fmt_qty($stock->qty_available),
        ];

        $infoRow = 4;
        foreach ($infoRows as $label => $value) {
            $hs->setCellValue('A' . $infoRow, $label);
            $hs->mergeCells('B' . $infoRow . ':' . $lastCol . $infoRow);
            $hs->setCellValue('B' . $infoRow, $value);
            $hs->getStyle('A' . $infoRow)->applyFromArray($styles['infoLabel']);
            $hs->getStyle('B' . $infoRow . ':' . $lastCol . $infoRow)->applyFromArray($styles['infoValue']);
            $infoRow++;
        }

        $hdrRow = $infoRow;

        foreach ($headers as $i => $title) {
            $cell = Coordinate::stringFromColumnIndex($i + 1) . $hdrRow;
            $hs->setCellValue($cell, $title);
            $hs->getStyle($cell)->applyFromArray($styles['header']);
        }

        $hs->freezePane('A' . ($hdrRow + 1));

        $row = $hdrRow + 1;
        $no = 1;
        $runningBalance = (float) $stock->qty_available;

        foreach ($movements as $mv) {
            $useAlt = ($row % 2 == 0);
            $sisaSetelah = $runningBalance;
            $runningBalance = $runningBalance - (float) $mv->qty_change;

            $data = [
                $no++,
                $mv->transaction_date ? \Carbon\Carbon::parse($mv->transaction_date)->format('d/m/Y') : '-',
                $mv->movement_type ?? '-',
                $mv->qty_change,
                $sisaSetelah,
                $mv->reference_no ?? '-',
                $mv->notes ?? '-',
            ];

            foreach ($data as $j => $val) {
                $col = Coordinate::stringFromColumnIndex($j + 1);
                $cell = $col . $row;
                $hs->setCellValue($cell, $val);
                $hs->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
            }

            $row++;
        }

        foreach (range(1, $colCount) as $ci) {
            $hs->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }

        $hs->setAutoFilter('A' . $hdrRow . ':' . Coordinate::stringFromColumnIndex($colCount) . $hdrRow);

        $batch = preg_replace('/[^A-Za-z0-9._-]/', '_', $stock->batch_number ?? '');
        $filename = 'riwayat_pergerakan_stok_' . $batch . '_' . date('Y-m-d_His') . '.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}