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

        $fmt = fn($n) => 'Rp. ' . number_format($n, 0, ',', '.');

        $blue  = [0,  84, 166];
        $lblue = [173, 214, 240];
        $white = [255, 255, 255];
        $pw = 210; $lm = 15; $rm = 15; $printW = $pw - $lm - $rm;

        \Fpdf::AddPage('P', 'A4');
        \Fpdf::SetMargins($lm, $lm, $rm);
        \Fpdf::SetAutoPageBreak(true, 15);
        \Fpdf::AliasNbPages();

        \Fpdf::SetDrawColor(0, 0, 0);
        \Fpdf::SetLineWidth(0.4);
        \Fpdf::Line($lm, 40, $pw - $rm, 40);

        // Nama customer/supplier sebagai header utama
        
        \Fpdf::SetTextColor(...$blue);
        \Fpdf::SetFont('Arial', 'B', 18);
        \Fpdf::SetXY($lm, 13);
        \Fpdf::Cell($printW, 11, 'PURCHASE ORDER', 0, 1, 'C');

        $sectionY = 44;

        $infoBoxX = $lm + $printW / 2;
        $infoBoxW = $printW / 2;
        \Fpdf::SetFillColor(...$white);
        \Fpdf::SetDrawColor(...$white);
        \Fpdf::SetLineWidth(0);
        \Fpdf::Rect($infoBoxX, $sectionY, $infoBoxW, 32, 'D');

        \Fpdf::SetTextColor(0, 0, 0);
        $infoRows = [
            ['No. PO',     $po->po_number ?? '-'],
            ['Tgl. PO',    $po->po_date ? Carbon::parse($po->po_date)->format('d M Y') : '-'],
            ['Kategori',   $po->category?->name ?? '-'],
            ['Mata Uang',  $po->currency?->name ?? 'IDR'],
        ];
        $iy = $sectionY + 1.5;
        foreach ($infoRows as $r) {
            \Fpdf::SetFont('Arial', 'B', 7);
            \Fpdf::SetXY($infoBoxX + 2, $iy);
            \Fpdf::Cell(28, 5.5, $r[0], 0, 0, 'L');
            \Fpdf::Cell(3,  5.5, ':', 0, 0, 'C');
            \Fpdf::SetFont('Arial', '', 7);
            \Fpdf::Cell($infoBoxW - 35, 5.5, $r[1], 0, 0, 'R');
            $iy += 6;
        }

        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetDrawColor(0, 0, 0);
        \Fpdf::SetLineWidth(0.2);
        \Fpdf::SetFont('Arial', 'B', 7);
        \Fpdf::SetXY($lm, $sectionY);
        \Fpdf::Cell(80, 5, 'KONTAK DETAIL', 0, 1, 'L');
        foreach ([['Telepon', $company->phone ?? '-'], ['Email', $company->email ?? '-']] as $r) {
            \Fpdf::SetX($lm);
            \Fpdf::SetFont('Arial', 'B', 7);
            \Fpdf::Cell(18, 5, $r[0], 0, 0, 'L');
            \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
            \Fpdf::SetFont('Arial', '', 7);
            \Fpdf::Cell(60, 5, $r[1], 0, 1, 'L');
        }

        $halfW = $printW / 2 - 3;
        $kepY  = $sectionY + 32 + 4;

        $toName    = $customer
            ? ($customer->greeting ? $customer->greeting . ' ' . $customer->nama_customer : $customer->nama_customer)
            : ($supplier ? ($supplier->prefix ? $supplier->prefix . ' ' . $supplier->supplier_name : $supplier->supplier_name) : '-');
        $toPhone   = $customer ? ($customer->phone   ?? '-') : ($supplier->phone   ?? '-');
        $toAddress = $customer ? ($customer->address ?? '-') : ($supplier->address ?? '-');

        $addrLines = ceil(strlen($toAddress) / 38) ?: 1;
        $boxH = 5 + 5 + ($addrLines * 4) + 4;

        \Fpdf::SetFillColor(...$lblue);
        \Fpdf::SetDrawColor(...$lblue);
        \Fpdf::Rect($lm, $kepY, $halfW, $boxH, 'F');

        \Fpdf::SetTextColor(0, 0, 0);
        $toY = $kepY + 2;
        foreach ([['Kepada', $toName], ['Telepon', $toPhone]] as $r) {
            \Fpdf::SetXY($lm + 2, $toY);
            \Fpdf::SetFont('Arial', 'B', 8);
            \Fpdf::Cell(18, 5, $r[0], 0, 0, 'L');
            \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
            \Fpdf::SetFont('Arial', '', 8);
            \Fpdf::Cell($halfW - 23, 5, $r[1], 0, 0, 'L');
            $toY += 5;
        }
        \Fpdf::SetXY($lm + 2, $toY);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(18, 5, 'Alamat', 0, 0, 'L');
        \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::SetXY($lm + 23, $toY);
        \Fpdf::MultiCell($halfW - 25, 4, $toAddress, 0, 'L');

        $rightBoxX = $lm + $halfW + 6;
        $rightBoxW = $printW - $halfW - 6;
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetXY($rightBoxX, $kepY + 2);
        \Fpdf::Cell($rightBoxW, 5, 'TOTAL NILAI PO', 0, 1, 'C');
        \Fpdf::SetFont('Arial', 'B', 18);
        \Fpdf::SetTextColor(...$blue);
        \Fpdf::SetXY($rightBoxX, $kepY + 8);
        \Fpdf::Cell($rightBoxW, 10, $fmt($po->grand_total), 0, 1, 'C');

        \Fpdf::SetY($kepY + $boxH + 4);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetDrawColor(0, 0, 0);

        $cW    = [$printW - 85, 18, 18, 25, 24];
        $heads = ['Produk / Deskripsi', 'Netto', 'Qty', 'Harga', 'Sub Total'];

        \Fpdf::SetFillColor(...$blue);
        \Fpdf::SetTextColor(...$white);
        \Fpdf::SetFont('Arial', 'B', 8);
        foreach ($heads as $i => $h) {
            \Fpdf::Cell($cW[$i], 6, $h, 0, 0, $i === 0 ? 'L' : 'C', true);
        }
        \Fpdf::Ln();

        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetFont('Arial', '', 8);
        $itemsSubtotal = 0;
        $fill = false;
        foreach ($po->items as $item) {
            $prodName = null;
            if ($item->product) {
                $prodName = ($item->product->status == 'Proses BPOM' || empty($item->product->name))
                    ? ($item->product->formulation->product_name ?? $item->product->name)
                    : $item->product->name;
                if ($item->product->brand) {
                    $prodName = strtoupper($item->product->brand->brand_name) . ' ' . $prodName;
                }
            }
            $desc  = $prodName ?? $item->description ?? '-';
            $netto    = $item->netto > 0 ? number_format($item->netto, 0, ',', '.') . ' ' . ($item->uom?->symbol ?? '') : '-';
            $qty      = number_format($item->qty, 0, ',', '.');
            $price    = $fmt($item->price_per_qty);
            $subtotal = $item->qty * $item->price_per_qty;
            $itemsSubtotal += $subtotal;

            \Fpdf::SetFillColor(240, 248, 255);
            $x = \Fpdf::GetX(); $y = \Fpdf::GetY();
            \Fpdf::MultiCell($cW[0], 5, $desc, 0, 'L', $fill);
            $rowH = \Fpdf::GetY() - $y;
            \Fpdf::SetXY($x + $cW[0], $y);
            \Fpdf::Cell($cW[1], $rowH, $netto,          0, 0, 'C', $fill);
            \Fpdf::Cell($cW[2], $rowH, $qty,             0, 0, 'R', $fill);
            \Fpdf::Cell($cW[3], $rowH, $price,           0, 0, 'R', $fill);
            \Fpdf::Cell($cW[4], $rowH, $fmt($subtotal),  0, 1, 'R', $fill);
            $fill = !$fill;
        }

        \Fpdf::SetLineWidth(0.3);
        \Fpdf::SetDrawColor(...$blue);
        \Fpdf::Line($lm, \Fpdf::GetY(), $pw - $rm, \Fpdf::GetY());
        \Fpdf::Ln(3);

        $pmW  = $halfW;
        $sumX = $lm + $pmW + 6;
        $sumW = $printW - $pmW - 6;
        $secY = \Fpdf::GetY();

        \Fpdf::SetTextColor(...$blue);
        \Fpdf::SetFont('Arial', 'B', 9);
        \Fpdf::SetXY($lm, $secY);
        \Fpdf::Cell($pmW, 5, 'INFORMASI SUPPLIER', 0, 1, 'L');
        \Fpdf::SetTextColor(0, 0, 0);
        foreach ([
            ['Nama',    $supplier?->supplier_name ?? '-'],
            ['Telepon', $supplier?->phone         ?? '-'],
        ] as $r) {
            \Fpdf::SetX($lm);
            \Fpdf::SetFont('Arial', 'B', 8);
            \Fpdf::Cell(28, 5, $r[0], 0, 0, 'L');
            \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
            \Fpdf::SetFont('Arial', '', 8);
            \Fpdf::Cell($pmW - 31, 5, $r[1], 0, 1, 'L');
        }
        \Fpdf::SetX($lm);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(28, 5, 'Alamat', 0, 0, 'L');
        \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::SetX($lm + 31);
        \Fpdf::MultiCell($pmW - 31, 5, $supplier?->address ?? '-', 0, 'L');

        $taxAmt  = $po->tax_status ? $po->tax : 0;
        $sumRows = [
            ['Subtotal', $fmt($po->subtotal), false],
        ];
        if ($po->tax_status) {
            $sumRows[] = ['PPN (11%)', $fmt($taxAmt), false];
        }
        $sumRows[] = ['GRAND TOTAL', $fmt($po->grand_total), true];

        $sy = $secY;
        foreach ($sumRows as $sr) {
            \Fpdf::SetXY($sumX, $sy);
            if ($sr[2]) {
                \Fpdf::SetFillColor(...$blue);
                \Fpdf::SetTextColor(...$white);
                \Fpdf::SetFont('Arial', 'B', 8);
                \Fpdf::Cell($sumW / 2, 5, $sr[0], 0, 0, 'L', true);
                \Fpdf::Cell($sumW / 2, 5, $sr[1], 0, 0, 'R', true);
            } else {
                \Fpdf::SetTextColor(0, 0, 0);
                \Fpdf::SetFont('Arial', '', 8);
                \Fpdf::Cell($sumW / 2, 5, $sr[0], 0, 0, 'L');
                \Fpdf::Cell($sumW / 2, 5, $sr[1], 0, 0, 'R');
            }
            $sy += 5;
        }

        $leftColY  = \Fpdf::GetY();
        $footY     = max($leftColY, $sy) + 35;

        $custName     = $customer
            ? strtoupper($customer->nama_customer ?? 'Customer')
            : strtoupper($supplier->supplier_name ?? 'Supplier');

        $user         = auth()->user();
        $userDivision = $user?->division_name ?? 'Finance';

        // Ambil signoff data
        $financeSignoff  = $po->signoffs->where('sign_status', 'approved')->whereNotIn('role', ['customer'])->first();
        $customerSignoff = $po->signoffs->where('role', 'customer')->where('sign_status', 'approved')->first();

        $qrSize = 28; // mm

        // ── Tanda tangan kiri (Finance/Divisi) ──
        \Fpdf::SetLineWidth(0.5);
        \Fpdf::SetDrawColor(...$blue);

        if ($financeSignoff && $financeSignoff->verification_code) {
            $verifyUrl = url('/verify/' . $financeSignoff->verification_code);
            $qrFile    = $this->generateQrTempFile($verifyUrl);
            if ($qrFile) {
                \Fpdf::Image($qrFile, $lm + ($qrSize / 2) - 2, $footY - 2, $qrSize, $qrSize);
                unlink($qrFile);
            }
            \Fpdf::Line($lm, $footY + $qrSize + 2, $lm + 50, $footY + $qrSize + 2);
            \Fpdf::SetFont('Arial', 'B', 9);
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetXY($lm, $footY + $qrSize + 4);
            \Fpdf::Cell(50, 5, strtoupper($financeSignoff->signedBy->name ?? $user?->name ?? ''), 0, 1, 'C');
            \Fpdf::SetFont('Arial', '', 8);
            \Fpdf::SetX($lm);
            \Fpdf::Cell(50, 4, $financeSignoff->role, 0, 1, 'C');
        } else {
            \Fpdf::Line($lm, $footY + 15, $lm + 50, $footY + 15);
            \Fpdf::SetFont('Arial', 'B', 9);
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetXY($lm, $footY + 17);
            \Fpdf::Cell(50, 5, strtoupper($user?->name ?? 'Finance'), 0, 1, 'C');
            \Fpdf::SetFont('Arial', '', 8);
            \Fpdf::SetX($lm);
            \Fpdf::Cell(50, 4, $userDivision, 0, 1, 'C');
        }

        // ── Tanda tangan kanan (Customer) ──
        $signRightX = $pw - $rm - 50;

        if ($customerSignoff && $customerSignoff->verification_code) {
            $verifyUrl = url('/verify/' . $customerSignoff->verification_code);
            $qrFile    = $this->generateQrTempFile($verifyUrl);
            if ($qrFile) {
                \Fpdf::Image($qrFile, $signRightX + ($qrSize / 2) - 2, $footY - 2, $qrSize, $qrSize);
                unlink($qrFile);
            }
            \Fpdf::Line($signRightX, $footY + $qrSize + 2, $signRightX + 50, $footY + $qrSize + 2);
            \Fpdf::SetFont('Arial', 'B', 9);
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetXY($signRightX, $footY + $qrSize + 4);
            \Fpdf::Cell(50, 5, strtoupper($customerSignoff->signed_name ?? $custName), 0, 1, 'C');
            \Fpdf::SetFont('Arial', '', 8);
            \Fpdf::SetX($signRightX);
            \Fpdf::Cell(50, 4, 'Customer', 0, 1, 'C');
        } else {
            \Fpdf::Line($signRightX, $footY + 15, $signRightX + 50, $footY + 15);
            \Fpdf::SetFont('Arial', 'B', 9);
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetXY($signRightX, $footY + 17);
            \Fpdf::Cell(50, 5, $custName, 0, 1, 'C');
            \Fpdf::SetFont('Arial', '', 8);
            \Fpdf::SetX($signRightX);
            \Fpdf::Cell(50, 4, 'Customer', 0, 1, 'C');
        }

        $filename = 'PO_' . str_replace(['/', '\\', ' '], '_', $po->po_number ?? $id) . '.pdf';
        \Fpdf::Output('I', $filename);
        exit;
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
        ])->findOrFail($id);

        $supplier = $po->supplier ?? null;
        $customer = $po->customer ?? null;
        $company  = $po->poSource ?? null;

        $logoPath = public_path('assets/logo.png');
        if ($company && $company->logo_path) {
            $companyLogo = storage_path('app/public/' . ltrim(str_replace('storage/', '', $company->logo_path), '/'));
            if (file_exists($companyLogo)) {
                $logoPath = $companyLogo;
            }
        }

        $blue  = [0,  84, 166];
        $lblue = [173, 214, 240];
        $white = [255, 255, 255];
        $pw = 210; $lm = 15; $rm = 15; $printW = $pw - $lm - $rm;

        \Fpdf::AddPage('P', 'A4');
        \Fpdf::SetMargins($lm, $lm, $rm);
        \Fpdf::SetAutoPageBreak(true, 15);
        \Fpdf::AliasNbPages();

        \Fpdf::SetDrawColor(0, 0, 0);
        \Fpdf::SetLineWidth(0.4);
        \Fpdf::Line($lm, 40, $pw - $rm, 40);

        if (file_exists($logoPath)) {
            \Fpdf::Image($logoPath, $lm + 2, 12, 30);
        }

        \Fpdf::SetTextColor(...$blue);
        \Fpdf::SetFont('Arial', 'B', 22);
        \Fpdf::SetXY($lm + 55, 13);
        \Fpdf::Cell($printW - 55, 11, 'PURCHASE ORDER', 0, 1, 'R');
        \Fpdf::SetFont('Arial', 'B', 11);
        \Fpdf::SetXY($lm + 55, 24);

        $sectionY = 44;

        $infoBoxX = $lm + $printW / 2;
        $infoBoxW = $printW / 2;
        \Fpdf::SetFillColor(...$white);
        \Fpdf::SetDrawColor(...$white);
        \Fpdf::SetLineWidth(0);
        \Fpdf::Rect($infoBoxX, $sectionY, $infoBoxW, 32, 'D');

        \Fpdf::SetTextColor(0, 0, 0);
        $infoRows = [
            ['No. PO',     $po->po_number ?? '-'],
            ['Tgl. PO',    $po->po_date ? Carbon::parse($po->po_date)->format('d M Y') : '-'],
            ['Status',     $po->statusOrder?->name ?? '-'],
            ['Kategori',   $po->category?->name ?? '-'],
            ['Mata Uang',  $po->currency?->name ?? 'IDR'],
        ];
        $iy = $sectionY + 1.5;
        foreach ($infoRows as $r) {
            \Fpdf::SetFont('Arial', 'B', 7);
            \Fpdf::SetXY($infoBoxX + 2, $iy);
            \Fpdf::Cell(28, 5.5, $r[0], 0, 0, 'L');
            \Fpdf::Cell(3,  5.5, ':', 0, 0, 'C');
            \Fpdf::SetFont('Arial', '', 7);
            \Fpdf::Cell($infoBoxW - 35, 5.5, $r[1], 0, 0, 'R');
            $iy += 6;
        }

        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetDrawColor(0, 0, 0);
        \Fpdf::SetLineWidth(0.2);
        \Fpdf::SetFont('Arial', 'B', 7);
        \Fpdf::SetXY($lm, $sectionY);
        \Fpdf::Cell(80, 5, 'CONTACT DETAILS', 0, 1, 'L');
        foreach ([['Telepon', $company->phone ?? '-'], ['Email', $company->email ?? '-']] as $r) {
            \Fpdf::SetX($lm);
            \Fpdf::SetFont('Arial', 'B', 7);
            \Fpdf::Cell(18, 5, $r[0], 0, 0, 'L');
            \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
            \Fpdf::SetFont('Arial', '', 7);
            \Fpdf::Cell(60, 5, $r[1], 0, 1, 'L');
        }

        $halfW = $printW / 2 - 3;
        $kepY  = $sectionY + 32 + 4;

        $toName    = $customer
            ? ($customer->greeting ? $customer->greeting . ' ' . $customer->nama_customer : $customer->nama_customer)
            : ($supplier ? ($supplier->prefix ? $supplier->prefix . ' ' . $supplier->supplier_name : $supplier->supplier_name) : '-');
        $toPhone   = $customer ? ($customer->phone   ?? '-') : ($supplier->phone   ?? '-');
        $toAddress = $customer ? ($customer->address ?? '-') : ($supplier->address ?? '-');

        $addrLines = ceil(strlen($toAddress) / 38) ?: 1;
        $boxH = 5 + 5 + ($addrLines * 4) + 4;

        \Fpdf::SetFillColor(...$lblue);
        \Fpdf::SetDrawColor(...$lblue);
        \Fpdf::Rect($lm, $kepY, $halfW, $boxH, 'F');

        \Fpdf::SetTextColor(0, 0, 0);
        $toY = $kepY + 2;
        foreach ([['Kepada', $toName], ['Telepon', $toPhone]] as $r) {
            \Fpdf::SetXY($lm + 2, $toY);
            \Fpdf::SetFont('Arial', 'B', 8);
            \Fpdf::Cell(18, 5, $r[0], 0, 0, 'L');
            \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
            \Fpdf::SetFont('Arial', '', 8);
            \Fpdf::Cell($halfW - 23, 5, $r[1], 0, 0, 'L');
            $toY += 5;
        }
        \Fpdf::SetXY($lm + 2, $toY);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(18, 5, 'Alamat', 0, 0, 'L');
        \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::SetXY($lm + 23, $toY);
        \Fpdf::MultiCell($halfW - 25, 4, $toAddress, 0, 'L');

        $rightBoxX = $lm + $halfW + 6;
        $rightBoxW = $printW - $halfW - 6;
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetXY($rightBoxX, $kepY + 2);
        \Fpdf::Cell($rightBoxW, 5, 'TOTAL NILAI PO', 0, 1, 'C');
        \Fpdf::SetFont('Arial', 'B', 18);
        \Fpdf::SetTextColor(...$blue);
        \Fpdf::SetXY($rightBoxX, $kepY + 8);
        \Fpdf::Cell($rightBoxW, 10, number_format($po->grand_total, 2, ',', '.'), 0, 1, 'C');

        \Fpdf::SetY($kepY + $boxH + 4);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetDrawColor(0, 0, 0);

        $cW    = [$printW - 85, 18, 18, 25, 24];
        $heads = ['Produk / Deskripsi', 'Netto', 'Qty', 'Harga', 'Sub Total'];

        \Fpdf::SetFillColor(...$blue);
        \Fpdf::SetTextColor(...$white);
        \Fpdf::SetFont('Arial', 'B', 8);
        foreach ($heads as $i => $h) {
            \Fpdf::Cell($cW[$i], 6, $h, 0, 0, $i === 0 ? 'L' : 'C', true);
        }
        \Fpdf::Ln();

        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetFont('Arial', '', 8);
        $itemsSubtotal = 0;
        $fill = false;
        foreach ($po->items as $item) {
            $prodName = null;
            if ($item->product) {
                $prodName = ($item->product->status == 'Proses BPOM' || empty($item->product->name))
                    ? ($item->product->formulation->product_name ?? $item->product->name)
                    : $item->product->name;
                if ($item->product->brand) {
                    $prodName = strtoupper($item->product->brand->brand_name) . ' ' . $prodName;
                }
            }
            $desc  = $prodName ?? $item->description ?? '-';
            if ($item->formula) {
                $desc .= "\n" . $item->formula->formula_no;
            }
            $netto    = $item->netto > 0 ? number_format($item->netto, 0, ',', '.') . ' ' . ($item->uom?->symbol ?? '') : '-';
            $qty      = number_format($item->qty, 0, ',', '.');
            $price    = number_format($item->price_per_qty, 0, ',', '.');
            $subtotal = $item->qty * $item->price_per_qty;
            $itemsSubtotal += $subtotal;

            \Fpdf::SetFillColor(240, 248, 255);
            $x = \Fpdf::GetX(); $y = \Fpdf::GetY();
            \Fpdf::MultiCell($cW[0], 5, $desc, 0, 'L', $fill);
            $rowH = \Fpdf::GetY() - $y;
            \Fpdf::SetXY($x + $cW[0], $y);
            \Fpdf::Cell($cW[1], $rowH, $netto,                              0, 0, 'C', $fill);
            \Fpdf::Cell($cW[2], $rowH, $qty,                                0, 0, 'R', $fill);
            \Fpdf::Cell($cW[3], $rowH, $price,                              0, 0, 'R', $fill);
            \Fpdf::Cell($cW[4], $rowH, number_format($subtotal, 0, ',', '.'), 0, 1, 'R', $fill);
            $fill = !$fill;
        }

        \Fpdf::SetLineWidth(0.3);
        \Fpdf::SetDrawColor(...$blue);
        \Fpdf::Line($lm, \Fpdf::GetY(), $pw - $rm, \Fpdf::GetY());
        \Fpdf::Ln(3);

        $pmW  = $halfW;
        $sumX = $lm + $pmW + 6;
        $sumW = $printW - $pmW - 6;
        $secY = \Fpdf::GetY();

        \Fpdf::SetTextColor(...$blue);
        \Fpdf::SetFont('Arial', 'B', 9);
        \Fpdf::SetXY($lm, $secY);
        \Fpdf::Cell($pmW, 5, 'INFORMASI SUPPLIER', 0, 1, 'L');
        \Fpdf::SetTextColor(0, 0, 0);
        foreach ([
            ['Nama',    $supplier?->supplier_name ?? '-'],
            ['Telepon', $supplier?->phone         ?? '-'],
            ['Alamat',  $supplier?->address       ?? '-'],
        ] as $r) {
            \Fpdf::SetX($lm);
            \Fpdf::SetFont('Arial', 'B', 8);
            \Fpdf::Cell(28, 5, $r[0], 0, 0, 'L');
            \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
            \Fpdf::SetFont('Arial', '', 8);
            \Fpdf::Cell($pmW - 31, 5, $r[1], 0, 1, 'L');
        }

        $taxAmt  = $po->tax_status ? $po->tax : 0;
        $sumRows = [
            ['Subtotal', number_format($po->subtotal, 0, ',', '.'), false],
        ];
        if ($po->tax_status) {
            $sumRows[] = ['PPN (11%)', number_format($taxAmt, 0, ',', '.'), false];
        }
        $sumRows[] = ['GRAND TOTAL', number_format($po->grand_total, 0, ',', '.'), true];

        $sy = $secY;
        foreach ($sumRows as $sr) {
            \Fpdf::SetXY($sumX, $sy);
            if ($sr[2]) {
                \Fpdf::SetFillColor(...$blue);
                \Fpdf::SetTextColor(...$white);
                \Fpdf::SetFont('Arial', 'B', 8);
                \Fpdf::Cell($sumW / 2, 5, $sr[0], 0, 0, 'L', true);
                \Fpdf::Cell($sumW / 2, 5, $sr[1], 0, 0, 'R', true);
            } else {
                \Fpdf::SetTextColor(0, 0, 0);
                \Fpdf::SetFont('Arial', '', 8);
                \Fpdf::Cell($sumW / 2, 5, $sr[0], 0, 0, 'L');
                \Fpdf::Cell($sumW / 2, 5, $sr[1], 0, 0, 'R');
            }
            $sy += 5;
        }

        $leftColY  = \Fpdf::GetY();
        $footY     = max($leftColY, $sy) + 20;

        \Fpdf::SetLineWidth(0.5);
        \Fpdf::SetDrawColor(...$blue);
        \Fpdf::Line($lm, $footY + 12, $lm + 50, $footY + 12);
        \Fpdf::SetFont('Arial', 'B', 9);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetXY($lm, $footY + 14);
        \Fpdf::Cell(50, 5, strtoupper(auth()->user()->name ?? 'Finance'), 0, 1, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::SetX($lm);
        \Fpdf::Cell(50, 4, 'Finance', 0, 1, 'C');

        \Fpdf::SetFont('Arial', 'B', 10);
        \Fpdf::SetTextColor(...$blue);
        \Fpdf::SetXY($sumX, $footY + 8);
        \Fpdf::Cell($sumW, 6, 'TERIMA KASIH', 0, 1, 'C');
        \Fpdf::SetFont('Arial', '', 9);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetX($sumX);
        \Fpdf::Cell($sumW, 5, 'Raycorp Team.', 0, 1, 'C');

        $filename = 'PO_' . str_replace(['/', '\\', ' '], '_', $po->po_number ?? $id) . '.pdf';
        \Fpdf::Output('I', $filename);
        exit;
    }
}
