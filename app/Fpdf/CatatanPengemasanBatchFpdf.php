<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class CatatanPengemasanBatchFpdf extends Fpdf
{
    protected $kop;
    protected $item;
    protected $preparedBySignature;
    protected $reviewedBySignature;
    protected $approvedBySignature;
    protected $margin = 8;
    protected $pageW = 210;
    protected $pageH = 297;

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
        $this->SetAutoPageBreak(true, 20);
        $this->AliasNbPages();

        $this->AddPage();

        if ($this->page == 1) {
            $this->drawKopTable();
            $this->drawProductInfoTable();
        }

        $this->drawContent();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        return 'CATATAN-PENGEMASAN-BATCH-' . date('dmy') . '.pdf';
    }

    protected function fmt($v): string
    {
        $v = (float) $v;
        if ($v == (int) $v) return number_format($v, 0, ',', '.');
        return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
    }

    protected function countLines($text, $width): int
    {
        $words = preg_split('/\s+/', trim((string) ($text ?? ''))) ?: [];
        if (!$words) return 1;

        $lines = 1;
        $line = '';
        foreach ($words as $word) {
            $candidate = $line === '' ? $word : $line . ' ' . $word;
            if ($this->GetStringWidth($candidate) <= $width) {
                $line = $candidate;
            } else {
                $lines++;
                $line = $word;
            }
        }

        return $lines;
    }

    protected function drawKopTable()
    {
        $kop = $this->kop;
        $item = $this->item;

        $kopNumber = $kop->number ?? 'Lamp.PD.145.1.R3';
        $kopEffectiveDate = $kop ? \Carbon\Carbon::parse($kop->effective_date)->locale('id')->isoFormat('D MMMM YYYY') : '10 Oktober 2024';
        $kopPreparedBy = $kop->preparedBy?->name ?? '-';
        $kopReviewedBy = $kop->reviewedBy?->name ?? '-';
        $kopApprovedBy = $kop->approvedBy?->name ?? '-';
        $kopReplacesNumber = $kop->replaces->number ?? 'Lamp.PD.145.1.R2';
        $preparedBySignature = $this->preparedBySignature;
        $reviewedBySignature = $this->reviewedBySignature;
        $approvedBySignature = $this->approvedBySignature;

        $m = $this->margin;
        $totalW = $this->pageW - $m * 2;
        $cW = $totalW / 4;
        $x1 = $m;
        $x2 = $m + $cW;
        $x3 = $m + $cW * 2;
        $x4 = $m + $cW * 3;

        $cols = [$x1, $x2, $x3, $x4];

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.3);
        $this->SetTextColor(0, 0, 0);

        $rw = [14, 10, 10, 7, 12, 7, 7];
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
        $this->Cell($cW * 2, 5, 'Catatan Pengemasan Batch', 0, 0, 'C');
        $this->Rect($x4, $r1y, $cW, $rw[0]);
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x4, $r1y + 3);
        $this->Cell($cW, 6, 'Halaman ' . $this->PageNo() . ' / {nb}', 0, 0, 'C');

        // === Row 2 (h=7): (logo rowspan) | (title rowspan) | Nomor ===
        $r2y = $sy + 14;
        $this->Rect($x4, $r2y, $cW, $rw[1]);
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x4 + 2, $r2y + 0.5);
        $this->Cell($cW - 4, 3, 'Nomor:', 0, 0, 'L');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($x4 + 2, $r2y + 5);
        $this->Cell($cW - 4, 3, $kopNumber, 0, 0, 'L');

        // === Row 3 (h=7): (logo rowspan) | Departemen | Produksi | Tanggal Berlaku ===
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

    protected function drawProductInfoTable()
    {
        $item = $this->item;
        $m = $this->margin;

        $productName = $item?->production?->product?->name ?? '';
        $brandName = mb_strtoupper($item?->production?->product?->brand?->brand_name ?? '');
        $displayProductName = $brandName ? "{$brandName} {$productName}" : $productName;
        $batchNo = $item?->batch_no ?? '';
        $batchSize = '';
        $formType = $item?->production?->formula?->specification?->form_types ?? '';
        $packaging = $item?->production?->formula?->specification?->packagingType?->package_name ?? '';
        $netto = (float) ($item?->production?->netto ?? 0);
        $nettoUom = $item?->production?->uom?->symbol ?? '';
        if ($netto > 0) {
            $packaging = trim($packaging . ' ' . $this->fmt($netto) . ($nettoUom !== '' ? ' ' . $nettoUom : ''));
        }
        $productionDate = $item?->production_date ? \Carbon\Carbon::parse($item->production_date)->locale('id')->isoFormat('D MMMM YYYY') : '';
        $formulaNo = $item?->production?->formula?->formula_no ?? '';
        $productCodePrefix = $productName ? ucfirst(substr(explode(' ', trim($productName))[0], 0, 3)) : '';
        $formulaSeq = $formulaNo ? explode('/', $formulaNo)[1] ?? '' : '';
        $productSku = $productCodePrefix . $formulaSeq;

        $this->SetY($this->GetY() + 8);
        $colP = [20, 48, 18, 22, 20, 18, 24, 24];

        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(230, 230, 230);
        $this->SetX($m);
        $pHeaders = ['Kode Produk', 'Nama produk', 'No. Batch', 'Besar Batch', 'Bentuk sediaan', 'Kemasan'];
        foreach ($pHeaders as $j => $ph) {
            $this->Cell($colP[$j], 7, $ph, 1, 0, 'C', true);
        }
        $mergedW = $colP[6] + $colP[7];
        $this->Cell($mergedW, 7, 'Tgl pengolahan', 1, 0, 'C', true);
        $this->Ln();

        $this->SetFont('Arial', '', 7);
        $nameW = $colP[1] - 2;
        $nbLines = $this->countLines($displayProductName, $nameW);
        $dataH = max(7, $nbLines * 2.5 + 2);

        $x0 = $m;
        $y0 = $this->GetY();
        $pData = [$productSku, $displayProductName, $batchNo, $batchSize, $formType, $packaging, 'Mulai: ..........', 'Selesai: ..........'];

        foreach ($pData as $j => $pd) {
            $w = $colP[$j];
            if ($j === 1) {
                $this->Rect($x0, $y0, $w, $dataH);
                $this->SetXY($x0 + 1, $y0 + 1);
                $this->MultiCell($nameW, 2.5, $pd, 0, 'L');
            } else {
                $a = in_array($j, [0, 2, 3, 4]) ? 'C' : 'L';
                $this->Rect($x0, $y0, $w, $dataH);
                $this->SetXY($x0, $y0 + ($dataH - 5) / 2);
                $this->Cell($w, 5, $pd, 0, 0, $a);
            }
            $x0 += $w;
        }
        $this->SetY($y0 + $dataH + 8);

        $this->SetTextColor(0, 0, 0);
        $this->SetFillColor(255, 255, 255);
    }

    protected function drawContent()
    {
        $item = $this->item;
        if (!$item) return;

        $formula = $item?->production?->formula;
        $spec = $formula?->specification;
        $check = $item?->production?->check ?? $item?->production?->poItems->first()?->check;
        $checkDetails = $check?->details ?? collect();

        $directReserveIds = $checkDetails->pluck('stock_reserve_id')->filter()->unique()->values()->toArray();
        $directRefNos = \App\Models\StockReserve::whereIn('id', $directReserveIds)
            ->pluck('reference_no')->filter()->unique()->values()->toArray();
        $allCheckReserves = collect([]);
        if (count($directRefNos) > 0) {
            $allCheckReserves = \App\Models\StockReserve::whereIn('reference_no', $directRefNos)
                ->whereNotIn('id', $directReserveIds)
                ->with('stock.item.ingredientMaster')
                ->get()
                ->groupBy(fn($r) => $r->stock?->item?->ingredientMaster?->id ?? 0);
        }
        $detailBatchRows = [];
        foreach ($checkDetails as $dt) {
            $rows = [];
            if ($dt->stockReserve && $dt->stockReserve->stock) {
                $rows[] = [
                    'batch_no' => $dt->stockReserve->stock->batch_number,
                    'qty' => (float)($dt->stockReserve->qty_number ?? 0),
                ];
                $ingId = $dt->ingredient_master_id;
                if ($ingId && $allCheckReserves->has($ingId)) {
                    foreach ($allCheckReserves->get($ingId) as $o) {
                        if ($o->stock) {
                            $rows[] = [
                                'batch_no' => $o->stock->batch_number,
                                'qty' => (float)($o->qty_number ?? 0),
                            ];
                        }
                    }
                }
                $seen = [];
                $rows = array_values(array_filter($rows, function($r) use (&$seen) {
                    if (in_array($r['batch_no'], $seen, true)) return false;
                    $seen[] = $r['batch_no'];
                    return true;
                }));
            }
            $detailBatchRows[$dt->id] = $rows;
        }

        $formulaDetails = $formula?->details ?? collect();
        $procedures = $formula?->procedures ?? collect();
        $uomSymbol = $item?->uom?->symbol ?? 'gr';
        $batchSizeVal = $item?->production?->total_production ?: ($item->qty ?: 0);
        $batchSize = $batchSizeVal ? $this->fmt($batchSizeVal) . ' gr' : '150000 gr';

        $pageW = $this->pageW;
        $margin = $this->margin;
        $colW = $pageW - $margin * 2;

        $fmt = function($v) {
            $v = (float)$v;
            if ($v == (int)$v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $this->checkPageBreak(60);

        // 1. Penerimaan dan Rekonsiliasi Bahan Pengemas
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '1.  Penerimaan dan Rekonsiliasi Bahan Pengemas', 0, 1, 'L');
        $this->Ln(2);

        $packagingDetails = $item?->packagingCheckDetails ?? collect();

        // Column widths: Kode(18) Nama(38) DiButuhkan(20) DiTerima(20) DiTolak(16) DiPakai(16) DiKembalikan(22) Gudang(18) Produksi(26)
        $pkgCols = [18, 38, 20, 20, 16, 16, 22, 18, 26];
        $pkgTotalW = array_sum($pkgCols);

        // --- Header Row 1 ---
        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(230, 230, 230);
        $this->SetX($margin);

        // "Kode bahan" rowspan-2 (h=14)
        $x0 = $margin;
        $y0 = $this->GetY();
        $this->Rect($x0, $y0, $pkgCols[0], 14, 'FD');
        $this->SetXY($x0, $y0 + 4);
        $this->Cell($pkgCols[0], 5, 'Kode', 0, 0, 'C');
        $this->SetXY($x0, $y0 + 9);
        $this->Cell($pkgCols[0], 5, 'bahan', 0, 0, 'C');

        // "Nama bahan pengemas" rowspan-2 (h=14)
        $x1 = $x0 + $pkgCols[0];
        $this->Rect($x1, $y0, $pkgCols[1], 14, 'FD');
        $this->SetXY($x1, $y0 + 2);
        $this->Cell($pkgCols[1], 4, 'Nama bahan', 0, 0, 'C');
        $this->SetXY($x1, $y0 + 6);
        $this->Cell($pkgCols[1], 4, 'pengemas', 0, 0, 'C');

        // "Jumlah" colspan-2 (DiButuhkan+DiTerima)
        $x2 = $x1 + $pkgCols[1];
        $jumlah1W = $pkgCols[2] + $pkgCols[3];
        $this->Rect($x2, $y0, $jumlah1W, 7, 'FD');
        $this->SetFont('Arial', 'B', 7);
        $this->SetXY($x2, $y0 + 1);
        $this->Cell($jumlah1W, 5, 'Jumlah', 0, 0, 'C');

        // "Jumlah" colspan-3 (DiTolak+DiPakai+DiKembalikan)
        $x3 = $x2 + $jumlah1W;
        $jumlah2W = $pkgCols[4] + $pkgCols[5] + $pkgCols[6];
        $this->Rect($x3, $y0, $jumlah2W, 7, 'FD');
        $this->SetXY($x3, $y0 + 1);
        $this->Cell($jumlah2W, 5, 'Jumlah', 0, 0, 'C');

        // "Paraf" colspan-2
        $x4 = $x3 + $jumlah2W;
        $parafW = $pkgCols[7] + $pkgCols[8];
        $this->Rect($x4, $y0, $parafW, 7, 'FD');
        $this->SetXY($x4, $y0 + 1);
        $this->Cell($parafW, 5, 'Paraf', 0, 0, 'C');

        // --- Header Row 2 ---
        $y1 = $y0 + 7;
        $this->SetFont('Arial', 'B', 6);

        // Di butuhkan
        $this->Rect($x2, $y1, $pkgCols[2], 7, 'FD');
        $this->SetXY($x2, $y1 + 1);
        $this->SetTextColor(255, 0, 0);
        $this->Cell($pkgCols[2], 5, 'Di butuhkan', 0, 0, 'C');

        // Di terima
        $this->SetTextColor(0, 0, 0);
        $this->Rect($x2 + $pkgCols[2], $y1, $pkgCols[3], 7, 'FD');
        $this->SetXY($x2 + $pkgCols[2], $y1 + 1);
        $this->Cell($pkgCols[3], 5, 'Di terima', 0, 0, 'C');

        // Di tolak
        $this->Rect($x3, $y1, $pkgCols[4], 7, 'FD');
        $this->SetXY($x3, $y1 + 1);
        $this->Cell($pkgCols[4], 5, 'Di tolak', 0, 0, 'C');

        // Di pakai
        $this->Rect($x3 + $pkgCols[4], $y1, $pkgCols[5], 7, 'FD');
        $this->SetXY($x3 + $pkgCols[4], $y1 + 1);
        $this->Cell($pkgCols[5], 5, 'Di pakai', 0, 0, 'C');

        // Di kembalikan
        $this->Rect($x3 + $pkgCols[4] + $pkgCols[5], $y1, $pkgCols[6], 7, 'FD');
        $this->SetXY($x3 + $pkgCols[4] + $pkgCols[5], $y1 + 1);
        $this->SetTextColor(255, 0, 0);
        $this->Cell($pkgCols[6], 5, 'Di kembalikan', 0, 0, 'C');
        $this->SetTextColor(0, 0, 0);

        // Gudang
        $this->Rect($x4, $y1, $pkgCols[7], 7, 'FD');
        $this->SetXY($x4, $y1 + 1);
        $this->Cell($pkgCols[7], 5, 'Gudang', 0, 0, 'C');

        // Produksi
        $this->Rect($x4 + $pkgCols[7], $y1, $pkgCols[8], 7, 'FD');
        $this->SetXY($x4 + $pkgCols[7], $y1 + 1);
        $this->Cell($pkgCols[8], 5, 'Produksi', 0, 0, 'C');

        $this->SetY($y0 + 14);

        // --- Data rows ---
        $this->SetFont('Arial', '', 7);
        $rowH = 9;

        if ($packagingDetails->isEmpty()) {
            // Tampilkan 4 baris kosong bila tidak ada data
            for ($r = 0; $r < 4; $r++) {
                $this->checkPageBreak($rowH + 3);
                $xc = $margin;
                $yr = $this->GetY();
                foreach ($pkgCols as $cw) {
                    $this->Rect($xc, $yr, $cw, $rowH);
                    $xc += $cw;
                }
                $this->SetY($yr + $rowH);
            }
        } else {
            foreach ($packagingDetails as $pd) {
                $pkgCode = $pd->stockReserve?->stock?->batch_number ?? '';
                $pkgName = $pd->packagingType ? \App\Models\PackagingType::formatDisplayName($pd->packagingType) : '-';
                $qtyButuhkan = $fmt($pd->qty_kebutuhan);

                // Hitung tinggi baris sesuai panjang nama
                $nameW = $pkgCols[1] - 2;
                $nameLines = max(1, ceil($this->GetStringWidth($pkgName) / $nameW));
                $rowH = max(9, ($nameLines + 1) * 3 + 2);

                $this->checkPageBreak($rowH + 3);
                $yr = $this->GetY();
                $xc = $margin;

                $colData = [
                    $pkgCode,    // Kode bahan
                    $pkgName,    // Nama bahan pengemas
                    '',          // Di butuhkan
                    '',          // Di terima
                    '',          // Di tolak
                    '',          // Di pakai
                    '',          // Di kembalikan
                    '',          // Paraf Gudang
                    '',          // Paraf Produksi
                ];

                foreach ($colData as $ci => $val) {
                    $this->Rect($xc, $yr, $pkgCols[$ci], $rowH);
                    if ($val !== '') {
                        $align = in_array($ci, [2, 3, 4, 5, 6, 7, 8]) ? 'C' : 'L';
                        if ($ci === 1) {
                            // Nama bisa panjang, pakai MultiCell
                            $this->SetXY($xc + 1, $yr + 1);
                            $this->MultiCell($pkgCols[$ci] - 2, 3, $val, 0, 'L');
                        } else {
                            $this->SetXY($xc + 1, $yr + ($rowH - 5) / 2);
                            $this->Cell($pkgCols[$ci] - 2, 5, $val, 0, 0, $align);
                        }
                    }
                    $xc += $pkgCols[$ci];
                }
                // Pastikan Y di bawah row
                $this->SetY($yr + $rowH);
            }
        }

        // Footer rows: Tgl. Pengembalian + Paraf Operator
        $this->checkPageBreak(18);
        $yf = $this->GetY();
        $this->Rect($margin, $yf, $pkgTotalW, 6);
        $this->SetFont('Arial', '', 7);
        $this->SetXY($margin + 2, $yf + 1);
        $this->Cell($pkgTotalW - 4, 4, 'Tgl. Pengembalian bahan pengemas : ................................................................', 0, 0, 'L');
        $yf2 = $yf + 6;
        $this->Rect($margin, $yf2, $pkgTotalW, 6);
        $this->SetXY($margin + 2, $yf2 + 1);
        $this->Cell($pkgTotalW - 4, 4, 'Paraf Operator : ............................................', 0, 0, 'L');

        // Signature footer: Catatan | Diperiksa oleh | Disetujui oleh
        $this->checkPageBreak(22);
        $ySign = $yf2 + 6;
        $sigColW = [$pkgTotalW / 3, $pkgTotalW / 3, $pkgTotalW / 3];
        $sigH = 22;

        // Catatan
        $this->Rect($margin, $ySign, $sigColW[0], $sigH);
        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($margin + 2, $ySign + 1);
        $this->Cell($sigColW[0] - 4, 5, 'Catatan:', 0, 0, 'L');

        // Diperiksa oleh
        $xSig2 = $margin + $sigColW[0];
        $this->Rect($xSig2, $ySign, $sigColW[1], $sigH);
        $this->SetFont('Arial', '', 8);
        $this->SetXY($xSig2 + 2, $ySign + 2);
        $this->Cell($sigColW[1] - 4, 4, 'Diperiksa oleh :', 0, 0, 'L');
        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($xSig2 + 2, $ySign + 14);
        $this->Cell($sigColW[1] - 4, 4, 'Ka. Bagian Produksi', 0, 0, 'L');
        $this->SetFont('Arial', '', 7);
        $this->SetXY($xSig2 + 2, $ySign + 18);
        $this->Cell($sigColW[1] - 4, 3, 'Tanggal:', 0, 0, 'L');

        // Disetujui oleh
        $xSig3 = $xSig2 + $sigColW[1];
        $this->Rect($xSig3, $ySign, $sigColW[2], $sigH);
        $this->SetFont('Arial', '', 8);
        $this->SetXY($xSig3 + 2, $ySign + 2);
        $this->Cell($sigColW[2] - 4, 4, 'Disetujui oleh :', 0, 0, 'L');
        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($xSig3 + 2, $ySign + 14);
        $this->Cell($sigColW[2] - 4, 4, 'Ka. Quality Control', 0, 0, 'L');
        $this->SetFont('Arial', '', 7);
        $this->SetXY($xSig3 + 2, $ySign + 18);
        $this->Cell($sigColW[2] - 4, 3, 'Tanggal:', 0, 0, 'L');

        $this->SetY($ySign + $sigH);
        $this->Ln(4);

        // 2. Prosedur Pengisian
        $this->checkPageBreak(30);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '2.  Prosedur Pengisian', 0, 1, 'L');
        $this->Ln(2);

        $this->SetFont('Arial', 'B', 7);
        $fillH = 6;
        $prosedurCols = [8, 112, 30, 22, 22]; // total = 194mm = full width
        $prosedurW = array_sum($prosedurCols);
        $prosedurHeader = ['No', 'Cara Kerja', 'Hasil', 'Paraf Operator', 'Paraf QC'];

        $this->SetFillColor(230, 230, 230);
        $x0 = $margin;
        $y0 = $this->GetY();
        $xc = $x0;
        foreach ($prosedurCols as $i => $cw) {
            $this->Rect($xc, $y0, $cw, $fillH, 'FD');
            $this->SetXY($xc, $y0 + 1);
            $this->Cell($cw, 4, $prosedurHeader[$i], 0, 0, 'C');
            $xc += $cw;
        }
        $this->SetY($y0 + $fillH);
        $this->SetFont('Arial', '', 7);

        $steps = [
            ['cara' => 'Lakukan "Line Clearance" sebelum memulai pengisian', 'hasil' => ''],
            ['cara' => 'Periksa kondisi bahan pengemas', 'hasil' => ''],
            ['cara' => 'Periksa kesiapan peralatan kemas', 'hasil' => ''],
            ['cara' => 'Periksa kesiapan produk ruahan', 'hasil' => ''],
            ['cara' => 'Mengisi dengan mesin filling/alat filling dan ditimbang', 'hasil' => ''],
            ['cara' => "Mengecek Keseragaman Bobot\nTriplo tiap waktu.\nRata-rata : rA + rT + rAk\n                    3",
             'hasil' => "Awal    :\n  rA =\nTengah :\n  rT =\nAkhir   :\n  rAk =\nRata-rata :",
             'special' => 'keseragaman'],
            ['cara' => 'Menutup Pot/botol/tube/kemasan lain yang sudah diisi dengan tutup.', 'hasil' => ''],
            ['cara' => "Bila pengisian sudah selesai hitung:", 'hasil' => '', 'special' => 'hitung',
             'sub_items' => [
                 'Jumlah produk yang diperoleh',
                 'Jumlah bahan pengemas primer yang dipakai',
                 'Jumlah bahan pengemas primer yang rusak',
                 'Berat rata-rata produk jadi (keseragaman bobot)',
                 'Produk ruahan yang tersisa',
             ]],
            ['cara' => 'Kembalikan sisa bahan pengemas primer yang belum terpakai ke gudang bahan pengemas dengan menggunakan surat pengembalian barang', 'hasil' => ''],
        ];

        foreach ($steps as $idx => $step) {
            $text  = $step['cara'];
            $hasil = $step['hasil'];

            // === Special render untuk no.6 (Keseragaman Bobot dengan fraction) ===
            if (($step['special'] ?? '') === 'keseragaman') {
                $hasil = $step['hasil'];

                // Hitung tinggi dari kolom Hasil (7 baris)
                $hasilW = $prosedurCols[2] - 4;
                $hasilLineCount = 0;
                foreach (explode("\n", $hasil) as $seg) {
                    $hasilLineCount += max(1, ceil($this->GetStringWidth(trim($seg)) / $hasilW));
                }
                $rowH = max(30, $hasilLineCount * 3.5 + 4);

                $this->checkPageBreak($rowH + 2);
                $yr = $this->GetY();
                $xc = $x0;

                // No
                $this->Rect($xc, $yr, $prosedurCols[0], $rowH);
                $this->SetXY($xc, $yr + ($rowH - 5) / 2);
                $this->Cell($prosedurCols[0], 5, ($idx + 1) . '.', 0, 0, 'C');
                $xc += $prosedurCols[0];

                // Cara Kerja — render manual dengan fraction
                $this->Rect($xc, $yr, $prosedurCols[1], $rowH);
                $this->SetFont('Arial', '', 7);
                $lineH = 4;
                $ty = $yr + 2;

                // Baris 1: "Mengecek Keseragaman Bobot"
                $this->SetXY($xc + 2, $ty);
                $this->Cell($prosedurCols[1] - 4, $lineH, 'Mengecek Keseragaman Bobot', 0, 0, 'L');
                $ty += $lineH;

                // Baris 2: "Triplo tiap waktu."
                $this->SetXY($xc + 2, $ty);
                $this->Cell($prosedurCols[1] - 4, $lineH, 'Triplo tiap waktu.', 0, 0, 'L');
                $ty += $lineH;

                // Baris 3: "Rata-rata : " + "rA + rT + rAk" (dengan underline)
                $labelText = 'Rata-rata : ';
                $fracText  = 'rA + rT + rAk';
                $labelW    = $this->GetStringWidth($labelText);
                $fracW     = $this->GetStringWidth($fracText);

                $this->SetXY($xc + 2, $ty);
                $this->Cell($labelW, $lineH, $labelText, 0, 0, 'L');

                $fracX = $xc + 2 + $labelW;
                $this->SetXY($fracX, $ty);
                $this->Cell($fracW, $lineH, $fracText, 0, 0, 'L');

                // Garis bawah di bawah "rA + rT + rAk"
                $lineY = $ty + $lineH - 0.3;
                $this->SetLineWidth(0.4);
                $this->Line($fracX, $lineY, $fracX + $fracW, $lineY);
                $this->SetLineWidth(0.3);
                $ty += $lineH;

                // Baris 4: "3" — center di bawah garis fraction, sejajar dengan tengah fracText
                $this->SetXY($fracX, $ty);
                $this->Cell($fracW, $lineH, '3', 0, 0, 'C');

                $xc += $prosedurCols[1];

                // Hasil
                $this->Rect($xc, $yr, $prosedurCols[2], $rowH);
                $this->SetXY($xc + 2, $yr + 2);
                $this->MultiCell($prosedurCols[2] - 4, 3.5, $hasil, 0, 'L');
                $xc += $prosedurCols[2];

                // Paraf Operator
                $this->Rect($xc, $yr, $prosedurCols[3], $rowH);
                $xc += $prosedurCols[3];

                // Paraf QC
                $this->Rect($xc, $yr, $prosedurCols[4], $rowH);

                $this->SetY($yr + $rowH);
                continue;
            }

            // === Special render untuk no.8 (Bila pengisian sudah selesai hitung) ===
            if (($step['special'] ?? '') === 'hitung') {
                $subItems = $step['sub_items'];
                $subRowH  = 7; // tinggi tiap sub-baris
                $titleRowH = 7;
                $totalH = $titleRowH + count($subItems) * $subRowH;

                $this->checkPageBreak($totalH + 2);
                $yr  = $this->GetY();
                $xc  = $x0;

                // Kolom No — merge seluruh tinggi
                $this->Rect($xc, $yr, $prosedurCols[0], $totalH);
                $this->SetXY($xc, $yr + ($totalH - 5) / 2);
                $this->Cell($prosedurCols[0], 5, ($idx + 1) . '.', 0, 0, 'C');
                $xc += $prosedurCols[0];

                // Kolom Paraf Operator — merge seluruh tinggi
                $xParaf = $x0 + $prosedurCols[0] + $prosedurCols[1] + $prosedurCols[2];
                $this->Rect($xParaf, $yr, $prosedurCols[3], $totalH);
                $xParaf += $prosedurCols[3];
                // Kolom Paraf QC — merge seluruh tinggi
                $this->Rect($xParaf, $yr, $prosedurCols[4], $totalH);

                // Baris judul: "Bila pengisian sudah selesai hitung:"
                $xCara = $x0 + $prosedurCols[0];
                $this->Rect($xCara, $yr, $prosedurCols[1], $titleRowH);
                $this->SetXY($xCara + 2, $yr + ($titleRowH - 5) / 2);
                $this->Cell($prosedurCols[1] - 4, 5, $text, 0, 0, 'L');
                // Hasil kosong untuk baris judul
                $xHasil = $xCara + $prosedurCols[1];
                $this->Rect($xHasil, $yr, $prosedurCols[2], $titleRowH);

                // Sub-baris
                foreach ($subItems as $si => $subText) {
                    $ySub = $yr + $titleRowH + $si * $subRowH;
                    // Cara Kerja sub
                    $this->Rect($xCara, $ySub, $prosedurCols[1], $subRowH);
                    $this->SetXY($xCara + 2, $ySub + ($subRowH - 5) / 2);
                    $this->Cell($prosedurCols[1] - 4, 5, $subText, 0, 0, 'L');
                    // Hasil sub (kosong, hanya garis)
                    $this->Rect($xHasil, $ySub, $prosedurCols[2], $subRowH);
                }

                $this->SetY($yr + $totalH);
                continue;
            }

            // === Render normal ===
            // Hitung tinggi baris dari kolom Cara Kerja
            $textW = $prosedurCols[1] - 4;
            $lineCount = 0;
            foreach (explode("\n", $text) as $segment) {
                $lineCount += max(1, ceil($this->GetStringWidth($segment) / $textW));
            }

            // Hitung tinggi dari kolom Hasil bila ada konten
            if ($hasil !== '') {
                $hasilW = $prosedurCols[2] - 4;
                $hasilLineCount = 0;
                foreach (explode("\n", $hasil) as $seg) {
                    $hasilLineCount += max(1, ceil($this->GetStringWidth($seg) / $hasilW));
                }
                $lineCount = max($lineCount, $hasilLineCount);
            }

            $rowH = max(8, $lineCount * 3.5 + 2);

            $this->checkPageBreak($rowH + 2);
            $yr = $this->GetY();
            $xc = $x0;

            // No
            $this->Rect($xc, $yr, $prosedurCols[0], $rowH);
            $this->SetXY($xc, $yr + ($rowH - 5) / 2);
            $this->Cell($prosedurCols[0], 5, ($idx + 1) . '.', 0, 0, 'C');
            $xc += $prosedurCols[0];

            // Cara Kerja
            $this->Rect($xc, $yr, $prosedurCols[1], $rowH);
            $this->SetXY($xc + 2, $yr + 2);
            $this->MultiCell($prosedurCols[1] - 4, 3.5, $text, 0, 'L');
            $xc += $prosedurCols[1];

            // Hasil
            $this->Rect($xc, $yr, $prosedurCols[2], $rowH);
            if ($hasil !== '') {
                $this->SetXY($xc + 2, $yr + 2);
                $this->MultiCell($prosedurCols[2] - 4, 3.5, $hasil, 0, 'L');
            }
            $xc += $prosedurCols[2];

            // Paraf Operator
            $this->Rect($xc, $yr, $prosedurCols[3], $rowH);
            $xc += $prosedurCols[3];

            // Paraf QC
            $this->Rect($xc, $yr, $prosedurCols[4], $rowH);

            $this->SetY($yr + $rowH);
        }

        $this->Ln(4);

        // 3. Prosedur Penandaan dan Pengemasan
        $this->checkPageBreak(30);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '3.  Prosedur Penandaan dan Pengemasan', 0, 1, 'L');
        $this->Ln(2);

        $this->SetFont('Arial', 'B', 7);
        $penandasCols = [8, 112, 30, 22, 22]; // same widths = 194mm full
        $penandasHeader = ['No.', 'Cara Kerja', 'Hasil', 'Paraf Operator', 'Paraf QC'];

        $this->SetFillColor(230, 230, 230);
        $xp0 = $margin;
        $yp0 = $this->GetY();
        $xpc = $xp0;
        $headerH3 = 10;
        foreach ($penandasCols as $pi => $pcw) {
            $this->Rect($xpc, $yp0, $pcw, $headerH3, 'FD');
            $this->SetXY($xpc, $yp0 + ($headerH3 - 5) / 2);
            $this->Cell($pcw, 5, $penandasHeader[$pi], 0, 0, 'C');
            $xpc += $pcw;
        }
        $this->SetY($yp0 + $headerH3);

        $penandasSteps = [
            'Lakukan "Line Clearance" sebelum memulai pengemasan.',
            "Memberi no. batch dan ED pada kemasan dan/stiker/dus.",
            'Menempelkan stiker pada kemasan.',
            'Mengemas dalam unit box',
            'shrink',
            'Mengemas dalam master box',
        ];

        $this->SetFont('Arial', '', 7);
        foreach ($penandasSteps as $pi => $ptext) {
            $pW = $penandasCols[1] - 4;
            $pLineCount = 0;
            foreach (explode("\n", $ptext) as $pseg) {
                $pLineCount += max(1, ceil($this->GetStringWidth($pseg) / $pW));
            }
            $prowH = max(9, $pLineCount * 3.5 + 4);

            $this->checkPageBreak($prowH + 2);
            $pyr = $this->GetY();
            $pxc = $xp0;

            // No
            $this->Rect($pxc, $pyr, $penandasCols[0], $prowH);
            $this->SetXY($pxc, $pyr + ($prowH - 5) / 2);
            $this->Cell($penandasCols[0], 5, ($pi + 1) . '.', 0, 0, 'C');
            $pxc += $penandasCols[0];

            // Cara Kerja
            $this->Rect($pxc, $pyr, $penandasCols[1], $prowH);
            $this->SetXY($pxc + 2, $pyr + 2);
            $this->MultiCell($penandasCols[1] - 4, 3.5, $ptext, 0, 'L');
            $pxc += $penandasCols[1];

            // Hasil
            $this->Rect($pxc, $pyr, $penandasCols[2], $prowH);
            $pxc += $penandasCols[2];

            // Paraf Operator
            $this->Rect($pxc, $pyr, $penandasCols[3], $prowH);
            $pxc += $penandasCols[3];

            // Paraf QC
            $this->Rect($pxc, $pyr, $penandasCols[4], $prowH);

            $this->SetY($pyr + $prowH);
        }

        $this->Ln(4);

        // 4. Pelulusan dan Pengawasan Mutu
        $this->checkPageBreak(44);
        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '4.  Pelulusan dan Pengawasan Mutu', 0, 1, 'L');
        $this->Ln(2);


        $mutuCols = [10, 58, 50, 40, 36];
        $mutuTotalW = array_sum($mutuCols); // 194mm
        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(230, 230, 230);
        $this->SetX($margin);
        $mHeaders = ['No.', 'Pengecekan', 'Standar', 'Hasil', 'Ket'];
        foreach ($mHeaders as $j => $mh) {
            $this->Cell($mutuCols[$j], 6, $mh, 1, 0, 'C', true);
        }
        $this->Ln();

        // Data dari spesifikasi formula
        $this->SetFont('Arial', '', 8);
        $batchNo      = $item?->batch_no ?? '';
        $pomNa        = $item?->production?->product?->no_bpom ?? '';
        $rawNetto = $item?->production?->netto;
        if ($rawNetto) {
            $fmt = rtrim(rtrim(number_format((float) $rawNetto, 3, '.', ''), '0'), '.');
            $nettoDisplay = $fmt . ' ' . ($item->production?->uom?->symbol ?? 'gr');
        } else {
            $nettoDisplay = '';
        }

        $specData = [
            ['Bentuk',              $spec?->form_types      ?? 'krim'],
            ['Warna',               $spec?->color           ?? 'putih'],
            ['Bau',                 $spec?->odor            ?? 'khas frag'],
            ['pH',                  $spec?->ph_standard     ?? '6-7'],
            ['Kesesuaian No Batch', $batchNo],
            ['Kesesuaian POM NA',   $pomNa],
            ['Kesesuaian Berat Netto', $nettoDisplay],
            ['Kesesuaian Stiker',   'DIP'],
        ];

        foreach ($specData as $i => $sd) {
            $this->checkPageBreak(8);
            $this->SetX($margin);
            $this->Cell($mutuCols[0], 6, $i + 1 . '.', 1, 0, 'C');
            $this->Cell($mutuCols[1], 6, ' ' . $sd[0], 1, 0, 'L');
            $this->Cell($mutuCols[2], 6, ' ' . $sd[1], 1, 0, 'L');
            $this->Cell($mutuCols[3], 6, '', 1, 0, 'L');
            $this->Cell($mutuCols[4], 6, '', 1, 1, 'L');
        }

        // Baris Kesimpulan — masih dalam tabel mutu
        // No(kosong) | Pengecekan("Kesimpulan") | Standar(kosong) | Hasil(☐ Diluluskan) | Ket(☐ Ditolak)
        $this->checkPageBreak(16);
        $rowKesH = 8;
        $boxSize = 4;

        $yKes = $this->GetY();

        // Kolom No — kosong
        $this->Rect($margin, $yKes, $mutuCols[0], $rowKesH);

        // Kolom Pengecekan — "Kesimpulan" (bold)
        $xPck = $margin + $mutuCols[0];
        $this->Rect($xPck, $yKes, $mutuCols[1], $rowKesH);
        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($xPck + 1, $yKes + ($rowKesH - 5) / 2);
        $this->Cell($mutuCols[1] - 2, 5, 'Kesimpulan', 0, 0, 'L');

        // Kolom Standar — "Hasil" (bold)
        $xStd = $xPck + $mutuCols[1];
        $this->Rect($xStd, $yKes, $mutuCols[2], $rowKesH);
        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($xStd + 1, $yKes + ($rowKesH - 5) / 2);
        $this->Cell($mutuCols[2] - 2, 5, 'Hasil', 0, 0, 'L');

        // Kolom Hasil — ☐ Diluluskan
        $xHasil = $xStd + $mutuCols[2];
        $this->Rect($xHasil, $yKes, $mutuCols[3], $rowKesH);
        $this->Rect($xHasil + 2, $yKes + ($rowKesH - $boxSize) / 2, $boxSize, $boxSize);
        $this->SetFont('Arial', '', 8);
        $this->SetXY($xHasil + 2 + $boxSize + 2, $yKes + ($rowKesH - 5) / 2);
        $this->Cell($mutuCols[3] - $boxSize - 6, 5, 'Diluluskan', 0, 0, 'L');

        // Kolom Ket — ☐ Ditolak
        $xKet = $xHasil + $mutuCols[3];
        $this->Rect($xKet, $yKes, $mutuCols[4], $rowKesH);
        $this->Rect($xKet + 2, $yKes + ($rowKesH - $boxSize) / 2, $boxSize, $boxSize);
        $this->SetXY($xKet + 2 + $boxSize + 2, $yKes + ($rowKesH - 5) / 2);
        $this->Cell($mutuCols[4] - $boxSize - 6, 5, 'Ditolak', 0, 0, 'L');

        $this->SetY($yKes + $rowKesH);

        // Baris tambahan: "Paraf QC"
        $this->checkPageBreak(10);
        $yParafQC = $this->GetY();
        $rowParafH = 8;

        // Kolom No — kosong
        $this->Rect($margin, $yParafQC, $mutuCols[0], $rowParafH);

        // Kolom Pengecekan — "- Ditolak, mengisi lampiran penyimpangan."
        $xPck = $margin + $mutuCols[0];
        $this->Rect($xPck, $yParafQC, $mutuCols[1], $rowParafH);
        $this->SetFont('Arial', 'I', 7);
        $this->SetXY($xPck + 1, $yParafQC + ($rowParafH - 4) / 2);
        $this->Cell($mutuCols[1] - 2, 4, '- Ditolak, mengisi lampiran penyimpangan.', 0, 0, 'L');

        // Kolom Standar — "Paraf QC"
        $xStd = $xPck + $mutuCols[1];
        $this->Rect($xStd, $yParafQC, $mutuCols[2], $rowParafH);
        $this->SetFont('Arial', '', 8);
        $this->SetXY($xStd + 1, $yParafQC + ($rowParafH - 5) / 2);
        $this->Cell($mutuCols[2] - 2, 5, 'Paraf QC', 0, 0, 'L');

        // Kolom Hasil — kosong
        $xHasil = $xStd + $mutuCols[2];
        $this->Rect($xHasil, $yParafQC, $mutuCols[3], $rowParafH);

        // Kolom Ket — kosong
        $xKet = $xHasil + $mutuCols[3];
        $this->Rect($xKet, $yParafQC, $mutuCols[4], $rowParafH);

        $this->SetY($yParafQC + $rowParafH);

        // Baris tambahan: "Penyerahan ke gudang ruahan"
        $this->checkPageBreak(10);
        $yPenyerahan = $this->GetY();
        $rowPenyerahanH = 8;

        // Kolom No — kosong
        $this->Rect($margin, $yPenyerahan, $mutuCols[0], $rowPenyerahanH);

        // Kolom Pengecekan — "- Diluluskan, diserahkan ke gudang ruahan."
        $xPck = $margin + $mutuCols[0];
        $this->Rect($xPck, $yPenyerahan, $mutuCols[1], $rowPenyerahanH);
        $this->SetFont('Arial', 'I', 7);
        $this->SetXY($xPck + 1, $yPenyerahan + ($rowPenyerahanH - 4) / 2);
        $this->Cell($mutuCols[1] - 2, 4, '- Diluluskan, diserahkan ke gudang produk jadi', 0, 0, 'L');

        // Kolom Standar — "Penyerahan ke produk jadi"
        $xStd = $xPck + $mutuCols[1];
        $this->Rect($xStd, $yPenyerahan, $mutuCols[2], $rowPenyerahanH);
        $this->SetFont('Arial', '', 8);
        $this->SetXY($xStd + 1, $yPenyerahan + ($rowPenyerahanH - 5) / 2);
        $this->Cell($mutuCols[2] - 2, 5, 'Penyerahan ke gudang produk jadi', 0, 0, 'L');

        // Kolom Hasil — kosong
        $xHasil = $xStd + $mutuCols[2];
        $this->Rect($xHasil, $yPenyerahan, $mutuCols[3], $rowPenyerahanH);

        // Kolom Ket — kosong
        $xKet = $xHasil + $mutuCols[3];
        $this->Rect($xKet, $yPenyerahan, $mutuCols[4], $rowPenyerahanH);

        $this->SetY($yPenyerahan + $rowPenyerahanH);

        // 5. Rekonsiliasi
        $this->checkPageBreak(44);
        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '5.  Rekonsiliasi', 0, 1, 'L');
        $this->Ln(2);

        // rekonCols: Rekonsiliasi Hasil | Diperiksa Oleh | Disetujui Oleh
        $rekonCols = [98, 48, 48];
        $rekonTotalW = array_sum($rekonCols);

        // --- Header row ---
        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(230, 230, 230);
        $this->SetX($margin);
        $this->Cell($rekonCols[0], 6, 'Rekonsiliasi Hasil', 1, 0, 'C', true);
        $this->Cell($rekonCols[1], 6, 'Diperiksa Oleh',     1, 0, 'C', true);
        $this->Cell($rekonCols[2], 6, 'Disetujui Oleh',     1, 1, 'C', true);
        $this->SetFillColor(255, 255, 255);

        // --- Data row: hitung tinggi ---
        // Kolom kiri: 4 baris data + 1 kalimat panjang
        $leftLines = [
            'Hasil Teoritis   : ............. pcs',
            'Hasil Nyata      : ......... pcs, ......%',
            'Batas Hasil      : 100-95%',
        ];
        $instText = 'Bila hasil nyata di luar batas hasil tersebut di atas, lakukan penyelidikan terhadap kegagalan';
        $lineH    = 5;
        $instLineH = 4;
        $instW    = $rekonCols[0] - 4;
        $instNb   = max(1, ceil($this->GetStringWidth($instText) / $instW));
        $leftH    = count($leftLines) * $lineH + $instNb * $instLineH + 4;

        // Kolom tengah & kanan: nama jabatan + Tanggal di bawah
        $sigLineH = 5;
        $sigH     = $sigLineH * 2 + 2;

        $rowH = max($leftH, $sigH + 10); // pastikan cukup tinggi untuk nama di bawah

        $this->checkPageBreak($rowH + 3);
        $y0 = $this->GetY();
        $x0 = $margin;

        // Rect kolom kiri
        $this->Rect($x0, $y0, $rekonCols[0], $rowH);

        // Isi teks kolom kiri
        $this->SetFont('Arial', '', 8);
        $ty = $y0 + 2;
        foreach ($leftLines as $ll) {
            $this->SetXY($x0 + 2, $ty);
            $this->Cell($rekonCols[0] - 4, $lineH, $ll, 0, 0, 'L');
            $ty += $lineH;
        }
        // Kalimat italic panjang
        $this->SetFont('Arial', 'I', 7);
        $this->SetXY($x0 + 2, $ty);
        $this->MultiCell($instW, $instLineH, $instText, 0, 'L');

        // Rect + isi kolom Diperiksa Oleh
        $x1 = $x0 + $rekonCols[0];
        $this->Rect($x1, $y0, $rekonCols[1], $rowH);
        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($x1 + 2, $y0 + $rowH - $sigH);
        $this->Cell($rekonCols[1] - 4, $sigLineH, 'Ka. Quality Control', 0, 1, 'L');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($x1 + 2, $y0 + $rowH - $sigLineH);
        $this->Cell($rekonCols[1] - 4, $sigLineH, 'Tanggal :', 0, 0, 'L');

        // Rect + isi kolom Disetujui Oleh
        $x2 = $x1 + $rekonCols[1];
        $this->Rect($x2, $y0, $rekonCols[2], $rowH);
        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($x2 + 2, $y0 + $rowH - $sigH);
        $this->Cell($rekonCols[2] - 4, $sigLineH, 'Ka. Bagian Produksi', 0, 1, 'L');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($x2 + 2, $y0 + $rowH - $sigLineH);
        $this->Cell($rekonCols[2] - 4, $sigLineH, 'Tanggal :', 0, 0, 'L');

        $this->SetY($y0 + $rowH);
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.3);

        // 6. Pelulusan
        $this->checkPageBreak(50);
        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '6.  Pelulusan', 0, 1, 'L');
        $this->Ln(2);

        $pelulusanW = $rekonTotalW; // sama lebar dengan tabel rekonsiliasi = 194mm
        $pelulusanH = 46;           // tinggi kotak keseluruhan
        $halfW      = $pelulusanW / 2;
        $lineH6     = 5;

        $this->checkPageBreak($pelulusanH + 3);
        $yP = $this->GetY();

        // Kotak border luar
        $this->Rect($margin, $yP, $pelulusanW, $pelulusanH);

        // Baris 1: Pelulusan akhir...
        $this->SetFont('Arial', '', 8);
        $this->SetXY($margin + 3, $yP + 3);
        $this->Cell($pelulusanW - 6, $lineH6,
            'Pelulusan akhir dari produk jadi no batch.......................tanggal...............................',
            0, 1, 'L');

        // Baris 2: Catatan
        $this->SetX($margin + 3);
        $this->Cell($pelulusanW - 6, $lineH6,
            'Catatan:.................................................................................................',
            0, 1, 'L');

        // Spasi
        $this->Ln(4);

        // 2 kolom: Pemeriksaan Proses Pengemasan | Peninjauan Catatan Pengolahan Batch
        $yCols = $this->GetY();
        $this->SetFont('Arial', '', 8);

        // Kiri
        $this->SetXY($margin + 3, $yCols);
        $this->Cell($halfW - 3, $lineH6, 'Pemeriksaan', 0, 1, 'L');
        $this->SetX($margin + 3);
        $this->Cell($halfW - 3, $lineH6, 'Proses Pengemasan', 0, 0, 'L');

        // Kanan
        $this->SetXY($margin + $halfW + 3, $yCols);
        $this->Cell($halfW - 6, $lineH6, 'Peninjauan Catatan', 0, 1, 'L');
        $this->SetXY($margin + $halfW + 3, $yCols + $lineH6);
        $this->Cell($halfW - 6, $lineH6, 'Pengolahan Batch', 0, 0, 'L');

        // Spasi area tanda tangan
        $this->Ln(14);

        // 2 kolom: Ka. Quality Control / Tanggal | Ka. Bagian Produksi / Tanggal
        $ySign6 = $this->GetY();
        $this->SetFont('Arial', 'B', 8);

        // Kiri
        $this->SetXY($margin + 3, $ySign6);
        $this->Cell($halfW - 3, $lineH6, 'Ka. Quality Control', 0, 1, 'L');
        $this->SetFont('Arial', '', 8);
        $this->SetX($margin + 3);
        $this->Cell($halfW - 3, $lineH6, 'Tanggal:', 0, 0, 'L');

        // Kanan
        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($margin + $halfW + 3, $ySign6);
        $this->Cell($halfW - 6, $lineH6, 'Ka. Bagian Produksi', 0, 1, 'L');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($margin + $halfW + 3, $ySign6 + $lineH6);
        $this->Cell($halfW - 6, $lineH6, 'Tanggal:', 0, 0, 'L');

        $this->SetY($yP + $pelulusanH);
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.3);
    }

    protected function checkPageBreak($h)
    {
        if ($this->GetY() > $this->pageH - $this->bMargin - $h) {
            $this->AddPage('P', 'A4');
        }
    }
}
