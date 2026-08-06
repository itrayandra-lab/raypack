<?php

namespace App\Fpdf;

use App\Models\PurchaseOrder;
use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;

class PurchaseOrderPrint2Fpdf extends Fpdf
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

        $this->drawHeader();
        $afterHeaderY = $this->drawSupplierSection();
        $this->SetY($afterHeaderY);

        $this->drawTable();
        $this->drawNoteAndSummary();
        $this->drawSignature();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        return 'PO_' . str_replace(['/', '\\', ' '], '_', $this->po->po_number ?? $this->po->id) . '.pdf';
    }

    protected function drawHeader()
    {
        $po = $this->po;
        $rightX = $this->lm + $this->printW / 2 + 5;
        $rightW = $this->printW / 2 - 5;

        $logoPath = public_path('assets/logo.png');
        if ($this->company && $this->company->logo_path) {
            $companyLogo = storage_path('app/public/' . ltrim(str_replace('storage/', '', $this->company->logo_path), '/'));
            if (file_exists($companyLogo)) $logoPath = $companyLogo;
        }

        $logoW = 55;
        $logoH = 16;
        if (file_exists($logoPath)) {
            $this->Image($logoPath, $this->lm, $this->lm, $logoW, $logoH);
        }

        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($rightX, $this->lm);
        $this->Cell($rightW, 8, 'PURCHASE ORDER', 0, 1, 'C');

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $this->Line($rightX, $this->lm + 8, $rightX + $rightW, $this->lm + 8);

        $infoRows = [
            ['No PO', $po->po_number ?? '-'],
            ['Tanggal PO', $po->po_date ? Carbon::parse($po->po_date)->format('d/m/Y') : '-'],
            ['Dari', $this->company ? $this->company->nama . ($this->company->code ? ' (' . $this->company->code . ')' : '') : '-'],
        ];
        $iy = $this->lm + 10;
        $lbW = 28;
        foreach ($infoRows as $r) {
            $this->SetFont('Arial', '', 7);
            $this->SetTextColor(60, 60, 60);
            $this->SetXY($rightX, $iy);
            $this->Cell($lbW, 5, $r[0], 0, 0, 'L');
            $this->Cell(3, 5, ':', 0, 0, 'C');
            $this->SetFont('Arial', 'B', 7);
            $this->SetTextColor(0, 0, 0);
            $this->Cell($rightW - $lbW - 3, 5, $r[1], 0, 1, 'L');
            $iy += 5;
        }
    }

    protected function drawSupplierSection()
    {
        $halfW = $this->printW / 2 - 5;
        $logoH = 16;
        $supY = $this->lm + $logoH + 5;

        $supplierName = $this->supplier ? ($this->supplier->full_name ?? $this->supplier->supplier_name) : '-';
        $supplierAddr = $this->supplier ? ($this->supplier->address ?? '-') : '-';

        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(60, 60, 60);
        $this->SetXY($this->lm, $supY);
        $this->Cell(20, 5, 'Nama Supplier', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', 'B', 7);
        $this->SetTextColor(0, 0, 0);
        $this->Cell($halfW - 23, 5, $supplierName, 0, 1, 'L');

        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(60, 60, 60);
        $this->SetXY($this->lm, $supY + 5);
        $this->Cell(20, 5, 'Kirim Ke', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($this->lm + 23, $supY + 5);
        $this->MultiCell($halfW - 23, 4, $supplierAddr, 0, 'L');

        $afterHeaderY = $this->GetY() + 4;
        $this->SetDrawColor(180, 180, 180);
        $this->SetLineWidth(0.3);
        $this->Line($this->lm, $afterHeaderY - 2, $this->pw - $this->rm, $afterHeaderY - 2);

        return $afterHeaderY;
    }

    protected function drawTable()
    {
        $po = $this->po;
        $printW = $this->printW;

        $cNo = 10;
        $cNetto = 20;
        $cForm = 30;
        $cQty = 15;
        if ($this->showPrices) {
            $cHarga = 25;
            $cSub = 30;
            $cDesc = $printW - $cNo - $cNetto - $cForm - $cQty - $cHarga - $cSub;
        } else {
            $cHarga = 0;
            $cSub = 0;
            $cDesc = $printW - $cNo - $cNetto - $cForm - $cQty;
        }

        $this->SetFillColor(50, 50, 50);
        $this->SetTextColor(...$this->white);
        $this->SetFont('Arial', 'B', 7);
        $this->SetDrawColor(180, 180, 180);
        $this->SetLineWidth(0.2);
        $headerCols = [
            [$cNo, 'No', 'C'], [$cDesc, 'Deskripsi', 'L'], [$cNetto, 'Netto', 'C'],
            [$cForm, 'No Formulasi', 'C'], [$cQty, 'Qty', 'C'],
        ];
        if ($this->showPrices) {
            $headerCols[] = [$cHarga, 'Harga', 'C'];
            $headerCols[] = [$cSub, 'Sub Total', 'C'];
        }
        foreach ($headerCols as $h) {
            $this->Cell($h[0], 6, $h[1], 1, 0, $h[2], true);
        }
        $this->Ln();

        $totalRows = 15;
        $items = $po->items;
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(0, 0, 0);

        for ($i = 0; $i < $totalRows; $i++) {
            $item = $items[$i] ?? null;
            $fill = ($i % 2 === 0);
            $this->SetFillColor(248, 248, 248);

            if ($item) {
                $prodName = '';
                if ($item->item_type === 'INGREDIENT' && $item->ingredient) {
                    $prodName = $item->ingredient->ingredient_name ?? '-';
                } elseif ($item->item_type === 'PACKAGING' && $item->packaging) {
                    $prodName = \App\Models\PackagingType::formatDisplayName($item->packaging);
                } elseif ($item->product) {
                    $prodName = $item->product->name ?? '-';
                    if ($item->product->brand) $prodName = strtoupper($item->product->brand->brand_name) . ' ' . $prodName;
                }
                $desc = $item->display_description ?? '';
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
                $netto = ($nettoVal > 0)
                    ? rtrim(rtrim(number_format($nettoVal, 3, ',', '.'), '0'), ',') . ' ' . ($item->uom?->symbol ?? '')
                    : '-';
                $formulaNo = $item->formula ? $item->formula->formula_no : '';
                $qty = number_format($item->qty, 0, ',', '.');

                $charsPerLine = max(1, (int)floor($cDesc / 1.8));
                $segments = explode("\n", $desc);
                $lines = 0;
                foreach ($segments as $seg) {
                    $lines += max(1, ceil(strlen($seg) / $charsPerLine));
                }
                $rowH = max(5, $lines * 4 + 2);

                $x = $this->GetX();
                $y = $this->GetY();

                if ($fill) {
                    $this->SetFillColor(248, 248, 248);
                    $this->Rect($x, $y, $cNo + $cDesc + $cNetto + $cForm + $cQty + $cHarga + $cSub, $rowH, 'F');
                }

                $this->SetXY($x, $y);
                $this->Cell($cNo, $rowH, $i + 1, 1, 0, 'C');

                $this->SetXY($x + $cNo, $y);
                $this->MultiCell($cDesc, 4, $desc, 0, 'L');
                $this->Rect($x + $cNo, $y, $cDesc, $rowH);

                $this->SetXY($x + $cNo + $cDesc, $y);
                $this->Cell($cNetto, $rowH, $netto, 1, 0, 'C');
                $this->Cell($cForm, $rowH, $formulaNo, 1, 0, 'C');
                $this->Cell($cQty, $rowH, $qty, 1, 0, 'C');
                if ($this->showPrices) {
                    $harga = 'Rp. ' . number_format($item->price_per_qty, 0, '.', '.');
                    $sub = 'Rp. ' . number_format($item->qty * $item->price_per_qty, 0, '.', '.');
                    $this->Cell($cHarga, $rowH, $harga, 1, 0, 'R');
                    $this->Cell($cSub, $rowH, $sub, 1, 1, 'R');
                } else {
                    $this->Ln();
                }

                $this->SetXY($x, $y + $rowH);
            } else {
                $this->Cell($cNo, 5, '', 1, 0, 'C', $fill);
                $this->Cell($cDesc, 5, '', 1, 0, 'L', $fill);
                $this->Cell($cNetto, 5, '', 1, 0, 'C', $fill);
                $this->Cell($cForm, 5, '', 1, 0, 'C', $fill);
                $this->Cell($cQty, 5, '', 1, 0, 'C', $fill);
                if ($this->showPrices) {
                    $this->Cell($cHarga, 5, '', 1, 0, 'R', $fill);
                    $this->Cell($cSub, 5, '', 1, 1, 'R', $fill);
                } else {
                    $this->Ln();
                }
            }
        }
    }

    protected function drawNoteAndSummary()
    {
        $po = $this->po;
        $printW = $this->printW;

        $noteY = $this->GetY() + 2;
        $noteW = $printW * 0.45;
        $totalX = $this->lm + $noteW + 5;
        $totalW = $printW - $noteW - 5;
        $noteH = 25;

        $this->SetFillColor(200, 210, 200);
        $this->SetDrawColor(150, 150, 150);
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($this->lm, $noteY);
        $this->Cell($noteW, 5, 'Note', 1, 1, 'L', true);
        $this->SetFont('Arial', '', 7);
        $this->SetXY($this->lm, $noteY + 5);
        $this->SetFillColor(220, 230, 220);
        $this->Cell($noteW, $noteH, '', 1, 0, 'L', true);

        if ($po->note) {
            $this->SetXY($this->lm + 1, $noteY + 6);
            $this->SetTextColor(0, 0, 0);
            $this->SetFont('Arial', '', 7);
            $this->MultiCell($noteW - 2, 4, $po->note, 0, 'L');
        }

        $sy = $noteY;
        if ($this->showPrices) {
            $taxAmt = $po->tax_status ? $po->tax : 0;
            $sumRows = [
                ['Total', 'Rp. ' . number_format($po->subtotal, 0, '.', '.'), false],
                ['PPN / VAT 11%', 'Rp.  ' . number_format($taxAmt, 0, '.', '.'), false],
                ['Ongkir', '', false],
                ['GRAND TOTAL', 'Rp. ' . number_format($po->grand_total, 0, '.', '.'), true],
            ];

            foreach ($sumRows as $sr) {
                $this->SetXY($totalX, $sy);
                if ($sr[2]) {
                    $this->SetFillColor(50, 50, 50);
                    $this->SetTextColor(...$this->white);
                    $this->SetFont('Arial', 'B', 8);
                    $this->Cell($totalW / 2, 6, $sr[0], 1, 0, 'L', true);
                    $this->Cell($totalW / 2, 6, $sr[1], 1, 1, 'R', true);
                } else {
                    $this->SetFillColor(240, 240, 240);
                    $this->SetTextColor(0, 0, 0);
                    $this->SetFont('Arial', '', 8);
                    $this->Cell($totalW / 2, 6, $sr[0], 1, 0, 'L', true);
                    $this->Cell($totalW / 2, 6, $sr[1], 1, 1, 'R', true);
                }
                $sy += 6;
            }
        }
    }

    protected function drawSignature()
    {
        $po = $this->po;
        $printW = $this->printW;

        $noteY = $this->GetY() - 6;
        $noteH = 25;
        $footY = max($this->GetY(), $noteY + $noteH + 5) + 18;
        $colTtd = $printW / 3;
        $qrSize = 18;

        $financeSignoff = $po->signoffs->where('sign_status', 'approved')->whereNotIn('role', ['customer'])->first();
        $creatorName = $this->shortenName($po->creator->name ?? auth()->user()->name ?? '');

        $dateStr = 'Bandung, ' . Carbon::now()->locale('id')->isoFormat('DD MMM YYYY');
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(80, 80, 80);
        $this->SetXY($this->lm + $colTtd * 2, $footY - 8);
        $this->Cell($colTtd, 4, $dateStr, 0, 1, 'C');

        $ttdStartY = $footY + 6;

        $cols = [
            ['label' => 'Menyetujui', 'name' => 'Hamdan Busyari', 'qr' => false],
            ['label' => 'Mengetahui', 'name' => 'Siti Maulina Rahayu', 'qr' => false],
            ['label' => 'Dibuat Oleh', 'name' => $creatorName, 'qr' => true, 'signoff' => $financeSignoff],
        ];

        foreach ($cols as $idx => $col) {
            $colX = $this->lm + $idx * $colTtd;

            $this->SetFont('Arial', '', 8);
            $this->SetTextColor(80, 80, 80);
            $this->SetXY($colX, $ttdStartY - 8);
            $this->Cell($colTtd, 5, $col['label'], 0, 1, 'C');

            if ($col['qr'] && isset($col['signoff']) && $col['signoff'] && $col['signoff']->verification_code) {
                $signoff = $col['signoff'];
                $verifyUrl = url('/verify/' . $signoff->verification_code);
                $qrFile = $this->generateQrTempFile($verifyUrl);
                $qrX = $colX + 8;
                if ($qrFile) {
                    $this->Image($qrFile, $qrX, $ttdStartY - 2, $qrSize, $qrSize);
                    unlink($qrFile);
                }

                $txtX = $qrX + $qrSize + 1;
                $this->SetFont('Arial', 'I', 5.5);
                $this->SetTextColor(120, 120, 120);
                $this->SetXY($txtX, $ttdStartY);
                $this->Cell(25, 3, 'Ditandatangani elektronik:', 0, 1, 'L');
                $this->SetFont('Arial', 'B', 6);
                $this->SetTextColor(0, 0, 0);
                $this->SetX($txtX);
                $this->Cell(25, 3, strtoupper($col['name']), 0, 1, 'L');
                $this->SetFont('Arial', '', 5.5);
                $this->SetTextColor(120, 120, 120);
                $this->SetX($txtX);
                $this->Cell(25, 3, $signoff->signed_at->format('d-m-Y'), 0, 1, 'L');
                $this->SetX($txtX);
                $this->Cell(25, 3, $signoff->signed_at->setTimezone('Asia/Jakarta')->format('H:i:s') . ' WIB', 0, 1, 'L');
            }

            $lineY = $ttdStartY + $qrSize + 4;
            $this->SetLineWidth(0.3);
            $this->SetDrawColor(0, 0, 0);
            $this->Line($colX + 2, $lineY, $colX + $colTtd - 2, $lineY);
            $this->SetFont('Arial', 'B', 7);
            $this->SetTextColor(0, 0, 0);
            $this->SetXY($colX, $lineY + 2);
            $this->Cell($colTtd, 4, strtoupper($col['name']), 0, 1, 'C');
        }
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
