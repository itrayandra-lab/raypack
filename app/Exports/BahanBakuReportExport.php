<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BahanBakuReportExport
{
    public function download($rows, string $type, array $filters = [])
    {
        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Report Bahan Baku');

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

        $typeLabels = [
            'rekap'      => 'REKAP STOK GUDANG BB',
            'mutasi'     => 'MUTASI STOK GUDANG BB',
            'pergerakan' => 'PERGERAKAN STOK GUDANG BB',
            'opname'     => 'STOCK OPNAME GUDANG BB',
        ];
        $title = $typeLabels[$type] ?? 'REPORT BAHAN BAKU';

        $colMaps = [
            'rekap' => [
                'No', 'Batch Number', 'Nama Item', 'Kategori', 'Supplier', 'Satuan',
                'Qty Total', 'Qty Tersedia', 'Qty Reserved', 'Status QC', 'Tgl Masuk', 'Tgl Exp',
            ],
            'mutasi' => [
                'No', 'Nama Item', 'Jumlah Batch', 'Satuan', 'Saldo Awal', 'Masuk', 'Keluar', 'Saldo Akhir',
            ],
            'pergerakan' => [
                'No', 'Tanggal', 'Batch Number', 'Nama Item', 'Jenis Movement', 'Qty Perubahan', 'Sisa', 'No. Referensi', 'Catatan',
            ],
            'opname' => [
                'No', 'Batch', 'Nama Dagang', 'Supplier', 'Stok', 'Stok Real (SO)', 'Selisih', 'ED',
            ],
        ];

        $headers = $colMaps[$type] ?? $colMaps['rekap'];
        $colCount = count($headers);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        // ── Kop ────────────────────────────────────────────────────────────────
        $hs->mergeCells('A1:' . $lastCol . '1');
        $hs->setCellValue('A1', $title);
        $hs->getStyle('A1')->applyFromArray($styles['kopTitle']);
        $hs->getRowDimension(1)->setRowHeight(24);

        $hs->mergeCells('A2:' . $lastCol . '2');
        $hs->setCellValue('A2', 'Gudang Bahan Baku');
        $hs->getStyle('A2')->applyFromArray($styles['kopSub']);
        $hs->getRowDimension(2)->setRowHeight(18);

        $infoParts = ['Periode: ' . $this->periodLabel($filters)];
        if (!empty($filters['item']) && $filters['item'] !== '-') {
            $infoParts[] = 'Item: ' . $filters['item'];
        }
        if (!empty($filters['supplier']) && $filters['supplier'] !== '-') {
            $infoParts[] = 'Supplier: ' . $filters['supplier'];
        }
        if (!empty($filters['status_qc']) && $filters['status_qc'] !== 'all') {
            $infoParts[] = 'Status QC: ' . $filters['status_qc'];
        }
        if (!empty($filters['movement']) && $filters['movement'] !== 'all') {
            $infoParts[] = 'Jenis: ' . $filters['movement'];
        }
        if (!empty($filters['sort']) && $filters['sort'] !== '-') {
            $infoParts[] = 'Urutan: ' . $filters['sort'];
        }
        $infoParts[] = 'Tanggal Cetak: ' . date('d/m/Y H:i');

        $hs->mergeCells('A3:' . $lastCol . '3');
        $hs->setCellValue('A3', implode('   |   ', $infoParts));
        $hs->getStyle('A3')->applyFromArray($styles['kopInfo']);
        $hs->getRowDimension(3)->setRowHeight(16);

        $hdrRow = 5;

        foreach ($headers as $i => $titleH) {
            $cell = Coordinate::stringFromColumnIndex($i + 1) . $hdrRow;
            $hs->setCellValue($cell, $titleH);
            $hs->getStyle($cell)->applyFromArray($styles['header']);
        }

        $hs->freezePane('A' . ($hdrRow + 1));

        // ── Data ───────────────────────────────────────────────────────────────
        $row = $hdrRow + 1;
        $no = 1;

        foreach ($rows as $r) {
            $useAlt = ($row % 2 == 0);
            $data = array_values($this->mapRow($type, $r));

            foreach ($data as $j => $val) {
                // Nomor pertama selalu No
                if ($j === 0) {
                    $val = $no;
                }
                $col = Coordinate::stringFromColumnIndex($j + 1);
                $cell = $col . $row;
                if ($type === 'opname' && $col === 'G') {
                    $hs->setCellValue($cell, '=F' . $row . '-E' . $row);
                } else {
                    $hs->setCellValue($cell, $val);
                }
                $hs->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
            }
            $row++;
            $no++;
        }

        foreach (range(1, $colCount) as $ci) {
            $hs->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }

        $hs->setAutoFilter('A' . $hdrRow . ':' . $lastCol . $hdrRow);

        $filename = 'report_bahan_baku_' . $type . '_' . date('Y-m-d_His') . '.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function mapRow(string $type, array $r): array
    {
        switch ($type) {
            case 'mutasi':
                return [
                    'no'            => '',
                    'item_name'     => $r['item_name'] ?? '-',
                    'batch_count'   => $r['batch_count'] ?? 0,
                    'uom_name'      => $r['uom_name'] ?? '-',
                    'saldo_awal'    => $r['saldo_awal'] ?? '-',
                    'masuk'         => $r['masuk'] ?? '-',
                    'keluar'        => $r['keluar'] ?? '-',
                    'saldo_akhir'   => $r['saldo_akhir'] ?? '-',
                ];
            case 'pergerakan':
                return [
                    'no'            => '',
                    'tanggal'       => $r['tanggal'] ?? '-',
                    'batch_number'  => $r['batch_number'] ?? '-',
                    'item_name'     => $r['item_name'] ?? '-',
                    'movement_type' => $r['movement_type'] ?? '-',
                    'qty_change'    => $r['qty_change'] ?? '-',
                    'sisa'          => $r['sisa'] ?? '-',
                    'reference_no'  => $r['reference_no'] ?? '-',
                    'notes'         => $r['notes'] ?? '-',
                ];
            case 'opname':
                return [
                    'no'            => '',
                    'batch_number'  => $r['batch_number'] ?? '-',
                    'item_name'     => $r['item_name'] ?? '-',
                    'supplier_name' => $r['supplier_name'] ?? '-',
                    'stok'          => $r['stok'] ?? '-',
                    'stok_real'     => $r['stok_real'] ?? '',
                    'selisih'       => $r['selisih'] ?? '',
                    'ed'            => $r['ed'] ?? '-',
                ];
            default:
                return [
                    'no'            => '',
                    'batch_number'  => $r['batch_number'] ?? '-',
                    'item_name'     => $r['item_name'] ?? '-',
                    'item_category' => $r['item_category'] ?? '-',
                    'supplier_name' => $r['supplier_name'] ?? '-',
                    'uom_name'      => $r['uom_name'] ?? '-',
                    'qty_total'     => $r['qty_total'] ?? '-',
                    'qty_available' => $r['qty_available'] ?? '-',
                    'qty_reserved'  => $r['qty_reserved'] ?? '-',
                    'status_qc'     => $r['status_qc'] ?? '-',
                    'date_in'       => $r['date_in'] ?? '-',
                    'expiry_date'   => $r['expiry_date'] ?? '-',
                ];
        }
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