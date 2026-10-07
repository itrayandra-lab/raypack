<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceListExport
{
    public function download($listRows, $dateFrom, $dateTo)
    {
        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('List Invoice');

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

        $headers = ['No', 'No. Invoice', 'Tgl Invoice', 'Jatuh Tempo', 'No. PO', 'Customer', 'Tipe', 'Pembayaran', 'PPN', 'Grand Total', 'Dibayar', 'Sisa'];
        $colCount = count($headers);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        $hdrRow = 5;

        // ── Kop / header laporan ─────────────────────────────────────────────
        $hs->mergeCells('A1:' . $lastCol . '1');
        $hs->setCellValue('A1', 'PT LUNARAY BEAUTY FACTORY');
        $hs->getStyle('A1')->applyFromArray($styles['kopCompany']);
        $hs->getRowDimension(1)->setRowHeight(22);

        $hs->mergeCells('A2:' . $lastCol . '2');
        $hs->setCellValue('A2', 'REPORT LIST INVOICE');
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

        $hs->freezePane('C' . ($hdrRow + 1));

        // ── Data rows ─────────────────────────────────────────────────────────
        $row = $hdrRow + 1;
        $no = 1;

        foreach ($listRows as $r) {
            $useAlt = ($row % 2 == 0);

            $data = [
                $no++,
                $r->invoice_no ?? '-',
                $r->created_at ? $r->created_at->format('d/m/Y') : '-',
                $r->due_date ? $r->due_date->format('d/m/Y') : '-',
                $r->po_number ?? '-',
                $r->customer_name ?? '-',
                $r->type ?? '-',
                $this->paymentStatus($r),
                $this->ppnDisplay($r),
                (float) ($r->grand_total ?? 0),
                (float) ($r->total_paid ?? 0),
                $this->unpaidDisplay($r),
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

        $hs->setAutoFilter('A' . $hdrRow . ':' . $lastCol . $hdrRow);

        $filenameParts = ['invoice_list_report'];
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

    private function paymentStatus($r)
    {
        $grand = (float) ($r->grand_total ?? 0);
        $paid  = (float) ($r->total_paid ?? 0);
        $sisa  = (float) ($r->unpaid_balance ?? 0);

        if ($sisa <= 0 && $grand > 0) {
            return 'LUNAS';
        }
        if ($paid > 0) {
            return 'SEBAGIAN';
        }
        return 'BELUM BAYAR';
    }

    private function ppnDisplay($r)
    {
        $isDpProforma = ($r->type ?? null) === 'PROFORMA' && (float) ($r->dp_amount ?? 0) > 0;
        if ($isDpProforma) {
            $pct = (float) ($r->dp_percentage ?? 0);
            $dec = (floor($pct) == $pct) ? 0 : 2;
            $pctTxt = $pct > 0 ? number_format($pct, $dec, '.', ',') . '% ' : '';
            return $pctTxt . '(Rp ' . number_format((float) $r->dp_amount, 0, ',', '.') . ')';
        }

        $baseTagihan = (float) ($r->subtotal_items ?? 0) - (float) ($r->discount_amount ?? 0);
        $ppn = $r->is_ppn ? $baseTagihan * (float) $r->tax_rate_value / 100 : 0;
        return $ppn > 0 ? (float) $ppn : '-';
    }

    private function unpaidDisplay($r)
    {
        if (($r->type ?? null) === 'PROFORMA' && !empty($r->closed_at)) {
            return 'SUDAH DITAGIHKAN DI FINAL';
        }
        $sisa = (float) ($r->unpaid_balance ?? 0);
        return $sisa <= 0 ? 'LUNAS' : (float) $sisa;
    }
}