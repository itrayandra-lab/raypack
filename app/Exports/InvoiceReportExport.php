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
    public function download($customers, $dateFrom, $dateTo)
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

        $headers = ['No', 'Customer', 'Jumlah PO', 'Grand Total', 'Paid', 'Kurang Bayar'];
        $colCount = count($headers);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $hdrRow = 5;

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

        // ── Header kolom ─────────────────────────────────────────────────────
        foreach ($headers as $i => $title) {
            $cell = Coordinate::stringFromColumnIndex($i + 1) . $hdrRow;
            $hs->setCellValue($cell, $title);
            $hs->getStyle($cell)->applyFromArray($styles['header']);
        }

        $hs->freezePane('B' . ($hdrRow + 1));

        // ── Data rows ─────────────────────────────────────────────────────────
        $row = $hdrRow + 1;
        $no = 1;

        foreach ($customers as $c) {
            $useAlt = ($row % 2 == 0);

            $grandTotal  = (float) ($c['grand_total'] ?? 0);
            $totalPaid   = (float) ($c['total_paid'] ?? 0);
            $unpaid      = (float) ($c['unpaid_balance'] ?? 0);
            $jumlahPo    = (int) ($c['pos'] ? $c['pos']->count() : 0);

            $data = [
                $no++,
                $c['customer_name'] ?? '-',
                $jumlahPo,
                $grandTotal,
                $totalPaid,
                $unpaid > 0 ? $unpaid : 'LUNAS',
            ];

            foreach ($data as $j => $val) {
                $col = Coordinate::stringFromColumnIndex($j + 1);
                $cell = $col . $row;

                if (is_numeric($val)) {
                    $hs->setCellValue($cell, (int) round((float) $val));
                } else {
                    $hs->setCellValue($cell, $val);
                }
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