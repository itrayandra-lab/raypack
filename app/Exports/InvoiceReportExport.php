<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceReportExport
{
    public function download($rekapRows, $dateFrom, $dateTo)
    {
        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Rekap Invoice');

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
            'groupHeader' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '3B6EA5']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'header' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => false],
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

        $subHeaders = ['Grand Total', 'Dibayar', 'Sisa'];

        $groups = [
            'PROFORMA' => ['count' => 'proforma_count', 'total' => 'proforma_total', 'paid' => 'proforma_paid', 'unpaid' => 'proforma_unpaid'],
            'FINAL'    => ['count' => 'final_count',    'total' => 'final_total',    'paid' => 'final_paid',    'unpaid' => 'final_unpaid'],
            'TOTAL'    => ['count' => 'total_invoice',  'total' => 'grand_total',    'paid' => 'total_paid',    'unpaid' => 'unpaid_balance'],
        ];

        $colCount = 2 + (count($groups) * count($subHeaders));
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        $groupRow = 5;
        $hdrRow   = 6;

        // ── Kop / header laporan ─────────────────────────────────────────────
        $hs->mergeCells('A1:' . $lastCol . '1');
        $hs->setCellValue('A1', 'PT LUNARAY BEAUTY FACTORY');
        $hs->getStyle('A1')->applyFromArray($styles['kopCompany']);
        $hs->getRowDimension(1)->setRowHeight(22);

        $hs->mergeCells('A2:' . $lastCol . '2');
        $hs->setCellValue('A2', 'REKAP INVOICE PER CUSTOMER');
        $hs->getStyle('A2')->applyFromArray($styles['kopTitle']);
        $hs->getRowDimension(2)->setRowHeight(20);

        $hs->mergeCells('A3:' . $lastCol . '3');
        $period = 'Periode: ';
        if ($dateFrom) {
            $period .= date('d/m/Y', strtotime($dateFrom));
        }
        if ($dateTo) {
            $period .= ' s/d ' . date('d/m/Y', strtotime($dateTo));
        }
        $period .= '    |    Tanggal Cetak: ' . date('d/m/Y H:i');
        $hs->setCellValue('A3', $period);
        $hs->getStyle('A3')->applyFromArray($styles['kopInfo']);
        $hs->getRowDimension(3)->setRowHeight(16);

        // ── Group header (PROFORMA / FINAL / TOTAL) ──────────────────────────
        $hs->setCellValue('A' . $groupRow, 'No');
        $hs->setCellValue('B' . $groupRow, 'Customer');
        $hs->getStyle('A' . $groupRow)->applyFromArray($styles['groupHeader']);
        $hs->getStyle('B' . $groupRow)->applyFromArray($styles['groupHeader']);

        $colIdx = 3;
        foreach (array_keys($groups) as $label) {
            $startCol = Coordinate::stringFromColumnIndex($colIdx);
            $endCol   = Coordinate::stringFromColumnIndex($colIdx + count($subHeaders) - 1);
            $hs->mergeCells($startCol . $groupRow . ':' . $endCol . $groupRow);
            $hs->setCellValue($startCol . $groupRow, $label);
            $hs->getStyle($startCol . $groupRow . ':' . $endCol . $groupRow)->applyFromArray($styles['groupHeader']);
            $colIdx += count($subHeaders);
        }

        // ── Sub header (Jml / Grand Total / Dibayar / Sisa) ──────────────────
        $colIdx = 1;
        foreach (['No', 'Customer'] as $title) {
            $cell = Coordinate::stringFromColumnIndex($colIdx) . $hdrRow;
            $hs->setCellValue($cell, $title);
            $hs->getStyle($cell)->applyFromArray($styles['header']);
            $colIdx++;
        }
        foreach ($groups as $g) {
            foreach ($subHeaders as $sub) {
                $cell = Coordinate::stringFromColumnIndex($colIdx) . $hdrRow;
                $hs->setCellValue($cell, $sub);
                $hs->getStyle($cell)->applyFromArray($styles['header']);
                $colIdx++;
            }
        }

        $hs->freezePane('C' . ($hdrRow + 1));

        // ── Data rows ─────────────────────────────────────────────────────────
        $row = $hdrRow + 1;
        $no = 1;

        foreach ($rekapRows as $r) {
            $useAlt = ($row % 2 == 0);

            $data = [$no++, $r->customer_name ?? '-'];
            foreach ($groups as $g) {
                $data[] = (float) ($r->{$g['total']} ?? 0);
                $data[] = (float) ($r->{$g['paid']} ?? 0);
                $data[] = (float) ($r->{$g['unpaid']} ?? 0);
            }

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

        $hs->setAutoFilter('A' . $hdrRow . ':' . $lastCol . $hdrRow);

        $filenameParts = ['invoice_rekap_report'];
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
}