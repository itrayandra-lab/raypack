<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FeedbackReportExport
{
    private function statusText($item)
    {
        $labels = ['pending' => 'Menunggu', 'received' => 'Diterima', 'revision' => 'Revisi', 'cancelled' => 'Ditolak'];
        $text = $labels[$item->status_item] ?? $item->status_item;

        if ($item->status_item === 'revision' && $item->formula_id) {
            $rev = \App\Models\FeedbackRevision::where('feedback_item_id', $item->id)
                ->where('original_formula_id', $item->formula_id)
                ->with('revisionFormula')
                ->first();
            if ($rev && $rev->revisionFormula) {
                $rf = $rev->revisionFormula;
                if ($rf->status === 'release') {
                    $text .= ' - Sudah Selesai';
                } elseif ($rf->status === 'checking') {
                    $text .= ' - Sedang Dicek';
                } else {
                    $text .= ' - Sedang Dikerjakan';
                }
                $text .= ' (' . $rf->formula_no . ')';
            }
        }

        return $text;
    }

    public function download($items, $dateFrom, $dateTo)
    {
        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Feedback Sample');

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
            'No', 'SJ No', 'Tanggal Kirim', 'Customer', 'Pengirim',
            'No Formula', 'Nama Produk', 'Qty Kirim', 'Netto', 'Satuan',
            'Status', 'Catatan Feedback', 'Tgl Feedback', 'Feedback Oleh',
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

            $notesText = '';
            if ($item->feedback_notes) {
                $notes = json_decode($item->feedback_notes, true);
                if (is_array($notes)) {
                    $parts = [];
                    foreach ($notes as $entry) {
                        $name = $entry['name'] ?? ('User #' . ($entry['by'] ?? ''));
                        $at = isset($entry['at']) ? date('d/m/Y H:i', strtotime($entry['at'])) : '';
                        $note = $entry['note'] ?? '';
                        $parts[] = "[{$name} - {$at}] {$note}";
                    }
                    $notesText = implode("\n", $parts);
                }
            }

            $netto = $item->netto_custom == floor($item->netto_custom)
                ? number_format($item->netto_custom, 0)
                : number_format($item->netto_custom, 2);

            $data = [
                $no++,
                $item->delivery->sj_no ?? '-',
                $item->delivery->delivery_date?->format('d/m/Y') ?? '-',
                $item->delivery->customer->full_name ?? '-',
                $item->delivery->sender->name ?? '-',
                $item->formula->formula_no ?? '-',
                $item->formula->product_name ?? '-',
                $item->qty_send,
                $netto,
                $item->unit->symbol ?? '-',
                $this->statusText($item),
                $notesText,
                $item->feedback_date?->format('d/m/Y H:i') ?? '-',
                $item->feedbackBy->name ?? '-',
            ];

            foreach ($data as $j => $val) {
                $col = Coordinate::stringFromColumnIndex($j + 1);
                $cell = $col . $row;
                $hs->setCellValue($cell, $val);
                $hs->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
            }

            $hs->getStyle('K' . $row)->getAlignment()->setWrapText(true);
            $hs->getStyle('L' . $row)->getAlignment()->setWrapText(true);

            $row++;
        }

        foreach (range(1, count($hdrCols)) as $ci) {
            $hs->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }
        $hs->getColumnDimension('K')->setWidth(30);
        $hs->getColumnDimension('L')->setWidth(50);

        $hs->setAutoFilter('A1:' . Coordinate::stringFromColumnIndex(count($hdrCols)) . '1');

        $filenameParts = ['feedback_sample_report'];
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
