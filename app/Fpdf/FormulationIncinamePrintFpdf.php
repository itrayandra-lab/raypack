<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class FormulationIncinamePrintFpdf extends Fpdf
{
    protected $formula;
    protected $bpomProduct;
    protected $flatRows;

    protected $pw = 210;
    protected $lm = 15;
    protected $rm = 15;
    protected $printW;
    protected $colWidth;
    protected $cW = [8, 48, 42, 22, 35, 25];
    protected $rH = 6;
    protected $lH = 4;
    protected $lblW = 40;
    protected $colW = 3;

    public function __construct($formula, $bpomProduct, $flatRows)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->formula = $formula;
        $this->bpomProduct = $bpomProduct;
        $this->flatRows = $flatRows;
        $this->printW = $this->pw - $this->lm - $this->rm;
        $this->colWidth = ($this->printW - 5) / 2;

        $this->SetMargins($this->lm, $this->lm, $this->rm);
        $this->SetAutoPageBreak(true, 15);
        $this->AliasNbPages();
    }

    public function build()
    {
        $this->AddPage();
        $this->drawWatermark();
        $this->drawCompanyHeader();
        $this->drawLineSeparator();
        $this->drawTwoColumnInfo();
        $this->drawSpecification();
        $this->drawTable();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        return 'Breakdown_INCINAME_' . str_replace(['/', '\\', ' '], '_', $this->formula->formula_no) . '.pdf';
    }

    protected function drawWatermark()
    {
        $logoPath = public_path('assets/watermak.png');
        if (file_exists($logoPath)) {
            $logoWidth = 60;
            $logoHeight = 50;
            $watermarkX = ($this->pw - $logoWidth) / 2;
            $watermarkY = (297 - $logoHeight) / 2;
            $this->Image($logoPath, $watermarkX, $watermarkY, $logoWidth, $logoHeight);
        }
    }

    protected function drawCompanyHeader()
    {
        $startY = $this->GetY();
        $logoCompanyPath = public_path('assets/logo.png');
        if (file_exists($logoCompanyPath)) {
            $this->Image($logoCompanyPath, $this->lm, $startY, 25);
        }

        $this->SetFont('Arial', 'B', 12);
        $this->SetXY(45, $startY);
        $this->Cell(135, 6, 'Lunaray Beauty Factory', 0, 1, 'L');

        $this->SetFont('Arial', '', 8);
        $this->SetX(45);
        $alamat = 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217';
        $this->MultiCell(135, 4, $alamat, 0, 'L');

        $this->SetX(45);
        $this->Cell(135, 4, 'Telp. 0822-8959-4567 / (022) 86691991', 0, 1, 'L');

        $this->SetX(45);
        $appUrl = env('URL_PRINT', env('APP_URL', 'https://lunaray.com'));
        $this->Cell(135, 4, $appUrl, 0, 1, 'L');

        $this->Ln(3);
    }

    protected function drawLineSeparator()
    {
        $this->SetLineWidth(0.5);
        $this->Line($this->lm, $this->GetY(), $this->pw - $this->rm, $this->GetY());
        $this->Ln(3);
    }

    protected function drawTwoColumnInfo()
    {
        $formula = $this->formula;
        $bpomProduct = $this->bpomProduct;
        $startY = $this->GetY();

        $valW = $this->colWidth - $this->lblW - $this->colW;

        // Left Column
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);

        $this->SetX($this->lm);
        $this->Cell($this->lblW, 5, 'No Formulasi', 0, 0, 'L');
        $this->Cell($this->colW, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell($valW, 5, $formula->formula_no, 0, 1, 'L');

        $this->SetFont('Arial', 'B', 8);
        $this->SetX($this->lm);
        $this->Cell($this->lblW, 5, 'Merek', 0, 0, 'L');
        $this->Cell($this->colW, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell($valW, 5, $bpomProduct ? $bpomProduct->brand_name : '-', 0, 1, 'L');

        $this->SetFont('Arial', 'B', 8);
        $this->SetX($this->lm);
        $this->Cell($this->lblW, 5, 'Penamaan Notifikasi', 0, 0, 'L');
        $this->Cell($this->colW, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $penamaan = $bpomProduct ? $bpomProduct->brand_name . ' ' . $bpomProduct->product_name : '-';
        $this->MultiCell($valW, 5, $penamaan, 0, 'L');

        $this->SetFont('Arial', 'B', 8);
        $this->SetX($this->lm);
        $this->Cell($this->lblW, 5, 'Nama Produk', 0, 0, 'L');
        $this->Cell($this->colW, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->MultiCell($valW, 5, $formula->product_name ?? '-', 0, 'L');

        $this->SetFont('Arial', 'B', 8);
        $this->SetX($this->lm);
        $this->Cell($this->lblW, 5, 'Customer', 0, 0, 'L');
        $this->Cell($this->colW, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->MultiCell($valW, 5, $formula->customer ? $formula->customer->full_name : '-', 0, 'L');

        $leftEndY = $this->GetY();

        // Draw vertical separator line
        $sepX = $this->lm + $this->colWidth + 2.5;
        $this->SetLineWidth(0.3);
        $this->Line($sepX, $startY, $sepX, max($leftEndY, $startY + 25));

        // Right Column
        $rightX = $this->lm + $this->colWidth + 5;
        $spec = $formula->specification;
        $rValW = $this->colWidth - 38;

        $this->SetXY($rightX, $startY);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(35, 5, 'Netto', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $netto = rtrim(rtrim(number_format($formula->netto, 3), '0'), '.') . ' ' . $formula->unit;
        $this->Cell($rValW, 5, $netto, 0, 1, 'L');

        $this->SetX($rightX);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(35, 5, 'Tanggal', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell($rValW, 5, $formula->trial_date ? $formula->trial_date->format('d/m/Y') : '-', 0, 1, 'L');

        $this->SetX($rightX);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(35, 5, 'Percobaan', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell($rValW, 5, $formula->trial_no ?? '-', 0, 1, 'L');

        $packagingName = $spec && $spec->packagingType ? $spec->packagingType->package_name : '-';
        $this->SetX($rightX);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(35, 5, 'Kemasan', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell($rValW, 5, $packagingName, 0, 1, 'L');

        $this->SetX($rightX);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(35, 5, 'Analyst', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell($rValW, 5, auth()->user()->name ?? '-', 0, 1, 'L');

        $rightEndY = $this->GetY();

        $this->SetY(max($leftEndY, $rightEndY));
        $this->Ln(3);
    }

    protected function drawSpecification()
    {
        $formula = $this->formula;
        $spec = $formula->specification;

        $this->SetFont('Arial', 'B', 9);
        $this->Cell($this->printW, 5, 'Spesifikasi', 0, 1, 'L');
        $this->SetLineWidth(0.3);
        $this->Line($this->lm, $this->GetY(), $this->pw - $this->rm, $this->GetY());
        $this->Ln(2);

        $this->SetFont('Arial', '', 8);
        $specStartY = $this->GetY();
        $colW = $this->colWidth;
        $sepX = $this->lm + $colW + 2.5;

        // Left side
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(45, 5, 'Bentuk', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell($colW - 48, 5, $spec?->form_types ?? '-', 0, 0, 'L');

        $this->SetX($this->lm + $colW + 5);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(35, 5, 'Bau', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell($colW - 38, 5, $spec?->odor ?? '-', 0, 1, 'L');

        $this->SetFont('Arial', 'B', 8);
        $this->Cell(45, 5, 'Warna', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell($colW - 48, 5, $spec?->color ?? '-', 0, 0, 'L');

        $this->SetX($this->lm + $colW + 5);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(35, 5, 'Viscositas', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $viscosity = ($spec?->range_standard ?? '-') . ' | ' . ($spec?->range_result ?? '-');
        $this->Cell($colW - 38, 5, $viscosity, 0, 1, 'L');

        $this->SetFont('Arial', 'B', 8);
        $this->Cell(45, 5, 'PH', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $ph = ($spec?->ph_standard ?? '-') . ' | ' . ($spec?->ph_result ?? '-');
        $this->Cell($colW - 48, 5, $ph, 0, 0, 'L');

        $this->SetX($this->lm + $colW + 5);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(35, 5, 'Homogenitas', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell($colW - 38, 5, $spec?->homogeneity ?? '-', 0, 1, 'L');

        $specEndY = $this->GetY();

        $this->SetLineWidth(0.3);
        $this->Line($sepX, $specStartY, $sepX, $specEndY);
        $this->Ln(3);
    }

    protected function drawTable()
    {
        $cW = $this->cW;
        $rH = $this->rH;
        $lH = $this->lH;

        $this->drawHeader();

        $no = 1;
        foreach ($this->flatRows as $row) {
            $convFormatted = rtrim(rtrim(number_format($row['conversion'], 12, '.', ''), '0'), '.') . '%';
            if (strlen($convFormatted) > 12) {
                $convFormatted = rtrim(rtrim(number_format($row['conversion'], 6, '.', ''), '0'), '.') . '%';
            }

            $lines = max(
                $this->countLines($row['ingredient_name'], $cW[1]),
                $this->countLines($row['inci_name'], $cW[2]),
                $this->countLines($row['function_name'], $cW[4]),
                $this->countLines($row['supplier'], $cW[5])
            );
            $rowH = max($rH, $lines * $lH + 1);

            if ($this->GetY() + $rowH > 275) {
                $this->AddPage();
                $logoPath = public_path('assets/watermak.png');
                if (file_exists($logoPath)) {
                    $this->Image($logoPath, ($this->pw - 60) / 2, (297 - 50) / 2, 60, 50);
                }
                $this->drawHeader();
            }

            $x = $this->GetX();
            $y = $this->GetY();

            $this->SetXY($x, $y);
            $this->Cell($cW[0], $rowH, $no++, 1, 0, 'C');

            $this->SetXY($x + $cW[0], $y);
            $this->MultiCell($cW[1], $lH, $row['ingredient_name'], 0, 'L');
            $this->Rect($x + $cW[0], $y, $cW[1], $rowH);

            $this->SetXY($x + $cW[0] + $cW[1], $y);
            $this->MultiCell($cW[2], $lH, $row['inci_name'], 0, 'L');
            $this->Rect($x + $cW[0] + $cW[1], $y, $cW[2], $rowH);

            $this->SetXY($x + $cW[0] + $cW[1] + $cW[2], $y);
            $this->Cell($cW[3], $rowH, $convFormatted, 1, 0, 'R');

            $this->SetXY($x + $cW[0] + $cW[1] + $cW[2] + $cW[3], $y);
            $this->MultiCell($cW[4], $lH, $row['function_name'], 0, 'L');
            $this->Rect($x + $cW[0] + $cW[1] + $cW[2] + $cW[3], $y, $cW[4], $rowH);

            $this->SetXY($x + $cW[0] + $cW[1] + $cW[2] + $cW[3] + $cW[4], $y);
            $this->MultiCell($cW[5], $lH, $row['supplier'], 0, 'L');
            $this->Rect($x + $cW[0] + $cW[1] + $cW[2] + $cW[3] + $cW[4], $y, $cW[5], $rowH);

            $this->SetXY($x, $y + $rowH);
        }

        // Total row
        $totalConversion = array_sum(array_column($this->flatRows, 'conversion'));
        $totalFormatted = rtrim(rtrim(number_format($totalConversion, 6, '.', ''), '0'), '.') . '%';

        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(230, 230, 230);
        $this->Cell($cW[0] + $cW[1] + $cW[2], $rH, 'TOTAL KONVERSI', 1, 0, 'R', true);
        $this->Cell($cW[3], $rH, $totalFormatted, 1, 0, 'R', true);
        $this->Cell($cW[4] + $cW[5], $rH, '', 1, 1, 'L', true);
        $this->SetFont('Arial', '', 7);
        $this->SetFillColor(255, 255, 255);
    }

    protected function drawHeader()
    {
        $cW = $this->cW;
        $rH = $this->rH;

        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(64, 64, 64);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($cW[0], $rH, 'No', 1, 0, 'C', true);
        $this->Cell($cW[1], $rH, 'Bahan Baku', 1, 0, 'C', true);
        $this->Cell($cW[2], $rH, 'Inciname', 1, 0, 'C', true);
        $this->Cell($cW[3], $rH, '%', 1, 0, 'C', true);
        $this->Cell($cW[4], $rH, 'Fungsi', 1, 0, 'C', true);
        $this->Cell($cW[5], $rH, 'Supplier', 1, 1, 'C', true);
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(0, 0, 0);
    }

    protected function countLines(string $text, float $colW): int
    {
        $charsPerLine = max(1, (int)floor($colW / 1.85));
        $lines = 0;
        foreach (explode("\n", wordwrap($text, $charsPerLine, "\n", true)) as $line) {
            $lines++;
        }
        return max(1, $lines);
    }
}
