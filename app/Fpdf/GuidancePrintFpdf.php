<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class GuidancePrintFpdf extends Fpdf
{
    protected $guidance;
    protected $pw       = 210;
    protected $lm       = 10;
    protected $rm       = 10;
    protected $printW;

    public function __construct($guidance)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->guidance = $guidance;
        $this->printW   = $this->pw - $this->lm - $this->rm;
        $this->AliasNbPages();
        $this->SetMargins($this->lm, 38, $this->rm); // 38mm top = ruang untuk header loop
        $this->SetAutoPageBreak(true, 15);
    }

    /* ─────────────────────────────────────────────────────────
     * HEADER — muncul otomatis di setiap halaman
     * ───────────────────────────────────────────────────────── */
    public function Header()
    {
        $effectiveDate = $this->guidance->effective_date
            ? $this->guidance->effective_date->format('d/m/Y')
            : '-';
        $docNumber = $this->guidance->doc_number ?? '-';

        // KOP: satu kotak dengan 2 kolom — Judul (kiri 70%) | Info (kanan 30%)
        $kopY   = 8;
        $kopH   = 22;
        $titleW = $this->printW * 0.62;
        $infoW  = $this->printW * 0.38;
        $infoX  = $this->lm + $titleW;

        $this->SetLineWidth(0.6);
        $this->Rect($this->lm, $kopY, $this->printW, $kopH);
        $this->Line($infoX, $kopY, $infoX, $kopY + $kopH);

        // ── Kolom kiri: Judul ──
        $this->SetXY($this->lm, $kopY + 6);
        $this->SetFont('Arial', 'B', 16);
        $this->Cell($titleW, 10, 'GUIDANCE KEMASAN', 0, 0, 'C');

        // ── Kolom kanan: Halaman, No. Dokumen, Tanggal Berlaku ──
        $cx = $infoX + 3;
        $lw = 28; // lebar label
        $cw = $infoW - $lw - 7; // lebar value

        $this->SetXY($cx, $kopY + 2);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell($lw, 5, 'Halaman', 0, 0);
        $this->Cell(4, 5, ':', 0, 0);
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 5, $this->PageNo() . ' dari {nb}', 0, 1);

        $this->SetXY($cx, $kopY + 8);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell($lw, 5, 'No. Dokumen', 0, 0);
        $this->Cell(4, 5, ':', 0, 0);
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 5, $docNumber, 0, 1);

        $this->SetXY($cx, $kopY + 15);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell($lw, 5, 'Tanggal Berlaku', 0, 0);
        $this->Cell(4, 5, ':', 0, 0);
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 5, $effectiveDate, 0, 1);

        // Geser Y ke bawah KOP
        $this->SetY($kopY + $kopH + 4);
    }

    /* ─────────────────────────────────────────────────────────
     * BUILD
     * ───────────────────────────────────────────────────────── */
    public function build()
    {
        $this->AddPage();
        $this->drawProductInfo();
        $this->drawPrimaryPackaging();
        $this->drawSecondaryPackaging();
        $this->drawMarkingDesign();
        $this->drawAdditionalNotes();
        $this->drawSignatures();

        return response($this->Output('S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="guidance_' . $this->guidance->doc_number . '.pdf"',
        ]);
    }

    /* ─────────────────────────────────────────────────────────
     * INFO PRODUK
     * ───────────────────────────────────────────────────────── */
    protected function drawProductInfo()
    {
        $this->Ln(3);

        $rows = [
            ['Nama Merek',        $this->guidance->brand?->brand_name ?? '-'],
            ['Nama Produk',       $this->guidance->product?->name     ?? '-'],
            ['Nomor Notifikasi',  $this->guidance->bpom_number        ?? '-'],
        ];

        foreach ($rows as [$label, $value]) {
            $this->SetFont('Arial', 'B', 9);
            $this->Cell(38, 6, $label, 0, 0);
            $this->SetFont('Arial', '', 9);
            $this->Cell(4,  6, ':',   0, 0);
            $this->Cell(0,  6, $value, 0, 1);
        }

        $this->Ln(4);
    }

    /* ─────────────────────────────────────────────────────────
     * SECTION HEADER
     * ───────────────────────────────────────────────────────── */
    protected function drawSectionHeader(string $title, int $number)
    {
        $this->SetFillColor(220, 220, 220);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 8, "{$number}. {$title}", 0, 1, 'L', true);
        $this->SetLineWidth(0.4);
        $this->Line($this->lm, $this->GetY(), $this->pw - $this->rm, $this->GetY());
        $this->Ln(3);
    }

    /* ─────────────────────────────────────────────────────────
     * PRIMARY PACKAGING / KEMASAN PRIMER
     * ───────────────────────────────────────────────────────── */
    protected function drawPrimaryPackaging()
    {
        if (!$this->guidance->primary_packaging) return;

        $this->drawSectionHeader('PRIMARY PACKAGING / KEMASAN PRIMER', 1);

        $pkg = $this->guidance->primary_packaging;
        // Normalise: bisa object tunggal atau array
        if (isset($pkg[0])) $pkg = $pkg[0];

        $this->drawPackagingBlock($pkg);
        $this->Ln(4);
    }

    /* ─────────────────────────────────────────────────────────
     * SECONDARY PACKAGING / KEMASAN LUAR
     * ───────────────────────────────────────────────────────── */
    protected function drawSecondaryPackaging()
    {
        if (!$this->guidance->secondary_packaging) return;

        $this->drawSectionHeader('SECONDARY PACKAGING / KEMASAN LUAR', 2);

        foreach ($this->guidance->secondary_packaging as $i => $pkg) {
            $this->SetFont('Arial', 'B', 9);
            $this->Cell(0, 6, 'Item ' . ($i + 1), 0, 1);
            $this->drawPackagingBlock($pkg);
            $this->Ln(3);
        }

        $this->Ln(2);
    }

    /* ── Helper: satu blok packaging (gambar kiri, detail kanan) ── */
    protected function drawPackagingBlock(array $pkg)
    {
        $details  = $pkg['details'] ?? [];
        $imgPath  = $pkg['image']   ?? null;

        $this->SetLineWidth(0.4);

        $imgW    = $this->printW * 0.28;
        $detailX = $this->lm + $imgW + 3;
        $labelW  = 38;
        $sepW    = 3;
        $valueW  = $this->printW - $imgW - 3 - $labelW - $sepW;
        $lineH   = 6;

        // ── Hitung total tinggi detail dulu ──
        $totalDetailH = 4; // padding awal
        foreach ($details as $d) {
            $label = $d['label'] ?? '';
            $value = str_replace('\\n', "\n", $d['value'] ?? '');

            $this->SetFont('Arial', 'B', 9);
            $labelLines = max(1, ceil($this->GetStringWidth($label) / max($labelW, 1)));

            $this->SetFont('Arial', '', 9);
            $valueRawLines = explode("\n", $value);
            $valueLines = 0;
            foreach ($valueRawLines as $vl) {
                $valueLines += max(1, ceil($this->GetStringWidth($vl) / max($valueW, 1)));
            }

            $totalDetailH += max($labelLines, $valueLines) * $lineH;
        }

        // Tinggi blok = max(tinggi detail, min 50mm)
        $blockH = max(50, $totalDetailH + 4);

        // Cek apakah muat di halaman
        $pageBottom = 297 - 15;
        if (($this->GetY() + $blockH) > $pageBottom) {
            $this->AddPage();
        }

        $startY = $this->GetY();

        // ── Area gambar (kiri) — tinggi mengikuti blockH ──
        $this->SetFillColor(248, 248, 248);
        $this->Rect($this->lm, $startY, $imgW, $blockH, 'F');

        if ($imgPath) {
            $absPath = storage_path('app/public/' . $imgPath);
            if (file_exists($absPath)) {
                $maxW = $imgW - 6;
                $maxH = $blockH - 6;
                [$origW, $origH] = @getimagesize($absPath) ?: [1, 1];
                $ratio = $origW / max($origH, 1);
                $drawW = min($maxW, $maxH * $ratio);
                $drawH = $drawW / max($ratio, 0.001);
                if ($drawH > $maxH) { $drawH = $maxH; $drawW = $drawH * $ratio; }
                $imgX = $this->lm + ($imgW - $drawW) / 2;
                $imgY = $startY + ($blockH - $drawH) / 2;
                $ext  = strtoupper(pathinfo($absPath, PATHINFO_EXTENSION));
                $ext  = ($ext === 'JPG') ? 'JPEG' : $ext;
                $this->Image($absPath, $imgX, $imgY, $drawW, $drawH, $ext);
            } else {
                $this->SetTextColor(150, 150, 150);
                $this->SetFont('Arial', '', 7);
                $this->SetXY($this->lm + 1, $startY + $blockH / 2 - 3);
                $this->Cell($imgW - 2, 6, '[file tidak ditemukan]', 0, 0, 'C');
                $this->SetTextColor(0, 0, 0);
            }
        } else {
            $this->SetTextColor(150, 150, 150);
            $this->SetFont('Arial', '', 7);
            $this->SetXY($this->lm + 1, $startY + $blockH / 2 - 3);
            $this->Cell($imgW - 2, 6, '[tidak ada gambar]', 0, 0, 'C');
            $this->SetTextColor(0, 0, 0);
        }

        // ── Detail (kanan) ──
        if (!empty($details)) {
            $this->SetXY($detailX, $startY + 2);

            foreach ($details as $d) {
                $label = $d['label'] ?? '';
                $value = str_replace('\\n', "\n", $d['value'] ?? '');

                $curX = $detailX;
                $curY = $this->GetY();

                // Label — MultiCell agar wrap otomatis
                $this->SetFont('Arial', 'B', 9);
                $this->SetXY($curX, $curY);
                $this->MultiCell($labelW, $lineH, $label, 0, 'L');
                $afterLabelY = $this->GetY();

                // Separator ":"
                $this->SetFont('Arial', '', 9);
                $this->SetXY($curX + $labelW, $curY);
                $this->Cell($sepW, $lineH, ':', 0, 0);

                // Value — MultiCell
                $this->SetXY($curX + $labelW + $sepW, $curY);
                $this->MultiCell($valueW, $lineH, $value, 0, 'L');
                $afterValueY = $this->GetY();

                $this->SetY(max($afterLabelY, $afterValueY));
                $this->SetX($detailX);
            }
        }

        // Border luar + garis vertikal
        $endY = max($startY + $blockH, $this->GetY() + 2);
        $this->Rect($this->lm, $startY, $this->printW, $endY - $startY);
        $this->Line($this->lm + $imgW, $startY, $this->lm + $imgW, $endY);
        $this->SetY($endY);
    }

    /* ─────────────────────────────────────────────────────────
     * MARKING DESIGN / DESAIN PENANDAAN KEMASAN
     * ───────────────────────────────────────────────────────── */
    protected function drawMarkingDesign()
    {
        if (!$this->guidance->marking_design) return;

        $this->drawSectionHeader('MARKING DESIGN / DESAIN PENANDAAN KEMASAN', 3);

        foreach ($this->guidance->marking_design as $section) {
            // Sub-judul section
            $this->SetFillColor(245, 245, 245);
            $this->SetFont('Arial', 'B', 9);
            $this->Cell(0, 7, $section['section_title'] ?? '', 1, 1, 'L', true);

            // Images — 2 gambar per baris
            $images = $section['images'] ?? [];
            if (count($images) > 0) {
                $perRow     = 2;
                $padding    = 3;
                $imgW       = ($this->printW - $padding) / $perRow; // 2 kolom + 1 gap
                $imgH       = $imgW * 0.75; // rasio 4:3
                $pageBottom = 297 - 15;

                $this->Ln(2);
                $col  = 0;
                $rowY = $this->GetY();

                foreach ($images as $imgPath) {
                    // Kolom pertama: cek apakah baris ini muat di halaman
                    if ($col === 0 && ($rowY + $imgH) > $pageBottom) {
                        $this->AddPage();
                        $rowY = $this->GetY();
                    }

                    $absPath = storage_path('app/public/' . $imgPath);
                    $cellX   = $this->lm + $col * ($imgW + $padding);

                    // Border + background cell
                    $this->SetFillColor(250, 250, 250);
                    $this->Rect($cellX, $rowY, $imgW, $imgH, 'FD');

                    if ($imgPath && file_exists($absPath)) {
                        [$origW, $origH] = @getimagesize($absPath) ?: [1, 1];
                        $ratio = $origW / max($origH, 1);
                        $maxW  = $imgW - 6;
                        $maxH  = $imgH - 6;
                        $dW    = min($maxW, $maxH * $ratio);
                        $dH    = $dW / max($ratio, 0.001);
                        if ($dH > $maxH) { $dH = $maxH; $dW = $dH * $ratio; }
                        $dX  = $cellX + ($imgW - $dW) / 2;
                        $dY  = $rowY  + ($imgH - $dH) / 2;
                        $ext = strtoupper(pathinfo($absPath, PATHINFO_EXTENSION));
                        $ext = ($ext === 'JPG') ? 'JPEG' : $ext;
                        $this->Image($absPath, $dX, $dY, $dW, $dH, $ext);
                    } else {
                        $this->SetTextColor(180, 180, 180);
                        $this->SetFont('Arial', '', 7);
                        $this->SetXY($cellX, $rowY + $imgH / 2 - 3);
                        $this->Cell($imgW, 6, '[tidak ada gambar]', 0, 0, 'C');
                        $this->SetTextColor(0, 0, 0);
                    }

                    $col++;
                    if ($col >= $perRow) {
                        $col  = 0;
                        $rowY = $rowY + $imgH + $padding;
                    }
                }

                // Set Y ke bawah baris terakhir
                $this->SetY($rowY + ($col > 0 ? $imgH + $padding : 0));
                $this->Ln(2);
            }

            // Details
            foreach ($section['details'] ?? [] as $d) {
                $label = $d['label'] ?? '';
                $value = str_replace('\\n', "\n", $d['value'] ?? '');

                $labelW = 45;
                $sepW   = 3;
                $valueW = $this->printW - $labelW - $sepW;
                $lineH  = 6;

                $curX = $this->lm;
                $curY = $this->GetY();

                // Label — MultiCell agar wrap otomatis
                $this->SetFont('Arial', 'B', 9);
                $this->SetXY($curX, $curY);
                $this->MultiCell($labelW, $lineH, $label, 0, 'L');
                $afterLabelY = $this->GetY();

                // Separator ":"
                $this->SetFont('Arial', '', 9);
                $this->SetXY($curX + $labelW, $curY);
                $this->Cell($sepW, $lineH, ':', 0, 0);

                // Value — MultiCell agar wrap otomatis
                $this->SetXY($curX + $labelW + $sepW, $curY);
                $this->MultiCell($valueW, $lineH, $value, 0, 'L');
                $afterValueY = $this->GetY();

                $this->SetY(max($afterLabelY, $afterValueY));
            }

            $this->Ln(3);
        }
    }

    /* ─────────────────────────────────────────────────────────
     * ADDITIONAL NOTES / KETERANGAN
     * ───────────────────────────────────────────────────────── */
    protected function drawAdditionalNotes()
    {
        $notes = $this->guidance->additional_notes ?? [];
        if (empty($notes)) return;

        $this->drawSectionHeader('CATATAN TAMBAHAN', 4);

        foreach ($notes as $note) {
            $this->SetFont('Arial', 'B', 9);
            $this->Cell(0, 6, $note['title'] ?? '', 0, 1);

            foreach ($note['points'] ?? [] as $i => $point) {
                $this->SetFont('Arial', '', 9);
                $this->Cell(6, 6, ($i + 1) . '.', 0, 0);
                $this->MultiCell(0, 6, $point, 0, 'L');
            }

            $this->Ln(3);
        }
    }

    /* ─────────────────────────────────────────────────────────
     * SIGNATURES / TANDA TANGAN
     * ───────────────────────────────────────────────────────── */
    protected function drawSignatures()
    {
        if (!$this->guidance->signatures) return;

        $sigs = array_values(array_filter($this->guidance->signatures, fn($s) =>
            ($s['role'] ?? '') || ($s['name'] ?? '') || ($s['position'] ?? '') || ($s['date'] ?? '') || ($s['signature_image'] ?? '')
        ));
        if (empty($sigs)) return;

        $this->SetY($this->GetY() + 20);

        $colW = $this->printW / count($sigs);
        $startY = $this->GetY();

        $bottomY = $startY;

        for ($i = 0; $i < count($sigs); $i++) {
            $sig  = $sigs[$i];
            $x    = $this->lm + ($i * $colW);
            $colX = $x + 3;
            $cw   = $colW - 6;

            $curY = $startY;

            // Role
            if ($role = $sig['role'] ?? '') {
                $this->SetFont('Arial', 'B', 9);
                $this->SetXY($colX, $curY);
                $this->MultiCell($cw, 6, $role, 0, 'C');
                $curY = $this->GetY();
                $curY += 15;
            }

            // Signature line (always)
            $lineY = $curY + 5;
            $this->SetLineWidth(0.4);
            $this->Line($colX, $lineY, $colX + $cw, $lineY);

            // Signature image (above line)
            $sigImg = $sig['signature_image'] ?? '';
            $fullImgPath = $sigImg ? storage_path('app/public/' . $sigImg) : null;
            if ($fullImgPath && file_exists($fullImgPath)) {
                $imgH = 18;
                $imgInfo = @getimagesize($fullImgPath);
                if ($imgInfo && $imgInfo[1] > 0) {
                    $imgW = $imgH * $imgInfo[0] / $imgInfo[1];
                    $imgW = min($imgW, $cw * 0.8);
                } else {
                    $imgW = 30;
                }
                $imgX = $colX + ($cw - $imgW) / 2;
                $imgY = $lineY - $imgH;
                $this->Image($fullImgPath, $imgX, $imgY, $imgW, $imgH);
            }

            $curY = $lineY + 4;

            // Name
            if ($name = $sig['name'] ?? '') {
                $this->SetFont('Arial', '', 9);
                $this->SetXY($colX, $curY);
                $this->MultiCell($cw, 6, "( $name )", 0, 'C');
                $curY = $this->GetY();
            }

            // Position
            if ($pos = $sig['position'] ?? '') {
                $this->SetFont('Arial', '', 8);
                $this->SetXY($colX, $curY);
                $this->MultiCell($cw, 5, $pos, 0, 'C');
                $curY = $this->GetY();
            }

            // Date
            if ($date = $sig['date'] ?? '') {
                $this->SetFont('Arial', 'I', 7);
                $this->SetXY($colX, $curY);
                $this->MultiCell($cw, 4, $date, 0, 'C');
                $curY = $this->GetY();
            }

            $bottomY = max($bottomY, $curY);
        }

        $this->SetY($bottomY + 4);
    }
}
