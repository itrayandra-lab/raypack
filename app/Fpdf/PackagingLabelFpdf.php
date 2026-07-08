<?php

namespace App\Fpdf;

use App\Models\Stock;
use Codedge\Fpdf\Fpdf\Fpdf;

class PackagingLabelFpdf extends Fpdf
{
    protected $stocks;
    protected $margin = 5;
    protected $pageW = 100;
    protected $pageH = 100;
    protected $usableW = 90;
    protected $usableH = 90;
    protected $labelW = 38;
    protected $logoPath;

    public function __construct($stocks)
    {
        parent::__construct('P', 'mm', [$this->pageW, $this->pageH]);
        $this->stocks = $stocks;
        $this->logoPath = public_path('assets/logo.png');
        $this->SetAutoPageBreak(false);
    }

    public function build()
    {
        foreach ($this->stocks as $stock) {
            $this->AddPage();
            $this->drawLabel($stock);
        }
        $this->Output('I', 'label-bahan-pengemas.pdf');
    }

    protected function drawLabel($stock)
    {
        $x0 = $this->margin;
        $y0 = $this->margin;

        // Header area
        $headerH = 12;

        // Logo left
        $logoW = 14;
        $logoH = 6;
        $logoX = $x0;
        $logoY = $y0 + ($headerH - $logoH) / 2;
        if (file_exists($this->logoPath)) {
            $this->Image($this->logoPath, $logoX, $logoY, $logoW, $logoH);
        }

        // Title centered (Title Case)
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetXY($x0, $y0 + 2);
        $this->Cell($this->usableW, 6, 'LABEL BAHAN PENGEMAS', 0, 2, 'C');

        // Divider line below header
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $this->Line($x0, $y0 + $headerH, $x0 + $this->usableW, $y0 + $headerH);

        // Data area
        $dataY = $y0 + $headerH + 1;

        $labelW = $this->labelW;
        $valX = $x0 + $labelW;
        $valW = $this->usableW - $labelW;
        $lineH = 5;
        $fontSize = 7;

        $fmtDate = fn($d) => $d ? $d->format('d/m/Y') : '-';

        $rows = [
            ['Nama Bahan', optional($stock->packagingType)->package_name ?? '-'],
            ['No. Batch', $stock->batch_number ?? '-'],
            ['Supplier', optional($stock->supplier)->full_name ?? '-'],
            null,
            ['Tanggal Uji Ulang', $stock->movements()->whereIn('movement_type', ['Sampling','Reject'])->orderBy('transaction_date','desc')->first()?->transaction_date?->format('d/m/Y') ?? '-'],
            ['Expire Date', $stock->expiry_date ? $stock->expiry_date->format('d/m/Y') : '-'],
            ['Jumlah diterima', ($stock->converted_qty ? fmt_qty($stock->converted_qty) : '0') . ' ' . uom_lowest_label($stock->convertedUom ?? $stock->uom)],
        ];

        foreach ($rows as $i => $row) {
            $y = $dataY + ($i * $lineH);

            if ($row === null) {
                $batch = $stock->batch_number;
                $last = strtoupper(substr($batch, -1));
                $suffixes = ['A','B','C','D','E','F','G'];

                if (in_array($last, $suffixes)) {
                    $base = substr($batch, 0, -1);
                    $total = Stock::where(function($q) use ($base, $suffixes) {
                        foreach ($suffixes as $l) {
                            $q->orWhere('batch_number', $base . $l);
                        }
                    })->count();
                    $num = array_search($last, $suffixes) + 1;
                    $wadah = $num;
                    $dari = $total ?: 1;
                } else {
                    $wadah = 1;
                    $dari = 1;
                }

                $this->SetFont('Helvetica', 'B', $fontSize);
                $this->SetXY($x0, $y);
                $this->Cell($labelW, $lineH, 'No. Wadah', 0, 0, 'L');
                $this->SetFont('Helvetica', '', $fontSize);
                $this->Cell(3, $lineH, ':', 0, 0, 'C');
                $this->Cell(10, $lineH, (string)$wadah, 0, 0, 'L');
                $this->SetFont('Helvetica', 'B', $fontSize);
                $this->Cell(12, $lineH, 'Dari', 0, 0, 'L');
                $this->SetFont('Helvetica', '', $fontSize);
                $this->Cell(3, $lineH, ':', 0, 0, 'C');
                $this->Cell(0, $lineH, (string)$dari, 0, 2, 'L');
                continue;
            }

            $this->SetFont('Helvetica', 'B', $fontSize);
            $this->SetXY($x0, $y);
            $this->Cell($labelW, $lineH, $row[0], 0, 0, 'L');
            $this->SetFont('Helvetica', '', $fontSize);
            $this->Cell(3, $lineH, ':', 0, 0, 'C');
            $this->SetX($valX + 3);
            $this->Cell($valW - 3, $lineH, $row[1], 0, 2, 'L');
        }

        // Bottom area - STATUS box
        $bottomY = $y0 + $this->usableH - 38;

        // Border box for STATUS
        $statusBoxH = $y0 + $this->usableH - $bottomY;
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.3);
        $this->Rect($x0, $bottomY, $this->usableW, $statusBoxH);

        // "STATUS" centered inside box
        $this->SetFont('Helvetica', 'B', 7);
        $this->SetXY($x0, $bottomY + 2);
        $this->Cell($this->usableW, 5, 'STATUS', 0, 1, 'C');

        // Thin border line below STATUS
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.2);
        $this->Line($x0, $bottomY + 9, $x0 + $this->usableW, $bottomY + 9);
    }
}
