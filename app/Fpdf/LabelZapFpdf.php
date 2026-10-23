<?php

namespace App\Fpdf;

class LabelZapFpdf extends SekunderLabelFpdf
{
    private const CODE = 'JS24012';

    private const FOOTER_CODE = '24090009';

    private const COMPANY = 'PT. Lunaray Cahya Abadi - [SCK]';

    public function __construct($boxes)
    {
        $this->pageW = 100;
        $this->pageH = 100;
        $this->margin = 5;

        parent::__construct($boxes);
    }

    protected function drawLabel($box)
    {
        $x = $this->margin;
        $y = $this->margin;
        $w = $this->usableW;
        $headerH = 12;
        $rowH = 9;
        $labelW = 22;
        $valueX = $x + $labelW;
        $valueW = $w - $labelW;

        $pi = $box->relationLoaded('productionItem') ? $box->productionItem : null;
        $production = $pi && $pi->relationLoaded('production') ? $pi->production : null;
        $product = $production && $production->relationLoaded('product') ? $production->product : null;
        $uom = $production && $production->relationLoaded('uom') ? $production->uom : null;
        $productName = trim((string) ($product?->name ?? $box->product_name ?? '-'));
        $netto = (float) ($production?->netto ?? 0);
        $nettoText = $this->formatNetto($netto).' '.($uom?->symbol ?? 'gr');
        $displayName = trim($productName.' '.$nettoText);
        $quantity = $this->formatQuantity($box->total_units ?? 0).' Pcs';
        $batch = (string) ($box->batch_number ?? '-');
        $expired = $pi?->expired_date ? date('my', strtotime($pi->expired_date)) : '-';
        $boxNumber = (string) ($box->box_number ?? '-');

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.3);
        $this->Rect($x, $y, $w, $this->usableH);

        $logo = public_path('assets/logo-juva.png');
        if (! is_file($logo) || ! is_readable($logo)) {
            throw new \RuntimeException('Logo JUVA tidak ditemukan untuk template Label Zap.');
        }

        $logoW = 20;
        $logoH = 8.3;
        $this->Image($logo, $x + ($w - $logoW) / 2, $y + ($headerH - $logoH) / 2, $logoW, $logoH);
        $this->Line($x, $y + $headerH, $x + $w, $y + $headerH);

        $rows = [
            ['Kode', self::CODE],
            ['Nama Produk', $displayName],
            ['Kuantitas', $quantity],
            ['Nomor Batch', $batch],
            ['Kadaluarsa', $expired],
            ['No. Dus', $boxNumber],
        ];

        foreach ($rows as $index => [$label, $value]) {
            $rowY = $y + $headerH + ($index * $rowH);
            $this->Line($x, $rowY + $rowH, $x + $w, $rowY + $rowH);
            $this->Line($valueX, $rowY, $valueX, $rowY + $rowH);

            $this->SetFont('Helvetica', 'B', 8);
            $this->SetXY($x + 1, $rowY);
            $this->Cell($labelW - 2, $rowH, $label, 0, 0, 'L');

            $availableW = $valueW - 2;
            if ($index >= 4) {
                $availableW -= 22;
            }
            $this->fitText($value, max(10, $availableW), 8, 6);
            $this->SetXY($valueX + 1, $rowY);
            $this->Cell(max(10, $availableW), $rowH, $value, 0, 0, 'L');
        }

        $footerY = $y + $headerH + (6 * $rowH);
        $this->Line($x, $footerY, $x + $w, $footerY);
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetXY($x + 1, $footerY + 0.5);
        $this->Cell($w - 2, 6, self::FOOTER_CODE, 0, 0, 'C');

        $this->fitText($displayName, $w - 4, 8.5, 6, 'B');
        $this->SetXY($x + 2, $footerY + 6.5);
        $this->Cell($w - 4, 7, $displayName, 0, 0, 'C');

        $this->fitText(self::COMPANY, $w - 4, 8.5, 6, 'B');
        $this->SetXY($x + 2, $footerY + 13.5);
        $this->Cell($w - 4, 7, self::COMPANY, 0, 0, 'C');

        $qrSize = 17.5;
        $qrX = $x + $w - $qrSize - 1;
        $qrY = $y + $headerH + (4 * $rowH) + (($rowH * 2 - $qrSize) / 2);
        $qrFile = $this->generateQrTempFile($this->qrDataUrl($box));
        if ($qrFile) {
            $this->Rect($qrX - 0.5, $qrY - 0.5, $qrSize + 1, $qrSize + 1);
            $this->Image($qrFile, $qrX, $qrY, $qrSize, $qrSize);
        }

        return [$qrFile];
    }

    private function fitText(string $text, float $width, float $maxSize, float $minSize, string $style = ''): void
    {
        for ($size = $maxSize; $size >= $minSize; $size -= 0.5) {
            $this->SetFont('Helvetica', $style, $size);
            if ($this->GetStringWidth($text) <= $width) {
                return;
            }
        }

        $this->SetFont('Helvetica', $style, $minSize);
    }

    private function formatNetto(float $value): string
    {
        return $value == (int) $value
            ? number_format($value, 0, ',', '.')
            : rtrim(rtrim(number_format($value, 3, ',', '.'), '0'), ',');
    }
}
