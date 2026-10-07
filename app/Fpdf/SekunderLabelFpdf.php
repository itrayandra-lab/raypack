<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class SekunderLabelFpdf extends Fpdf
{
    protected $boxes;
    protected $margin = 5;
    protected $pageW = 100;
    protected $pageH = 100;
    protected $usableW;
    protected $usableH;
    protected $colW;
    protected $rowH;

    public function __construct($boxes)
    {
        parent::__construct('P', 'mm', [$this->pageW, $this->pageH]);
        $this->boxes = $boxes;
        $this->usableW = $this->pageW - 2 * $this->margin;
        $this->usableH = $this->pageH - 2 * $this->margin;
        $this->colW = $this->usableW / 3;
        $this->rowH = $this->usableH / 7;
        $this->SetAutoPageBreak(false);
    }

    public function build()
    {
        $tmpFiles = [];
        foreach ($this->boxes as $box) {
            $this->AddPage();
            $tmpFiles = array_merge($tmpFiles, $this->drawLabel($box));
        }
        $this->cleanupTempFiles($tmpFiles);
        return $this->Output('S', 'label-dus-sekunder.pdf');
    }

    protected function cleanupTempFiles(array $files)
    {
        foreach ($files as $f) {
            if ($f && file_exists($f)) {
                @unlink($f);
            }
        }
    }

    protected function drawLabel($box)
    {
        $x0 = $this->margin;
        $y0 = $this->margin;
        $cw = $this->colW;
        $rh = $this->rowH;

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.3);

        $this->Rect($x0, $y0, $this->usableW, $this->usableH);

        $pi = $box->relationLoaded('productionItem') ? $box->productionItem : null;
        $production = $pi && $pi->relationLoaded('production') ? $pi->production : null;
        $product = $production && $production->relationLoaded('product') ? $production->product : null;
        $brand = $product && $product->relationLoaded('brand') ? $product->brand : null;
        $prodUom = $production && $production->relationLoaded('uom') ? $production->uom : null;

        $brandName = $brand?->brand_name ?? $this->extractBrandFromNamaProduk($box->nama_produk ?? '');
        $productName = $product?->name ?? $this->extractProductFromNamaProduk($box->nama_produk ?? '');
        $netto = $production?->netto ?? 0;
        $uomSymbol = $prodUom?->symbol ?? 'gr';
        $expDate = $pi?->expired_date ?? null;

        $labelFontSize = 8;
        $valueFontSize = 7;

        // Row 1: Brand name (3 col, center, uppercase)
        $this->SetFont('Helvetica', 'B', 10);
        $this->SetXY($x0, $y0);
        $this->Cell($this->usableW, $rh, strtoupper($brandName), 0, 2, 'C');
        $this->Line($x0, $y0 + $rh, $x0 + $this->usableW, $y0 + $rh);

        // Helper: draw a row with label (col 1) and value (col 2-3)
        $drawRow = function ($rowIdx, $label, $value, $valueColspan = 2) use ($x0, $y0, $cw, $rh, $labelFontSize, $valueFontSize) {
            $y = $y0 + $rowIdx * $rh;
            $this->SetFont('Helvetica', 'B', $labelFontSize);
            $this->SetXY($x0, $y);
            $this->Cell($cw, $rh, $label, 0, 0, 'L');
            $this->Line($x0 + $cw, $y, $x0 + $cw, $y + $rh);
            $valW = $cw * $valueColspan;
            $this->SetFont('Helvetica', '', $valueFontSize);
            $this->SetXY($x0 + $cw, $y);
            $this->Cell($valW, $rh, $value, 0, 0, 'L');
            $this->Line($x0, $y + $rh, $x0 + $this->usableW, $y + $rh);
        };

        // Row 2: Nama Produk
        $displayProduct = ucwords(strtolower($productName));
        if (strlen($displayProduct) > 40) $displayProduct = substr($displayProduct, 0, 38) . '..';
        $drawRow(1, 'Nama Produk', $displayProduct, 2);

        // Row 3: Berat Bersih
        $nettoFloat = (float) $netto;
        $fmtNettoAngka = ($nettoFloat == (int) $nettoFloat)
            ? number_format($nettoFloat, 0, ',', '.')
            : rtrim(rtrim(number_format($nettoFloat, 3, ',', '.'), '0'), ',');
        $fmtNetto = $fmtNettoAngka . ' ' . $uomSymbol;
        $drawRow(2, 'Berat Bersih', $fmtNetto, 2);

        // Row 4: Kuantitas
        $qty = (float)$box->qty_dus;
        $qtyFmt = $qty == (int)$qty ? number_format($qty, 0, ',', '.') : rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',');
        $drawRow(3, 'Kuantitas', $qtyFmt . ' pcs', 2);

        // Row 5: No Batch
        $drawRow(4, 'No Batch', $box->no_batch ?? '-', 2);

        // Row 6: Kadaluarsa (col 1) | Exp Date (col 2) | QR Code (col 3, rowspan 2)
        $row6y = $y0 + 5 * $rh;
        $this->SetFont('Helvetica', 'B', 8);
        $this->SetXY($x0, $row6y);
        $this->Cell($cw, $rh, 'Kadaluarsa', 0, 0, 'L');
        $this->Line($x0 + $cw, $row6y, $x0 + $cw, $row6y + $rh);
        $expDateStr = $expDate ? date('m/y', strtotime($expDate)) : '-';
        $this->SetFont('Helvetica', '', 8);
        $this->SetXY($x0 + $cw, $row6y);
        $this->Cell($cw, $rh, $expDateStr, 0, 0, 'L');
        $this->Line($x0 + $cw * 2, $row6y, $x0 + $cw * 2, $row6y + 2 * $rh);
        // Horizontal line only across cols 1-2 (not col 3 which is merged)
        $this->Line($x0, $row6y + $rh, $x0 + $cw * 2, $row6y + $rh);

        // Row 7: No Dus (col 1) | No Dus Value (col 2)
        $row7y = $y0 + 6 * $rh;
        $this->SetFont('Helvetica', 'B', 8);
        $this->SetXY($x0, $row7y);
        $this->Cell($cw, $rh, 'No Dus', 0, 0, 'L');
        $this->Line($x0 + $cw, $row7y, $x0 + $cw, $row7y + $rh);
        $this->SetFont('Helvetica', 'B', 10);
        $this->SetXY($x0 + $cw, $row7y);
        $this->Cell($cw, $rh, (string)($box->no_dus ?? '-'), 0, 0, 'L');

        // QR Code in col 3, rowspan 2 (rows 6-7)
        $qrSize = 18;
        $qrX = $x0 + 2 * $cw + ($cw - $qrSize) / 2;
        $qrY = $row6y + ($rh * 2 - $qrSize) / 2;
        $qrUrl = url('/portal/ppic/scan/' . ($box->uuid ?? ''));

        $logoPath = $this->resolveCompanyLogo($box);
        $qrFile = $this->generateQrTempFile($qrUrl, $logoPath);
        if ($qrFile) {
            $this->Image($qrFile, $qrX, $qrY, $qrSize, $qrSize);
        }

        return [$qrFile];
    }

    protected function extractBrandFromNamaProduk(string $namaProduk): string
    {
        $parts = explode(' ', trim($namaProduk));
        return $parts[0] ?? '';
    }

    protected function extractProductFromNamaProduk(string $namaProduk): string
    {
        $parts = explode(' ', trim($namaProduk));
        if (count($parts) <= 1) return $namaProduk;
        array_shift($parts);
        array_pop($parts);
        return implode(' ', $parts) ?: $namaProduk;
    }

    protected function resolveCompanyLogo($box): ?string
    {
        try {
            $pi = $box->productionItem ?? null;
            $production = $pi?->production ?? null;
            if (!$production) return null;

            $poItem = $production->poItems->first() ?? null;
            $supplier = $poItem?->purchaseOrder?->supplier ?? null;
            if (!$supplier || !$supplier->supplier_code) return null;

            $company = \App\Models\Company::where('code', $supplier->supplier_code)->first();
            if (!$company || !$company->logo_path) return null;

            $path = storage_path('app/public/' . ltrim(str_replace('storage/', '', $company->logo_path), '/'));
            return file_exists($path) ? $path : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function generateQrTempFile(string $url, ?string $logoPath = null): ?string
    {
        try {
            $qrSize = 600;
            $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=' . $qrSize . 'x' . $qrSize . '&ecc=H&data=' . urlencode($url);
            $qrContent = @file_get_contents($qrApiUrl);
            if (!$qrContent) return null;

            $qrImage = imagecreatefromstring($qrContent);
            if (!$logoPath || !file_exists($logoPath)) {
                $logoPath = public_path('assets/logo.png');
            }

            if (file_exists($logoPath)) {
                $logo = @imagecreatefromstring((string)file_get_contents($logoPath));
                if ($logo) {
                    imagealphablending($logo, true);
                    imagesavealpha($logo, true);
                    $qrW = imagesx($qrImage);
                    $qrH = imagesy($qrImage);
                    $logoW = imagesx($logo);
                    $logoH = imagesy($logo);
                    $logoQrW = (int)($qrW / 2.5);
                    $scale = $logoQrW / $logoW;
                    $logoQrH = (int)($logoH * $scale);
                    if ($logoQrH > $qrH / 2.5) {
                        $scale = ($qrH / 2.5) / $logoH;
                        $logoQrW = (int)($logoW * $scale);
                        $logoQrH = (int)($logoH * $scale);
                    }
                    $fromW = (int)(($qrW - $logoQrW) / 2);
                    $fromH = (int)(($qrH - $logoQrH) / 2);
                    $pad = 8;
                    $white = imagecolorallocate($qrImage, 255, 255, 255);
                    imagefilledrectangle($qrImage, $fromW - $pad, $fromH - $pad, $fromW + $logoQrW + $pad, $fromH + $logoQrH + $pad, $white);
                    imagecopyresampled($qrImage, $logo, $fromW, $fromH, 0, 0, $logoQrW, $logoQrH, $logoW, $logoH);
                    imagedestroy($logo);
                }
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
