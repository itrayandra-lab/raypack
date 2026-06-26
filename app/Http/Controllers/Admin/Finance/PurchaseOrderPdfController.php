<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\PurchaseOrder;
use Carbon\Carbon;

class PurchaseOrderPdfController extends Controller
{
    public function preview($id)
    {
        $po = PurchaseOrder::with([
            'items.product.brand',
            'items.product.formulation',
            'items.formula',
            'items.uom',
            'customer.salesPic',
            'supplier',
            'brand',
            'statusOrder',
            'currency',
            'category',
            'creator',
            'poSource',
            'signoffs.signedBy',
        ])->findOrFail($id);

        $supplier = $po->supplier ?? null;
        $customer = $po->customer ?? null;
        $company  = $po->poSource ?? null;

        $fmt        = fn($n) => 'Rp. ' . number_format($n, 0, ',', '.');
        $blue       = [0, 84, 166];
        $white      = [255, 255, 255];
        $pw = 210; $lm = 15; $rm = 15; $printW = $pw - $lm - $rm;
        $showPrices = auth()->user()->can('view purchase order prices');

        \Fpdf::AddPage('P', 'A4');
        \Fpdf::SetMargins($lm, $lm, $rm);
        \Fpdf::SetAutoPageBreak(true, 20);
        \Fpdf::AliasNbPages();

        // ── HEADER ──────────────────────────────────────────────
        $halfW  = $printW / 2 - 5;
        $rightX = $lm + $printW / 2 + 5;
        $rightW = $printW / 2 - 5;

        // Logo (poSource logo) kiri
        $logoPath = public_path('assets/logo.png');
        if ($company && $company->logo_path) {
            $companyLogo = storage_path('app/public/' . ltrim(str_replace('storage/', '', $company->logo_path), '/'));
            if (file_exists($companyLogo)) $logoPath = $companyLogo;
        }
        $logoH = 0;
        // Logo dihapus

        // Company info below logo — alamat dibatasi $halfW dengan MultiCell
        $infoY = $lm + $logoH + 2;
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetXY($lm, $infoY);
        \Fpdf::Cell($halfW, 4, $company->nama ?? '', 0, 1, 'L');
        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetTextColor(60, 60, 60);
        foreach ([$company->phone ?? '', $company->email ?? ''] as $line) {
            if ($line === '') continue;
            \Fpdf::SetX($lm);
            \Fpdf::Cell($halfW, 3.5, $line, 0, 1, 'L');
        }
        $afterCompanyY = \Fpdf::GetY();

        // "PURCHASE ORDER" title right
        \Fpdf::SetFont('Arial', 'B', 16);
        \Fpdf::SetTextColor(...$blue);
        \Fpdf::SetXY($rightX, $lm);
        \Fpdf::Cell($rightW, 9, 'PURCHASE ORDER', 0, 1, 'R');

        // Divider line under title
        \Fpdf::SetDrawColor(...$blue);
        \Fpdf::SetLineWidth(0.5);
        \Fpdf::Line($rightX, $lm + 9, $rightX + $rightW, $lm + 9);

        // PO info rows right
        $poInfoRows = [
            ['No PO',    $po->po_number ?? '-'],
            ['Tanggal',  $po->po_date ? Carbon::parse($po->po_date)->format('d/m/Y') : '-'],
            ['Status',   $po->statusOrder?->name ?? '-'],
        ];
        $iy  = $lm + 11;
        $lbW = 22;
        \Fpdf::SetTextColor(0, 0, 0);
        foreach ($poInfoRows as $r) {
            \Fpdf::SetFont('Arial', '', 7);
            \Fpdf::SetXY($rightX, $iy);
            \Fpdf::Cell($lbW, 4.5, $r[0], 0, 0, 'L');
            \Fpdf::Cell(4,   4.5, ':', 0, 0, 'C');
            \Fpdf::SetFont('Arial', 'B', 7);
            \Fpdf::Cell($rightW - $lbW - 4, 4.5, $r[1], 0, 1, 'L');
            $iy += 4.5;
        }

        // ── SECTION 2: Customer (left) + Supplier (right) ───────
        $secY = max($afterCompanyY, $iy) + 4;
        \Fpdf::SetDrawColor(200, 200, 200);
        \Fpdf::SetLineWidth(0.2);

        // "Kepada :" di atas secY untuk supplier
        $supX = $lm + $printW / 2 + 3;
        $supW = $printW / 2 - 3;
        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetTextColor(80, 80, 80);
        \Fpdf::SetXY($supX, $secY);
        \Fpdf::Cell($supW, 4, 'Kepada :', 0, 1, 'L');

        // Nama customer dan supplier mulai di $secY + 4 (sejajar)
        $nameY = $secY + 4;

        // Left: Customer info
        $colW = $printW / 2 - 3;
        \Fpdf::SetXY($lm, $nameY);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::SetTextColor(0, 0, 0);
        $custDisplayName = $customer
            ? ($customer->greeting ? $customer->greeting . ' ' . $customer->nama_customer : $customer->nama_customer)
            : '-';
        \Fpdf::Cell($colW, 5, $custDisplayName, 0, 1, 'L');
        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetTextColor(60, 60, 60);
        foreach ([
            $customer->phone   ?? '',
            $customer->email   ?? '',
        ] as $line) {
            if ($line === '') continue;
            \Fpdf::SetX($lm);
            \Fpdf::Cell($colW, 3.5, $line, 0, 1, 'L');
        }
        if (!empty($customer->address ?? '')) {
            \Fpdf::SetX($lm);
            \Fpdf::MultiCell($colW, 3.5, $customer->address, 0, 'L');
        }
        $leftColEndY = \Fpdf::GetY();

        // Right: Supplier info — supX/supW sudah didefinisikan di atas
        \Fpdf::SetXY($supX, $nameY);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::SetTextColor(0, 0, 0);
        $supName = $supplier
            ? ($supplier->prefix ? $supplier->prefix . ' ' . $supplier->supplier_name : $supplier->supplier_name)
            : '-';
        \Fpdf::Cell($supW, 5, $supName, 0, 1, 'L');
        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetTextColor(60, 60, 60);
        $picName = $customer?->salesPic?->name ?? null;
        if ($picName) {
            \Fpdf::SetX($supX);
            \Fpdf::Cell($supW, 3.5, 'Attn: ' . $picName, 0, 1, 'L');
        }
        if (!empty($supplier->address ?? '')) {
            \Fpdf::SetX($supX);
            \Fpdf::MultiCell($supW, 3.5, $supplier->address, 0, 'L');
        }
        if (!empty($supplier->phone ?? '')) {
            \Fpdf::SetX($supX);
            \Fpdf::Cell($supW, 3.5, $supplier->phone, 0, 1, 'L');
        }
        $rightColEndY = \Fpdf::GetY();

        // ── TABLE ────────────────────────────────────────────────
        $tableY = max($leftColEndY, $rightColEndY) + 5;
        \Fpdf::SetY($tableY);

        $cNo    = 8;
        $cNetto = 22;
        $cNoNA  = 28;
        if ($showPrices) {
            $cHarga = 28;
            $cSub   = 30;
            $cDesc  = $printW - $cNo - $cNetto - $cHarga - $cSub - $cNoNA;
        } else {
            $cHarga = 0;
            $cSub   = 0;
            $cDesc  = $printW - $cNo - $cNetto - $cNoNA;
        }

        // Table header
        \Fpdf::SetFillColor(...$blue);
        \Fpdf::SetTextColor(...$white);
        \Fpdf::SetFont('Arial', 'B', 7);
        \Fpdf::SetDrawColor(0, 0, 0);
        \Fpdf::SetLineWidth(0.2);
        $headers = [
            [$cNo,   'No',          'C'],
            [$cDesc, 'Nama Produk', 'L'],
            [$cNoNA, 'No NA',       'C'],
            [$cNetto,'Netto',       'C'],
        ];
        if ($showPrices) {
            $headers[] = [$cHarga,'Harga',     'R'];
            $headers[] = [$cSub,  'Sub Total', 'R'];
        }
        foreach ($headers as $h) {
            \Fpdf::Cell($h[0], 6, $h[1], 1, 0, $h[2], true);
        }
        \Fpdf::Ln();

        // Table rows
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetFont('Arial', '', 7);
        $rowNum = 1;
        foreach ($po->items as $item) {
            // Product name
            $prodName = null;
            if ($item->product) {
                $prodName = $item->product->name ?? '-';
                if ($item->product->brand) {
                    $prodName = strtoupper($item->product->brand->brand_name) . ' ' . $prodName;
                }
            }
            $desc = '';
            if ($item->product) {
                $prodName = $item->product->name ?? '-';
                if ($item->product->brand) $prodName = strtoupper($item->product->brand->brand_name) . ' ' . $prodName;
                $desc = $prodName;
            }
            if ($item->description) {
                $desc = $item->description . ($desc ? ' - ' . $desc : '');
            }
            if (!$desc) $desc = '-';

            // No NA from Product via formulation_id
            $noNA = '';
            if ($item->formula_id) {
                $noNA = \App\Models\Product::where('formulation_id', $item->formula_id)->value('no_bpom') ?? '';
            }

            // Netto: no trailing zeros + uom symbol
            $nettoVal = floatval($item->netto);
            $netto    = ($nettoVal > 0)
                ? rtrim(rtrim(number_format($nettoVal, 3, ',', '.'), '0'), ',') . ' ' . ($item->uom?->symbol ?? '')
                : '-';

            $satuan   = $item->uom?->symbol ?? '-';

            // Alternating row background
            $fill = ($rowNum % 2 === 0);
            if ($fill) {
                \Fpdf::SetFillColor(235, 243, 255);
            } else {
                \Fpdf::SetFillColor(255, 255, 255);
            }

            $x = \Fpdf::GetX();
            $y = \Fpdf::GetY();

            // Measure MultiCell height for desc
            \Fpdf::SetXY($x + $cNo, $y);
            ob_start();
            \Fpdf::MultiCell($cDesc, 4, $desc, 0, 'L', $fill);
            ob_end_clean();
            $rowH = max(6, \Fpdf::GetY() - $y);

            // Draw background rect for whole row
            \Fpdf::SetXY($x, $y);
            \Fpdf::Rect($x, $y, $printW, $rowH, 'F');

            // No
            \Fpdf::SetXY($x, $y);
            \Fpdf::Cell($cNo, $rowH, $rowNum, 1, 0, 'C');

            // Desc (MultiCell with border)
            \Fpdf::SetXY($x + $cNo, $y);
            \Fpdf::MultiCell($cDesc, 4, $desc, 0, 'L');
            \Fpdf::Rect($x + $cNo, $y, $cDesc, $rowH);

            // Remaining cells
            \Fpdf::SetXY($x + $cNo + $cDesc, $y);
            \Fpdf::Cell($cNoNA, $rowH, $noNA,   1, 0, 'C');
            \Fpdf::Cell($cNetto,$rowH, $netto,  1, 0, 'C');
            if ($showPrices) {
                $harga    = $fmt($item->price_per_qty);
                $subtotal = $item->qty * $item->price_per_qty;
                $subFmt   = $fmt($subtotal);
                \Fpdf::Cell($cHarga,$rowH, $harga,  1, 0, 'R');
                \Fpdf::Cell($cSub,  $rowH, $subFmt, 1, 1, 'R');
            } else {
                \Fpdf::Ln();
            }

            \Fpdf::SetXY($x, $y + $rowH);
            $rowNum++;
        }

        // ── SUMMARY (bottom right) ───────────────────────────────
        if ($showPrices) {
            \Fpdf::Ln(3);
            $sumY  = \Fpdf::GetY();
            $sumW  = 80;
            $sumX  = $lm + $printW - $sumW;
            $lbSW  = 35;
            $valSW = $sumW - $lbSW;

            $taxAmt = $po->tax_status ? ($po->tax ?? ($po->subtotal * 0.11)) : 0;

            $summaryRows = [
                ['Total',      $fmt($po->subtotal),    false],
                ['Disc',       '-',                    false],
            ];
            if ($po->tax_status) {
                $summaryRows[] = ['PPN (11%)', $fmt($taxAmt), false];
            }
            $summaryRows[] = ['Grand Total', $fmt($po->grand_total), true];

            \Fpdf::SetDrawColor(0, 0, 0);
            \Fpdf::SetLineWidth(0.2);
            foreach ($summaryRows as $sr) {
                \Fpdf::SetXY($sumX, $sumY);
                if ($sr[2]) {
                    \Fpdf::SetFillColor(...$blue);
                    \Fpdf::SetTextColor(...$white);
                    \Fpdf::SetFont('Arial', 'B', 8);
                    \Fpdf::Cell($lbSW,  6, $sr[0], 1, 0, 'L', true);
                    \Fpdf::Cell($valSW, 6, $sr[1], 1, 1, 'R', true);
                } else {
                    \Fpdf::SetFillColor(245, 245, 245);
                    \Fpdf::SetTextColor(0, 0, 0);
                    \Fpdf::SetFont('Arial', '', 8);
                    \Fpdf::Cell($lbSW,  5, $sr[0], 1, 0, 'L', true);
                    \Fpdf::Cell($valSW, 5, $sr[1], 1, 1, 'R', true);
                }
                $sumY = \Fpdf::GetY();
            }

            // Terbilang
            \Fpdf::SetXY($lm, $sumY + 2);
            \Fpdf::SetFont('Arial', 'I', 7);
            \Fpdf::SetTextColor(60, 60, 60);
            \Fpdf::Cell($printW, 5, 'Terbilang: ' . ucfirst($this->terbilang((int) round($po->grand_total))) . ' Rupiah', 0, 1, 'L');
        }

        // ── FOOTER: Two signature columns ───────────────────────
        $footY  = \Fpdf::GetY() + 10;
        $qrSize = 20;
        $ttdW   = 80;

        $financeSignoff  = $po->signoffs->where('sign_status', 'approved')->whereNotIn('role', ['customer'])->first();
        $customerSignoff = $po->signoffs->where('role', 'customer')->where('sign_status', 'approved')->first();

        $creatorName = $this->shortenName($po->creator->name ?? auth()->user()->name ?? '');
        $custSigName = $this->shortenName($customer->nama_customer ?? 'Customer');
        $rightTtdX   = $pw - $rm - $ttdW;
        $qrY         = $footY + 6;

        // ── Kiri: Purchasing ──
        \Fpdf::SetFont('Arial', '', 8); \Fpdf::SetTextColor(80, 80, 80);
        \Fpdf::SetXY($lm, $footY);
        \Fpdf::Cell($ttdW, 5, 'Purchasing', 0, 1, 'L');

        if ($financeSignoff && $financeSignoff->sign_status === 'approved' && $financeSignoff->verification_code) {
            $verifyUrl    = url('/verify/' . $financeSignoff->verification_code);
            $signerName   = $this->shortenName($financeSignoff->signedBy->name ?? $creatorName);
            $qrFile       = $this->generateQrTempFile($verifyUrl);
            if ($qrFile) { \Fpdf::Image($qrFile, $lm, $qrY, $qrSize, $qrSize); unlink($qrFile); }
            $txtX = $lm + $qrSize + 3;
            \Fpdf::SetFont('Arial', 'I', 6.5); \Fpdf::SetTextColor(80, 80, 80);
            \Fpdf::SetXY($txtX, $qrY + 3);
            \Fpdf::Cell(45, 3.5, 'Ditandatangani elektronik:', 0, 1, 'L');
            \Fpdf::SetFont('Arial', 'B', 7); \Fpdf::SetTextColor(...$blue);
            \Fpdf::SetX($txtX); \Fpdf::Cell(45, 3.5, strtoupper($signerName), 0, 1, 'L');
            \Fpdf::SetFont('Arial', '', 6.5); \Fpdf::SetTextColor(80, 80, 80);
            \Fpdf::SetX($txtX); \Fpdf::Cell(45, 3.5, $financeSignoff->signed_at->format('d-m-Y'), 0, 1, 'L');
            \Fpdf::SetX($txtX); \Fpdf::Cell(45, 3.5, $financeSignoff->signed_at->setTimezone('Asia/Jakarta')->format('H:i:s') . ' WIB', 0, 1, 'L');
        }
        $lineYL = $qrY + $qrSize + 3;
        \Fpdf::SetDrawColor(0, 0, 0); \Fpdf::SetLineWidth(0.4);
        \Fpdf::Line($lm, $lineYL, $lm + $ttdW, $lineYL);
        \Fpdf::SetFont('Arial', 'B', 8); \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetXY($lm, $lineYL + 2);
        \Fpdf::Cell($ttdW, 5, strtoupper($creatorName), 0, 1, 'C');

        // ── Kanan: Mengetahui ──
        \Fpdf::SetFont('Arial', '', 8); \Fpdf::SetTextColor(80, 80, 80);
        \Fpdf::SetXY($rightTtdX, $footY);
        \Fpdf::Cell($ttdW, 5, 'Mengetahui', 0, 1, 'L');

        if ($customerSignoff && $customerSignoff->sign_status === 'approved' && $customerSignoff->verification_code) {
            $verifyUrl = url('/verify/' . $customerSignoff->verification_code);
            $qrFile    = $this->generateQrTempFile($verifyUrl);
            if ($qrFile) { \Fpdf::Image($qrFile, $rightTtdX, $qrY, $qrSize, $qrSize); unlink($qrFile); }
            $txtX2 = $rightTtdX + $qrSize + 3;
            \Fpdf::SetFont('Arial', 'I', 6.5); \Fpdf::SetTextColor(80, 80, 80);
            \Fpdf::SetXY($txtX2, $qrY + 3);
            \Fpdf::Cell(45, 3.5, 'Ditandatangani elektronik:', 0, 1, 'L');
            \Fpdf::SetFont('Arial', 'B', 7); \Fpdf::SetTextColor(...$blue);
            \Fpdf::SetX($txtX2); \Fpdf::Cell(45, 3.5, strtoupper($custSigName), 0, 1, 'L');
            \Fpdf::SetFont('Arial', '', 6.5); \Fpdf::SetTextColor(80, 80, 80);
            \Fpdf::SetX($txtX2); \Fpdf::Cell(45, 3.5, $customerSignoff->signed_at->format('d-m-Y'), 0, 1, 'L');
            \Fpdf::SetX($txtX2); \Fpdf::Cell(45, 3.5, $customerSignoff->signed_at->setTimezone('Asia/Jakarta')->format('H:i:s') . ' WIB', 0, 1, 'L');
        }
        $lineYR = $qrY + $qrSize + 3;
        \Fpdf::SetDrawColor(0, 0, 0); \Fpdf::SetLineWidth(0.4);
        \Fpdf::Line($rightTtdX, $lineYR, $rightTtdX + $ttdW, $lineYR);
        \Fpdf::SetFont('Arial', 'B', 8); \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetXY($rightTtdX, $lineYR + 2);
        \Fpdf::Cell($ttdW, 5, strtoupper($custSigName), 0, 1, 'C');

        $filename = 'PO_' . str_replace(['/', '\\', ' '], '_', $po->po_number ?? $id) . '.pdf';
        \Fpdf::Output('I', $filename);
        exit;
    }

    private function terbilang(int $n): string
    {
        if ($n < 0) return 'minus ' . $this->terbilang(-$n);
        $words = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan',
                  'sepuluh', 'sebelas', 'dua belas', 'tiga belas', 'empat belas', 'lima belas',
                  'enam belas', 'tujuh belas', 'delapan belas', 'sembilan belas'];
        if ($n === 0)  return 'nol';
        if ($n < 20)   return $words[$n];
        if ($n < 100)  return $words[(int)($n / 10)] . ' puluh' . ($n % 10 ? ' ' . $words[$n % 10] : '');
        if ($n < 200)  return 'seratus' . ($n % 100 ? ' ' . $this->terbilang($n % 100) : '');
        if ($n < 1000) return $words[(int)($n / 100)] . ' ratus' . ($n % 100 ? ' ' . $this->terbilang($n % 100) : '');
        if ($n < 2000) return 'seribu' . ($n % 1000 ? ' ' . $this->terbilang($n % 1000) : '');
        if ($n < 1000000)    return $this->terbilang((int)($n / 1000)) . ' ribu' . ($n % 1000 ? ' ' . $this->terbilang($n % 1000) : '');
        if ($n < 1000000000) return $this->terbilang((int)($n / 1000000)) . ' juta' . ($n % 1000000 ? ' ' . $this->terbilang($n % 1000000) : '');
        return $this->terbilang((int)($n / 1000000000)) . ' miliar' . ($n % 1000000000 ? ' ' . $this->terbilang($n % 1000000000) : '');
    }

    private function shortenName(string $name): string
    {
        $parts = explode(' ', trim($name));
        if (count($parts) <= 2) return $name;
        $short = $parts[0] . ' ' . $parts[1];
        for ($i = 2; $i < count($parts); $i++) {
            $short .= ' ' . strtoupper(substr($parts[$i], 0, 1)) . '.';
        }
        return $short;
    }

    private function generateQrTempFile(string $url): ?string
    {
        try {
            $qrApiUrl  = 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=' . urlencode($url);
            $qrContent = @file_get_contents($qrApiUrl);
            if (!$qrContent) return null;

            $qrImage  = imagecreatefromstring($qrContent);
            $logoPath = public_path('assets/logo.png');

            if (file_exists($logoPath)) {
                $logo    = imagecreatefrompng($logoPath);
                $qrW     = imagesx($qrImage);
                $qrH     = imagesy($qrImage);
                $logoW   = imagesx($logo);
                $logoH   = imagesy($logo);
                $logoQrW = (int)($qrW / 5);
                $scale   = $logoQrW / $logoW;
                $logoQrH = (int)($logoH * $scale);
                $fromW   = (int)(($qrW - $logoQrW) / 2);
                $fromH   = (int)(($qrH - $logoQrH) / 2);
                $white   = imagecolorallocate($qrImage, 255, 255, 255);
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

    public function preview_2($id)
    {
        $po = PurchaseOrder::with([
            'items.product.brand',
            'items.product.formulation',
            'items.formula',
            'items.uom',
            'customer',
            'supplier',
            'brand',
            'statusOrder',
            'currency',
            'category',
            'creator',
            'poSource',
            'signoffs.signedBy',
        ])->findOrFail($id);

        $supplier = $po->supplier ?? null;
        $customer = $po->customer ?? null;
        $company  = $po->poSource ?? null;

        $logoPath = public_path('assets/logo.png');
        if ($company && $company->logo_path) {
            $companyLogo = storage_path('app/public/' . ltrim(str_replace('storage/', '', $company->logo_path), '/'));
            if (file_exists($companyLogo)) $logoPath = $companyLogo;
        }

        $showPrices = auth()->user()->can('view purchase order prices');
        $blue   = [0, 84, 166];
        $dgray  = [80, 80, 80];
        $lgray  = [220, 220, 220];
        $white  = [255, 255, 255];
        $pw = 210; $lm = 15; $rm = 15; $printW = $pw - $lm - $rm;

        \Fpdf::AddPage('P', 'A4');
        \Fpdf::SetMargins($lm, $lm, $rm);
        \Fpdf::SetAutoPageBreak(true, 20);
        \Fpdf::AliasNbPages();

        $halfW  = $printW / 2 - 5;
        $rightX = $lm + $printW / 2 + 5;
        $rightW = $printW / 2 - 5;

        $logoW = 55; $logoH = 16;
        if (file_exists($logoPath)) \Fpdf::Image($logoPath, $lm, $lm, $logoW, $logoH);

        \Fpdf::SetFont('Arial', 'B', 14);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetXY($rightX, $lm);
        \Fpdf::Cell($rightW, 8, 'PURCHASE ORDER', 0, 1, 'C');

        \Fpdf::SetDrawColor(0, 0, 0);
        \Fpdf::SetLineWidth(0.5);
        \Fpdf::Line($rightX, $lm + 8, $rightX + $rightW, $lm + 8);

        $infoRows = [
            ['No PO',      $po->po_number ?? '-'],
            ['Tanggal PO', $po->po_date ? Carbon::parse($po->po_date)->format('d/m/Y') : '-'],
            ['Dari',       $company ? $company->nama . ($company->code ? ' (' . $company->code . ')' : '') : '-'],
        ];
        $iy = $lm + 10;
        $lbW = 28;
        foreach ($infoRows as $r) {
            \Fpdf::SetFont('Arial', '', 7);
            \Fpdf::SetTextColor(60, 60, 60);
            \Fpdf::SetXY($rightX, $iy);
            \Fpdf::Cell($lbW, 5, $r[0], 0, 0, 'L');
            \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
            \Fpdf::SetFont('Arial', 'B', 7);
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::Cell($rightW - $lbW - 3, 5, $r[1], 0, 1, 'L');
            $iy += 5;
        }

        $supY = $lm + $logoH + 5;
        $supplierName = $supplier ? ($supplier->full_name ?? $supplier->supplier_name) : '-';
        $supplierAddr = $supplier ? ($supplier->address ?? '-') : '-';

        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetTextColor(60, 60, 60);
        \Fpdf::SetXY($lm, $supY);
        \Fpdf::Cell(20, 5, 'Nama Supplier', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', 'B', 7);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::Cell($halfW - 23, 5, $supplierName, 0, 1, 'L');

        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetTextColor(60, 60, 60);
        \Fpdf::SetXY($lm, $supY + 5);
        \Fpdf::Cell(20, 5, 'Kirim Ke', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetXY($lm + 23, $supY + 5);
        \Fpdf::MultiCell($halfW - 23, 4, $supplierAddr, 0, 'L');

        $afterHeaderY = \Fpdf::GetY() + 4;
        \Fpdf::SetDrawColor(180, 180, 180);
        \Fpdf::SetLineWidth(0.3);
        \Fpdf::Line($lm, $afterHeaderY - 2, $pw - $rm, $afterHeaderY - 2);
        \Fpdf::SetY($afterHeaderY);

        $cNo   = 10;
        $cNetto= 20;
        $cForm = 30;
        $cQty  = 15;
        if ($showPrices) {
            $cHarga= 25;
            $cSub  = 30;
            $cDesc = $printW - 10 - 20 - 35 - 20 - 25 - 30;
        } else {
            $cHarga= 0;
            $cSub  = 0;
            $cDesc = $printW - 10 - 20 - 35 - 20;
        }

        \Fpdf::SetFillColor(50, 50, 50);
        \Fpdf::SetTextColor(...$white);
        \Fpdf::SetFont('Arial', 'B', 7);
        \Fpdf::SetDrawColor(180, 180, 180);
        \Fpdf::SetLineWidth(0.2);
        $headerCols = [
            [$cNo, 'No', 'C'], [$cDesc, 'Deskripsi', 'L'], [$cNetto, 'Netto', 'C'],
            [$cForm, 'No Formulasi', 'C'], [$cQty, 'Qty', 'C'],
        ];
        if ($showPrices) {
            $headerCols[] = [$cHarga, 'Harga', 'C'];
            $headerCols[] = [$cSub, 'Sub Total', 'C'];
        }
        foreach ($headerCols as $h) {
            \Fpdf::Cell($h[0], 6, $h[1], 1, 0, $h[2], true);
        }
        \Fpdf::Ln();

        $totalRows = 15;
        $items = $po->items;
        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetTextColor(0, 0, 0);

        for ($i = 0; $i < $totalRows; $i++) {
            $item = $items[$i] ?? null;
            $fill = ($i % 2 === 0);
            \Fpdf::SetFillColor(248, 248, 248);

            if ($item) {
                $prodName = '';
                if ($item->product) {
                    $prodName = $item->product->name ?? '-';
                    if ($item->product->brand) $prodName = strtoupper($item->product->brand->brand_name) . ' ' . $prodName;
                }
                $desc = $item->description ?? '';
                if ($prodName) {
                    $desc = $desc ? $desc . ' - ' . $prodName : $prodName;
                }
                if (!$desc) $desc = '-';

                $noBpom = '';
                if ($item->formula_id) {
                    $noBpom = \App\Models\Product::where('formulation_id', $item->formula_id)->value('no_bpom') ?? '';
                }
                if ($noBpom) $desc .= "\n" . $noBpom;

                $nettoVal = floatval($item->netto);
                $netto    = ($nettoVal > 0)
                    ? rtrim(rtrim(number_format($nettoVal, 3, ',', '.'), '0'), ',') . ' ' . ($item->uom?->symbol ?? '')
                    : '-';
                $formulaNo = $item->formula ? $item->formula->formula_no : '';
                $qty       = number_format($item->qty, 0, ',', '.');

                $charsPerLine = max(1, (int)floor($cDesc / 1.8));
                $segments = explode("\n", $desc);
                $lines = 0;
                foreach ($segments as $seg) {
                    $lines += max(1, ceil(strlen($seg) / $charsPerLine));
                }
                $rowH  = max(5, $lines * 4 + 2);

                $x = \Fpdf::GetX();
                $y = \Fpdf::GetY();

                if ($fill) {
                    \Fpdf::SetFillColor(248, 248, 248);
                    \Fpdf::Rect($x, $y, $cNo + $cDesc + $cNetto + $cForm + $cQty + $cHarga + $cSub, $rowH, 'F');
                }

                \Fpdf::SetXY($x, $y);
                \Fpdf::Cell($cNo, $rowH, $i + 1, 1, 0, 'C');

                \Fpdf::SetXY($x + $cNo, $y);
                \Fpdf::MultiCell($cDesc, 4, $desc, 0, 'L');
                \Fpdf::Rect($x + $cNo, $y, $cDesc, $rowH);

                \Fpdf::SetXY($x + $cNo + $cDesc, $y);
                \Fpdf::Cell($cNetto, $rowH, $netto,     1, 0, 'C');
                \Fpdf::Cell($cForm,  $rowH, $formulaNo, 1, 0, 'C');
                \Fpdf::Cell($cQty,   $rowH, $qty,       1, 0, 'C');
                if ($showPrices) {
                    $harga     = 'Rp. ' . number_format($item->price_per_qty, 0, '.', '.');
                    $sub       = 'Rp. ' . number_format($item->qty * $item->price_per_qty, 0, '.', '.');
                    \Fpdf::Cell($cHarga, $rowH, $harga, 1, 0, 'R');
                    \Fpdf::Cell($cSub,   $rowH, $sub,   1, 1, 'R');
                } else {
                    \Fpdf::Ln();
                }

                \Fpdf::SetXY($x, $y + $rowH);
            } else {
                \Fpdf::Cell($cNo,   5, '', 1, 0, 'C', $fill);
                \Fpdf::Cell($cDesc, 5, '', 1, 0, 'L', $fill);
                \Fpdf::Cell($cNetto,5, '', 1, 0, 'C', $fill);
                \Fpdf::Cell($cForm, 5, '', 1, 0, 'C', $fill);
                \Fpdf::Cell($cQty,  5, '', 1, 0, 'C', $fill);
                if ($showPrices) {
                    \Fpdf::Cell($cHarga,5, '', 1, 0, 'R', $fill);
                    \Fpdf::Cell($cSub,  5, '', 1, 1, 'R', $fill);
                } else {
                    \Fpdf::Ln();
                }
            }
        }

        $noteY  = \Fpdf::GetY() + 2;
        $noteW  = $printW * 0.45;
        $totalX = $lm + $noteW + 5;
        $totalW = $printW - $noteW - 5;
        $noteH  = 25;

        \Fpdf::SetFillColor(200, 210, 200);
        \Fpdf::SetDrawColor(150, 150, 150);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetXY($lm, $noteY);
        \Fpdf::Cell($noteW, 5, 'Note', 1, 1, 'L', true);
        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetXY($lm, $noteY + 5);
        \Fpdf::SetFillColor(220, 230, 220);
        \Fpdf::Cell($noteW, $noteH, '', 1, 0, 'L', true);

        $sy = $noteY;
        if ($showPrices) {
            $taxAmt = $po->tax_status ? $po->tax : 0;
            $sumRows = [
                ['Total',        'Rp. ' . number_format($po->subtotal, 0, '.', '.'),    false],
                ['PPN / VAT 11%','Rp.  ' . number_format($taxAmt, 0, '.', '.'),         false],
                ['Ongkir',       '',                                                    false],
                ['GRAND TOTAL',  'Rp. ' . number_format($po->grand_total, 0, '.', '.'), true],
            ];

            foreach ($sumRows as $sr) {
                \Fpdf::SetXY($totalX, $sy);
                if ($sr[2]) {
                    \Fpdf::SetFillColor(50, 50, 50);
                    \Fpdf::SetTextColor(...$white);
                    \Fpdf::SetFont('Arial', 'B', 8);
                    \Fpdf::Cell($totalW / 2, 6, $sr[0], 1, 0, 'L', true);
                    \Fpdf::Cell($totalW / 2, 6, $sr[1], 1, 1, 'R', true);
                } else {
                    \Fpdf::SetFillColor(240, 240, 240);
                    \Fpdf::SetTextColor(0, 0, 0);
                    \Fpdf::SetFont('Arial', '', 8);
                    \Fpdf::Cell($totalW / 2, 6, $sr[0], 1, 0, 'L', true);
                    \Fpdf::Cell($totalW / 2, 6, $sr[1], 1, 1, 'R', true);
                }
                $sy += 6;
            }
        }

        $footY  = max(\Fpdf::GetY(), $noteY + $noteH + 5) + 18;
        $colTtd = $printW / 3;
        $qrSize = 18;

        $financeSignoff = $po->signoffs->where('sign_status', 'approved')->whereNotIn('role', ['customer'])->first();
        $creatorName    = $this->shortenName($po->creator->name ?? auth()->user()->name ?? '');

        $dateStr = 'Bandung, ' . Carbon::now()->locale('id')->isoFormat('DD MMM YYYY');
        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetTextColor(80, 80, 80);
        \Fpdf::SetXY($lm + $colTtd * 2, $footY - 8);
        \Fpdf::Cell($colTtd, 4, $dateStr, 0, 1, 'C');

        $ttdStartY = $footY + 6;

        $cols = [
            ['label' => 'Menyetujui',  'name' => 'Hamdan Busyari',      'qr' => false],
            ['label' => 'Mengetahui',  'name' => 'Siti Maulina Rahayu', 'qr' => false],
            ['label' => 'Dibuat Oleh', 'name' => $creatorName,          'qr' => true, 'signoff' => $financeSignoff],
        ];

        foreach ($cols as $idx => $col) {
            $colX = $lm + $idx * $colTtd;

            \Fpdf::SetFont('Arial', '', 8);
            \Fpdf::SetTextColor(80, 80, 80);
            \Fpdf::SetXY($colX, $ttdStartY - 8);
            \Fpdf::Cell($colTtd, 5, $col['label'], 0, 1, 'C');

            if ($col['qr'] && isset($col['signoff']) && $col['signoff'] && $col['signoff']->verification_code) {
                $signoff   = $col['signoff'];
                $verifyUrl = url('/verify/' . $signoff->verification_code);
                $qrFile    = $this->generateQrTempFile($verifyUrl);
                $qrX       = $colX + 8;
                if ($qrFile) { \Fpdf::Image($qrFile, $qrX, $ttdStartY - 2, $qrSize, $qrSize); unlink($qrFile); }

                $txtX = $qrX + $qrSize + 1;
                \Fpdf::SetFont('Arial', 'I', 5.5); \Fpdf::SetTextColor(120, 120, 120);
                \Fpdf::SetXY($txtX, $ttdStartY);
                \Fpdf::Cell(25, 3, 'Ditandatangani elektronik:', 0, 1, 'L');
                \Fpdf::SetFont('Arial', 'B', 6); \Fpdf::SetTextColor(0, 0, 0);
                \Fpdf::SetX($txtX);
                \Fpdf::Cell(25, 3, strtoupper($col['name']), 0, 1, 'L');
                \Fpdf::SetFont('Arial', '', 5.5); \Fpdf::SetTextColor(120, 120, 120);
                \Fpdf::SetX($txtX);
                \Fpdf::Cell(25, 3, $signoff->signed_at->format('d-m-Y'), 0, 1, 'L');
                \Fpdf::SetX($txtX);
                \Fpdf::Cell(25, 3, $signoff->signed_at->setTimezone('Asia/Jakarta')->format('H:i:s') . ' WIB', 0, 1, 'L');
            }

            $lineY = $ttdStartY + $qrSize + 4;
            \Fpdf::SetLineWidth(0.3); \Fpdf::SetDrawColor(0, 0, 0);
            \Fpdf::Line($colX + 2, $lineY, $colX + $colTtd - 2, $lineY);
            \Fpdf::SetFont('Arial', 'B', 7); \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetXY($colX, $lineY + 2);
            \Fpdf::Cell($colTtd, 4, strtoupper($col['name']), 0, 1, 'C');
        }

        $filename = 'PO_' . str_replace(['/', '\\', ' '], '_', $po->po_number ?? $id) . '.pdf';
        \Fpdf::Output('I', $filename);
        exit;
    }
}
