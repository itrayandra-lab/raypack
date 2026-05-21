<?php

namespace App\Http\Controllers\Admin\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\ProcurementOrder;
use Carbon\Carbon;

class ProcurementOrderPdfController extends Controller
{
    public function preview(ProcurementOrder $procurementOrder)
    {
        $po = $procurementOrder->load([
            'supplier',
            'createdBy',
            'items.uom',
            'items.ingredientMaster',
            'items.packagingType',
        ]);

        $supplier = $po->supplier ?? null;
        $company  = \App\Models\Company::find(session('active_company_id')) ?? \App\Models\Company::first();

        $fmt   = fn($n) => 'Rp. ' . number_format($n, 0, ',', '.');
        $blue  = [0, 84, 166];
        $white = [255, 255, 255];
        $pw = 210; $lm = 15; $rm = 15; $printW = $pw - $lm - $rm;

        \Fpdf::AddPage('P', 'A4');
        \Fpdf::SetMargins($lm, $lm, $rm);
        \Fpdf::SetAutoPageBreak(true, 20);
        \Fpdf::AliasNbPages();

        // ── HEADER ──────────────────────────────────────────────
        $halfW  = $printW / 2 - 5;
        $rightX = $lm + $printW / 2 + 5;
        $rightW = $printW / 2 - 5;

        // Logo
        $logoPath = public_path('assets/logo.png');
        if ($company && $company->logo_path) {
            $companyLogo = storage_path('app/public/' . ltrim(str_replace('storage/', '', $company->logo_path), '/'));
            if (file_exists($companyLogo)) $logoPath = $companyLogo;
        }

        // Company info left
        $infoY = $lm + 2;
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

        \Fpdf::SetDrawColor(...$blue);
        \Fpdf::SetLineWidth(0.5);
        \Fpdf::Line($rightX, $lm + 9, $rightX + $rightW, $lm + 9);

        // PO info rows right
        $poInfoRows = [
            ['No PO',    $po->po_number ?? '-'],
            ['Tanggal',  $po->po_date ? Carbon::parse($po->po_date)->format('d/m/Y') : '-'],
            ['Status',   $po->status ?? '-'],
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

        // ── SECTION 2: Supplier ─────────────────────────────────
        $secY = max($afterCompanyY, $iy) + 4;
        \Fpdf::SetDrawColor(200, 200, 200);
        \Fpdf::SetLineWidth(0.2);

        $colW = $printW;
        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetTextColor(80, 80, 80);
        \Fpdf::SetXY($lm, $secY);
        \Fpdf::Cell($colW, 4, 'Kepada :', 0, 1, 'L');

        $nameY = $secY + 4;

        \Fpdf::SetXY($lm, $nameY);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::SetTextColor(0, 0, 0);
        $supName = $supplier
            ? ($supplier->prefix ? $supplier->prefix . ' ' . $supplier->supplier_name : $supplier->supplier_name)
            : '-';
        \Fpdf::Cell($colW, 5, $supName, 0, 1, 'L');
        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetTextColor(60, 60, 60);
        if (!empty($supplier->address ?? '')) {
            \Fpdf::SetX($lm);
            \Fpdf::MultiCell($colW, 3.5, $supplier->address, 0, 'L');
        }
        if (!empty($supplier->phone ?? '')) {
            \Fpdf::SetX($lm);
            \Fpdf::Cell($colW, 3.5, $supplier->phone, 0, 1, 'L');
        }
        $supplierEndY = \Fpdf::GetY();

        // ── TABLE ────────────────────────────────────────────────
        $tableY = $supplierEndY + 5;
        \Fpdf::SetY($tableY);

        $cNo    = 8;
        $cItem  = $printW - $cNo - 28 - 28 - 30;
        $cQty   = 28;
        $cHarga = 28;
        $cSub   = 30;

        // Table header
        \Fpdf::SetFillColor(...$blue);
        \Fpdf::SetTextColor(...$white);
        \Fpdf::SetFont('Arial', 'B', 7);
        \Fpdf::SetDrawColor(0, 0, 0);
        \Fpdf::SetLineWidth(0.2);
        $headers = [
            [$cNo,   'No',          'C'],
            [$cItem, 'Nama Item',   'L'],
            [$cQty,  'Qty',         'C'],
            [$cHarga,'Harga',       'R'],
            [$cSub,  'Sub Total',   'R'],
        ];
        foreach ($headers as $h) {
            \Fpdf::Cell($h[0], 6, $h[1], 1, 0, $h[2], true);
        }
        \Fpdf::Ln();

        // Table rows
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetFont('Arial', '', 7);
        $rowNum = 1;
        foreach ($po->items as $item) {
            $itemName = $item->item_name;
            if ($item->item_type === 'INGREDIENT' && $item->ingredientMaster) {
                $itemName = $item->ingredientMaster->name;
            } elseif ($item->item_type === 'PACKAGING' && $item->packagingType) {
                $itemName = $item->packagingType->package_name;
            }

            $qty    = rtrim(rtrim(number_format($item->quantity, 3, ',', '.'), '0'), ',') . ' ' . ($item->uom?->symbol ?? '');
            $harga  = $fmt($item->price_idr);
            $subtotal = $item->total_price;
            $subFmt   = $fmt($subtotal);

            $fill = ($rowNum % 2 === 0);
            if ($fill) {
                \Fpdf::SetFillColor(235, 243, 255);
            } else {
                \Fpdf::SetFillColor(255, 255, 255);
            }

            $x = \Fpdf::GetX();
            $y = \Fpdf::GetY();

            // Measure MultiCell height
            \Fpdf::SetXY($x + $cNo, $y);
            ob_start();
            \Fpdf::MultiCell($cItem, 4, $itemName, 0, 'L', $fill);
            ob_end_clean();
            $rowH = max(6, \Fpdf::GetY() - $y);

            // Draw background
            \Fpdf::SetXY($x, $y);
            \Fpdf::Rect($x, $y, $printW, $rowH, 'F');

            // No
            \Fpdf::SetXY($x, $y);
            \Fpdf::Cell($cNo, $rowH, $rowNum, 1, 0, 'C');

            // Item name
            \Fpdf::SetXY($x + $cNo, $y);
            \Fpdf::MultiCell($cItem, 4, $itemName, 0, 'L');
            \Fpdf::Rect($x + $cNo, $y, $cItem, $rowH);

            // Remaining cells
            \Fpdf::SetXY($x + $cNo + $cItem, $y);
            \Fpdf::Cell($cQty,  $rowH, $qty,    1, 0, 'C');
            \Fpdf::Cell($cHarga,$rowH, $harga,  1, 0, 'R');
            \Fpdf::Cell($cSub,  $rowH, $subFmt, 1, 1, 'R');

            \Fpdf::SetXY($x, $y + $rowH);
            $rowNum++;
        }

        // ── SUMMARY ──────────────────────────────────────────────
        \Fpdf::Ln(3);
        $sumY  = \Fpdf::GetY();
        $sumW  = 80;
        $sumX  = $lm + $printW - $sumW;
        $lbSW  = 35;
        $valSW = $sumW - $lbSW;

        $summaryRows = [
            ['Total',      $fmt($po->subtotal),    false],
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

        // ── FOOTER: Signature ────────────────────────────────────
        $footY  = \Fpdf::GetY() + 10;
        $ttdW   = 80;
        $leftTtdX  = $lm;
        $rightTtdX = $pw - $rm - $ttdW;

        $creatorName = $this->shortenName($po->createdBy->name ?? auth()->user()->name ?? '');

        // Kiri: Purchasing
        \Fpdf::SetFont('Arial', '', 8); \Fpdf::SetTextColor(80, 80, 80);
        \Fpdf::SetXY($leftTtdX, $footY);
        \Fpdf::Cell($ttdW, 5, 'Purchasing', 0, 1, 'L');

        $lineYL = $footY + 25;
        \Fpdf::SetDrawColor(0, 0, 0); \Fpdf::SetLineWidth(0.4);
        \Fpdf::Line($leftTtdX, $lineYL, $leftTtdX + $ttdW, $lineYL);
        \Fpdf::SetFont('Arial', 'B', 8); \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetXY($leftTtdX, $lineYL + 2);
        \Fpdf::Cell($ttdW, 5, strtoupper($creatorName), 0, 1, 'C');

        // Kanan: Mengetahui
        \Fpdf::SetFont('Arial', '', 8); \Fpdf::SetTextColor(80, 80, 80);
        \Fpdf::SetXY($rightTtdX, $footY);
        \Fpdf::Cell($ttdW, 5, 'Mengetahui', 0, 1, 'L');

        $lineYR = $footY + 25;
        \Fpdf::SetDrawColor(0, 0, 0); \Fpdf::SetLineWidth(0.4);
        \Fpdf::Line($rightTtdX, $lineYR, $rightTtdX + $ttdW, $lineYR);
        \Fpdf::SetFont('Arial', 'B', 8); \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetXY($rightTtdX, $lineYR + 2);
        \Fpdf::Cell($ttdW, 5, strtoupper($creatorName), 0, 1, 'C');

        $filename = 'PO_Procurement_' . str_replace(['/', '\\', ' '], '_', $po->po_number ?? $po->id) . '.pdf';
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
}
