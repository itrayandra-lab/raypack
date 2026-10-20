<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class SekunderLabelFpdf extends Fpdf
{
    protected $boxes;
    protected array $companyLogos = [];
    protected $margin = 5;
    protected $pageW = 100;
    protected $pageH = 100;
    protected $usableW;
    protected $usableH;
    protected $colW;
    protected $rowH;

    public function __construct($boxes, array $companyLogos = [])
    {
        parent::__construct('P', 'mm', [$this->pageW, $this->pageH]);
        $this->boxes = $boxes;
        $this->usableW = $this->pageW - 2 * $this->margin;
        $this->usableH = $this->pageH - 2 * $this->margin;
        $this->colW = $this->usableW / 3;
        $this->rowH = $this->usableH / 7;
        $this->SetAutoPageBreak(false);

        foreach ($companyLogos as $code => $logoPath) {
            $code = strtoupper(trim((string) $code));
            if ($code !== '' && $logoPath) {
                $this->companyLogos[$code] = $logoPath;
            }
        }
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
        $companyLogo = $this->companyLogoPath($production);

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
        $expDateStr = $expDate ? date('my', strtotime($expDate)) : '-';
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

        // QR Code di col 3, rowspan 2 (rows 6-7), dicetak 22mm.
        // Isi: 1 URL untuk internal & publik (/s/dus/{uuid}).
        $qrSize = 22;
        $qrX = $x0 + 2 * $cw + ($cw - $qrSize) / 2;
        $qrY = $row6y + ($rh * 2 - $qrSize) / 2;
        $qrUrl = $this->qrDataUrl($box);

        $qrFile = $this->generateQrTempFile($qrUrl, $companyLogo);
        if ($qrFile) {
            $this->Image($qrFile, $qrX, $qrY, $qrSize, $qrSize);
        }

        return [$qrFile];
    }

    /**
     * Payload QR: URL publik verifikasi dus berbasis UUID.
     * Contoh: https://domain/s/dus/{uuid}
     */
    public function qrDataUrl($box): string
    {
        $uuid = (string) ($box->uuid ?? '');
        try {
            return route('public.dus.show', ['uuid' => $uuid], true);
        } catch (\Throwable $e) {
            return url('/s/dus/' . $uuid);
        }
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

    protected function companyLogoPath($production): ?string
    {
        if (!$production || !$production->relationLoaded('poItems')) {
            return null;
        }

        $supplierCodes = $production->poItems
            ->map(fn($poItem) => strtoupper(trim((string) ($poItem->purchaseOrder?->supplier?->supplier_code ?? ''))))
            ->values();

        if ($supplierCodes->isEmpty() || $supplierCodes->contains('')) {
            return null;
        }

        $uniqueCodes = $supplierCodes->unique();
        if ($uniqueCodes->count() !== 1) {
            return null;
        }

        $logoPath = $this->companyLogos[$uniqueCodes->first()] ?? null;
        if (!$logoPath) {
            return null;
        }

        $fullPath = storage_path('app/public/' . ltrim(str_replace('storage/', '', $logoPath), '/'));

        return (is_file($fullPath) && is_readable($fullPath)) ? $fullPath : null;
    }

    protected function generateQrTempFile(string $url, ?string $companyLogoPath = null): ?string
    {
        $options = ['size' => 500, 'ecc' => 'M', 'logo_ratio' => 0.30];
        if ($companyLogoPath) {
            $options['logo'] = $companyLogoPath;
        }

        return qr_generate_temp_file($url, $options);
    }
}
