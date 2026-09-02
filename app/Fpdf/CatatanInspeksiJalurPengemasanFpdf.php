<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;
use App\Helpers\QuantityFormatter;

class CatatanInspeksiJalurPengemasanFpdf extends Fpdf
{
    protected $kop;
    protected $item;
    protected $preparedBySignature;
    protected $reviewedBySignature;
    protected $approvedBySignature;
    protected $margin = 8;
    protected $pageW = 210;
    protected $pageH = 297;

    protected function getTableRows()
    {
        $rows = [];
        
        // No. 1
        $rows[] = ['1', 'Pencetakan No.Batch dan pelipatan bahan pengemas'];
        $rows[] = ['1', "a.      Mesin yang dipakai untuk pengemasan :\n-         Bersih dan ada label BERSIH.\n-         Sudah Diperoleh Persetujuan Kesiapan Jalur pengemasan"];
        $rows[] = ['1', 'b.      Wadah penyimpan bebas dari label lain.'];
        $rows[] = ['1', 'c.      Wadah penyimpan sudah diberi label yang jelas.'];
        
        // No. 2
        $rows[] = ['2', 'Ruangan bersih.'];
        
        // No. 3
        $rows[] = ['3', 'Hanya barang yang diperlukan untuk batch bersangkutan yang telah diluluskan berada di dalam ruangan.'];
        
        // No. 4
        $rows[] = ['4', 'Bahan yang dipakai telah diluluskan dan tersedia lengkap :'];
        $rows[] = ['4', '-         Guidance produk'];
        $rows[] = ['4', '-         Bahan pengemas primer'];
        $rows[] = ['4', '-         Bahan pengemas sekunder'];
        $rows[] = ['4', '-         Bahan pengemas tersier'];
        
        // No. 5
        $rows[] = ['5', 'Jumlah yang dikemas sesuai dengan prosedur :'];
        $rows[] = ['5', '-         per satuan'];
        $rows[] = ['5', '-         per unit box'];
        $rows[] = ['5', '-         per master box'];
        
        // No. 6
        $rows[] = ['6', 'Kualitas pengemasan'];
        $rows[] = ['6', '-         Botol/sachet/tube/pot tidak kotor, bebas retak & sumbing, tidak robek'];
        $rows[] = ['6', '-         No. Batch dan tanggal kadaluarsa tercetak dengan jelas.'];
        $rows[] = ['6', '-         Brosur terlampir.'];
        $rows[] = ['6', '-         Unit Box dan Master Box sesuai.'];
        
        // No. 7
        $rows[] = ['7', 'Mesin-mesin yang dipakai untuk pengisian :'];
        $rows[] = ['7', '-         Diberi label bersih'];
        $rows[] = ['7', '-         Dalam kondisi bersih, sudah dibersihkan/dibilas dengan alkohol 70%'];
        $rows[] = ['7', '-         Pemeriksaan selama proses dilaksanakan dengan benar'];
        
        // No. 8
        $rows[] = ['8', 'Hasil nyata berada dalam batas toleransi.'];
        
        return $rows;
    }

    public function __construct($kop, $item, $preparedBySignature, $reviewedBySignature, $approvedBySignature)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->kop = $kop;
        $this->item = $item;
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
        $this->SetAutoPageBreak(true, 15);
        $this->AliasNbPages();

        $this->AddPage();

        $this->drawKopTable();
        $this->drawInfoBlock();
        $this->drawContent();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        return 'CATATAN-INSPEKSI-JALUR-PENGEMASAN-' . date('dmy') . '.pdf';
    }

    protected function fmt($v): string
    {
        return QuantityFormatter::formatGoogleSheet($v);
    }

    protected function drawKopTable()
    {
        $kop = $this->kop;

        // $kopNumber = $kop->number ?? 'Lamp.PD.145.1.R3';
        $kopNumber = 'Lamp.PD.148.1.R3';
        // $kopEffectiveDate = $kop ? \Carbon\Carbon::parse($kop->effective_date)->locale('id')->isoFormat('D MMMM YYYY') : '10 Oktober 2024';
        $kopEffectiveDate = '11 Maret 2025';
        $kopPreparedBy = $kop->preparedBy?->name ?? '-';
        $kopReviewedBy = $kop->reviewedBy?->name ?? '-';
        $kopApprovedBy = $kop->approvedBy?->name ?? '-';
        // $kopReplacesNumber = $kop->replaces->number ?? 'Lamp.PD.145.1.R2';
        $kopReplacesNumber = 'Lamp.PD.148.1.R2';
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
        $this->Rect($x2, $r1y, $cW * 2, 24);
        $this->SetFont('Arial', 'B', 12);
        $this->SetXY($x2, $r1y + 3);
        $this->Cell($cW * 2, 6, 'LAMPIRAN', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($x2, $r1y + 10);
        $this->Cell($cW * 2, 5, 'Catatan Inspeksi Jalur Pengemasan', 0, 0, 'C');
        $this->Rect($x4, $r1y, $cW, $rw[0]);
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x4, $r1y + 3);
        $this->Cell($cW, 6, 'Halaman ' . $this->PageNo() . ' / {nb}', 0, 0, 'C');

        // === Row 2 (h=7): Nomor ===
        $r2y = $sy + 14;
        $this->Rect($x4, $r2y, $cW, $rw[1]);
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x4 + 2, $r2y + 0.5);
        $this->Cell($cW - 4, 3, 'Nomor:', 0, 0, 'L');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($x4 + 2, $r2y + 5);
        $this->Cell($cW - 4, 3, $kopNumber, 0, 0, 'L');

        // === Row 3 (h=7): Departemen | Produksi | Tanggal Berlaku ===
        $r3y = $sy + 24;
        $this->Rect($x2, $r3y, $cW, $rw[2]);
        $this->SetFillColor(255, 0, 0);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x2, $r3y + 1);
        $this->Cell($cW, 5, 'Departemen', 0, 0, 'C', true);
        $this->Rect($x3, $r3y, $cW, $rw[2]);
        $this->SetXY($x3, $r3y + 1);
        $this->Cell($cW, 5, 'Produksi', 0, 0, 'C', true);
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
        $packagingName = $item?->production?->formula?->specification?->packagingType?->package_name ?? '';

        $rows = [
            ['Nama Produk', $displayProductName],
            ['No. Batch', $batchNo],
            ['Tanggal Produksi', $productionDate],
            ['Ukuran Kemasan', $packagingName],
            ['Diperiksa Oleh', ''],
        ];

        $this->SetY($this->GetY() + 2);
        $this->SetFont('Arial', '', 9);
        $labelW = 0;
        foreach ($rows as $r) {
            $labelW = max($labelW, $this->GetStringWidth($r[0]));
        }
        foreach ($rows as $r) {
            $this->SetX($m);
            $this->Cell($labelW + 1, 5, $r[0], 0, 0, 'L');
            $this->Cell(3, 5, ':', 0, 0, 'C');
            $this->Cell(0, 5, ' ' . $r[1], 0, 1, 'L');
        }
    }

    protected function drawContent()
    {
        $m = $this->margin;
        $cols = [10, 144, 40];
        $lh = 3.2;

        $this->Ln(2);
        $this->checkPageBreak(40);
        $this->SetLineWidth(0.3);

        // Judul PEMERIKSAAN dengan background abu-abu
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(200, 200, 200);
        $this->SetDrawColor(0, 0, 0);
        $yTitle = $this->GetY();
        $totalW = array_sum($cols);
        $this->Rect($m, $yTitle, $totalW, 6, 'FD');
        $this->SetXY($m, $yTitle + 0.5);
        $this->Cell($totalW, 5, 'PEMERIKSAAN', 0, 1, 'C');

        // Header tabel
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(255, 255, 255);
        $yTop = $this->GetY();
        
        // Draw borders for header cells
        $this->Rect($m, $yTop, $cols[0], 6);
        $this->Rect($m + $cols[0], $yTop, $cols[1], 6);
        $this->Rect($m + $cols[0] + $cols[1], $yTop, $cols[2], 6);

        $this->SetXY($m, $yTop + 0.5);
        $this->Cell($cols[0], 5, 'No', 0, 0, 'C');
        $this->Cell($cols[1], 5, 'Objek Pemeriksaan', 0, 0, 'C');
        $this->Cell($cols[2], 5, 'Keterangan', 0, 0, 'C');
        $this->SetY($yTop + 6);

        // Data - ambil dari method getTableRows()
        $this->SetFont('Arial', '', 7.5);
        $rows = $this->getTableRows();
        
        $xCol1 = $m;
        $xCol2 = $m + $cols[0];
        $xCol3 = $m + $cols[0] + $cols[1];
        
        // Group rows by No untuk menggabungkan rowspan
        $groupedRows = [];
        foreach ($rows as $row) {
            $no = $row[0];
            if (!isset($groupedRows[$no])) {
                $groupedRows[$no] = [];
            }
            $groupedRows[$no][] = $row[1];
        }
        
        // Render setiap group
        foreach ($groupedRows as $no => $texts) {
            // Hitung tinggi yang diperlukan untuk setiap text row
            $rowHeights = [];
            foreach ($texts as $text) {
                $lineCount = substr_count($text, "\n") + 1;
                $rowHeights[] = max(5.2, $lineCount * 3.2 + 1.3);
            }
            $totalH = array_sum($rowHeights);
            
            $this->checkPageBreak($totalH + 3);
            $yStart = $this->GetY();
            
            // Draw kolom No (rowspan)
            $this->Rect($xCol1, $yStart, $cols[0], $totalH);
            $this->SetXY($xCol1, $yStart + ($totalH - 5) / 2);
            $this->Cell($cols[0], 5, $no, 0, 0, 'C');
            
            // Draw setiap baris text
            $currentY = $yStart;
            foreach ($texts as $idx => $text) {
                $rowH = $rowHeights[$idx];
                
                // Border untuk objek pemeriksaan
                $this->Rect($xCol2, $currentY, $cols[1], $rowH);
                // Border untuk keterangan
                $this->Rect($xCol3, $currentY, $cols[2], $rowH);
                
                // Render text line by line
                $lines = explode("\n", $text);
                $lineY = $currentY + 1;
                foreach ($lines as $line) {
                    $this->SetXY($xCol2 + 2, $lineY);
                    $this->Cell($cols[1] - 4, 3.2, $line, 0, 0, 'L');
                    $lineY += 3.2;
                }
                
                $currentY += $rowH;
            }
            
            $this->SetY($yStart + $totalH);
        }

        $this->drawNoteSection();
    }

    protected function drawNoteSection()
    {
        $m = $this->margin;
        $this->checkPageBreak(30);
        $this->Ln(2);
        $this->SetFont('Arial', 'B', 8);
        $this->SetX($m);
        $this->Cell(0, 4.5, 'Catatan isi kolom hasil :', 0, 1, 'L');

        // Baris 1: bullet + "Tanda √ bila ..."
        $y1 = $this->GetY();
        $this->SetFont('Arial', '', 8);
        $this->drawFilledCircle($m + 3, $y1 + 1.6, 0.8);
        $this->SetX($m + 6);
        $this->Cell(10, 4.5, 'Tanda ', 0, 0, 'L');
        $chkX = $this->GetX();
        $this->drawCheckmark($chkX, $y1 + 0.9, 2.2);
        $this->SetX($chkX + 3);
        $this->Cell(0, 4.5, 'bila hasil pemeriksaan/pemantauan sesuai ketentuan.', 0, 1, 'L');

        // Baris 2: bullet + "Catatan Hasil ..."
        $y2 = $this->GetY();
        $this->drawFilledCircle($m + 3, $y2 + 1.6, 0.8);
        $this->SetX($m + 6);
        $this->Cell(0, 4.5, '"Catatan Hasil" bila pemeriksaan tidak sesuai ketentuan dan buat laporan peyimpangan.', 0, 1, 'L');
    }

    protected function checkPageBreak($h)
    {
        if ($this->GetY() > $this->pageH - $this->bMargin - $h) {
            $this->AddPage('P', 'A4');
        }
    }

    protected function drawFilledCircle($x, $y, $r)
    {
        $this->SetLineWidth(0.3);
        for ($dy = -$r; $dy <= $r; $dy += 0.2) {
            $dx = sqrt(max(0, $r * $r - $dy * $dy));
            $this->Line($x - $dx, $y + $dy, $x + $dx, $y + $dy);
        }
        $this->SetLineWidth(0.3);
    }

    protected function drawCheckmark($x, $y, $s)
    {
        $this->SetLineWidth(0.35);
        $this->Line($x, $y + 0.35 * $s, $x + 0.42 * $s, $y + 0.9 * $s);
        $this->Line($x + 0.42 * $s, $y + 0.9 * $s, $x + $s, $y + 0.1 * $s);
        $this->SetLineWidth(0.3);
    }
}
