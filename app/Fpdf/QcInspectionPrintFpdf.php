<?php

namespace App\Fpdf;

use App\Models\KopBatchRecord;
use App\Models\MixingQc;
use App\Models\Stock;
use App\Models\User;

/**
 * Lembar pemeriksaan bahan baku/kemasan. Memakai metode cetak QC Ruahan:
 * kop Batch Record, tabel parameter, kotak status (Lulus/Pending/Tolak) dan tanda tangan.
 */
class QcInspectionPrintFpdf extends RuahanQcPrintFpdf
{
    protected ?Stock $stock;

    /** Baris info siap pakai (label => nilai); dipakai produk jadi yang bersumber dari batch produksi. */
    protected ?array $fgRows;

    public function __construct(?Stock $stock, MixingQc $inspection, ?KopBatchRecord $kop = null, ?User $signer = null, ?array $fgRows = null)
    {
        parent::__construct($inspection, $kop, [], collect(), collect(), $signer, $inspection->tests());
        $this->stock = $stock;
        $this->fgRows = $fgRows;
        // Jarak kop ke isi: 6 mm bawaan + 10 px (~2,6 mm).
        $this->SetMargins(10, 10 + $this->kopH + 6 + 10 * 25.4 / 96, 10);
    }

    protected float $kopH = 71;

    /**
     * Kop "Catatan Pengujian Produk Jadi": blok Departemen/Quality Control kuning, kolom kanan berisi
     * Halaman, Nomor dan Tanggal Berlaku, baris ke-3 berisi Disusun/Diperiksa/Disetujui/Mengganti Nomor.
     * Judul mengikuti jenis (bahan baku, kemasan, produk jadi).
     */
    public function Header()
    {
        $judul = $this->kopTitle();

        $x0 = 10;
        $y = 10;
        $cw = $this->colW;
        $c = [$x0, $x0 + $cw, $x0 + $cw * 2, $x0 + $cw * 3];
        $rA = 18;
        $rB = 12;
        $rC = 6;
        $rD = 22;
        $rE = 6;
        $rF = 7;
        $yB = $y + $rA;
        $yC = $yB + $rB;
        $yD = $yC + $rC;
        $yE = $yD + $rD;
        $yF = $yE + $rE;

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.3);

        // Logo (rowspan A+B)
        $this->Rect($c[0], $y, $cw, $rA + $rB);
        $logo = public_path('assets/logo.png');
        if (file_exists($logo)) {
            [$lw, $lh] = getimagesize($logo);
            $ih = min(18, 30 * $lh / $lw);
            $iw = $ih * $lw / $lh;
            $this->Image($logo, $c[0] + ($cw - $iw) / 2, $y + ($rA + $rB - $ih) / 2, $iw, $ih);
        }

        // Judul (kolom 2-3, baris A)
        $this->Rect($c[1], $y, $cw * 2, $rA);
        $this->SetFont('Arial', 'B', 11);
        $this->SetXY($c[1], $y + 4);
        $this->Cell($cw * 2, 6, 'LAMPIRAN', 0, 2, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell($cw * 2, 5, $this->enc($judul), 0, 0, 'C');

        // Kolom kanan: Halaman, Nomor, Tanggal Berlaku (label + tanggal)
        $this->hCell($c[3], $y, $cw, 7, 'Halaman ' . $this->PageNo() . ' dari {nb}', 8, true);
        $this->Rect($c[3], $y + 7, $cw, $rA - 7);
        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($c[3] + 1.5, $y + 8.5);
        $this->Cell($cw - 3, 4, 'Nomor:', 0, 2, 'L');
        $this->SetFont('Arial', '', 8);
        $this->Cell($cw - 3, 4, $this->enc($this->kop->number ?? '-'), 0, 0, 'L');
        $this->hCell($c[3], $yB, $cw, $rB / 2, 'Tanggal Berlaku', 8, true);
        $this->hCell($c[3], $yB + $rB / 2, $cw, $rB / 2, $this->fmtDate($this->kop?->effective_date), 8, false);

        // Departemen / Quality Control (kuning)
        $this->hCell($c[1], $yB, $cw, $rB, 'Departemen', 9, true, [255, 255, 0]);
        $this->hCell($c[2], $yB, $cw, $rB, $this->kopDepartment(), 9, true, [255, 255, 0]);

        // Label penandatangan + mengganti nomor
        $this->hCell($c[0], $yC, $cw, $rC, 'Disusun Oleh', 8, true);
        $this->hCell($c[1], $yC, $cw, $rC, 'Diperiksa Oleh', 8, true);
        $this->hCell($c[2], $yC, $cw, $rC, 'Disetujui Oleh', 8, true);
        $this->hCell($c[3], $yC, $cw, $rC, 'Mengganti Nomor', 8, true);

        // Tanda tangan + nama
        $names = [
            $this->kop?->preparedBy?->employee?->name ?? $this->kop?->preparedBy?->name ?? '-',
            $this->kop?->reviewedBy?->employee?->name ?? $this->kop?->reviewedBy?->name ?? '-',
            $this->kop?->approvedBy?->employee?->name ?? $this->kop?->approvedBy?->name ?? '-',
        ];
        $sigs = [
            $this->kop?->preparedBy?->employee?->signature,
            $this->kop?->reviewedBy?->employee?->signature,
            $this->kop?->approvedBy?->employee?->signature,
        ];
        foreach ($names as $i => $nm) {
            $this->Rect($c[$i], $yD, $cw, $rD);
            $sigPath = $this->signaturePath($sigs[$i]);
            if ($sigPath) {
                $this->fitImage($sigPath, $c[$i] + 2, $yD + 1, $cw - 4, $rD - 8);
            }
            $this->SetFont('Arial', 'B', 7);
            $this->SetXY($c[$i], $yD + $rD - 6);
            $this->Cell($cw, 5, $this->enc($nm), 0, 0, 'C');
        }
        $this->hCell($c[3], $yD, $cw, $rD, $this->kop?->replaces?->number ?? '-', 8, false);

        // Tanggal
        foreach ([0, 1, 2, 3] as $i) {
            $this->hCell($c[$i], $yE, $cw, $rE, 'Tanggal', 8, true);
        }
        $this->hCell($c[0], $yF, $cw, $rF, $this->fmtDate($this->kop?->prepared_at), 8, false);
        $this->hCell($c[1], $yF, $cw, $rF, $this->fmtDate($this->kop?->reviewed_at), 8, false);
        $this->hCell($c[2], $yF, $cw, $rF, $this->fmtDate($this->kop?->approved_at), 8, false);
        $this->hCell($c[3], $yF, $cw, $rF, $this->fmtDate($this->kop?->replaces?->effective_date), 8, false);

        // Jarak kop ke isi tabel (setiap halaman).
        $this->SetY($yF + $rF + 10 * 25.4 / 96); // 10 px
    }

    /** Judul kop (di bawah kata LAMPIRAN); subclass dapat menggantinya. */
    protected function kopTitle(): string
    {
        return match ($this->qc->type) {
            MixingQc::TYPE_FINISHED_GOOD => 'Catatan Pengujian Produk Jadi',
            MixingQc::TYPE_PACKAGING => 'Catatan Pengujian Bahan Pengemas',
            default => 'Catatan Pengujian Bahan Baku',
        };
    }

    /** Departemen pada blok kuning kop. */
    protected function kopDepartment(): string
    {
        return 'Quality Control';
    }

    public function getFilename(): string
    {
        return 'QC_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $this->qc->qc_no) . '.pdf';
    }

    protected function drawInfo(): void
    {
        if ($this->fgRows !== null) {
            foreach ($this->fgRows as $label => $value) {
                $this->SetFont('Arial', 'B', 9);
                $this->Cell(38, 6.5, $this->enc($label), 0, 0, 'L');
                $this->SetFont('Arial', '', 9);
                $this->Cell(4, 6.5, ':', 0, 0, 'L');
                $this->Cell(0, 6.5, $this->enc((string) $value), 0, 1, 'L');
            }
            $this->Ln(6);

            return;
        }

        $s = $this->stock;
        $supplier = $s->supplier
            ? trim(($s->supplier->prefix ? $s->supplier->prefix . ' ' : '') . $s->supplier->supplier_name)
            : '-';
        // Jumlah Barang = qty sampling (sampling terakhir yang dicatat untuk batch ini).
        $sampling = $s->movements()->where('movement_type', 'Sampling')->latest('id')->first();
        $jumlah = '-';
        if ($sampling) {
            $sq = (float) ($sampling->original_qty ?: abs($sampling->qty_change));
            $sUom = $sampling->originalUom?->symbol ?? $sampling->convertedUom?->symbol ?? '';
            $jumlah = trim(rtrim(rtrim(number_format($sq, 3, ',', '.'), '0'), ',') . ' ' . $sUom);
        }
        $name = match ($s->item_type) {
            'PackagingType' => $s->packagingType ? \App\Models\PackagingType::formatDisplayName($s->packagingType) : '-',
            default => $s->ingredientTechnical?->ingredient_name ?? $s->produk_label ?? '-',
        };
        $tanggal = ($this->qc->tanggal ?? $s->date_in)?->format('d/m/Y') ?? '-';

        $rows = [
            'Nama Barang' => $name,
            'No. Batch' => $s->batch_number,
            'Supplier' => $supplier,
            'No. QC' => $this->qc->qc_no ?? '-',
            'Jumlah Barang' => $jumlah,
            'Tanggal Terima' => $tanggal,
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

    protected array $tblW = [14, 50, 63, 63];

    protected function drawTable(): void
    {
        $w = $this->tblW;
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(190, 190, 190);
        foreach (['No.', 'Tes', 'Spesifikasi', 'Hasil'] as $i => $label) {
            $this->Cell($w[$i], 8, $label, 1, $i === 3 ? 1 : 0, 'C', true);
        }

        $this->SetFont('Arial', '', 9);
        $rows = $this->qc->stockRows();
        foreach ($rows as $i => $row) {
            // Kemasan: baris judul kuning tiap bagian (WADAH, TUTUP, ...), nomor mulai dari 1 per bagian.
            if (! empty($row['section']) && ($i === 0 || $rows[$i - 1]['section'] !== $row['section'])) {
                $this->ensureSpace(16);
                $this->SetFont('Arial', 'B', 9);
                $this->SetFillColor(255, 255, 0);
                $this->Cell(array_sum($w), 7, $row['section'], 1, 1, 'C', true);
                $this->SetFont('Arial', '', 9);
            }
            $cells = [$row['no'] ?? $i + 1, $row['tes'], \App\Support\QcUnit::display($row['tes'], $row['spesifikasi']), \App\Support\QcUnit::display($row['tes'], $row['hasil'])];
            $lines = 1;
            foreach ($cells as $k => $v) {
                $lines = max($lines, $this->getNbLines($w[$k] - 3, $this->enc((string) $v)));
            }
            $h = max(8, $lines * 4.5 + 3.5);
            $this->ensureSpace($h);
            $x = $this->GetX();
            $y = $this->GetY();
            foreach ($cells as $k => $v) {
                $cx = $x + array_sum(array_slice($w, 0, $k));
                $this->Rect($cx, $y, $w[$k], $h);
                $this->SetXY($cx + 1.5, $y + 2);
                $this->MultiCell($w[$k] - 3, 4.5, $this->enc((string) $v), 0, 'L');
            }
            $this->SetXY($x, $y + $h);
        }
        // blok Kesimpulan / Hasil Pemeriksaan menempel di bawah tabel
    }

    /** Sama seperti ruahan, tetapi blok bawah berisi Kesimpulan. */
    protected function drawStatusAndNote(): void
    {
        $this->ensureSpace(32);
        $status = $this->qc->status;
        $x = $this->GetX();
        $y = $this->GetY();
        $leftW = 95;
        $rightW = array_sum($this->tblW) - $leftW;
        $boxH = 28;

        // Kiri: Kesimpulan
        $this->Rect($x, $y, $leftW, $boxH);
        $this->SetFont('Arial', '', 9);
        $this->SetXY($x + 1.5, $y + 1.5);
        $this->Cell($leftW - 3, 5, 'Kesimpulan :', 0, 1, 'L');
        $this->SetXY($x + 1.5, $y + 7);
        $this->MultiCell($leftW - 3, 4.5, $this->enc($this->qc->kesimpulan ?: ''), 0, 'L');

        // Kanan: Hasil Pemeriksaan
        $rx = $x + $leftW;
        $this->Rect($rx, $y, $rightW, 9);
        $this->SetXY($rx + 1.5, $y + 2);
        $this->Cell($rightW - 3, 5, 'Hasil Pemeriksaan :', 0, 0, 'L');

        $options = [
            'Lulus' => $status === 'diterima',
            'Tolak' => $status === 'ditolak',
            'Pending' => ! in_array($status, ['diterima', 'ditolak'], true),
        ];
        $cw = $rightW / 3;
        $i = 0;
        foreach ($options as $label => $checked) {
            $cx = $rx + $i * $cw;
            $this->Rect($cx, $y + 9, $cw, 9.5);
            $this->SetFont('Arial', '', 9);
            $this->SetXY($cx, $y + 11);
            $this->Cell($cw, 5, $label, 0, 0, 'C');
            $this->Rect($cx, $y + 18.5, $cw, $boxH - 18.5);
            if ($checked) {
                $this->SetFont('ZapfDingbats', '', 9);
                $this->SetXY($cx, $y + 19.5);
                $this->Cell($cw, 5, '4', 0, 0, 'C');
            }
            $i++;
        }

        $this->SetXY($x, $y + $boxH);
        $this->Ln(6);
    }
}
