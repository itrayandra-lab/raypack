<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseOrderReportExport
{
    public function download($pos, $dateFrom, $dateTo)
    {
        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Purchase Order');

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

        $hdrCols = [
            'No', 'PO Number', 'PO Date', 'Customer', 'Brand',
            'Category', 'Status', 'Company', 'Product', 'Qty', 'UOM',
            'Price', 'Subtotal', 'PPN Status', 'PPN', 'Grand Total',
        ];

        foreach ($hdrCols as $i => $title) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $hs->setCellValue($col . '1', $title);
            $hs->getStyle($col . '1')->applyFromArray($styles['header']);
        }

        $hs->freezePane('A2');

        $row = 2;
        $no = 1;

        foreach ($pos as $po) {
            $catName = optional($po->category)->name ?? '-';
            $statusName = optional($po->statusOrder)->name ?? '-';
            $custName = optional($po->customer)->nama_customer ?? '-';
            $brandName = optional($po->brand)->brand_name ?? '-';
            $companyName = optional($po->poSource)->nama ?? '-';
            $poDate = $po->po_date ? $po->po_date->format('d/m/Y') : '-';
            $ppnStatus  = $po->tax_status ? 'PKP (11%)' : 'Non PKP';
            $ppn        = $po->tax ? (float) $po->tax : 0;
            $grandTotal = $po->grand_total ? (float) $po->grand_total : 0;

            if ($po->items->isEmpty()) {
                $useAlt = ($row % 2 == 0);
                $data = [
                    $no++, $po->po_number ?? '-', $poDate,
                    $custName, $brandName,
                    $catName, $statusName, $companyName,
                    '-', '', '', '', '',
                    $ppnStatus, $ppn, $grandTotal,
                ];
                foreach ($data as $j => $val) {
                    $col = Coordinate::stringFromColumnIndex($j + 1);
                    $cell = $col . $row;
                    $hs->setCellValue($cell, $val);
                    $hs->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
                }
                $row++;
            } else {
                foreach ($po->items as $i => $item) {
                    $useAlt = ($row % 2 == 0);
                    $prodName = optional($item->product)->name ?? $item->description ?? '-';
                    $uomName = optional($item->uom)->name ?? '-';
                    $subtotalItem = $item->qty * $item->price_per_qty;

                    $isFirstItem = ($i === 0);
                    $data = [
                        $isFirstItem ? $no++ : '',
                        $po->po_number ?? '-',
                        $poDate,
                        $custName,
                        $brandName,
                        $catName,
                        $statusName,
                        $companyName,
                        $prodName,
                        $item->qty,
                        $uomName,
                        $item->price_per_qty ? number_format($item->price_per_qty, 0) : '',
                        $subtotalItem ? number_format($subtotalItem, 0) : '',
                        $isFirstItem ? $ppnStatus : '',
                        $isFirstItem ? $ppn : '',
                        $isFirstItem ? $grandTotal : '',
                    ];

                    foreach ($data as $j => $val) {
                        $col = Coordinate::stringFromColumnIndex($j + 1);
                        $cell = $col . $row;
                        $hs->setCellValue($cell, $val);
                        $hs->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
                    }

                    $row++;
                }
            }
        }

        foreach (range(1, count($hdrCols)) as $ci) {
            $hs->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }

        $hs->setAutoFilter('A1:' . Coordinate::stringFromColumnIndex(count($hdrCols)) . '1');

        $filenameParts = ['purchase_order_report'];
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
