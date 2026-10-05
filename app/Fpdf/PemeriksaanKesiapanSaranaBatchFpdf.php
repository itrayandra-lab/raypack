<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;
use App\Helpers\QuantityFormatter;

class PemeriksaanKesiapanSaranaBatchFpdf extends Fpdf
{
    protected $kop;
    protected $item;
    protected $inspectorName;
    protected $preparedBySignature;
    protected $reviewedBySignature;
    protected $approvedBySignature;
    protected $margin = 8;
    protected $pageW = 210;
    protected $pageH = 297;

    protected $checklist = [
        'Kondisi ruangan bersih',
        'Mesin-mesin/tangki terpasang label "BERSIH"',
        'Identitas proses lengkap (Nama, No. Batch, Tahap Proses)',
        'Catatan Pengolahan Batch tersedia',
        'Bahan-bahan baku 1 batch terkumpul, tidak tercampur bahan/ruahan/batch lain',
        'Drum-drum/wadah-wadah penampung ruahan dan terpasang label',
        'Timbangan sudah diset/kalibrasi',
        'Produk ruahan/setengah jadi sudah ada label "DILOLOSKAN"',
        'RH dan suhu ruangan sesuai proses yang akan dilakukan',
        'Perlengkapan kerja personil memadai dari mulai peralatan yang akan dipakai maupun APD (Alat Pelindung Diri)',
    ];

    public function __construct($kop, $item, $preparedBySignature, $reviewedBySignature, $approvedBySignature, $inspectorName = '')
    {
        parent::__construct('P', 'mm', 'A4');
        $this->kop = $kop;
        $this->item = $item;
        $this->inspectorName = $inspectorName;
        $this->preparedBySignature = $preparedBySignature;
        $this->reviewedBySignature = $reviewedBySignature;
        $this->approvedBySignature = $approvedBySignature;
    }

    public function Header()
    {
        if ($this->page == 1) return;

        $this->drawKopTable();
        $this->Ln(3);
    }

    public function Footer()
    {
    }

    public function build()
    {
        $this->SetMargins($this->margin, $this->margin, $this->margin);
        $this->SetAutoPageBreak(true, 20);
        $this->AliasNbPages();

        $this->AddPage();

        $this->drawKopTable();
        $this->drawInfoBlock();
        $this->drawContent();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        return 'DAFTAR-PEMERIKSAAN-KESIAPAN-SARANA-' . date('dmy') . '.pdf';
    }

    protected function fmt($v): string
    {
        return QuantityFormatter::formatGoogleSheet($v);
    }

    protected function drawKopTable()
    {
        $kop = $this->kop;

        // $kopNumber = $kop->number ?? 'Lamp.PD.144.1.R3';
        $kopNumber = 'Lamp. PD.147.1.R3';
        // $kopEffectiveDate = $kop ? \Carbon\Carbon::parse($kop->effective_date)->locale('id')->isoFormat('D MMMM YYYY') : '10 Oktober 2024';
        $kopEffectiveDate = '6 Agustus 2025';
        $kopPreparedBy = $kop->preparedBy?->name ?? '-';
        $kopReviewedBy = $kop->reviewedBy?->name ?? '-';
        $kopApprovedBy = $kop->approvedBy?->name ?? '-';
        // $kopReplacesNumber = $kop->replaces->number ?? 'Lamp.PD.144.1.R2';
        $kopReplacesNumber = 'Lamp. PD.147.1.R2';
        $preparedBySignature = $this->preparedBySignature;
        $reviewedBySignature = $this->reviewedBySignature;
        $approvedBySignature = $this->approvedBySignature;

        $m = $this->margin;
        $totalW = $this->pageW - $m * 2; // 194mm
        $cW = $totalW / 4; // 48.5mm
        $x1 = $m;
        $x2 = $m + $cW;
        $x3 = $m + $cW * 2;
        $x4 = $m + $cW * 3;

        $cols = [$x1, $x2, $x3, $x4];

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.3);
        $this->SetTextColor(0, 0, 0);

        $rw = [14, 10, 10, 7, 12, 7, 7]; // row heights
        $sy = $this->GetY();

        // === Row 1 (h=14): Logo rowspan 3 | Title colspan 2 rowspan 2 | Lampiran ===
        $r1y = $sy;
        // Col 1 border (logo area - rowspan 3 = 14+10+10 = 34)
        $this->Rect($x1, $r1y, $cW, 34);
        $logoPath = public_path('assets/logo.png');
        if (file_exists($logoPath)) {
            list($lW, $lH) = getimagesize($logoPath);
            $imgW = 30;
            $imgH = $imgW * $lH / $lW;
            if ($imgH > 20) { $imgH = 20; $imgW = $imgH * $lW / $lH; }
            $imgX = $x1 + ($cW - $imgW) / 2;
            $imgY = $r1y + (34 - $imgH) / 2;
            $this->Image($logoPath, $imgX, $imgY, $imgW, $imgH);
        }
        // Col 2-3 border (title - colspan 2, rowspan 2 = 14+10 = 24)
        $this->Rect($x2, $r1y, $cW * 2, 24);
        $this->SetFont('Arial', 'B', 12);
        $this->SetXY($x2, $r1y + 3);
        $this->Cell($cW * 2, 6, 'LAMPIRAN', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($x2, $r1y + 10);
        $this->Cell($cW * 2, 5, 'Daftar Pemeriksaan Kesiapan Sarana Produksi', 0, 0, 'C');
        // Col 4 border
        $this->Rect($x4, $r1y, $cW, $rw[0]);
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x4, $r1y + 3);
        $this->Cell($cW, 6, 'Halaman ' . $this->PageNo() . ' / {nb}', 0, 0, 'C');

        // === Row 2 (h=7): (logo rowspan) | (title rowspan) | Nomor ===
        $r2y = $sy + 14;
        // Col 4 - Nomor (rata kiri)
        $this->Rect($x4, $r2y, $cW, $rw[1]);
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x4 + 2, $r2y + 0.5);
        $this->Cell($cW - 4, 3, 'Nomor:', 0, 0, 'L');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($x4 + 2, $r2y + 5);
        $this->Cell($cW - 4, 3, $kopNumber, 0, 0, 'L');

        // === Row 3 (h=7): (logo rowspan) | Departemen | Produksi | Tanggal Berlaku ===
        $r3y = $sy + 24;
        // Col 2 - Departemen (red bg)
        $this->Rect($x2, $r3y, $cW, $rw[2]);
        $this->SetFillColor(255, 0, 0);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x2, $r3y + 1);
        $this->Cell($cW, 5, 'Departemen', 0, 0, 'C', true);
        // Col 3 - Produksi (red bg)
        $this->Rect($x3, $r3y, $cW, $rw[2]);
        $this->SetXY($x3, $r3y + 1);
        $this->Cell($cW, 5, 'Produksi', 0, 0, 'C', true);
        // Col 4 - Tanggal Berlaku
        $this->Rect($x4, $r3y, $cW, $rw[2]);
        $this->SetFillColor(255, 255, 255);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x4, $r3y + 0.5);
        $this->Cell($cW, 3, 'Tanggal Berlaku', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($x4, $r3y + 6);
        $this->Cell($cW, 3, $kopEffectiveDate, 0, 0, 'C');

        // === Row 4 (h=7): Signature headers ===
        $r4y = $sy + 34;
        $headers = ['Disusun Oleh', 'Diperiksa Oleh', 'Disetujui Oleh', 'Mengganti Nomor'];
        foreach ($headers as $i => $h) {
            $this->Rect($cols[$i], $r4y, $cW, $rw[3]);
            $this->SetFont('Arial', 'B', 9);
            $this->SetXY($cols[$i], $r4y + 1);
            $this->Cell($cW, 5, $h, 0, 0, 'C');
        }

        // === Row 5 (h=12): Signatures + names ===
        $r5y = $sy + 41;
        $sigNames = [$kopPreparedBy, $kopReviewedBy, $kopApprovedBy, $kopReplacesNumber];
        $sigImgs = [$preparedBySignature, $reviewedBySignature, $approvedBySignature, null];

        foreach ($sigImgs as $i => $sImg) {
            $this->Rect($cols[$i], $r5y, $cW, $rw[4]);
            if ($i < 3 && $sImg) {
                $sPath = \Storage::disk('public')->path(preg_replace('#^storage/#', '', $sImg));
                if (file_exists($sPath)) {
                    $imgW = 15;
                    $imgH = 6;
                    $imgX = $cols[$i] + ($cW - $imgW) / 2;
                    $this->Image($sPath, $imgX, $r5y + 1, $imgW, $imgH);
                }
            }
            if ($i === 3) {
                $this->SetFont('Arial', 'B', 9);
                $this->SetXY($cols[$i], $r5y + ($rw[4] - 5) / 2);
                $this->Cell($cW, 5, $sigNames[$i], 0, 0, 'C');
            } else {
                $this->SetFont('Arial', 'B', 6);
                $this->SetXY($cols[$i], $r5y + $rw[4] - 3);
                $this->Cell($cW, 3, $sigNames[$i], 0, 0, 'C');
            }
        }

        // === Row 6 (h=7): Tanggal ===
        $r6y = $sy + 53;
        foreach ($cols as $i => $cx) {
            $this->Rect($cx, $r6y, $cW, $rw[5]);
            $this->SetFont('Arial', 'B', 9);
            $this->SetXY($cx, $r6y + 1);
            $this->Cell($cW, 5, 'Tanggal', 0, 0, 'C');
        }

        // === Row 7 (h=7): Dates ===
        $r7y = $sy + 60;
        for ($i = 0; $i < 4; $i++) {
            $this->Rect($cols[$i], $r7y, $cW, $rw[6]);
            $this->SetFont('Arial', '', 9);
            $this->SetXY($cols[$i], $r7y + 1);
            $this->Cell($cW, 5, $kopEffectiveDate, 0, 0, 'C');
        }

        $this->SetTextColor(0, 0, 0);
        $this->SetFillColor(255, 255, 255);
        $this->SetY($r7y + $rw[6]);
    }

    protected function drawInfoBlock()
    {
        $item = $this->item;
        $m = $this->margin;

        $brandName = mb_strtoupper($item?->production?->product?->brand?->brand_name ?? '');
        $productName = $item?->production?->product?->name ?? '';
        $displayProductName = $brandName ? "{$brandName} {$productName}" : $productName;
        $batchNo = $item?->batch_no ?? '';
        $productionDate = $item?->production_date ? \Carbon\Carbon::parse($item->production_date)->locale('id')->isoFormat('D MMMM YYYY') : '';
        $inspector = $this->inspectorName;

        $rows = [
            ['Nama Produk', $displayProductName],
            ['No. Batch', $batchNo],
            ['Tanggal Produksi', $productionDate],
            ['Pemeriksa', $inspector],
        ];

        $this->SetY($this->GetY() + 8);
        $this->SetFont('Arial', '', 9);
        $labelW = 0;
        foreach ($rows as $r) {
            $labelW = max($labelW, $this->GetStringWidth($r[0]));
        }
        foreach ($rows as $r) {
            $this->SetX($m);
            $this->Cell($labelW + 1, 6, $r[0], 0, 0, 'L');
            $this->Cell(3, 6, ':', 0, 0, 'C');
            $this->Cell(0, 6, ' ' . $r[1], 0, 1, 'L');
        }
    }

    protected function drawContent()
    {
        $m = $this->margin;
        $cols = [10, 154, 15, 15];

        $this->Ln(4);
        $this->checkPageBreak(20);

        // Header
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(230, 230, 230);
        $this->SetX($m);
        $this->Cell($cols[0], 7, 'NO', 1, 0, 'C', true);
        $this->Cell($cols[1], 7, 'DAFTAR PERIKSA', 1, 0, 'C', true);
        $this->Cell($cols[2], 7, 'YA', 1, 0, 'C', true);
        $this->Cell($cols[3], 7, 'TIDAK', 1, 1, 'C', true);

        // Rows
        $this->SetFont('Arial', '', 8);
        $descW = $cols[1] - 2;
        foreach ($this->checklist as $i => $desc) {
            $nbLines = max(1, ceil($this->GetStringWidth($desc) / $descW));
            $rowH = max(7, $nbLines * 3.5 + 2);

            $this->checkPageBreak($rowH + 3);
            $yStart = $this->GetY();

            $xCurr = $m;

            // NO
            $this->Rect($xCurr, $yStart, $cols[0], $rowH);
            $this->SetXY($xCurr, $yStart + ($rowH - 5) / 2);
            $this->Cell($cols[0], 5, $i + 1, 0, 0, 'C');
            $xCurr += $cols[0];

            // DAFTAR PERIKSA (wrap)
            $this->Rect($xCurr, $yStart, $cols[1], $rowH);
            $this->SetXY($xCurr + 1, $yStart + ($rowH - $nbLines * 3.5) / 2);
            $this->MultiCell($descW, 3.5, $desc, 0, 'L');
            $xCurr += $cols[1];

            // YA
            $this->Rect($xCurr, $yStart, $cols[2], $rowH);
            $xCurr += $cols[2];

            // TIDAK
            $this->Rect($xCurr, $yStart, $cols[3], $rowH);

            $this->SetY($yStart + $rowH);
        }

        // Catatan (kotak border menyatu selebar tabel)
        $this->checkPageBreak(40);
        $this->Ln(4);
        $catatanW = array_sum($cols);
        $catatanH = 30;
        $catatanY = $this->GetY();

        $this->SetFont('Arial', '', 9);
        $this->Rect($m, $catatanY, $catatanW, $catatanH);
        $this->SetXY($m + 2, $catatanY + 2);
        $this->Cell($catatanW - 4, 6, 'Catatan :', 0, 0, 'L');
        $this->SetY($catatanY + $catatanH);
    }

    protected function checkPageBreak($h)
    {
        if ($this->GetY() > $this->pageH - $this->bMargin - $h) {
            $this->AddPage('P', 'A4');
        }
    }
}
