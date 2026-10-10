<?php

namespace App\Fpdf;

use App\Models\Receipt;
use Codedge\Fpdf\Fpdf\Fpdf;

class ReceiptPrintFpdf extends Fpdf
{
    protected $receipt;
    protected $ttd;
    protected $pageWidth = 297; // A4 landscape width (mm)
    protected $pageHeight = 150; // custom height 150mm (receipt style)
    protected $lm = 15;
    protected $rm = 15;
    protected $tm = 8;
    protected $bm = 8;
    protected $printW;
    protected $supplier;
    protected $invoice;
    protected $company;
    protected $bgPath;
    protected $headerLogoPath;
    protected $qrLogoPath;

    public function __construct(Receipt $receipt, $ttd = true)
    {
        parent::__construct('L', 'mm', [$this->pageWidth, $this->pageHeight]);
        $this->receipt = $receipt->loadMissing([
            'invoice.po.supplier', 
            'invoice.po.customer', 
            'invoice.company', 
            'supplier', 
            'paymentLog'
        ]);
        $this->ttd = $ttd;
        $this->supplier = $this->receipt->supplier ?? $this->receipt->invoice->po->supplier ?? null;
        $this->invoice = $this->receipt->invoice;
        $this->company = $this->receipt->invoice->company ?? null;

        $this->SetMargins($this->lm, $this->tm, $this->rm);
        $this->SetAutoPageBreak(true, $this->bm);
        $this->AliasNbPages();
        $this->printW = $this->pageWidth - $this->lm - $this->rm;

        // Add Parisienne font for terbilang
        $this->AddFont('Parisienne', '', 'Parisienne-Regular.php');

        // Resolve paths
        $this->bgPath = $this->resolveBgPath();
        $this->headerLogoPath = $this->resolveHeaderLogoPath();
        $this->qrLogoPath = $this->resolveQrLogoPath();

        // Company colors for highlights
        $this->companyColor = $this->parseCompanyColor();
        $this->companyColorLight = $this->lightenColor($this->companyColor, 0.75); // 75% lighter
        $this->companyColorLighter = $this->lightenColor($this->companyColor, 0.85); // 85% lighter
    }

    protected function parseCompanyColor(): array
    {
        $hex = $this->company?->color ?? '#005496';
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    protected function lightenColor(array $rgb, float $factor): array
    {
        return [
            (int) ($rgb[0] + (255 - $rgb[0]) * $factor),
            (int) ($rgb[1] + (255 - $rgb[1]) * $factor),
            (int) ($rgb[2] + (255 - $rgb[2]) * $factor),
        ];
    }

    public function build()
    {
        $this->AddPage();

        // Background image
        if ($this->bgPath && file_exists($this->bgPath)) {
            $this->Image($this->bgPath, 0, 0, $this->pageWidth, $this->pageHeight);
        }

        $y = $this->tm;

        // Header row: logo left, receipt no/date right
        $y = $this->drawHeader($y);

        // Title "Kuitansi" - larger
        $this->SetFont('Helvetica', 'B', 20);
        $this->SetTextColor(34, 34, 34);
        $this->SetXY($this->lm, $y + 3);
        $this->Cell($this->printW * 0.75, 11, 'Kuitansi', 0, 1, 'L');
        $y = $this->GetY();

        // Body: left details, right signature
        $y = $this->drawBody($y);

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        $no = str_replace('/', '_', $this->receipt->receipt_no);
        return 'Kuitansi_' . $no . '.pdf';
    }

    protected function drawHeader($y)
    {
        $leftW = $this->printW * 0.75;
        $rightW = $this->printW * 0.22;

        // Left: supplier logo - smaller
        if ($this->headerLogoPath && file_exists($this->headerLogoPath)) {
            $this->Image($this->headerLogoPath, $this->lm, $y, 0, 20);
        }

        // Right: receipt no & date
        $xRight = $this->lm + $leftW + 16;
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(51, 51, 51);
        
        $this->SetXY($xRight, $y);
        $this->Cell(30, 5, 'No Kuitansi', 0, 0, 'L');
        $this->Cell(4, 5, ':', 0, 0, 'C');
        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell($rightW - 34, 5, $this->receipt->receipt_no, 0, 1, 'L');

        $this->SetXY($xRight, $this->GetY());
        $this->SetFont('Helvetica', '', 9);
        $this->Cell(30, 5, 'Tanggal', 0, 0, 'L');
        $this->Cell(4, 5, ':', 0, 0, 'C');
        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell($rightW - 34, 5, \Carbon\Carbon::parse($this->receipt->issued_date)->format('d-m-Y'), 0, 1, 'L');

        return max($y + 25, $this->GetY());
    }

    protected function drawBody($y)
    {
        $leftW = $this->printW * 0.75;
        $rightW = $this->printW * 0.22;
        $gap = 12;
        $xLeft = $this->lm;
        $xRight = $this->lm + $leftW + $gap;

        // Vertical separator line from "Telah diterima dari" to bottom
        $sepYStart = $y;
        $sepX = $xRight - $gap / 2;

        // LEFT SIDE
        $this->SetXY($xLeft, $y);

        // Details rows - more compact
        $rows = [
            ['Telah diterima dari', $this->receipt->received_from, true],
            ['No. Invoice / PO', ($this->invoice->invoice_no ?? '-') . '  /  ' . ($this->invoice->po->po_number ?? $this->invoice->po->so_number ?? '-'), false],
            ['Untuk Pembayaran', $this->receipt->for_payment ?: '-', false],
        ];

$this->SetFont('Helvetica', '', 11);
        $this->SetTextColor(51, 51, 51);

        foreach ($rows as $i => $row) {
            [$label, $value, $boldValue] = $row;
            
            $this->SetXY($xLeft, $this->GetY());
            $yBefore = $this->GetY();
            $this->SetFont('Helvetica', '', 11);
            $this->Cell(42, 7.5, $label, 0, 0, 'L');
            $this->Cell(4, 7.5, ':', 0, 0, 'C');
            $xVal = $this->GetX();
            $this->SetFont($boldValue ? 'Helvetica' : 'Helvetica', $boldValue ? 'B' : '', $boldValue ? 12 : 11);
            $this->MultiCell($leftW - 46, 7.5, $value, 0, 'L');
            $yAfter = $this->GetY();
            $this->drawDottedLine($xVal, $yAfter - 1, $leftW - 46);
            
            // Add extra spacing between rows
            if ($i < count($rows) - 1) {
                $this->SetY($this->GetY() + 4);
            }
        }

        // Jumlah
        $this->SetXY($xLeft, $this->GetY() + 5);
        $this->SetFont('Helvetica', '', 11);
        $this->Cell(42, 9, 'Jumlah', 0, 0, 'L');
        $this->Cell(4, 9, ':', 0, 0, 'C');
        $xVal = $this->GetX();
        $yVal = $this->GetY();
        $this->SetFont('Helvetica', 'B', 15);
        $this->SetTextColor(17, 17, 17);
        $amountStr = 'Rp ' . number_format((float)$this->receipt->amount, 0, ',', '.');
        
        // Simple highlight: light background only (no border)
        $strW = $this->GetStringWidth($amountStr);
        $padX = 6;
        $boxW = $strW + $padX * 2;
        $boxH = 9;
        $boxX = $xVal;
        $boxY = $yVal;
        
        // Company color background (lightened)
        $this->SetFillColor(...$this->companyColorLighter);
        $this->Rect($boxX, $boxY, $boxW, $boxH, 'F');
        
        // Text inside
        $this->SetXY($boxX + $padX, $boxY + 2);
        $this->Cell($strW, 5, $amountStr, 0, 1, 'L');
        
        $this->SetY($boxY + $boxH + 3);

        // Terbilang
        $this->SetXY($xLeft, $this->GetY() + 4);
        $this->SetFont('Helvetica', '', 9.5);
        $this->SetTextColor(51, 51, 51);
        $this->Cell(42, 7, 'Terbilang', 0, 0, 'L');
        $this->Cell(4, 7, ':', 0, 0, 'C');
        $xVal = $this->GetX();
        $yVal = $this->GetY();
        $terbilangStr = $this->receipt->terbilang;
        
        // Full width highlight for terbilang
        $boxW = $leftW - 46;
        $boxH = 14;
        $boxX = $xVal;
        $boxY = $yVal - 1;
        
        $this->SetFillColor(...$this->companyColorLighter);
        $this->Rect($boxX, $boxY, $boxW, $boxH, 'F');
        
        // Company color left accent line (full height of highlight box)
        $this->SetDrawColor(...$this->companyColor);
        $this->SetLineWidth(0.6);
        $this->Line($boxX, $boxY, $boxX, $boxY + $boxH);
        
        // Terbilang - auto-fit to one line
        $maxFontSize = 18;
        $minFontSize = 9;
        $textWidth = $boxW - 8;
        $fontSize = $maxFontSize;
        
        while ($fontSize >= $minFontSize) {
            $this->SetFont('Parisienne', '', $fontSize);
            $strW = $this->GetStringWidth($terbilangStr);
            if ($strW <= $textWidth) {
                break;
            }
            $fontSize--;
        }
        
        $this->SetFont('Parisienne', '', $fontSize);
        $this->SetTextColor(51, 51, 51);
        $this->SetXY($boxX + 4, $boxY + 3);
        $this->Cell($textWidth, 7, $terbilangStr, 0, 1, 'L');
        
        $this->SetY($boxY + $boxH + 2);

        // Note
        $this->SetXY($xLeft, $this->GetY() + 3);
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(85, 85, 85);
        $this->MultiCell($leftW, 5, "Terima kasih atas pembayaran Anda.\nMohon simpan kuitansi ini sebagai bukti pembayaran.", 0, 'L');

        $yLeftEnd = $this->GetY();

        // RIGHT SIDE - Signature & QR
        $yRight = $sepYStart;
        $this->SetXY($xRight, $yRight);
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(51, 51, 51);
        $this->Cell($rightW, 5, 'Hormat Kami,', 0, 1, 'C');

        $supplierName = $this->supplier?->full_name ?? $this->supplier?->supplier_name ?? 'Supplier';
        $this->SetXY($xRight, $this->GetY() + 1);
        $this->SetFont('Helvetica', 'B', 10);
        $this->SetTextColor(17, 17, 17);
        $this->Cell($rightW, 5, $supplierName, 0, 1, 'C');

        // QR Code only if TTD enabled, else reserve same space
        if ($this->ttd) {
            // QR Code - smaller (local helper)
            $verifyUrl = url('/verify/' . $this->receipt->verify_code);
            $qrPath = qr_generate_temp_file($verifyUrl, ['size' => 200, 'ecc' => 'M', 'margin' => 5]);
            
            if ($qrPath && file_exists($qrPath)) {
                $qrX = $xRight + ($rightW - 32) / 2;
                $this->Image($qrPath, $qrX, $this->GetY() + 4, 32, 32);
                $this->SetY($this->GetY() + 40);
                @unlink($qrPath);
            } else {
                $this->SetY($this->GetY() + 40); // Reserve space
            }
        } else {
            $this->SetY($this->GetY() + 40); // Reserve same space when TTD disabled
        }

        // Verify code (always show)
        $this->SetXY($xRight, $this->GetY() + 1);
        $this->SetFont('Helvetica', '', 6.5);
        $this->SetTextColor(107, 125, 143);
        $this->MultiCell($rightW, 3.5, $this->receipt->verify_code, 0, 'C');

        // Signed by
        $this->SetXY($xRight, $this->GetY() + 1);
        $this->SetFont('Helvetica', 'U', 9.5);
        $this->SetTextColor(51, 51, 51);
        $this->Cell($rightW, 5, $this->receipt->signed_by ?? '-', 0, 1, 'C');

        $yRightEnd = $this->GetY();

        // Draw vertical separator line
        $yEnd = max($yLeftEnd, $yRightEnd);
        $this->SetDrawColor(187, 187, 187);
        $this->SetLineWidth(0.5);
        $this->Line($sepX, $sepYStart, $sepX, $yEnd + 5);

        return $yEnd;
    }

    protected function resolveBgPath()
    {
        $supCode = strtoupper(trim($this->supplier->supplier_code ?? ''));
        $supName = strtolower(trim(($this->supplier->prefix ? $this->supplier->prefix . ' ' : '') . ($this->supplier->supplier_name ?? '')));
        
        if ($supCode === 'DIA' || str_contains($supName, 'dian indah')) {
            $candidates = ['assets/bg-kwitansi-dia.png', 'assets/bg-kuitansi-dia.png'];
        } elseif ($supCode === 'LCA' || str_contains($supName, 'lunaray')) {
            $candidates = ['assets/bg-kuitansi-lca.png', 'assets/bg-kwitansi-lca.png', 'assets/bg-kuwitansi.png'];
        } else {
            $candidates = ['assets/bg-kuwitansi.png'];
        }

        foreach ($candidates as $c) {
            $path = public_path($c);
            if (file_exists($path)) return $path;
        }
        return public_path('assets/bg-kuwitansi.png');
    }

    protected function resolveHeaderLogoPath()
    {
        // Logo mengikuti perusahaan (tabel company) yang code-nya cocok
        // dengan code supplier pada kuitansi.
        $companyLogo = $this->resolveCompanyLogoBySupplier();
        if ($companyLogo) {
            return $companyLogo;
        }

        $supCode = strtoupper(trim($this->supplier->supplier_code ?? ''));
        $supName = strtolower(trim(($this->supplier->prefix ? $this->supplier->prefix . ' ' : '') . ($this->supplier->supplier_name ?? '')));

        if ($supCode === 'DIA' || str_contains($supName, 'dian indah')) {
            $candidates = ['assets/logo-dia-header.png', 'assets/logo-dia.png'];
        } elseif ($supCode === 'LCA' || str_contains($supName, 'lunaray')) {
            $candidates = ['assets/logo-lca-header.png', 'assets/logo-lca.png'];
        } else {
            $candidates = [];
        }

        foreach ($candidates as $c) {
            $path = public_path($c);
            if (file_exists($path)) return $path;
        }

        // Fallback to supplier logo or company logo
        if ($this->supplier) {
            foreach (['logo_path', 'logo', 'logo_url'] as $col) {
                if (isset($this->supplier->getAttributes()[$col]) && $this->supplier->getAttributes()[$col]) {
                    $candidate = $this->supplier->getAttributes()[$col];
                    $path = \Storage::disk('public')->exists($candidate) 
                        ? storage_path('app/public/' . $candidate) 
                        : public_path($candidate);
                    if (file_exists($path)) return $path;
                }
            }
        }
        return public_path('assets/logo.png');
    }

    protected function resolveCompanyLogoBySupplier(): ?string
    {
        $supCode = strtoupper(trim($this->supplier->supplier_code ?? ''));
        if ($supCode === '') {
            return null;
        }

        $company = \App\Models\Company::where('code', $supCode)->first();
        if (!$company || !$company->logo_path) {
            return null;
        }

        $path = storage_path('app/public/' . ltrim(str_replace('storage/', '', $company->logo_path), '/'));
        return file_exists($path) ? $path : null;
    }

    protected function resolveQrLogoPath()
    {
        $supCode = strtoupper(trim($this->supplier->supplier_code ?? ''));
        $supName = strtolower(trim(($this->supplier->prefix ? $this->supplier->prefix . ' ' : '') . ($this->supplier->supplier_name ?? '')));

        if ($supCode === 'DIA' || str_contains($supName, 'dian indah')) {
            $candidates = ['assets/logo-qr-dia.png', 'assets/logo-dia.png'];
        } elseif ($supCode === 'LCA' || str_contains($supName, 'lunaray')) {
            $candidates = ['assets/logo-qr-lca.png', 'assets/logo-lca.png'];
        } else {
            return null;
        }

        foreach ($candidates as $c) {
            $path = public_path($c);
            if (file_exists($path)) return $path;
        }
        return null;
    }

    protected function RoundedRect($x, $y, $w, $h, $r, $style = '')
    {
        $k = $this->k;
        $hp = $this->h;
        if ($style == 'F') {
            $op = 'f';
        } elseif ($style == 'FD' || $style == 'DF') {
            $op = 'B';
        } else {
            $op = 'S';
        }
        $MyArc = 4 / 3 * (sqrt(2) - 1);
        $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
        $xc = $x + $w - $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', 
            ($xc + $r * $MyArc) * $k, ($hp - $yc) * $k,
            ($xc + $r) * $k, ($hp - ($yc - $r * $MyArc)) * $k,
            ($xc + $r) * $k, ($hp - ($yc - $r)) * $k));
        $xc = $x + $w - $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', 
            ($xc + $r) * $k, ($hp - ($yc - $r * $MyArc)) * $k,
            ($xc + $r * $MyArc) * $k, ($hp - ($yc - $r)) * $k,
            $xc * $k, ($hp - ($yc - $r)) * $k));
        $xc = $x + $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', 
            ($xc - $r * $MyArc) * $k, ($hp - ($yc - $r)) * $k,
            ($xc - $r) * $k, ($hp - ($yc - $r * $MyArc)) * $k,
            ($xc - $r) * $k, ($hp - $yc) * $k));
        $xc = $x + $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', 
            ($xc - $r) * $k, ($hp - ($yc + $r * $MyArc)) * $k,
            ($xc - $r * $MyArc) * $k, ($hp - ($yc + $r)) * $k,
            $xc * $k, ($hp - ($yc + $r)) * $k));
        $this->_out($op);
    }

    protected function drawDottedLine($x, $y, $width)
    {
        $this->SetDrawColor(180, 180, 180); // lighter gray #b4b4b4
        $this->SetLineWidth(0.2);
        $dash = 0.8;
        $gap = 2.5;
        $xEnd = $x + $width;
        for ($i = $x; $i < $xEnd; $i += $dash + $gap) {
            $this->Line($i, $y, min($i + $dash, $xEnd), $y);
        }
    }
}