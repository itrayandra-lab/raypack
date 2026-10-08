<?php

namespace App\Fpdf;

use App\Models\Invoice;
use Codedge\Fpdf\Fpdf\Fpdf;

class InvoicePrintFpdf extends Fpdf
{
    protected $invoice;
    protected $supplier;
    protected $customer;
    protected $bank;
    protected $company;
    protected $blue;
    protected $lblue;
    protected $white = [255, 255, 255];
    protected $pw = 210;
    protected $lm = 15;
    protected $rm = 15;
    protected $printW;

    public function __construct($invoice)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->invoice = $invoice;
        $this->supplier = $invoice->po->supplier ?? null;
        $this->customer = $invoice->po->customer ?? null;
        $this->bank = $invoice->bankAccount ?? null;
        $this->company = $invoice->company ?? null;
        $this->printW = $this->pw - $this->lm - $this->rm;

        $companyColor = ($this->company && $this->company->color) ? ltrim($this->company->color, '#') : '005496';
        $hexR = hexdec(substr($companyColor, 0, 2));
        $hexG = hexdec(substr($companyColor, 2, 2));
        $hexB = hexdec(substr($companyColor, 4, 2));
        $this->blue = [$hexR, $hexG, $hexB];
        $this->lblue = [
            (int)($hexR + (255 - $hexR) * 0.7),
            (int)($hexG + (255 - $hexG) * 0.7),
            (int)($hexB + (255 - $hexB) * 0.7),
        ];

        $this->SetMargins($this->lm, $this->lm, $this->rm);
        $this->SetAutoPageBreak(true, 15);
        $this->AliasNbPages();
    }

    public function build()
    {
        $this->AddPage();

        $this->drawHeader();
        $sectionY = 44;

        $this->drawInfoBox($sectionY);
        $this->drawContactDetails($sectionY);

        $kepY = $sectionY + 32 + 4;
        $boxH = $this->drawKepadaSection($kepY);

        $this->SetY($kepY + $boxH + 4);
        $this->drawTable();
        $this->drawPaymentAndSummary();
        $this->drawFooter();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        return '' . str_replace(['/', '\\', ' '], '_', $this->invoice->invoice_no) . '.pdf';
    }

    protected function drawHeader()
    {
        $invoice = $this->invoice;

        $logoPath = $this->getLogoPath();

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.4);
        $this->Line($this->lm, 40, $this->pw - $this->rm, 40);

        if (file_exists($logoPath)) {
            $this->Image($logoPath, $this->lm + 2, 12, 30);
        }

        $typeTop = $invoice->type === 'PROFORMA' ? 'PROFORMA' : '';
        $this->SetTextColor(...$this->blue);
        $this->SetFont('Arial', 'B', 22);
        $this->SetXY($this->lm + 55, 13);
        $this->Cell($this->printW - 55, 11, $typeTop, 0, 1, 'R');
        $this->SetX($this->lm + 55);
        $this->Cell($this->printW - 55, 11, 'INVOICE', 0, 1, 'R');
    }

    protected function getLogoPath()
    {
        $logoPath = public_path('assets/logo.png');
        if ($this->company && $this->company->logo_path) {
            $companyLogo = storage_path('app/public/' . ltrim(str_replace('storage/', '', $this->company->logo_path), '/'));
            if (file_exists($companyLogo)) {
                return $companyLogo;
            }
        }
        return $logoPath;
    }

    protected function drawInfoBox($sectionY)
    {
        $invoice = $this->invoice;
        $infoBoxX = $this->lm + $this->printW / 2;
        $infoBoxW = $this->printW / 2;

        $this->SetFillColor(...$this->white);
        $this->SetDrawColor(...$this->white);
        $this->SetLineWidth(0);
        $this->Rect($infoBoxX, $sectionY, $infoBoxW, 32, 'D');

        $this->SetTextColor(0, 0, 0);
        $infoRows = [
            ['No.', $invoice->invoice_no],
            ['Tgl. Invoice', $invoice->created_at->format('d M Y')],
            ['Jatuh Tempo', $invoice->due_date ? $invoice->due_date->format('d M Y') : '-'],
            ['Tgl. PO', $invoice->po && $invoice->po->po_date ? \Carbon\Carbon::parse($invoice->po->po_date)->format('d M Y') : '-'],
            ['No. PO', $invoice->po->po_number ?? '-'],
        ];
        $iy = $sectionY + 1.5;
        foreach ($infoRows as $r) {
            $this->SetFont('Arial', 'B', 7);
            $this->SetXY($infoBoxX + 2, $iy);
            $this->Cell(28, 5.5, $r[0], 0, 0, 'L');
            $this->Cell(3, 5.5, ':', 0, 0, 'C');
            $this->SetFont('Arial', '', 7);
            $this->Cell($infoBoxW - 35, 5.5, $r[1], 0, 0, 'R');
            $iy += 6;
        }
    }

    protected function drawContactDetails($sectionY)
    {
        $company = $this->company;

        $this->SetTextColor(0, 0, 0);
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.2);
        $this->SetFont('Arial', 'B', 7);
        $this->SetXY($this->lm, $sectionY);
        $this->Cell(80, 5, 'CONTACT DETAILS', 0, 1, 'L');
        foreach ([['Telepon', $company->phone ?? '-'], ['Email', $company->email ?? '-']] as $r) {
            $this->SetX($this->lm);
            $this->SetFont('Arial', 'B', 7);
            $this->Cell(18, 5, $r[0], 0, 0, 'L');
            $this->Cell(3, 5, ':', 0, 0, 'C');
            $this->SetFont('Arial', '', 7);
            $this->Cell(60, 5, $r[1], 0, 1, 'L');
        }
    }

    protected function drawKepadaSection($kepY)
    {
        $halfW = $this->printW / 2 - 3;

        $toName = $this->customer
            ? ($this->customer->greeting ? $this->customer->greeting . ' ' . $this->customer->nama_customer : $this->customer->nama_customer)
            : ($this->supplier ? ($this->supplier->prefix ? $this->supplier->prefix . ' ' . $this->supplier->supplier_name : $this->supplier->supplier_name) : '-');
        $toPhone = $this->customer ? ($this->customer->phone ?? '-') : ($this->supplier->phone ?? '-');
        $toAddress = $this->customer ? ($this->customer->address ?? '-') : ($this->supplier->address ?? '-');

        $addrLines = ceil(strlen($toAddress) / 38) ?: 1;
        $boxH = 5 + 5 + ($addrLines * 4) + 4;

        $this->SetFillColor(...$this->lblue);
        $this->SetDrawColor(...$this->lblue);
        $this->Rect($this->lm, $kepY, $halfW, $boxH, 'F');

        $this->SetTextColor(0, 0, 0);
        $toY = $kepY + 2;
        foreach ([['Kepada', $toName], ['Telepon', $toPhone]] as $r) {
            $this->SetXY($this->lm + 2, $toY);
            $this->SetFont('Arial', 'B', 8);
            $this->Cell(18, 5, $r[0], 0, 0, 'L');
            $this->Cell(3, 5, ':', 0, 0, 'C');
            $this->SetFont('Arial', '', 8);
            $this->Cell($halfW - 23, 5, $r[1], 0, 0, 'L');
            $toY += 5;
        }
        $this->SetXY($this->lm + 2, $toY);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(18, 5, 'Alamat', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($this->lm + 23, $toY);
        $this->MultiCell($halfW - 25, 4, $toAddress, 0, 'L');

        $rightBoxX = $this->lm + $halfW + 6;
        $rightBoxW = $this->printW - $halfW - 6;
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($rightBoxX, $kepY + 2);
        $this->Cell($rightBoxW, 5, 'TOTAL YANG HARUS DIBAYAR', 0, 1, 'C');
        $this->SetFont('Arial', 'B', 18);
        $this->SetTextColor(...$this->blue);
        $this->SetXY($rightBoxX, $kepY + 8);
        $unpaid = $this->invoice->unpaid_balance;
        $totalDisplay = $unpaid <= 0 ? 'LUNAS' : number_format($unpaid, 0, ',', '.');
        $this->Cell($rightBoxW, 10, $totalDisplay, 0, 1, 'C');

        return $boxH;
    }

    protected function drawTable()
    {
        $invoice = $this->invoice;
        $cW = [$this->printW - 85, 18, 18, 25, 24];
        $heads = ['Deskripsi', 'Netto', 'Qty', 'Harga', 'Sub Total'];

        $this->SetFillColor(...$this->blue);
        $this->SetTextColor(...$this->white);
        $this->SetFont('Arial', 'B', 8);
        foreach ($heads as $i => $h) {
            $this->Cell($cW[$i], 6, $h, 0, 0, $i === 0 ? 'L' : 'C', true);
        }
        $this->Ln();

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 8);
        $itemsSubtotal = 0;
        $fill = false;
        foreach ($invoice->items as $item) {
            $desc = $item->display_description ?? $item->description ?? '-';
            $netto = $item->netto > 0 ? number_format($item->netto, 2, ',', '.') . ' ' . ($item->uom->symbol ?? '') : '-';
            $qty = number_format($item->qty, 0, ',', '.');
            $price = number_format($item->price, 0, ',', '.');
            $subtotal = number_format($item->subtotal, 0, ',', '.');
            $itemsSubtotal += $item->subtotal;

            $this->SetFillColor(240, 248, 255);
            $x = $this->GetX();
            $y = $this->GetY();
            $this->MultiCell($cW[0], 5, $desc, 0, 'L', $fill);
            $rowH = $this->GetY() - $y;
            $this->SetXY($x + $cW[0], $y);
            $this->Cell($cW[1], $rowH, $netto, 0, 0, 'C', $fill);
            $this->Cell($cW[2], $rowH, $qty, 0, 0, 'R', $fill);
            $this->Cell($cW[3], $rowH, $price, 0, 0, 'R', $fill);
            $this->Cell($cW[4], $rowH, $subtotal, 0, 1, 'R', $fill);
            $fill = !$fill;
        }

        $this->SetLineWidth(0.3);
        $this->SetDrawColor(...$this->blue);
        $this->Line($this->lm, $this->GetY(), $this->pw - $this->rm, $this->GetY());
        $this->Ln(3);
    }

    protected function drawPaymentAndSummary()
    {
        $invoice = $this->invoice;
        $halfW = $this->printW / 2 - 3;
        $pmW = $halfW;
        $sumX = $this->lm + $pmW + 6;
        $sumW = $this->printW - $pmW - 6;
        $secY = $this->GetY();

        $this->SetTextColor(...$this->blue);
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($this->lm, $secY);
        $this->Cell($pmW, 5, 'METODE PEMBAYARAN', 0, 1, 'L');
        $this->SetTextColor(0, 0, 0);
        foreach ([
            ['Nama Bank', $this->bank->bank->bank_name ?? '-'],
            ['No. Rekening', $this->bank->account_number ?? '-'],
            ['Atas Nama', $this->bank->account_name ?? '-'],
        ] as $r) {
            $this->SetX($this->lm);
            $this->SetFont('Arial', 'B', 8);
            $this->Cell(28, 5, $r[0], 0, 0, 'L');
            $this->Cell(3, 5, ':', 0, 0, 'C');
            $this->SetFont('Arial', '', 8);
            $this->Cell($pmW - 31, 5, $r[1], 0, 1, 'L');
        }

        $itemsSubtotal = 0;
        foreach ($invoice->items as $item) { $itemsSubtotal += $item->subtotal; }

        $base = $invoice->type === 'PROFORMA' ? ($invoice->dp_amount ?: $itemsSubtotal) : $itemsSubtotal;
        $taxAmt = $invoice->is_ppn ? ($base * $invoice->tax_rate_value / 100) : 0;

        $sumRows = [['Subtotal', number_format($itemsSubtotal, 0, ',', '.'), false]];
        if ($invoice->type === 'PROFORMA' && $invoice->dp_amount > 0 && $invoice->dp_percentage < 100) {
            $sumRows[] = ['DP ' . number_format($invoice->dp_percentage, 0) . '%', number_format($invoice->dp_amount, 0, ',', '.'), false];
        }
        if ($invoice->is_ppn) {
            $sumRows[] = ['PPN ' . number_format($invoice->tax_rate_value, 0) . '%', number_format($taxAmt, 0, ',', '.'), false];
        }
        if ($invoice->pph23_amount > 0) {
            $sumRows[] = ['PPh23', '- ' . number_format($invoice->pph23_amount, 0, ',', '.'), false];
        }
        $sumRows[] = ['GRAND TOTAL', number_format($invoice->grand_total, 0, ',', '.'), true];
        $sumRows[] = ['Dibayar', number_format($invoice->total_paid, 0, ',', '.'), false];

        $sy = $secY;
        foreach ($sumRows as $sr) {
            $this->SetXY($sumX, $sy);
            if ($sr[2]) {
                $this->SetFillColor(...$this->blue);
                $this->SetTextColor(...$this->white);
                $this->SetFont('Arial', 'B', 8);
                $this->Cell($sumW / 2, 5, $sr[0], 0, 0, 'L', true);
                $this->Cell($sumW / 2, 5, $sr[1], 0, 0, 'R', true);
            } else {
                $this->SetTextColor(0, 0, 0);
                $this->SetFont('Arial', '', 8);
                $this->Cell($sumW / 2, 5, $sr[0], 0, 0, 'L');
                $this->Cell($sumW / 2, 5, $sr[1], 0, 0, 'R');
            }
            $sy += 5;
        }

        $this->SetXY($sumX, $sy);
        $this->SetFillColor(...$this->blue);
        $this->SetTextColor(...$this->white);
        $this->SetFont('Arial', 'B', 9);
        $sisaLabel = $invoice->unpaid_balance <= 0 ? 'LUNAS' : number_format($invoice->unpaid_balance, 0, ',', '.');
        $this->Cell($sumW / 2, 6, 'Sisa Tagihan', 0, 0, 'L', true);
        $this->Cell($sumW / 2, 6, $sisaLabel, 0, 0, 'R', true);
        $sy += 6;

        $paymentEmail = 'info@lunaray.id';
        $company = $this->company;
        if ($company && $company->code === 'DIA') {
            $paymentEmail = 'po.dianindahabadi@gmail.com';
        } elseif ($company && $company->code === 'LCA') {
            $paymentEmail = 'po.lunaraycahyaabadi@gmail.com';
        } elseif ($company && !empty($company->email)) {
            $paymentEmail = $company->email;
        }

        $this->SetXY($sumX, $sy + 1);
        $this->SetTextColor(200, 0, 0);
        $this->SetFont('Arial', 'I', 7);
        $this->MultiCell($sumW, 4, 'Harap kirimkan bukti pembayaran ke email: ' . $paymentEmail, 0, 'L');

        $this->SetTextColor(0, 0, 0);

        // Keterangan proforma yang sudah digabung ke FINAL / FINAL yang mencakup proforma
        $proformaNotes = [];
        if ($invoice->type === 'PROFORMA' && $invoice->closed_at) {
            $finalNo = $invoice->finalInvoice ? $invoice->finalInvoice->invoice_no : '-';
            $proformaNotes[] = 'Proforma ini telah ditutup dan sisa tagihannya sudah digabung ke Invoice Final ' . $finalNo . '.';
        }
        if ($invoice->type === 'FINAL') {
            $closedProformas = \App\Models\Invoice::where('final_invoice_id', $invoice->id)->pluck('invoice_no');
            if ($closedProformas->isNotEmpty()) {
                $proformaNotes[] = 'Invoice Final ini sudah mencakup sisa tagihan dari Proforma: ' . $closedProformas->implode(', ') . '.';
            }
        }
        if (!empty($proformaNotes)) {
            $noteY = $this->GetY() + 1;
            $this->SetXY($sumX, $noteY);
            $this->SetFont('Arial', 'I', 7);
            $this->SetTextColor(90, 90, 90);
            $this->MultiCell($sumW, 4, implode(' ', $proformaNotes), 0, 'L');
        }

        if ($invoice->notes) {
            $noteY = max($this->GetY() + 1, $sy + 9);
            $this->SetXY($sumX, $noteY);
            $this->SetFont('Arial', 'B', 8);
            $this->Cell($sumW, 4, 'Catatan:', 0, 1, 'L');
            $this->SetXY($sumX, $this->GetY());
            $this->SetFont('Arial', '', 8);
            $this->SetDrawColor(180, 180, 180);
            $this->MultiCell($sumW, 4, $invoice->notes, 1, 'L');
        }
    }

    protected function drawFooter()
    {
        $invoice = $this->invoice;
        $halfW = $this->printW / 2 - 3;
        $sumX = $this->lm + $halfW + 6;
        $sumW = $this->printW - $halfW - 6;

        $footY = $this->GetY();

        $this->SetLineWidth(0.3);
        $this->SetDrawColor(...$this->blue);

        if ($invoice->sign_token) {
            $verifyUrl = url('/verify/' . $invoice->sign_token);
            $qrSize = 20;
            $ttdW = 50;
            $qrX = $this->lm;
            $qrY = $footY + 2;

            $qrFile = $this->generateQrTempFile($verifyUrl);
            if ($qrFile) {
                $this->Image($qrFile, $qrX, $qrY, $qrSize, $qrSize);
                @unlink($qrFile);
            }

            $txtX = $this->lm + $qrSize + 3;
            $txtW = $ttdW - $qrSize - 3;
            $this->SetFont('Arial', 'I', 6.5);
            $this->SetTextColor(80, 80, 80);
            $this->SetXY($txtX, $qrY + 2);
            $this->Cell($txtW + 20, 3.5, 'Ditandatangani elektronik:', 0, 1, 'L');

            $this->SetFont('Arial', 'B', 7);
            $this->SetTextColor(0, 0, 0);
            $this->SetX($txtX);
            $this->Cell($txtW + 20, 3.5, $invoice->signed_by ?? '', 0, 1, 'L');

            $this->SetFont('Arial', '', 6.5);
            $this->SetTextColor(80, 80, 80);
            $this->SetX($txtX);
            $this->Cell($txtW + 20, 3.5, $invoice->signed_at ? $invoice->signed_at->format('d-m-Y') : '', 0, 1, 'L');
            $this->SetX($txtX);
            $this->Cell($txtW + 20, 3.5, $invoice->signed_at ? $invoice->signed_at->format('H:i:s') . ' WIB' : '', 0, 1, 'L');

            $nameY = $qrY + $qrSize + 3;
            $this->SetLineWidth(0.4);
            $this->SetDrawColor(...$this->blue);
            $this->Line($this->lm, $nameY, $this->lm + $ttdW + 20, $nameY);

            $this->SetFont('Arial', 'B', 8);
            $this->SetTextColor(0, 0, 0);
            $this->SetXY($this->lm, $nameY + 1.5);
            $this->Cell($ttdW + 20, 4, strtoupper($invoice->signed_by ?? ''), 0, 1, 'L');

            $this->SetFont('Arial', '', 7);
            $this->SetTextColor(80, 80, 80);
            $this->SetX($this->lm);
            $this->Cell($ttdW + 20, 3.5, 'Finance', 0, 1, 'L');
        } else {
            $this->SetFont('Arial', '', 7);
            $this->SetTextColor(80, 80, 80);
            $this->SetXY($this->lm, $footY);
            $this->Cell(70, 3.5, 'Hormat kami,', 0, 1, 'L');

            $this->SetLineWidth(0.4);
            $this->SetDrawColor(...$this->blue);
            $this->Line($this->lm, $footY + 18, $this->lm + 60, $footY + 18);

            $this->SetFont('Arial', 'B', 8);
            $this->SetTextColor(0, 0, 0);
            $this->SetXY($this->lm, $footY + 20);
            $this->Cell(70, 4, strtoupper(auth()->user()->name ?? 'Finance'), 0, 1, 'L');

            $this->SetFont('Arial', '', 7);
            $this->SetTextColor(80, 80, 80);
            $this->SetX($this->lm);
            $this->Cell(70, 3.5, 'Finance', 0, 1, 'L');
        }

        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(...$this->blue);
        $this->SetXY($sumX, $footY + 8);
        $this->Cell($sumW, 6, 'TERIMA KASIH', 0, 1, 'C');
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(0, 0, 0);
        $this->SetX($sumX);
        $this->Cell($sumW, 5, 'Raycorp Team.', 0, 1, 'C');
    }

    protected function generateQrTempFile(string $url): ?string
    {
        try {
            $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=' . urlencode($url);
            $qrContent = @file_get_contents($qrApiUrl);
            if (!$qrContent) return null;

            $qrImage = imagecreatefromstring($qrContent);
            if (!$qrImage) return null;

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

            $tmpFile = tempnam(sys_get_temp_dir(), 'qr_inv_') . '.png';
            imagepng($qrImage, $tmpFile);
            imagedestroy($qrImage);

            return $tmpFile;
        } catch (\Exception $e) {
            return null;
        }
    }
}
