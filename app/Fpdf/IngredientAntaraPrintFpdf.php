<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class IngredientAntaraPrintFpdf extends Fpdf
{
    protected $parentName;
    protected $masterName;
    protected $supplierName;
    protected $qtyTotal;
    protected $children;
    protected $productName;
    protected $poNumber;

    protected $margin = 10;
    protected $pageW = 210;
    protected $pageH = 297;
    protected $printableWidth = 190;

    public function __construct($parentName, $masterName, $supplierName, $qtyTotal, $children, $productName = '', $poNumber = '')
    {
        parent::__construct('P', 'mm', 'A4');
        $this->parentName = $parentName;
        $this->masterName = $masterName;
        $this->supplierName = $supplierName;
        $this->qtyTotal = (float) $qtyTotal;
        $this->children = $children;
        $this->productName = $productName;
        $this->poNumber = $poNumber;
    }

    public function build()
    {
        $this->SetMargins($this->margin, $this->margin, $this->margin);
        $this->SetAutoPageBreak(true, 20);
        $this->AliasNbPages();
        $this->AddPage();

        $this->drawWatermark();

        $startY = $this->GetY();
        $endYKiri = $this->drawCompanyHeader($startY);
        $endYKanan = $this->drawTitleBlock($startY);
        $this->SetY(max($endYKiri, $endYKanan));
        $this->Ln(3);

        $this->drawHorizontalLine(0.5);
        $this->Ln(3);

        $startY = $this->GetY();
        $endYLeft = $this->drawInfoLeft($startY);
        $endYRight = $this->drawInfoRight($startY);
        $this->SetY(max($endYLeft, $endYRight));
        $this->Ln(5);

        $this->drawTable();

        $this->Ln(10);

        $this->SetY(282);
        $this->SetFont('Arial', 'I', 7);
        $this->SetX($this->margin);
        $userName = auth()->user()->name ?? '-';
        $this->Cell(0, 4, 'Dicetak oleh: ' . $userName . ' | ' . now()->format('d/m/Y H:i'), 0, 1, 'L');

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        $safe = preg_replace('/[^A-Za-z0-9_-]/', '_', $this->masterName);
        return 'Kalkulator_Ingredient_' . $safe . '_' . date('Ymd') . '.pdf';
    }

    protected function fmt($v)
    {
        $v = (float) $v;
        if ($v == floor($v)) {
            return number_format($v, 0, ',', '.');
        }
        return rtrim(number_format($v, 3, ',', '.'), '0');
    }

    protected function fmtPct($v)
    {
        $v = (float) $v;
        $s = number_format($v, 3, ',', '.');
        $s = rtrim($s, '0');
        $s = rtrim($s, ',');
        return $s . '%';
    }

    protected function drawWatermark()
    {
        $wmPath = public_path('assets/watermak.png');
        if (file_exists($wmPath)) {
            $w = 80;
            $this->Image($wmPath, ($this->pageW - $w) / 2, ($this->pageH - 70) / 2, $w, 70);
        }
    }

    protected function drawCompanyHeader($startY)
    {
        $logoPath = public_path('assets/logo.png');
        if (file_exists($logoPath)) {
            $this->Image($logoPath, $this->margin, $startY, 30);
        }

        $this->SetFont('Arial', 'B', 11);
        $this->SetXY(45, $startY);
        $this->Cell(100, 6, 'Lunaray Beauty Factory', 0, 1, 'L');

        $this->SetFont('Arial', '', 8);
        $this->SetX(45);
        $alamat = 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217';
        $this->MultiCell(100, 4, $alamat, 0, 'L');

        $this->SetX(45);
        $this->Cell(100, 4, 'Telp. 0822-8959-4567 / (022) 86691991', 0, 1, 'L');

        return $this->GetY();
    }

    protected function drawTitleBlock($startY)
    {
        $this->SetY($startY);
        $this->SetX(105);
        $this->SetFont('Arial', 'B', 13);
        $this->Cell(95, 10, 'KALKULATOR INGREDIENT ANTARA', 0, 1, 'R');

        $this->SetX(105);
        $this->SetFont('Arial', '', 9);
        $this->Cell(95, 5, 'Perhitungan Breakdown Bahan Baku', 0, 1, 'R');

        return $this->GetY();
    }

    protected function drawHorizontalLine($width)
    {
        $this->SetLineWidth($width);
        $this->Line($this->margin, $this->GetY(), $this->pageW - $this->margin, $this->GetY());
    }

    protected function drawInfoLeft($startY)
    {
        $colW = $this->printableWidth / 2;

        $this->SetFont('Arial', 'B', 9);
        $this->SetY($startY);
        $this->Cell($colW, 6, 'Master Bahan', 0, 1, 'L');
        $this->SetFont('Arial', '', 9);
        $this->SetX($this->margin);
        $this->MultiCell($colW, 5, $this->masterName, 0, 'L');
        $this->Ln(1);

        return $this->GetY();
    }

    protected function drawInfoRight($startY)
    {
        $colWidthInfo = $this->printableWidth / 2;
        $x = $this->margin + $colWidthInfo + 5;
        $labelW = 35;
        $valW = $this->pageW - $this->margin - $x - $labelW - 3;

        $lineH = 5;

        $this->SetY($startY);
        $this->SetX($x);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($labelW, $lineH, 'Produk', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $prodText = ': ' . ($this->productName ?: '-');
        $prodLines = max(1, ceil($this->GetStringWidth($prodText) / max(5, $valW)));
        $prodHeight = $prodLines * $lineH;
        $this->SetXY($x + $labelW, $startY);
        $this->MultiCell($valW, $lineH, $prodText, 0, 'L');
        $yAfterProd = $this->GetY();

        $yNext = max($startY + $prodHeight, $yAfterProd);
        $this->SetXY($x, $yNext);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($labelW, $lineH, 'No. PO', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $this->Cell($valW, $lineH, ': ' . ($this->poNumber ?: '-'), 0, 1, 'L');

        $yNext = $this->GetY();
        $this->SetXY($x, $yNext);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($labelW, $lineH, 'Total Quantity', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $this->Cell($valW, $lineH, ': ' . $this->fmt($this->qtyTotal) . ' gr', 0, 1, 'L');

        return $this->GetY();
    }

    protected function drawTable()
    {
        $hdr = ['No', 'Nama Bahan', 'Supplier', '%', 'Kebutuhan (gr)', 'Stok (gr)', 'Status', 'Kekurangan'];
        $cw = [8, 48, 38, 10, 25, 25, 15, 21];

        $this->SetLineWidth(0.3);
        $this->Line($this->margin, $this->GetY(), $this->pageW - $this->margin, $this->GetY());

        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(230, 230, 230);
        $xh = $this->margin;
        $yh = $this->GetY();
        foreach ($hdr as $j => $h) {
            $this->SetXY($xh, $yh);
            $this->Cell($cw[$j], 7, $h, 0, 0, 'C', true);
            $xh += $cw[$j];
        }
        $this->SetY($yh + 7);

        $this->Line($this->margin, $this->GetY(), $this->pageW - $this->margin, $this->GetY());
        $this->Ln(1);

        $this->SetFont('Arial', '', 8);

        foreach ($this->children as $ri => $c) {
            $nama = $c['child_name'] ?? '-';
            $supp = $c['child_supplier'] ?? '-';
            $pct = $this->fmtPct((float) ($c['percentage'] ?? 0));
            $keb = $this->fmt($c['qty_needed']) . ' gr';
            $stok = $c['is_unlimited'] ? 'Unlimited' : $this->fmt($c['stock']) . ' gr';
            $status = $c['status'] ?? '-';
            $kur = ($c['selisih'] ?? 0) > 0 ? $this->fmt($c['selisih']) . ' gr' : '-';

            if ($this->GetY() > $this->pageH - 45) {
                $this->AddPage();
                $this->SetFont('Arial', 'B', 8);
                $this->SetFillColor(230, 230, 230);
                $xh = $this->margin;
                $yh = $this->GetY();
                foreach ($hdr as $j => $h) {
                    $this->SetXY($xh, $yh);
                    $this->Cell($cw[$j], 7, $h, 0, 0, 'C', true);
                    $xh += $cw[$j];
                }
                $this->SetY($yh + 7);
                $this->Line($this->margin, $this->GetY(), $this->pageW - $this->margin, $this->GetY());
                $this->Ln(1);
                $this->SetFont('Arial', '', 8);
            }

            $startY = $this->GetY();
            $startX = $this->margin;
            $lineH = 5;

            $namaW = $this->GetStringWidth($nama);
            $namaLines = max(1, (int) ceil($namaW / ($cw[1] - 2)));
            $namaHeight = $namaLines * $lineH;

            $suppW = $this->GetStringWidth($supp);
            $suppLines = max(1, (int) ceil($suppW / ($cw[2] - 2)));
            $suppHeight = $suppLines * $lineH;

            $cellHeight = max($namaHeight, $suppHeight, $lineH);

            $this->SetXY($startX, $startY);
            $this->Cell($cw[0], $cellHeight, (string) ($ri + 1), 0, 0, 'C');

            $this->SetFont('Arial', 'B', 8);
            $this->SetXY($startX + $cw[0], $startY);
            $this->MultiCell($cw[1], $lineH, $nama, 0, 'L');

            $this->SetFont('Arial', '', 8);
            $this->SetXY($startX + $cw[0] + $cw[1], $startY);
            $this->MultiCell($cw[2], $lineH, $supp, 0, 'L');

            $this->SetFont('Arial', '', 8);
            $this->SetXY($startX + $cw[0] + $cw[1] + $cw[2], $startY);
            $this->Cell($cw[3], $cellHeight, $pct, 0, 0, 'C');

            $this->SetXY($startX + $cw[0] + $cw[1] + $cw[2] + $cw[3], $startY);
            $this->Cell($cw[4], $cellHeight, $keb, 0, 0, 'R');

            $this->SetXY($startX + $cw[0] + $cw[1] + $cw[2] + $cw[3] + $cw[4], $startY);
            $this->Cell($cw[5], $cellHeight, $stok, 0, 0, 'R');

            $statusX = $startX + $cw[0] + $cw[1] + $cw[2] + $cw[3] + $cw[4] + $cw[5];
            $this->SetXY($statusX, $startY);
            if ($status === 'KURANG') {
                $this->SetTextColor(200, 40, 40);
                $this->SetFont('Arial', 'B', 8);
                $this->Cell($cw[6], $cellHeight, 'X', 0, 0, 'C');
            } elseif ($status === 'CUKUP') {
                $this->SetTextColor(40, 160, 40);
                $this->SetFont('zapfdingbats', '', 8);
                $this->Cell($cw[6], $cellHeight, chr(51), 0, 0, 'C');
            } else {
                $this->SetTextColor(0, 0, 0);
                $this->SetFont('Arial', '', 8);
                $this->Cell($cw[6], $cellHeight, $status, 0, 0, 'C');
            }
            $this->SetTextColor(0, 0, 0);

            $this->SetFont('Arial', '', 8);
            $this->SetXY($statusX + $cw[6], $startY);
            $this->Cell($cw[7], $cellHeight, $kur, 0, 0, 'R');

            $endY = max($this->GetY(), $startY + $cellHeight);
            $this->SetY($endY);
        }

        $this->Line($this->margin, $this->GetY(), $this->pageW - $this->margin, $this->GetY());
    }
}
