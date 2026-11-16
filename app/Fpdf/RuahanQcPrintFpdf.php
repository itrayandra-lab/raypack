<?php

namespace App\Fpdf;

use App\Models\KopBatchRecord;
use App\Models\MixingQc;
use App\Models\User;
use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Support\Collection;

class RuahanQcPrintFpdf extends Fpdf
{
    /** Poin yang tidak tampil sebagai baris tabel (Bentuk tampil di info, Rotor/Torq ada di baris Viskositas). */
    public const HIDDEN_POINTS = ['Bentuk', 'Rotor visco/rpm', 'Rotor', 'Revs', 'Torq/Angle'];

    /** Urutan baris tabel di PDF; Viskositas di nomor 4. */
    public const DISPLAY_ORDER = ['Warna', 'Bau', 'pH', 'Viskositas', 'Berat Jenis', 'Homogenitas'];

    protected MixingQc $qc;
    protected ?KopBatchRecord $kop;
    protected array $info;
    protected Collection $items;
    protected Collection $visco;
    protected ?User $signer;
    protected array $points;

    protected float $fullWidth = 190;
    protected float $kopH = 65;
    protected float $colW = 47.5;

    public function __construct(MixingQc $qc, ?KopBatchRecord $kop, array $info, Collection $items, Collection $visco, ?User $signer, array $points = [])
    {
        parent::__construct('P', 'mm', 'A4');
        $this->qc = $qc;
        $this->kop = $kop;
        $this->info = $info;
        $this->items = $items;
        $this->visco = $visco;
        $this->signer = $signer;
        $this->points = $points;

        $this->SetMargins(10, 10 + $this->kopH + 6, 10);
        $this->SetAutoPageBreak(true, 5);
        $this->AliasNbPages();
    }

    /**
     * Kop dokumen dengan grid seperti lampiran produksi:
     * logo | judul | halaman (baris 1), departemen (baris 2), label penandatangan, nama, tanggal.
     */
    public function Header()
    {
        $x0 = 10;
        $y = 10;
        $c = [$x0, $x0 + $this->colW, $x0 + $this->colW * 2, $x0 + $this->colW * 3];
        $cw = $this->colW;

        $rA = 14;
        $rB = 10;
        $rC = 6;
        $rD = 22; // baris nama + tanda tangan
        $rE = 6;
        $rF = 7;

        $yA = $y;
        $yB = $yA + $rA;
        $yC = $yB + $rB;
        $yD = $yC + $rC;
        $yE = $yD + $rD;
        $yF = $yE + $rE;

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.3);

        // Logo (rowspan A+B)
        $this->Rect($c[0], $yA, $cw, $rA + $rB);
        $logo = public_path('assets/logo.png');
        if (file_exists($logo)) {
            [$lw, $lh] = getimagesize($logo);
            $ih = min(18, 30 * $lh / $lw);
            $iw = $ih * $lw / $lh;
            $this->Image($logo, $c[0] + ($cw - $iw) / 2, $yA + ($rA + $rB - $ih) / 2, $iw, $ih);
        }

        // Judul (kolom 2-3, baris A)
        $this->Rect($c[1], $yA, $cw * 2, $rA);
        $this->SetFont('Arial', 'B', 11);
        $this->SetXY($c[1], $yA + 2);
        $this->Cell($cw * 2, 6, 'LAMPIRAN', 0, 2, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell($cw * 2, 5, $this->enc('Catatan Pengujian Produk Ruahan'), 0, 0, 'C');

        // Halaman (kolom 4, baris A)
        $this->hCell($c[3], $yA, $cw, $rA, 'Halaman ' . $this->PageNo() . ' / {nb}', 8, true);

        // Departemen (baris B, merah)
        $this->hCell($c[1], $yB, $cw, $rB, 'Departemen', 8, true, [220, 20, 20], [255, 255, 255]);
        $this->hCell($c[2], $yB, $cw, $rB, 'Quality Control', 8, true, [220, 20, 20], [255, 255, 255]);
        // Nomor dokumen (kolom 4, baris B)
        $this->hCell($c[3], $yB, $cw, $rB, 'Nomor: ' . ($this->kop->number ?? '-'), 7.5, true);

        // Label penandatangan (baris C)
        $this->hCell($c[0], $yC, $cw, $rC, 'Disusun Oleh', 8, true);
        $this->hCell($c[1], $yC, $cw, $rC, 'Diperiksa Oleh', 8, true);
        $this->hCell($c[2], $yC, $cw, $rC, 'Disetujui Oleh', 8, true);
        $this->hCell($c[3], $yC, $cw, $rC, 'Tanggal Berlaku', 8, true);

        // Nama penandatangan (baris D)
        $prepared = $this->kop?->preparedBy?->employee?->name ?? $this->kop?->preparedBy?->name ?? '-';
        $reviewed = $this->kop?->reviewedBy?->employee?->name ?? $this->kop?->reviewedBy?->name ?? '-';
        $approved = $this->kop?->approvedBy?->employee?->name ?? $this->kop?->approvedBy?->name ?? '-';
        $sigs = [
            $this->kop?->preparedBy?->employee?->signature,
            $this->kop?->reviewedBy?->employee?->signature,
            $this->kop?->approvedBy?->employee?->signature,
        ];
        foreach ([$prepared, $reviewed, $approved] as $i => $nm) {
            $this->Rect($c[$i], $yD, $cw, $rD);
            $sigPath = $this->signaturePath($sigs[$i]);
            if ($sigPath) {
                $this->fitImage($sigPath, $c[$i] + 2, $yD + 1, $cw - 4, $rD - 8);
            }
            $this->SetFont('Arial', 'B', 7);
            $this->SetXY($c[$i], $yD + $rD - 6);
            $this->Cell($cw, 5, $this->enc($nm), 0, 0, 'C');
        }
        $this->hCell($c[3], $yD, $cw, $rD, $this->fmtDate($this->kop?->effective_date), 8, false);

        // Label tanggal & mengganti (baris E)
        foreach ([0, 1, 2] as $i) {
            $this->hCell($c[$i], $yE, $cw, $rE, 'Tanggal', 8, true);
        }
        $this->hCell($c[3], $yE, $cw, $rE, 'Mengganti Nomor', 8, true);

        // Tanggal tanda tangan & nomor yang diganti (baris F)
        $this->hCell($c[0], $yF, $cw, $rF, $this->fmtDate($this->kop?->prepared_at), 8, false);
        $this->hCell($c[1], $yF, $cw, $rF, $this->fmtDate($this->kop?->reviewed_at), 8, false);
        $this->hCell($c[2], $yF, $cw, $rF, $this->fmtDate($this->kop?->approved_at), 8, false);
        $this->hCell($c[3], $yF, $cw, $rF, $this->kop?->replaces?->number ?? '-', 8, true);

        $this->SetY($yF + $rF);
    }

    /** Sel kotak berisi teks rata tengah. */
    protected function hCell(float $x, float $y, float $w, float $h, string $text, float $size = 8, bool $bold = false, ?array $fill = null, array $textColor = [0, 0, 0]): void
    {
        if ($fill) {
            $this->SetFillColor($fill[0], $fill[1], $fill[2]);
            $this->Rect($x, $y, $w, $h, 'DF');
        } else {
            $this->Rect($x, $y, $w, $h);
        }

        $this->SetFont('Arial', $bold ? 'B' : '', $size);
        $this->SetTextColor($textColor[0], $textColor[1], $textColor[2]);
        $this->SetXY($x, $y + ($h - $size * 0.35) / 2);
        $this->Cell($w, $size * 0.45, $this->enc($text), 0, 0, 'C');
        $this->SetTextColor(0, 0, 0);
    }

    protected function fmtDate($value): string
    {
        if (! $value) {
            return '-';
        }

        return Carbon::parse($value)->locale('id')->isoFormat('D MMMM YYYY');
    }

    public function build(): string
    {
        $this->AddPage();
        $this->SetTextColor(0, 0, 0);

        $this->drawInfo();
        $this->drawTable();
        $this->drawStatusAndNote();
        $this->drawSignatures();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename(): string
    {
        $qcNo = str_replace(['/', '\\'], '_', $this->qc->qc_no ?: 'qc');

        return 'QC_Ruahan_' . $qcNo . '.pdf';
    }

    protected function drawInfo(): void
    {
        $rows = [
            'Nama Merk' => $this->info['brand'] ?? '-',
            'Nama Produk' => $this->info['product'] ?? '-',
            'No. Batch' => $this->qc->batch_no ?? '-',
            'Bentuk Sediaan' => $this->info['bentuk'] ?? '-',
            'No. QC' => $this->qc->qc_no ?? '-',
            'Jumlah Barang' => $this->info['quantity'] ?? '-',
            'Tanggal Terima' => $this->info['tanggal'] ?? '-',
        ];

        foreach ($rows as $label => $value) {
            $this->SetFont('Arial', 'B', 9);
            $this->Cell(38, 6.5, $this->enc($label), 0, 0, 'L');
            $this->SetFont('Arial', '', 9);
            $this->Cell(4, 6.5, ':', 0, 0, 'L');
            $this->Cell(0, 6.5, $this->enc((string) $value), 0, 1, 'L');
        }

        $this->Ln(6);
    }

    protected function drawTable(): void
    {
        $widths = [10, 42, 58, 80];
        $this->tableHeader($widths);

        $names = ! empty($this->points)
            ? $this->points
            : $this->items->pluck('point_pengecekan')->all();

        $n = 0;
        foreach ($names as $name) {
            $item = $this->items->firstWhere('point_pengecekan', $name);
            $n++;
            $pointName = $item->point_pengecekan ?? $name;

            if ($this->isViscosity($pointName)) {
                if ($item) {
                    $this->viscosityRow($n, $item, $widths);
                } else {
                    $this->simpleRow([$n, $name, '-', '-'], $widths);
                }
                continue;
            }

            $isPh = strtolower(trim((string) $pointName)) === 'ph';
            $standar = $item->standar ?? '-';
            $hasil = $item->hasil ?? '-';

            $this->simpleRow([
                $n,
                $pointName,
                $isPh ? $this->fixPhDate($standar) : $standar,
                $isPh ? $this->fixPhDate($hasil) : $hasil,
            ], $widths);
        }

        $this->Ln(6);
    }

    protected function tableHeader(array $widths): void
    {
        $labels = ['No', 'Parameter Uji', 'Standar', 'Hasil Pemeriksaan'];
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(230, 230, 230);
        foreach ($labels as $i => $label) {
            $this->Cell($widths[$i], 7, $this->enc($label), 1, $i === count($labels) - 1 ? 1 : 0, 'C', true);
        }
    }

    protected function simpleRow(array $cells, array $widths, float $lineH = 4): void
    {
        $maxLines = 1;
        foreach ($cells as $i => $value) {
            $maxLines = max($maxLines, $this->getNbLines($widths[$i] - 2, $this->enc((string) $value)));
        }
        $rowH = max(5.5, $maxLines * $lineH + 1.5);
        $this->ensureSpace($rowH);

        $x = $this->GetX();
        $y = $this->GetY();
        $this->SetFont('Arial', '', 9);

        foreach ($cells as $i => $value) {
            $cx = $x + array_sum(array_slice($widths, 0, $i));
            $this->Rect($cx, $y, $widths[$i], $rowH);
            $this->SetXY($cx + 1, $y + 1.5);
            $align = $i === 1 ? 'L' : 'C';
            $this->MultiCell($widths[$i] - 2, $lineH, $this->enc((string) $value), 0, $align);
        }

        $this->SetXY($x, $y + $rowH);
    }

    protected function viscosityRow(int $no, $item, array $widths): void
    {
        $samples = $this->visco->get($item->id, collect());
        $subW = [14, 16, 24, $widths[3] - 54];
        $subRowH = 5.5;
        $avg = $samples->count() ? $samples->avg('visko') : null;

        $standarH = $this->standarBlockHeight($widths[2], $this->viscoStandar($item));
        $hasilH = $subRowH * ($samples->count() + 2) + 1;
        $rowH = max($standarH + 4, $hasilH);
        $this->ensureSpace($rowH);

        $x = $this->GetX();
        $y = $this->GetY();
        $this->SetFont('Arial', '', 9);

        $this->Rect($x, $y, $widths[0], $rowH);
        $this->SetXY($x, $y + 1.5);
        $this->Cell($widths[0], 4.5, (string) $no, 0, 0, 'C');

        $this->Rect($x + $widths[0], $y, $widths[1], $rowH);
        $this->SetXY($x + $widths[0] + 1, $y + 1.5);
        $this->MultiCell($widths[1] - 2, 4.5, $this->enc($item->point_pengecekan), 0, 'L');

        $sx = $x + $widths[0] + $widths[1];
        $this->Rect($sx, $y, $widths[2], $rowH);
        $this->drawStandarLines($sx, $y, $widths[2], $rowH, $this->viscoStandar($item));

        $hx = $sx + $widths[2];
        $this->Rect($hx, $y, $widths[3], $rowH);

        // Sub-tabel visco di dalam kolom Hasil (posisi tengah vertikal).
        $tableH = $subRowH * ($samples->count() + 2);
        $cy = $y + ($rowH - $tableH) / 2;
        $startY = $cy;
        $cx = $hx + ($widths[3] - array_sum($subW)) / 2;
        $startX = $cx;

        $this->SetFont('Arial', 'B', 8);
        foreach (['Rotor', 'Revs', 'Angle (%)', 'Visko (mPa.s)'] as $i => $h) {
            $this->Rect($cx, $cy, $subW[$i], $subRowH);
            $this->SetXY($cx, $cy + 1.5);
            $this->MultiCell($subW[$i], 3.5, $this->enc($h), 0, 'C');
            $cx += $subW[$i];
        }

        $this->SetFont('Arial', '', 8);
        foreach ($samples as $s) {
            $cy += $subRowH;
            $cx = $startX;
            $vals = [$this->num($s->rotor), $this->num($s->revs), $this->num($s->angle), $this->num($s->visko !== null ? round((float) $s->visko) : null)];
            foreach ($vals as $i => $v) {
                $this->Rect($cx, $cy, $subW[$i], $subRowH);
                $this->SetXY($cx, $cy + 1.5);
                $this->Cell($subW[$i], 4, $this->enc($v), 0, 0, 'C');
                $cx += $subW[$i];
            }
        }

        $cy += $subRowH;
        $this->Rect($startX, $cy, array_sum($subW), $subRowH);
        $this->SetXY($startX, $cy + 1.5);
        $this->SetFont('Times', '', 9);
        $avgText = $avg !== null ? $this->num(round((float) $avg)) . ' mPa.s' : '-';
        $this->Cell(array_sum($subW), 4, $this->enc('Rata-rata visco: ' . $avgText), 0, 0, 'L');

        $this->SetXY($x, $y + $rowH);
    }

    /**
     * Standar berbaris "Label : nilai" rata kiri, label dan titik dua sejajar, blok rata tengah vertikal.
     */
    /** Tinggi blok standar sesuai cara drawStandarLines menggambar (label + nilai, wrap per baris). */
    protected function standarBlockHeight(float $w, string $text): float
    {
        $lineH = 4.5;
        $valueW = $w - (3 + 14 + 3) - 2;
        $this->SetFont('Arial', '', 9);
        $h = 0.0;
        foreach (explode("
", $text) as $line) {
            $parts = explode(':', $line, 2);
            $value = count($parts) === 2 ? trim($parts[1]) : trim($line);
            $h += max(1, $this->getNbLines($valueW, $this->enc($value))) * $lineH;
        }

        return $h;
    }

    protected function drawStandarLines(float $x, float $y, float $w, float $rowH, string $text): void
    {
        $lineH = 4.5;
        $labelW = 14;
        $colonX = $x + 3 + $labelW;
        $valueX = $colonX + 3;
        $valueW = $w - ($valueX - $x) - 2;

        $rows = [];
        foreach (explode("\n", $text) as $line) {
            $parts = explode(':', $line, 2);
            $rows[] = count($parts) === 2
                ? [trim($parts[0]), trim($parts[1])]
                : [null, trim($line)];
        }

        $blockH = 0;
        foreach ($rows as [$label, $value]) {
            $blockH += max(1, $this->getNbLines($valueW, $this->enc((string) $value))) * $lineH;
        }
        $ty = $y + max(1.5, ($rowH - $blockH) / 2);

        $this->SetFont('Arial', '', 9);
        foreach ($rows as [$label, $value]) {
            $lines = max(1, $this->getNbLines($valueW, $this->enc((string) $value)));
            if ($label !== null) {
                $this->SetXY($x + 3, $ty);
                $this->Cell($labelW, $lineH, $this->enc($label), 0, 0, 'L');
                $this->SetXY($colonX, $ty);
                $this->Cell(3, $lineH, ':', 0, 0, 'L');
            }
            $this->SetXY($valueX, $ty);
            $this->MultiCell($valueW, $lineH, $this->enc((string) $value), 0, 'L');
            $ty += $lines * $lineH;
        }
    }

    /**
     * Excel mengubah "6-7" menjadi tanggal "6-Jul". Dikembalikan ke rentang angka: "6-Jul" -> "6-7".
     */
    protected function fixPhDate(string $value): string
    {
        $months = [
            'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5,
            'jun' => 6, 'jul' => 7, 'agu' => 8, 'agt' => 8, 'ags' => 8, 'aug' => 8, 'sep' => 9,
            'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12,
        ];

        if (preg_match('/^\s*(\d+)\s*-\s*([a-z]{3})\.?\s*$/i', $value, $m)) {
            $key = strtolower($m[2]);
            if (isset($months[$key])) {
                return $m[1] . '-' . $months[$key];
            }
        }

        return $value;
    }

    /** Data lama memakai ejaan "Viscositas", data baru "Viskositas"; keduanya dianggap sama. */
    protected function isViscosity(?string $name): bool
    {
        return in_array(strtolower(trim((string) $name)), ['viskositas', 'viscositas'], true);
    }

    protected function canonicalPoint(?string $name): ?string
    {
        return $this->isViscosity($name) ? 'Viskositas' : $name;
    }

    /** Standar viskositas: Rotor/Revs/Angel/Visko dari standar tersimpan tiap poin, cadangan standar poin Viscositas. */
    protected function viscoStandar($item): string
    {
        return $this->info['visco_standar'] ?? ($item->standar ?? '-');
    }

    protected function drawStatusAndNote(): void
    {
        $this->ensureSpace(45);
        $status = $this->qc->status;

        $this->SetFont('Arial', 'B', 9);
        $this->Cell(0, 6, 'Status :', 0, 1, 'L');
        $this->Ln(1);

        $options = [
            'Lulus' => $status === 'diterima',
            'Pending' => ! in_array($status, ['diterima', 'ditolak'], true),
            'Tolak' => $status === 'ditolak',
        ];

        // Opsi status dibuat berbaris (horizontal): [ ] Lulus   [ ] Pending   [ ] Tolak
        $x = 16;
        $rowY = $this->GetY();
        foreach ($options as $label => $checked) {
            $y = $rowY + 1;
            $this->Rect($x, $y, 4, 4);
            if ($checked) {
                // Karakter '4' pada ZapfDingbats adalah tanda centang.
                $this->SetFont('ZapfDingbats', '', 10);
                $this->Text($x + 0.6, $y + 3.3, '4');
            }
            $this->SetFont('Arial', '', 9);
            $this->SetXY($x + 6, $rowY);
            $this->Cell(22, 6, $label, 0, 0, 'L');
            $x += 6 + 22 + 8;
        }
        $this->SetXY(10, $rowY + 6);

        $this->Ln(5);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(0, 6, 'Catatan :', 0, 1, 'L');
        $this->SetFont('Arial', '', 9);
        $this->MultiCell(0, 5, $this->enc($this->qc->catatan ?: '-'), 0, 'L');
        $this->Ln(4);
    }

    protected function drawSignatures(): void
    {
        $this->ensureSpace(52);
        $y = $this->GetY();
        $half = $this->fullWidth / 2;

        $qcName = $this->signer?->employee?->name ?? $this->signer?->name ?? '-';
        $qcSig = $this->signer?->employee?->signature;
        // "Mengetahui" mengikuti user "Diperiksa Oleh" di kop surat.
        $approver = $this->kop?->reviewedBy;
        $apprName = $approver?->employee?->name ?? $approver?->name ?? '-';
        $apprSig = $approver?->employee?->signature;

        $this->signBlock(10, $y, $half, 'QC :', $qcName, $qcSig);
        $this->signBlock(10 + $half, $y, $half, 'Mengetahui:', $apprName, $apprSig);
    }

    /**
     * Path file tanda tangan. Di DB tersimpan sebagai "storage/signatures/xxx.jpg"
     * (kadang tanpa awalan "storage/"), jadi awalan dinormalisasi dulu.
     */
    protected function signaturePath(?string $sig): ?string
    {
        if (! $sig) {
            return null;
        }
        $rel = preg_replace('#^/?(public/)?(storage/)?#', '', ltrim($sig, '/'));
        $path = storage_path('app/public/' . $rel);

        return is_file($path) ? $path : null;
    }

    /** Gambar dipasang proporsional di tengah kotak $w x $h. */
    protected function fitImage(string $path, float $x, float $y, float $w, float $h): void
    {
        $info = @getimagesize($path);
        if (! $info || $info[0] <= 0 || $info[1] <= 0) {
            return;
        }
        $scale = min($w / $info[0], $h / $info[1]);
        $dw = $info[0] * $scale;
        $dh = $info[1] * $scale;
        try {
            $this->Image($path, $x + ($w - $dw) / 2, $y + ($h - $dh) / 2, $dw, $dh);
        } catch (\Throwable $e) {
            // lewati tanda tangan yang gagal dirender
        }
    }

    protected function signBlock(float $x, float $y, float $w, string $role, string $name, ?string $sigPath): void
    {
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x, $y);
        $this->Cell($w, 5, $this->enc($role), 0, 2, 'C');

        $path = $this->signaturePath($sigPath);
        if ($path) {
            $this->fitImage($path, $x + ($w - 40) / 2, $y + 6, 40, 20);
        }

        $nameY = $y + 30;
        $this->SetFont('Arial', 'BU', 9);
        $this->SetXY($x, $nameY);
        $this->Cell($w, 5, $this->enc($name), 0, 0, 'C');
        $this->SetY($nameY + 6);
    }

    protected function ensureSpace(float $height): void
    {
        if ($this->GetY() + $height > $this->h - $this->bMargin) {
            $this->AddPage();
        }
    }

    protected function num($value, int $decimals = 1): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        $v = (float) $value;
        if ($v == (int) $v) {
            return number_format($v, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($v, $decimals, ',', '.'), '0'), ',');
    }

    protected function enc($txt)
    {
        if ($txt === null || $txt === '') {
            return $txt;
        }

        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $txt);

        return $converted === false ? $txt : $converted;
    }

    public function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '')
    {
        parent::Cell($w, $h, $this->enc($txt), $border, $ln, $align, $fill, $link);
    }

    protected function getNbLines($w, $txt): int
    {
        if ($w <= 0) {
            return 1;
        }

        $lines = 0;
        foreach (explode("\n", (string) $txt) as $paragraph) {
            $words = explode(' ', $paragraph);
            $lineText = '';
            foreach ($words as $word) {
                $testLine = ($lineText === '') ? $word : $lineText . ' ' . $word;
                if ($this->GetStringWidth($testLine) > ($w - 1)) {
                    $lines++;
                    $lineText = $word;
                } else {
                    $lineText = $testLine;
                }
            }
            $lines++;
        }

        return max(1, $lines);
    }
}
