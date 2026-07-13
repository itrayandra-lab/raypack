<?php

namespace App\Exports;

use App\Models\Brand;
use App\Models\Customer;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SampleRequestMarketingExport
{
    public function download($requests, $customerId, $brandId, $dateFrom, $dateTo)
    {
        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Sample Request');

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
            'new' => 'Baru',
            'pending' => 'Review',
            'release' => 'Disetujui',
            'reject' => 'Ditolak',
            'cancel' => 'Dibatalkan',
            'hold' => 'Hold',
        ];

        $hdrCols = [
            'No', 'No Request', 'Customer', 'Brand', 'Nama Produk', 'Kategori',
            'Tipe Request', 'Tujuan Produk', 'Target Price', 'Distribution Channel',
            'Launching Schedule', 'Jenis Kulit', 'Aplikasi Produk', 'Claim',
            'Cara Pakai', 'Warna', 'Fragrance', 'Formulasi', 'Netto',
            'Satuan Netto', 'Active Ingredients', 'Benchmark', 'Request Source',
            'Status', 'Dibuat Oleh', 'Tanggal Dibuat',
        ];

        foreach ($hdrCols as $i => $title) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $hs->setCellValue($col . '1', $title);
            $hs->getStyle($col . '1')->applyFromArray($styles['header']);
        }

        $hs->freezePane('A2');

        $row = 2;
        $no = 1;

        foreach ($requests as $req) {
            $useAlt = ($row % 2 == 0);

            $data = [
                $no++,
                $req->no_request ?? '-',
                optional($req->customer)->nama_customer ?? '-',
                optional($req->brand)->brand_name ?? '-',
                $req->product_name ?? '-',
                optional($req->category)->category_name ?? '-',
                $req->type_request ?? '-',
                $req->product_purpose ?? '-',
                $req->target_price ? 'Rp ' . number_format($req->target_price, 0, ',', '.') : '-',
                $req->distribution_channel ?? '-',
                $req->launching_schedule ? $req->launching_schedule->format('d/m/Y') : '-',
                $req->skin_type ?? '-',
                $req->product_application ?? '-',
                $req->claim ?? '-',
                $req->how_to_use ?? '-',
                $req->color ?? '-',
                $req->fragrance ?? '-',
                $req->formulation ?? '-',
                $req->netto_value ? (float) $req->netto_value : '-',
                optional($req->nettoUom)->symbol ?? '-',
                $req->active_ingredients ?? '-',
                $req->benchmark ?? '-',
                $req->request_source ?? '-',
                $statusLabels[$req->status] ?? $req->status,
                optional($req->creator)->name ?? '-',
                $req->created_at ? $req->created_at->format('d/m/Y H:i') : '-',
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

        // filename
        $filenameParts = ['sample_request'];

        if ($customerId) {
            $customer = Customer::find($customerId);
            if ($customer) {
                $filenameParts[] = strtolower(str_replace([' ', '/', '\\'], '_', $customer->nama_customer));
            }
        }

        if ($brandId) {
            $brand = Brand::find($brandId);
            if ($brand) {
                $filenameParts[] = strtolower(str_replace([' ', '/', '\\'], '_', $brand->brand_name));
            }
        }

        $months = ['', 'januari', 'februari', 'maret', 'april', 'mei', 'juni', 'juli', 'agustus', 'september', 'oktober', 'november', 'desember'];

        if ($dateFrom) {
            $d = (int) date('j', strtotime($dateFrom));
            $m = (int) date('n', strtotime($dateFrom));
            $y = date('Y', strtotime($dateFrom));
            $filenameParts[] = $d . '_' . $months[$m] . '_' . $y;
        }

        if ($dateTo && $dateTo !== $dateFrom) {
            $d = (int) date('j', strtotime($dateTo));
            $m = (int) date('n', strtotime($dateTo));
            $y = date('Y', strtotime($dateTo));
            $lastKey = count($filenameParts) - 1;
            $filenameParts[$lastKey] .= '-' . $d . '_' . $months[$m] . '_' . $y;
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
