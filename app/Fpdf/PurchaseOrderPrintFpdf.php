<?php

namespace App\Fpdf;

use App\Models\PurchaseOrder;
use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;

class PurchaseOrderPrintFpdf extends Fpdf
{
    protected $po;
    protected $supplier;
    protected $customer;
    protected $company;
    protected $showPrices;
    protected $blue = [0, 84, 166];
    protected $white = [255, 255, 255];
    protected $pw = 210;
    protected $lm = 15;
    protected $rm = 15;
    protected $printW;

    public function __construct($po)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->po = $po;
        $this->supplier = $po->supplier ?? null;
        $this->customer = $po->customer ?? null;
        $this->company = $po->poSource ?? null;
        $this->showPrices = auth()->user()->can('view purchase order prices');
        $this->printW = $this->pw - $this->lm - $this->rm;
        $this->SetMargins($this->lm, $this->lm, $this->rm);
        $this->SetAutoPageBreak(true, 20);
        $this->AliasNbPages();
    }

    public function build()
    {
        $this->AddPage();

        $afterCompanyY = $this->drawHeader();
        $iy = $this->drawRightPoInfo();
        $secY = max($afterCompanyY, $iy) + 4;
        $leftColEndY = $this->drawCustomerInfo($secY);
        $rightColEndY = $this->drawSupplierInfo($secY);
        $tableY = max($leftColEndY, $rightColEndY) + 5;
        $this->SetY($tableY);

        $this->drawTable();
        $this->drawSummary();
        $this->drawFooter();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        return 'PO_' . str_replace(['/', '\\', ' '], '_', $this->po->po_number ?? $this->po->id) . '.pdf';
    }

    protected function drawHeader()
    {
        $po = $this->po;
        $halfW = $this->printW / 2 - 5;
        $rightX = $this->lm + $this->printW / 2 + 5;
        $rightW = $this->printW / 2 - 5;

        $logoPath = public_path('assets/logo.png');
        if ($this->company && $this->company->logo_path) {
            $companyLogo = storage_path('app/public/' . ltrim(str_replace('storage/', '', $this->company->logo_path), '/'));
            if (file_exists($companyLogo)) $logoPath = $companyLogo;
        }

        $infoY = $this->lm;
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($this->lm, $infoY);
        $this->Cell($halfW, 4, $this->company->nama ?? '', 0, 1, 'L');
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(60, 60, 60);
        foreach ([$this->company->phone ?? '', $this->company->email ?? ''] as $line) {
            if ($line === '') continue;
            $this->SetX($this->lm);
            $this->Cell($halfW, 3.5, $line, 0, 1, 'L');
        }
        $afterCompanyY = $this->GetY();

        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(...$this->blue);
        $this->SetXY($rightX, $this->lm);
        $this->Cell($rightW, 9, 'PURCHASE ORDER', 0, 1, 'R');

        $this->SetDrawColor(...$this->blue);
        $this->SetLineWidth(0.5);
        $this->Line($rightX, $this->lm + 9, $rightX + $rightW, $this->lm + 9);

        return $afterCompanyY;
    }

    protected function drawRightPoInfo()
    {
        $po = $this->po;
        $rightX = $this->lm + $this->printW / 2 + 5;
        $rightW = $this->printW / 2 - 5;
        $lbW = 22;

        $poInfoRows = [
            ['No PO',   $po->po_number ?? '-'],
            ['Tanggal', $po->po_date ? Carbon::parse($po->po_date)->format('d/m/Y') : '-'],
            ['Status',  $po->statusOrder?->name ?? '-'],
        ];
        $iy = $this->lm + 11;
        $this->SetTextColor(0, 0, 0);
        foreach ($poInfoRows as $r) {
            $this->SetFont('Arial', '', 7);
            $this->SetXY($rightX, $iy);
            $this->Cell($lbW, 4.5, $r[0], 0, 0, 'L');
            $this->Cell(4, 4.5, ':', 0, 0, 'C');
            $this->SetFont('Arial', 'B', 7);
            $this->Cell($rightW - $lbW - 4, 4.5, $r[1], 0, 1, 'L');
            $iy += 4.5;
        }

        return $iy;
    }

    protected function drawCustomerInfo($secY)
    {
        $colW = $this->printW / 2 - 3;
        $nameY = $secY + 4;

        $this->SetXY($this->lm, $nameY);
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);
        $custDisplayName = $this->customer
            ? ($this->customer->greeting ? $this->customer->greeting . ' ' . $this->customer->nama_customer : $this->customer->nama_customer)
            : '-';
        $this->Cell($colW, 5, $custDisplayName, 0, 1, 'L');
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(60, 60, 60);
        foreach ([$this->customer->phone ?? '', $this->customer->email ?? ''] as $line) {
            if ($line === '') continue;
            $this->SetX($this->lm);
            $this->Cell($colW, 3.5, $line, 0, 1, 'L');
        }
        if (!empty($this->customer->address ?? '')) {
            $this->SetX($this->lm);
            $this->MultiCell($colW, 3.5, $this->customer->address, 0, 'L');
        }

        return $this->GetY();
    }

    protected function drawSupplierInfo($secY)
    {
        $supX = $this->lm + $this->printW / 2 + 3;
        $supW = $this->printW / 2 - 3;
        $nameY = $secY + 4;

        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(80, 80, 80);
        $this->SetXY($supX, $secY);
        $this->Cell($supW, 4, 'Kepada :', 0, 1, 'L');

        $this->SetXY($supX, $nameY);
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);
        $supName = $this->supplier
            ? ($this->supplier->prefix ? $this->supplier->prefix . ' ' . $this->supplier->supplier_name : $this->supplier->supplier_name)
            : '-';
        $this->Cell($supW, 5, $supName, 0, 1, 'L');
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(60, 60, 60);
        $picName = $this->customer?->salesPic?->name ?? null;
        if ($picName) {
            $this->SetX($supX);
            $this->Cell($supW, 3.5, 'Attn: ' . $picName, 0, 1, 'L');
        }
        if (!empty($this->supplier->address ?? '')) {
            $this->SetX($supX);
            $this->MultiCell($supW, 3.5, $this->supplier->address, 0, 'L');
        }
        if (!empty($this->supplier->phone ?? '')) {
            $this->SetX($supX);
            $this->Cell($supW, 3.5, $this->supplier->phone, 0, 1, 'L');
        }

        return $this->GetY();
    }

    protected function drawTable()
    {
        $po = $this->po;
        $printW = $this->printW;
        $fmt = fn($n) => 'Rp. ' . number_format($n, 0, ',', '.');

        $cNo = 8;
        $cNetto = 22;
        $cNoNA = 28;
        if ($this->showPrices) {
            $cHarga = 28;
            $cSub = 30;
            $cDesc = $printW - $cNo - $cNetto - $cHarga - $cSub - $cNoNA;
        } else {
            $cHarga = 0;
            $cSub = 0;
            $cDesc = $printW - $cNo - $cNetto - $cNoNA;
        }

        $this->SetFillColor(...$this->blue);
        $this->SetTextColor(...$this->white);
        $this->SetFont('Arial', 'B', 7);
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.2);
        $headers = [
            [$cNo, 'No', 'C'],
            [$cDesc, 'Nama Produk', 'L'],
            [$cNoNA, 'No NA', 'C'],
            [$cNetto, 'Netto', 'C'],
        ];
        if ($this->showPrices) {
            $headers[] = [$cHarga, 'Harga', 'R'];
            $headers[] = [$cSub, 'Sub Total', 'R'];
        }
        foreach ($headers as $h) {
            $this->Cell($h[0], 6, $h[1], 1, 0, $h[2], true);
        }
        $this->Ln();

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 7);
        $rowNum = 1;
        foreach ($po->items as $item) {
            $desc = $item->display_description;
            if ($item->item_type === 'INGREDIENT' && $item->ingredient) {
                $prodName = $item->ingredient->ingredient_name ?? '-';
                $desc = $desc ? $desc . ' - ' . $prodName : $prodName;
            } elseif ($item->item_type === 'PACKAGING' && $item->packaging) {
                $prodName = \App\Models\PackagingType::formatDisplayName($item->packaging);
                $desc = $desc ? $desc . ' - ' . $prodName : $prodName;
            } elseif ($item->product) {
                $prodName = $item->product->name ?? '-';
                if ($item->product->brand) $prodName = strtoupper($item->product->brand->brand_name) . ' ' . $prodName;
                $desc = $desc ? $desc . ' - ' . $prodName : $prodName;
            }
            if (!$desc) $desc = '-';

            $noNA = '';
            if ($item->formula_id) {
                $noNA = \App\Models\Product::where('formulation_id', $item->formula_id)->value('no_bpom') ?? '';
            }

            $nettoVal = floatval($item->netto);
            $netto = ($nettoVal > 0)
                ? rtrim(rtrim(number_format($nettoVal, 3, ',', '.'), '0'), ',') . ' ' . ($item->uom?->symbol ?? '')
                : '-';

            $fill = ($rowNum % 2 === 0);
            if ($fill) {
                $this->SetFillColor(235, 243, 255);
            } else {
                $this->SetFillColor(255, 255, 255);
            }

            $x = $this->GetX();
            $y = $this->GetY();

            ob_start();
            $this->MultiCell($cDesc, 4, $desc, 0, 'L', $fill);
            ob_end_clean();
            $rowH = max(6, $this->GetY() - $y);

            $this->SetXY($x, $y);
            $this->Rect($x, $y, $printW, $rowH, 'F');

            $this->SetXY($x, $y);
            $this->Cell($cNo, $rowH, $rowNum, 1, 0, 'C');

            $this->SetXY($x + $cNo, $y);
            $this->MultiCell($cDesc, 4, $desc, 0, 'L');
            $this->Rect($x + $cNo, $y, $cDesc, $rowH);

            $this->SetXY($x + $cNo + $cDesc, $y);
            $this->Cell($cNoNA, $rowH, $noNA, 1, 0, 'C');
            $this->Cell($cNetto, $rowH, $netto, 1, 0, 'C');
            if ($this->showPrices) {
                $harga = $fmt($item->price_per_qty);
                $subtotal = $item->qty * $item->price_per_qty;
                $subFmt = $fmt($subtotal);
                $this->Cell($cHarga, $rowH, $harga, 1, 0, 'R');
                $this->Cell($cSub, $rowH, $subFmt, 1, 1, 'R');
            } else {
                $this->Ln();
            }

            $this->SetXY($x, $y + $rowH);
            $rowNum++;
        }
    }

    protected function drawSummary()
    {
        if (!$this->showPrices) return;

        $po = $this->po;
        $fmt = fn($n) => 'Rp. ' . number_format($n, 0, ',', '.');

        $this->Ln(3);
        $sumY = $this->GetY();
        $sumW = 80;
        $sumX = $this->lm + $this->printW - $sumW;
        $lbSW = 35;
        $valSW = $sumW - $lbSW;

        $taxAmt = $po->tax_status ? ($po->tax ?? ($po->subtotal * 0.11)) : 0;

        $summaryRows = [
            ['Total', $fmt($po->subtotal), false],
            ['Disc', '-', false],
        ];
        if ($po->tax_status) {
            $summaryRows[] = ['PPN (11%)', $fmt($taxAmt), false];
        }
        $summaryRows[] = ['Grand Total', $fmt($po->grand_total), true];

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.2);
        foreach ($summaryRows as $sr) {
            $this->SetXY($sumX, $sumY);
            if ($sr[2]) {
                $this->SetFillColor(...$this->blue);
                $this->SetTextColor(...$this->white);
                $this->SetFont('Arial', 'B', 8);
                $this->Cell($lbSW, 6, $sr[0], 1, 0, 'L', true);
                $this->Cell($valSW, 6, $sr[1], 1, 1, 'R', true);
            } else {
                $this->SetFillColor(245, 245, 245);
                $this->SetTextColor(0, 0, 0);
                $this->SetFont('Arial', '', 8);
                $this->Cell($lbSW, 5, $sr[0], 1, 0, 'L', true);
                $this->Cell($valSW, 5, $sr[1], 1, 1, 'R', true);
            }
            $sumY = $this->GetY();
        }

        $this->SetXY($this->lm, $sumY + 2);
        $this->SetFont('Arial', 'I', 7);
        $this->SetTextColor(60, 60, 60);
        $this->Cell($this->printW, 5, 'Terbilang: ' . ucfirst($this->terbilang((int) round($po->grand_total))) . ' Rupiah', 0, 1, 'L');
    }

    protected function drawFooter()
    {
        $po = $this->po;
        $footY = $this->GetY() + 10;
        $qrSize = 20;
        $ttdW = 80;

        $financeSignoff = $po->signoffs->where('sign_status', 'approved')->whereNotIn('role', ['customer'])->first();
        $customerSignoff = $po->signoffs->where('role', 'customer')->where('sign_status', 'approved')->first();

        $creatorName = $this->shortenName($po->creator->name ?? auth()->user()->name ?? '');
        $custSigName = $this->shortenName($this->customer->nama_customer ?? 'Customer');
        $rightTtdX = $this->pw - $this->rm - $ttdW;
        $qrY = $footY + 6;

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->SetXY($this->lm, $footY);
        $this->Cell($ttdW, 5, 'Purchasing', 0, 1, 'L');

        if ($financeSignoff && $financeSignoff->sign_status === 'approved' && $financeSignoff->verification_code) {
            $verifyUrl = url('/verify/' . $financeSignoff->verification_code);
            $signerName = $this->shortenName($financeSignoff->signedBy->name ?? $creatorName);
            $qrFile = $this->generateQrTempFile($verifyUrl);
            if ($qrFile) { $this->Image($qrFile, $this->lm, $qrY, $qrSize, $qrSize); unlink($qrFile); }
            $txtX = $this->lm + $qrSize + 3;
            $this->SetFont('Arial', 'I', 6.5);
            $this->SetTextColor(80, 80, 80);
            $this->SetXY($txtX, $qrY + 3);
            $this->Cell(45, 3.5, 'Ditandatangani elektronik:', 0, 1, 'L');
            $this->SetFont('Arial', 'B', 7);
            $this->SetTextColor(...$this->blue);
            $this->SetX($txtX);
            $this->Cell(45, 3.5, strtoupper($signerName), 0, 1, 'L');
            $this->SetFont('Arial', '', 6.5);
            $this->SetTextColor(80, 80, 80);
            $this->SetX($txtX);
            $this->Cell(45, 3.5, $financeSignoff->signed_at->format('d-m-Y'), 0, 1, 'L');
            $this->SetX($txtX);
            $this->Cell(45, 3.5, $financeSignoff->signed_at->setTimezone('Asia/Jakarta')->format('H:i:s') . ' WIB', 0, 1, 'L');
        }
        $lineYL = $qrY + $qrSize + 3;
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.4);
        $this->Line($this->lm, $lineYL, $this->lm + $ttdW, $lineYL);
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($this->lm, $lineYL + 2);
        $this->Cell($ttdW, 5, strtoupper($creatorName), 0, 1, 'C');

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->SetXY($rightTtdX, $footY);
        $this->Cell($ttdW, 5, 'Mengetahui', 0, 1, 'L');

        if ($customerSignoff && $customerSignoff->sign_status === 'approved' && $customerSignoff->verification_code) {
            $verifyUrl = url('/verify/' . $customerSignoff->verification_code);
            $qrFile = $this->generateQrTempFile($verifyUrl);
            if ($qrFile) { $this->Image($qrFile, $rightTtdX, $qrY, $qrSize, $qrSize); unlink($qrFile); }
            $txtX2 = $rightTtdX + $qrSize + 3;
            $this->SetFont('Arial', 'I', 6.5);
            $this->SetTextColor(80, 80, 80);
            $this->SetXY($txtX2, $qrY + 3);
            $this->Cell(45, 3.5, 'Ditandatangani elektronik:', 0, 1, 'L');
            $this->SetFont('Arial', 'B', 7);
            $this->SetTextColor(...$this->blue);
            $this->SetX($txtX2);
            $this->Cell(45, 3.5, strtoupper($custSigName), 0, 1, 'L');
            $this->SetFont('Arial', '', 6.5);
            $this->SetTextColor(80, 80, 80);
            $this->SetX($txtX2);
            $this->Cell(45, 3.5, $customerSignoff->signed_at->format('d-m-Y'), 0, 1, 'L');
            $this->SetX($txtX2);
            $this->Cell(45, 3.5, $customerSignoff->signed_at->setTimezone('Asia/Jakarta')->format('H:i:s') . ' WIB', 0, 1, 'L');
        }
        $lineYR = $qrY + $qrSize + 3;
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.4);
        $this->Line($rightTtdX, $lineYR, $rightTtdX + $ttdW, $lineYR);
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($rightTtdX, $lineYR + 2);
        $this->Cell($ttdW, 5, strtoupper($custSigName), 0, 1, 'C');
    }

    protected function terbilang(int $n): string
    {
        if ($n < 0) return 'minus ' . $this->terbilang(-$n);
        $words = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan',
                  'sepuluh', 'sebelas', 'dua belas', 'tiga belas', 'empat belas', 'lima belas',
                  'enam belas', 'tujuh belas', 'delapan belas', 'sembilan belas'];
        if ($n === 0) return 'nol';
        if ($n < 20) return $words[$n];
        if ($n < 100) return $words[(int)($n / 10)] . ' puluh' . ($n % 10 ? ' ' . $words[$n % 10] : '');
        if ($n < 200) return 'seratus' . ($n % 100 ? ' ' . $this->terbilang($n % 100) : '');
        if ($n < 1000) return $words[(int)($n / 100)] . ' ratus' . ($n % 100 ? ' ' . $this->terbilang($n % 100) : '');
        if ($n < 2000) return 'seribu' . ($n % 1000 ? ' ' . $this->terbilang($n % 1000) : '');
        if ($n < 1000000) return $this->terbilang((int)($n / 1000)) . ' ribu' . ($n % 1000 ? ' ' . $this->terbilang($n % 1000) : '');
        if ($n < 1000000000) return $this->terbilang((int)($n / 1000000)) . ' juta' . ($n % 1000000 ? ' ' . $this->terbilang($n % 1000000) : '');
        return $this->terbilang((int)($n / 1000000000)) . ' miliar' . ($n % 1000000000 ? ' ' . $this->terbilang($n % 1000000000) : '');
    }

    protected function shortenName(string $name): string
    {
        $parts = explode(' ', trim($name));
        if (count($parts) <= 2) return $name;
        $short = $parts[0] . ' ' . $parts[1];
        for ($i = 2; $i < count($parts); $i++) {
            $short .= ' ' . strtoupper(substr($parts[$i], 0, 1)) . '.';
        }
        return $short;
    }

    protected function generateQrTempFile(string $url): ?string
    {
        try {
            $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=' . urlencode($url);
            $qrContent = @file_get_contents($qrApiUrl);
            if (!$qrContent) return null;

            $qrImage = imagecreatefromstring($qrContent);
            $logoPath = public_path('assets/logo.png');

            if (file_exists($logoPath)) {
                $logo = imagecreatefrompng($logoPath);
                $qrW = imagesx($qrImage);
                $qrH = imagesy($qrImage);
                $logoW = imagesx($logo);
                $logoH = imagesy($logo);
                $logoQrW = (int)($qrW / 5);
                $scale = $logoQrW / $logoW;
                $logoQrH = (int)($logoH * $scale);
                $fromW = (int)(($qrW - $logoQrW) / 2);
                $fromH = (int)(($qrH - $logoQrH) / 2);
                $white = imagecolorallocate($qrImage, 255, 255, 255);
                imagefilledrectangle($qrImage, $fromW - 5, $fromH - 5, $fromW + $logoQrW + 5, $fromH + $logoQrH + 5, $white);
                imagecopyresampled($qrImage, $logo, $fromW, $fromH, 0, 0, $logoQrW, $logoQrH, $logoW, $logoH);
                imagedestroy($logo);
            }

            $tmpFile = tempnam(sys_get_temp_dir(), 'qr_po_') . '.png';
            imagepng($qrImage, $tmpFile);
            imagedestroy($qrImage);

            return $tmpFile;
        } catch (\Exception $e) {
            return null;
        }
    }
}
