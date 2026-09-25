<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrasiReportExport
{
    private const STATUS_LABELS = [
        'pending'           => 'Belum Diproses',
        'SUBMITTED_REG'     => 'Proses Notif',
        'PENDING_REG'       => 'Menunggu',
        'APPROVED_REG'      => 'Diterima',
        'REJECTED_REG'      => 'Ditolak',
        'REFORMULATION_REG' => 'Reformulasi',
        'INCINAME_REG'      => 'Inciname',
    ];

    public function download($items, $dateFrom, $dateTo)
    {
        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Registrasi');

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
            'No', 'No PO', 'Tanggal PO', 'No Formula', 'Nama Produk',
            'Customer', 'Brand', 'Kategori', 'Status Notifikasi', 'No BPOM', 'Dibuat Oleh',
        ];

        foreach ($hdrCols as $i => $title) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $hs->setCellValue($col . '1', $title);
            $hs->getStyle($col . '1')->applyFromArray($styles['header']);
        }

        $hs->freezePane('A2');

        $row = 2;
        $no = 1;

        foreach ($items as $item) {
            $useAlt = ($row % 2 == 0);

            $po = $item->purchaseOrder;
            $formulaNo = $item->formula?->formula_no ?? ($item->description ?: '-');

            $productName = '-';
            if ($item->product_id && $item->product) {
                $prodDisplay = $item->product->name ?? '-';
                if ($item->product->brand) {
                    $prodDisplay = strtoupper($item->product->brand->brand_name) . ' ' . $prodDisplay;
                }
                $productName = $item->description ? $item->description . ' - ' . $prodDisplay : $prodDisplay;
            } elseif ($item->description) {
                $productName = $item->description;
            }

            $statusCode = $item->status_notif;
            if (!empty($statusCode) && $item->statusNotifAttribute) {
                $statusCode = $item->statusNotifAttribute->code;
            }
            $statusLabel = empty($statusCode)
                ? 'Belum Diproses'
                : (self::STATUS_LABELS[$statusCode] ?? $statusCode);

            $data = [
                $no++,
                $po?->po_number ?? '-',
                $po?->po_date ? $po->po_date->format('d/m/Y') : '-',
                $formulaNo,
                $productName,
                $po?->customer?->nama_customer ?? '-',
                $po?->brand?->brand_name ?? '-',
                $po?->category?->name ?? ($po?->category?->code ?? '-'),
                $statusLabel,
                empty($item->na_number) ? '-' : $item->na_number,
                $po?->creator?->name ?? '-',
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

        $filenameParts = ['registrasi_report'];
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