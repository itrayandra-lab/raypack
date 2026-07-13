<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FormulaReportExport
{
    private function fmtNum($v)
    {
        if ($v === null || $v === '') return '-';
        $v = (float) $v;
        if ($v == (int) $v) return (int) $v;
        return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
    }

    public function download($formulas, $dateFrom, $dateTo)
    {
        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Formulasi');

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

        $statusLabels = [
            'draft' => 'Draft',
            'checking' => 'Checking',
            'release' => 'Release',
            'update' => 'Update',
        ];

        $hdrCols = [
            'No', 'No Formula', 'Nama Produk', 'Customer', 'Trial Date',
            'Netto', 'Total %', 'Status', 'Dibuat Oleh', 'Tanggal Dibuat',
        ];

        foreach ($hdrCols as $i => $title) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $hs->setCellValue($col . '1', $title);
            $hs->getStyle($col . '1')->applyFromArray($styles['header']);
        }

        $hs->freezePane('A2');

        $row = 2;
        $no = 1;

        foreach ($formulas as $f) {
            $useAlt = ($row % 2 == 0);

            $data = [
                $no++,
                $f->formula_no ?? '-',
                $f->product_name ?? '-',
                optional($f->customer)->nama_customer ?? '-',
                $f->trial_date ? $f->trial_date->format('d/m/Y') : '-',
                $this->fmtNum($f->netto) . ' ' . ($f->unit ?? ''),
                $f->total_percentage !== null ? $this->fmtNum($f->total_percentage) . '%' : '-',
                $statusLabels[$f->status] ?? $f->status,
                optional($f->creator)->name ?? '-',
                $f->created_at ? $f->created_at->format('d/m/Y H:i') : '-',
            ];

            foreach ($data as $j => $val) {
                $col = Coordinate::stringFromColumnIndex($j + 1);
                $cell = $col . $row;
                $hs->setCellValue($cell, $val);
                $hs->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
            }

            $row++;
        }

        foreach (range(1, count($hdrCols)) as $ci) {
            $hs->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }

        $hs->setAutoFilter('A1:' . Coordinate::stringFromColumnIndex(count($hdrCols)) . '1');

        $filenameParts = ['formula_report'];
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
