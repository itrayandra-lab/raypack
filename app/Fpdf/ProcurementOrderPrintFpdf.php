<?php

namespace App\Fpdf;

use App\Models\Company;
use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;

class ProcurementOrderPrintFpdf extends Fpdf
{
    protected $po;
    protected $supplier;
    protected $company;
    protected $blue = [0, 84, 166];
    protected $white = [255, 255, 255];
    protected $pw = 210;
    protected $lm = 15;
    protected $rm = 15;
    protected $printW;
    protected $secY;
    protected $supplierEndY;
    protected $footY;

    public function __construct($po)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->po = $po;
        $this->supplier = $po->supplier ?? null;
        $this->company = Company::find(session('active_company_id')) ?? Company::first();
        $this->printW = $this->pw - $this->lm - $this->rm;

        $this->SetMargins($this->lm, $this->lm, $this->rm);
        $this->SetAutoPageBreak(true, 20);
        $this->AliasNbPages();
    }

    public function build()
    {
        $this->AddPage();
        $this->drawHeader();
        $this->drawSupplier();
        $this->drawTable();
        $this->drawSummary();
        $this->drawFooter();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        return 'PO_Procurement_' . str_replace(['/', '\\', ' '], '_', $this->po->po_number ?? $this->po->id) . '.pdf';
    }

    protected function drawHeader()
    {
        $po = $this->po;
        $company = $this->company;
        $halfW = $this->printW / 2 - 5;
        $rightX = $this->lm + $this->printW / 2 + 5;
        $rightW = $this->printW / 2 - 5;

        // Company info left
        $infoY = $this->lm + 2;
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($this->lm, $infoY);
        $this->Cell($halfW, 4, $company->nama ?? '', 0, 1, 'L');
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(60, 60, 60);
        foreach ([$company->phone ?? '', $company->email ?? ''] as $line) {
            if ($line === '') continue;
            $this->SetX($this->lm);
            $this->Cell($halfW, 3.5, $line, 0, 1, 'L');
        }
        $afterCompanyY = $this->GetY();

        // "PURCHASE ORDER" title right
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(...$this->blue);
        $this->SetXY($rightX, $this->lm);
        $this->Cell($rightW, 9, 'PURCHASE ORDER', 0, 1, 'R');

        $this->SetDrawColor(...$this->blue);
        $this->SetLineWidth(0.5);
        $this->Line($rightX, $this->lm + 9, $rightX + $rightW, $this->lm + 9);

        // PO info rows right
        $poInfoRows = [
            ['No PO',   $po->po_number ?? '-'],
            ['Tanggal', $po->po_date ? Carbon::parse($po->po_date)->format('d/m/Y') : '-'],
            ['Status',  $po->status ?? '-'],
        ];
        $iy = $this->lm + 11;
        $lbW = 22;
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

        $this->secY = max($afterCompanyY, $iy) + 4;
    }

    protected function drawSupplier()
    {
        $supplier = $this->supplier;
        $colW = $this->printW;

        $this->SetDrawColor(200, 200, 200);
        $this->SetLineWidth(0.2);
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(80, 80, 80);
        $this->SetXY($this->lm, $this->secY);
        $this->Cell($colW, 4, 'Kepada :', 0, 1, 'L');

        $nameY = $this->secY + 4;
        $this->SetXY($this->lm, $nameY);
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);
        $supName = $supplier
            ? ($supplier->prefix ? $supplier->prefix . ' ' . $supplier->supplier_name : $supplier->supplier_name)
            : '-';
        $this->Cell($colW, 5, $supName, 0, 1, 'L');
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(60, 60, 60);
        if (!empty($supplier->address ?? '')) {
            $this->SetX($this->lm);
            $this->MultiCell($colW, 3.5, $supplier->address, 0, 'L');
        }
        if (!empty($supplier->phone ?? '')) {
            $this->SetX($this->lm);
            $this->Cell($colW, 3.5, $supplier->phone, 0, 1, 'L');
        }
        $this->supplierEndY = $this->GetY();
    }

    protected function drawTable()
    {
        $po = $this->po;
        $printW = $this->printW;

        $tableY = $this->supplierEndY + 5;
        $this->SetY($tableY);

        $cNo = 8;
        $cItem = $printW - $cNo - 28 - 28 - 30;
        $cQty = 28;
        $cHarga = 28;
        $cSub = 30;

        // Table header
        $this->SetFillColor(...$this->blue);
        $this->SetTextColor(...$this->white);
        $this->SetFont('Arial', 'B', 7);
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.2);
        $headers = [
            [$cNo,   'No',        'C'],
            [$cItem, 'Nama Item', 'L'],
            [$cQty,  'Qty',       'C'],
            [$cHarga,'Harga',     'R'],
            [$cSub,  'Sub Total', 'R'],
        ];
        foreach ($headers as $h) {
            $this->Cell($h[0], 6, $h[1], 1, 0, $h[2], true);
        }
        $this->Ln();

        // Table rows
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 7);
        $fmt = fn($n) => 'Rp. ' . number_format($n, 0, ',', '.');
        $rowNum = 1;
        foreach ($po->items as $item) {
            $itemName = $item->item_name;
            if ($item->item_type === 'INGREDIENT' && $item->ingredientMaster) {
                $itemName = $item->ingredientMaster->name;
            } elseif ($item->item_type === 'PACKAGING' && $item->packagingType) {
                $itemName = $item->packagingType->package_name;
            }

            $qty = rtrim(rtrim(number_format($item->quantity, 3, ',', '.'), '0'), ',') . ' ' . ($item->uom?->symbol ?? '');
            $harga = $fmt($item->price_idr);
            $subFmt = $fmt($item->total_price);

            $fill = ($rowNum % 2 === 0);
            if ($fill) {
                $this->SetFillColor(235, 243, 255);
            } else {
                $this->SetFillColor(255, 255, 255);
            }

            $x = $this->GetX();
            $y = $this->GetY();

            $this->SetXY($x + $cNo, $y);
            ob_start();
            $this->MultiCell($cItem, 4, $itemName, 0, 'L', $fill);
            ob_end_clean();
            $rowH = max(6, $this->GetY() - $y);

            $this->SetXY($x, $y);
            $this->Rect($x, $y, $printW, $rowH, 'F');

            $this->SetXY($x, $y);
            $this->Cell($cNo, $rowH, $rowNum, 1, 0, 'C');

            $this->SetXY($x + $cNo, $y);
            $this->MultiCell($cItem, 4, $itemName, 0, 'L');
            $this->Rect($x + $cNo, $y, $cItem, $rowH);

            $this->SetXY($x + $cNo + $cItem, $y);
            $this->Cell($cQty, $rowH, $qty, 1, 0, 'C');
            $this->Cell($cHarga, $rowH, $harga, 1, 0, 'R');
            $this->Cell($cSub, $rowH, $subFmt, 1, 1, 'R');

            $this->SetXY($x, $y + $rowH);
            $rowNum++;
        }
    }

    protected function drawSummary()
    {
        $po = $this->po;
        $fmt = fn($n) => 'Rp. ' . number_format($n, 0, ',', '.');

        $this->Ln(3);
        $sumY = $this->GetY();
        $sumW = 80;
        $sumX = $this->lm + $this->printW - $sumW;
        $lbSW = 35;
        $valSW = $sumW - $lbSW;

        $summaryRows = [
            ['Total', $fmt($po->subtotal), false],
        ];

        if ($po->discount_amount > 0) {
            $discLabel = $po->discount_mode === 'percentage'
                ? 'Disc (' . rtrim(rtrim(number_format($po->discount_percentage, 2, ',', '.'), '0'), ',') . '%)'
                : 'Disc';
            $summaryRows[] = [$discLabel, '-' . $fmt($po->discount_amount), false];
        }

        if ($po->is_ppn && $po->tax_amount > 0) {
            $summaryRows[] = ['PPN (' . rtrim(rtrim(number_format($po->tax_rate, 2, ',', '.'), '0'), ',') . '%)', $fmt($po->tax_amount), false];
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

        // Terbilang
        $this->SetXY($this->lm, $sumY + 2);
        $this->SetFont('Arial', 'I', 7);
        $this->SetTextColor(60, 60, 60);
        $this->Cell($this->printW, 5, 'Terbilang: ' . ucfirst($this->terbilang((int) round($po->grand_total))) . ' Rupiah', 0, 1, 'L');

        $this->footY = $sumY + 10;
    }

    protected function drawFooter()
    {
        $po = $this->po;
        $footY = $this->footY;
        $ttdW = 80;
        $leftTtdX = $this->lm;
        $rightTtdX = $this->pw - $this->rm - $ttdW;

        $creatorName = $this->shortenName($po->createdBy->name ?? auth()->user()->name ?? '');

        // Kiri: Purchasing
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->SetXY($leftTtdX, $footY);
        $this->Cell($ttdW, 5, 'Purchasing', 0, 1, 'L');

        $lineYL = $footY + 25;
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.4);
        $this->Line($leftTtdX, $lineYL, $leftTtdX + $ttdW, $lineYL);
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($leftTtdX, $lineYL + 2);
        $this->Cell($ttdW, 5, strtoupper($creatorName), 0, 1, 'C');

        // Kanan: Mengetahui
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->SetXY($rightTtdX, $footY);
        $this->Cell($ttdW, 5, 'Mengetahui', 0, 1, 'L');

        $lineYR = $footY + 25;
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.4);
        $this->Line($rightTtdX, $lineYR, $rightTtdX + $ttdW, $lineYR);
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($rightTtdX, $lineYR + 2);
        $this->Cell($ttdW, 5, strtoupper($creatorName), 0, 1, 'C');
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
}
