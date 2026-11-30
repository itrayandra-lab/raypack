<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;
use App\Helpers\QuantityFormatter;

class CatatanPengkajianBatchFpdf extends Fpdf
{
    protected $kop;
    protected $item;
    protected $preparedBySignature;
    protected $reviewedBySignature;
    protected $approvedBySignature;
    protected $margin = 8;
    protected $pageW = 210;
    protected $pageH = 297;

    protected $rows = [
        ['1', ['@ Catatan Pengolahan Batch memakai versi yang sah No {nomor}', '@ Catatan Pengolahan Batch tercantum nomor yang benar']],
        ['2', ['Halaman Catatan Pengolahan Batch lengkap']],
        ['3', ['@ Catatan Pengemasan Batch memakai versi yang sah No {nomor}', '@ Catatan Pengemasan Batch tercantum nomor yang benar']],
        ['4', ['Halaman Catatan Pengemasan Batch lengkap']],
        ['5', ['Semua tahapan proses produksi dilaksanakan']],
        ['6', ['Pembersihan alat menggunakan alkohol 70% pada bilasan terakhir']],
        ['7', ['Semua label BERSIH lengkap']],
        ['8', ['Semua LINE CLEARANCE dilampirkan']],
        ['9', ['Semua Hasil Pengawasan Mutu (QC) dilampirkan']],
        ['10', ['Penyimpangan dilaporkan dan ditangani']],
        ['11', ['Pada Catatan Pengemasan Batch : Insert, Unit Box terlampir']],
        ['12', ['Paraf / Tanda Tangan pelaksana, pengawas, pemeriksa dan yang menyetujui telah terisi']],
        ['13', ['Pelaksana dan Pengawas hadir pada tanggal mereka memberikan paraf']],
        ['14', ['Pelaksana dan Pengawas telah mendapatkan pelatihan']],
    ];

    public function __construct($kop, $item, $preparedBySignature, $reviewedBySignature, $approvedBySignature, $pengolahanBatchNumber = null, $pengemasanBatchNumber = null)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->kop = $kop;
        $this->item = $item;
        $this->preparedBySignature = $preparedBySignature;
        $this->reviewedBySignature = $reviewedBySignature;
        $this->approvedBySignature = $approvedBySignature;

        $this->rows[0][1][0] = '@ Catatan Pengolahan Batch memakai versi yang sah No '
            . ($pengolahanBatchNumber ?: '-');
        $this->rows[2][1][0] = '@ Catatan Pengemasan Batch memakai versi yang sah No '
            . ($pengemasanBatchNumber ?: '-');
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
        return 'CATATAN-PENGKAJIAN-BATCH-' . date('dmy') . '.pdf';
    }

    protected function fmt($v): string
    {
        return QuantityFormatter::formatGoogleSheet($v);
    }

    protected function drawKopTable()
    {
        $kop = $this->kop;

        // $kopNumber = $kop->number ?? 'Lamp.PD.144.1.R3';
        $kopNumber = 'Lamp.PD.147.2.R3';
        // $kopEffectiveDate = $kop ? \Carbon\Carbon::parse($kop->effective_date)->locale('id')->isoFormat('D MMMM YYYY') : '10 Oktober 2024';
        $kopEffectiveDate = '10 April 2025';
        $kopPreparedBy = $kop->preparedBy?->name ?? '-';
        $kopReviewedBy = $kop->reviewedBy?->name ?? '-';
        $kopApprovedBy = $kop->approvedBy?->name ?? '-';
        // $kopReplacesNumber = $kop->replaces->number ?? 'Lamp.PD.144.1.R2';
        $kopReplacesNumber = 'Lamp.PD.147.2.R2';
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
        $this->Cell($cW * 2, 5, 'Catatan Pengkajian Batch', 0, 0, 'C');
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
        $productionDate = '';

        $rows = [
            ['Nama Produk', $displayProductName],
            ['Nomor Batch', $batchNo],
            ['Tanggal Produksi', $productionDate],
        ];

        $this->SetY($this->GetY() + 4);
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
        $cols = [10, 116, 14, 14, 40];

        $this->Ln(2);
        $this->checkPageBreak(30);
        $this->SetLineWidth(0.3);

        // Header: sel merge (No/Dokumen/Keterangan setinggi 12, Lengkap/Benar 6 di atas Ya/Tidak)
        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(230, 230, 230);
        $yTop = $this->GetY();
        $yBottom = $yTop + 6;

        // Draw and fill No. cell (full height 12)
        $this->Rect($m, $yTop, $cols[0], 12, 'DF');
        $this->SetXY($m, $yTop + 3.5);
        $this->Cell($cols[0], 5, 'No.', 0, 0, 'C');

        // Draw and fill Dokumen cell (full height 12)
        $this->Rect($m + $cols[0], $yTop, $cols[1], 12, 'DF');
        $this->SetXY($m + $cols[0], $yTop + 3.5);
        $this->Cell($cols[1], 5, 'Dokumen', 0, 0, 'C');

        // Draw and fill Lengkap/Benar merged cell (top half, height 6)
        $this->Rect($m + $cols[0] + $cols[1], $yTop, $cols[2] + $cols[3], 6, 'DF');
        $this->SetXY($m + $cols[0] + $cols[1], $yTop + 0.5);
        $this->Cell($cols[2] + $cols[3], 5, 'Lengkap/Benar', 0, 0, 'C');

        // Draw and fill Ya cell (bottom half, height 6)
        $this->Rect($m + $cols[0] + $cols[1], $yBottom, $cols[2], 6, 'DF');
        $this->SetXY($m + $cols[0] + $cols[1], $yBottom + 0.5);
        $this->Cell($cols[2], 5, 'Ya', 0, 0, 'C');

        // Draw and fill Tidak cell (bottom half, height 6)
        $this->Rect($m + $cols[0] + $cols[1] + $cols[2], $yBottom, $cols[3], 6, 'DF');
        $this->SetXY($m + $cols[0] + $cols[1] + $cols[2], $yBottom + 0.5);
        $this->Cell($cols[3], 5, 'Tidak', 0, 0, 'C');

        // Draw and fill Keterangan cell (full height 12)
        $this->Rect($m + $cols[0] + $cols[1] + $cols[2] + $cols[3], $yTop, $cols[4], 12, 'DF');
        $this->SetXY($m + $cols[0] + $cols[1] + $cols[2] + $cols[3], $yTop + 3.5);
        $this->Cell($cols[4], 5, 'Keterangan', 0, 0, 'C');

        $this->SetY($yBottom + 6);

        // Data
        $this->SetFont('Arial', '', 7.5);
        $descW = $cols[1] - 2;
        foreach ($this->rows as $row) {
            $no = $row[0];
            $lines = $row[1];
            $nbLines = max(1, count($lines));
            $rowH = max(8, $nbLines * 4 + 2);

            $this->checkPageBreak($rowH + 3);
            $yStart = $this->GetY();

            $xCurr = $m;

            // No.
            $this->Rect($xCurr, $yStart, $cols[0], $rowH);
            $this->SetXY($xCurr, $yStart + ($rowH - 5) / 2);
            $this->Cell($cols[0], 5, $no, 0, 0, 'C');
            $xCurr += $cols[0];

            // Dokumen (multi-line)
            $this->Rect($xCurr, $yStart, $cols[1], $rowH);
            $lineStartY = $yStart + ($rowH - $nbLines * 4) / 2;
            foreach ($lines as $li => $line) {
                $bullet = str_starts_with($line, '@');
                if ($bullet) {
                    $line = substr($line, 1);
                }
                $ly = $lineStartY + $li * 4;
                if ($bullet) {
                    $this->SetLineWidth(0.3);
                    $this->drawFilledCircle($xCurr + 2, $ly + 2, 0.8);
                    $this->SetXY($xCurr + 4.5, $ly);
                    $this->Cell($descW - 3.5, 4, $line, 0, 0, 'L');
                } else {
                    $this->SetXY($xCurr + 1, $ly);
                    $this->Cell($descW, 4, $line, 0, 0, 'L');
                }
            }
            $this->SetLineWidth(0.3);
            $xCurr += $cols[1];

            // Ya
            $this->Rect($xCurr, $yStart, $cols[2], $rowH);
            $xCurr += $cols[2];

            // Tidak
            $this->Rect($xCurr, $yStart, $cols[3], $rowH);
            $xCurr += $cols[3];

            // Keterangan
            $this->Rect($xCurr, $yStart, $cols[4], $rowH);

            $this->SetY($yStart + $rowH);
        }

        $this->drawSignatureSection();
    }

    protected function drawSignatureSection()
    {
        $m = $this->margin;
        $this->checkPageBreak(40);
        $this->Ln(4);
        $this->SetFont('Arial', '', 9);
        $this->SetX($m);
        $this->Cell(0, 6, 'Kajian Catatan Batch Dilakukan Oleh :', 0, 1, 'L');
        $this->Ln(10);
        $this->SetX($m);
        $this->Cell(0, 6, '(Quality Control)', 0, 1, 'L');
        $this->SetX($m);
        $this->Cell(0, 6, 'Tanggal :', 0, 1, 'L');
    }

    protected function checkPageBreak($h)
    {
        if ($this->GetY() > $this->pageH - $this->bMargin - $h) {
            $this->AddPage('P', 'A4');
        }
    }

    protected function drawFilledCircle($x, $y, $r)
    {
        for ($dy = -$r; $dy <= $r; $dy += 0.2) {
            $dx = sqrt(max(0, $r * $r - $dy * $dy));
            $this->Line($x - $dx, $y + $dy, $x + $dx, $y + $dy);
        }
    }
}
