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
        return 'Catatan_Pengemasan_Batch_' . date('Ymd') . '.pdf';
    }

    protected function drawKopTable()
    {
        $kop = $this->kop;
        $item = $this->item;

        $kopNumber = $kop->number ?? 'Lamp.PD.144.1.R3';
        $kopEffectiveDate = $kop ? \Carbon\Carbon::parse($kop->effective_date)->locale('id')->isoFormat('D MMMM YYYY') : '10 Oktober 2024';
        $kopPreparedBy = $kop->preparedBy?->name ?? '-';
        $kopReviewedBy = $kop->reviewedBy?->name ?? '-';
        $kopApprovedBy = $kop->approvedBy?->name ?? '-';
        $kopReplacesNumber = $kop->replaces->number ?? 'Lamp.PD.144.1.R2';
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
        $brandName = $item?->production?->product?->brand?->brand_name ?? '';
        $displayProductName = $brandName ? "{$brandName} {$productName}" : $productName;
        $batchNo = $item?->batch_no ?? '';
        $batchSize = $item ? $item->qty . ' gr' : '';
        $formType = $item?->production?->formula?->specification?->form_types ?? '';
        $packaging = $item?->production?->formula?->specification?->packagingType?->package_name ?? '';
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
        $nbLines = max(1, ceil($this->GetStringWidth($displayProductName) / $nameW));
        $dataH = max(7, $nbLines * 2.5 + 1);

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
        $batchSize = $item ? $item->qty . ' gr' : '150000 gr';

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
        $this->Rect($x0, $y0, $pkgCols[0], 14);
        $this->SetXY($x0, $y0 + 4);
        $this->Cell($pkgCols[0], 5, 'Kode', 0, 0, 'C');
        $this->SetXY($x0, $y0 + 9);
        $this->Cell($pkgCols[0], 5, 'bahan', 0, 0, 'C');

        // "Nama bahan pengemas" rowspan-2 (h=14)
        $x1 = $x0 + $pkgCols[0];
        $this->Rect($x1, $y0, $pkgCols[1], 14);
        $this->SetXY($x1, $y0 + 2);
        $this->Cell($pkgCols[1], 4, 'Nama bahan', 0, 0, 'C');
        $this->SetXY($x1, $y0 + 6);
        $this->Cell($pkgCols[1], 4, 'pengemas', 0, 0, 'C');

        // "Jumlah" colspan-2 (DiButuhkan+DiTerima)
        $x2 = $x1 + $pkgCols[1];
        $jumlah1W = $pkgCols[2] + $pkgCols[3];
        $this->Rect($x2, $y0, $jumlah1W, 7);
        $this->SetFont('Arial', 'B', 7);
        $this->SetXY($x2, $y0 + 1);
        $this->Cell($jumlah1W, 5, 'Jumlah', 0, 0, 'C');

        // "Jumlah" colspan-3 (DiTolak+DiPakai+DiKembalikan)
        $x3 = $x2 + $jumlah1W;
        $jumlah2W = $pkgCols[4] + $pkgCols[5] + $pkgCols[6];
        $this->Rect($x3, $y0, $jumlah2W, 7);
        $this->SetXY($x3, $y0 + 1);
        $this->Cell($jumlah2W, 5, 'Jumlah', 0, 0, 'C');

        // "Paraf" colspan-2
        $x4 = $x3 + $jumlah2W;
        $parafW = $pkgCols[7] + $pkgCols[8];
        $this->Rect($x4, $y0, $parafW, 7);
        $this->SetXY($x4, $y0 + 1);
        $this->Cell($parafW, 5, 'Paraf', 0, 0, 'C');

        // --- Header Row 2 ---
        $y1 = $y0 + 7;
        $this->SetFont('Arial', 'B', 6);

        // Di butuhkan
        $this->Rect($x2, $y1, $pkgCols[2], 7);
        $this->SetXY($x2, $y1 + 1);
        $this->SetTextColor(255, 0, 0);
        $this->Cell($pkgCols[2], 5, 'Di butuhkan', 0, 0, 'C');

        // Di terima
        $this->SetTextColor(0, 0, 0);
        $this->Rect($x2 + $pkgCols[2], $y1, $pkgCols[3], 7);
        $this->SetXY($x2 + $pkgCols[2], $y1 + 1);
        $this->Cell($pkgCols[3], 5, 'Di terima', 0, 0, 'C');

        // Di tolak
        $this->Rect($x3, $y1, $pkgCols[4], 7);
        $this->SetXY($x3, $y1 + 1);
        $this->Cell($pkgCols[4], 5, 'Di tolak', 0, 0, 'C');

        // Di pakai
        $this->Rect($x3 + $pkgCols[4], $y1, $pkgCols[5], 7);
        $this->SetXY($x3 + $pkgCols[4], $y1 + 1);
        $this->Cell($pkgCols[5], 5, 'Di pakai', 0, 0, 'C');

        // Di kembalikan
        $this->Rect($x3 + $pkgCols[4] + $pkgCols[5], $y1, $pkgCols[6], 7);
        $this->SetXY($x3 + $pkgCols[4] + $pkgCols[5], $y1 + 1);
        $this->SetTextColor(255, 0, 0);
        $this->Cell($pkgCols[6], 5, 'Di kembalikan', 0, 0, 'C');
        $this->SetTextColor(0, 0, 0);

        // Gudang
        $this->Rect($x4, $y1, $pkgCols[7], 7);
        $this->SetXY($x4, $y1 + 1);
        $this->Cell($pkgCols[7], 5, 'Gudang', 0, 0, 'C');

        // Produksi
        $this->Rect($x4 + $pkgCols[7], $y1, $pkgCols[8], 7);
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
                $pkgCode = $pd->stockReserve?->stock?->batch_number ?? $pd->packagingType?->id ?? '';
                $pkgName = $pd->packagingType ? \App\Models\PackagingType::formatDisplayName($pd->packagingType) : '-';
                $qtyButuhkan = $fmt($pd->qty_kebutuhan);

                // Hitung tinggi baris sesuai panjang nama
                $nameW = $pkgCols[1] - 2;
                $nameLines = max(1, ceil($this->GetStringWidth($pkgName) / $nameW));
                $rowH = max(9, $nameLines * 3 + 2);

                $this->checkPageBreak($rowH + 3);
                $yr = $this->GetY();
                $xc = $margin;

                $colData = [
                    $pkgCode,    // Kode bahan
                    $pkgName,    // Nama bahan pengemas
                    $qtyButuhkan, // Di butuhkan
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
        $prosedurCols = [8, 80, 30, 22, 22];
        $prosedurW = array_sum($prosedurCols);
        $prosedurHeader = ['No', 'Cara Kerja', 'Hasil', 'Paraf Operator', 'Paraf QC'];

        $this->SetFillColor(230, 230, 230);
        $x0 = $margin;
        $y0 = $this->GetY();
        $xc = $x0;
        foreach ($prosedurCols as $i => $cw) {
            $this->Rect($xc, $y0, $cw, $fillH);
            $this->SetXY($xc, $y0 + 1);
            $this->Cell($cw, 4, $prosedurHeader[$i], 0, 0, 'C');
            $xc += $cw;
        }
        $this->SetY($y0 + $fillH);
        $this->SetFont('Arial', '', 7);

        $steps = [
            ['Lakukan "Line Clearance" sebelum memulai pengisian'],
            ['Periksa kondisi bahan pengemas'],
            ['Periksa kesiapan peralatan kemas'],
            ['Periksa kesiapan produk ruahan'],
            ['Mengisi dengan mesin filling/alat filling dan ditimbang'],
            ["Mengecek Keseragaman Bobot \nTriplo tiap waktu.\nRata-rata : rA + rT + rAk\n                     3\nAwal    :\n    rA =\nTengah :\n    rT =\nAkhir    :\n    rAk =\nRata-rata :"],
            ['Menutup Pot/botol/tube/kemasan lain yang sudah diisi dengan tutup.'],
            ["Bila pengisian sudah selesai hitung:\n\nJumlah produk yang diperoleh\nJumlah bahan pengemas primer yang dipakai\nJumlah bahan pengemas primer yang rusak\nBerat rata-rata produk jadi (keseragaman bobot)\nProduk ruahan yang tersisa"],
            ['Kembalikan sisa bahan pengemas primer yang belum terpakai ke gudang bahan pengemas dengan menggunakan surat pengembalian barang'],
        ];

        foreach ($steps as $idx => $step) {
            $text = $step[0];
            $lines = max(1, substr_count($text, "\n") + 1, ceil($this->GetStringWidth($text) / ($prosedurCols[1] - 2)));
            $rowH = max($fillH, $lines * 3 + 1);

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
            $this->SetXY($xc + 1, $yr + 1);
            $this->MultiCell($prosedurCols[1] - 2, 3, $text, 0, 'L');
            $xc += $prosedurCols[1];

            // Hasil
            $this->Rect($xc, $yr, $prosedurCols[2], $rowH);
            $xc += $prosedurCols[2];

            // Paraf Operator
            $this->Rect($xc, $yr, $prosedurCols[3], $rowH);
            $xc += $prosedurCols[3];

            // Paraf QC
            $this->Rect($xc, $yr, $prosedurCols[4], $rowH);

            $this->SetY($yr + $rowH);
        }

        $this->Ln(4);

        // 3. Peralatan
        $this->checkPageBreak(20);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '3.  Peralatan', 0, 1, 'L');
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 5, '1. Wadah Stainless', 0, 1, 'L');
        $this->Cell(0, 5, '2. Spatula', 0, 1, 'L');
        $this->Cell(0, 5, '3. Mesin Homogenizer', 0, 1, 'L');
        $this->Ln(4);

        // 4. Penimbangan
        $this->checkPageBreak(30);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '4.  Penimbangan', 0, 1, 'L');
        $this->Ln(2);

        $timbangCols = [7, 7, 65, 25, 20, 20, 24, 13, 13];
        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(230, 230, 230);
        $headerY = $this->GetY();
        $headerH = 8;

        $xCurr = $margin;
        foreach ($timbangCols as $cw) {
            $this->Rect($xCurr, $headerY, $cw, $headerH, 'FD');
            $xCurr += $cw;
        }

        $xCurr = $margin;

        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[0], 5, 'No.', 0, 0, 'C');
        $xCurr += $timbangCols[0];

        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[1], 5, 'Fase', 0, 0, 'C');
        $xCurr += $timbangCols[1];

        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[2], 5, 'Nama Bahan Baku', 0, 0, 'C');
        $xCurr += $timbangCols[2];

        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[3], 5, 'No. Batch', 0, 0, 'C');
        $xCurr += $timbangCols[3];

        $this->SetXY($xCurr, $headerY + 1);
        $this->Cell($timbangCols[4], 3, 'Jumlah', 0, 0, 'C');
        $this->SetXY($xCurr, $headerY + 4);
        $this->Cell($timbangCols[4], 3, 'Dibutuhkan (gr)', 0, 0, 'C');
        $xCurr += $timbangCols[4];

        $this->SetXY($xCurr, $headerY + 1);
        $this->Cell($timbangCols[5], 3, 'Jumlah', 0, 0, 'C');
        $this->SetXY($xCurr, $headerY + 4);
        $this->Cell($timbangCols[5], 3, 'Ditimbang', 0, 0, 'C');
        $xCurr += $timbangCols[5];

        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[6], 5, 'Keterangan', 0, 0, 'C');
        $xCurr += $timbangCols[6];

        $this->SetXY($xCurr, $headerY + 1);
        $this->Cell($timbangCols[7], 3, 'Paraf', 0, 0, 'C');
        $this->SetXY($xCurr, $headerY + 4);
        $this->Cell($timbangCols[7], 3, 'Operator', 0, 0, 'C');
        $xCurr += $timbangCols[7];

        $this->SetXY($xCurr, $headerY + 1);
        $this->Cell($timbangCols[8], 3, 'Paraf', 0, 0, 'C');
        $this->SetXY($xCurr, $headerY + 4);
        $this->Cell($timbangCols[8], 3, 'QC', 0, 0, 'C');

        $this->SetY($headerY + $headerH);

        $rh = 7;

        $this->SetFont('Arial', '', 7);
        $i = 0;
        foreach ($checkDetails as $cd) {
            $i++;
            $batchRows = $detailBatchRows[$cd->id] ?? [];
            $totalSubRows = max(1, count($batchRows));

            $ingName = ' ' . ($cd->ingredientMaster?->name ?? '-');
            $nameW = $timbangCols[2] - 2;
            $nbLines = max(1, ceil($this->GetStringWidth($ingName) / $nameW));
            $rowH = max($rh, $nbLines * 2.5 + 1);
            $totalH = $totalSubRows * $rowH;

            $this->checkPageBreak($totalH + 3);
            $yStart = $this->GetY();
            $y0 = $yStart;

            $mergeW = $timbangCols[0] + $timbangCols[1] + $timbangCols[2];
            $xCurr = $margin;
            $this->Rect($xCurr, $yStart, $timbangCols[0], $totalH);
            $this->SetXY($xCurr, $yStart + ($totalH - 5) / 2);
            $this->Cell($timbangCols[0], 5, $i, 0, 0, 'C');
            $xCurr += $timbangCols[0];
            $this->Rect($xCurr, $yStart, $timbangCols[1], $totalH);
            $this->SetXY($xCurr, $yStart + ($totalH - 5) / 2);
            $this->Cell($timbangCols[1], 5, $cd->formulaDetail?->phase ?? '-', 0, 0, 'C');
            $xCurr += $timbangCols[1];
            $this->Rect($xCurr, $yStart, $timbangCols[2], $totalH);
            $this->SetXY($xCurr + 1, $yStart + ($totalH - $nbLines * 2.5) / 2);
            $this->MultiCell($nameW, 2.5, $ingName, 0, 'L');

            for ($r = 0; $r < $totalSubRows; $r++) {
                $y0 = $yStart + $r * $rowH;
                $xCurr = $margin + $mergeW;

                $batchNo = count($batchRows) > 0 ? ($batchRows[$r]['batch_no'] ?? '') : ($cd->stockReserve?->stock?->batch_number ?? '');
                $this->Rect($xCurr, $y0, $timbangCols[3], $rowH);
                $this->SetXY($xCurr, $y0 + ($rowH - 5) / 2);
                $this->Cell($timbangCols[3], 5, $batchNo, 0, 0, 'C');
                $xCurr += $timbangCols[3];

                $qtyVal = count($batchRows) > 0 ? $fmt($batchRows[$r]['qty']) : $fmt($cd->qty_kebutuhan);
                $this->Rect($xCurr, $y0, $timbangCols[4], $rowH);
                $this->SetXY($xCurr, $y0 + ($rowH - 5) / 2);
                $this->Cell($timbangCols[4], 5, $qtyVal, 0, 0, 'C');
                $xCurr += $timbangCols[4];

                $this->Rect($xCurr, $y0, $timbangCols[5], $rowH);
                $xCurr += $timbangCols[5];

                $this->Rect($xCurr, $y0, $timbangCols[6], $rowH);
                $xCurr += $timbangCols[6];

                $this->Rect($xCurr, $y0, $timbangCols[7], $rowH);
                $xCurr += $timbangCols[7];

                $this->Rect($xCurr, $y0, $timbangCols[8], $rowH);
            }

            $this->SetY($yStart + $totalH);
        }

        // 5. Prosedur Pengolahan
        $this->checkPageBreak(54);
        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '5.  Prosedur Pengolahan', 0, 1, 'L');
        $this->Ln(2);

        $procCols = [7, 95, 32, 30, 30];
        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(230, 230, 230);
        $this->SetX($margin);
        $pHeaders = ['No.', 'Prosedur Pengolahan', 'Hasil', 'Paraf Operator', 'Paraf QC'];
        foreach ($pHeaders as $j => $ph) {
            $this->Cell($procCols[$j], 8, $ph, 1, 0, 'C', true);
        }
        $this->Ln();

        $this->SetFont('Arial', '', 7);
        $lineH = 4;
        foreach ($procedures as $proc) {
            $descW = $procCols[1] - 2;
            $nbLines = max(1, ceil($this->GetStringWidth($proc->description) / $descW));
            $rowH = max(12, $nbLines * $lineH + 2);

            $this->checkPageBreak($rowH + 3);

            $x0 = $this->GetX();
            $y0 = $this->GetY();

            $this->Cell($procCols[0], $rowH, $proc->step_no, 1, 0, 'C');

            $xDesc = $this->GetX();
            $this->Rect($xDesc, $y0, $procCols[1], $rowH);
            $this->SetXY($xDesc + 1, $y0 + 1);
            $this->MultiCell($descW, $lineH, $proc->description, 0, 'L');

            $xHasil = $xDesc + $procCols[1];
            $this->Rect($xHasil, $y0, $procCols[2], $rowH);
            $this->SetXY($xHasil + 2, $y0 + 1);
            $this->MultiCell($procCols[2] - 4, 3, "T=\nt=\nv=", 0, 'L');

            $this->SetXY($xHasil + $procCols[2], $y0);
            $this->Cell($procCols[3], $rowH, '', 1, 0, 'C');

            $this->Cell($procCols[4], $rowH, '', 1, 1, 'C');
        }

        // 6. Pelulusan dan Pengawasan Mutu
        $this->checkPageBreak(44);
        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '6.  Pelulusan dan Pengawasan Mutu', 0, 1, 'L');
        $this->Ln(2);

        $mutuCols = [10, 58, 50, 40, 36];
        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(230, 230, 230);
        $this->SetX($margin);
        $mHeaders = ['No.', 'Pengecekan', 'Standar', 'Hasil', 'Ket'];
        foreach ($mHeaders as $j => $mh) {
            $this->Cell($mutuCols[$j], 6, $mh, 1, 0, 'C', true);
        }
        $this->Ln();

        $this->SetFont('Arial', '', 8);
        $specData = [
            ['Bentuk', $spec?->form_types ?? 'krim'],
            ['Warna', $spec?->color ?? 'putih'],
            ['Homogenitas', $spec?->homogeneity ?? 'homogen'],
            ['Viscosity', ($spec?->viscosity_standard_rotor ?? '130000-230000') . ' mPa.s'],
            ['Waktu Viscosity', $spec?->viscosity_time_standard ?? ''],
            ['pH', $spec?->ph_standard ?? '6-7'],
            ['Berat jenis (g/mL)', $spec?->density_standard ?? ''],
            ['Rotor visco/rpm', ($spec?->viscosity_standard_rotor ? $spec->viscosity_standard_rotor : 'R4') . ($spec?->revs_standard ? ', ' . $spec->revs_standard . ' rpm' : '')],
            ['Torq/Angle', $spec?->angle_standard ? '> ' . $spec->angle_standard . '%' : '>10%'],
            ['Bau', $spec?->odor ?? 'khas bb'],
        ];

        foreach ($specData as $i => $sd) {
            $this->checkPageBreak(8);
            $this->SetX($margin);
            $this->Cell($mutuCols[0], 5, $i + 1, 1, 0, 'C');
            $this->Cell($mutuCols[1], 5, ' ' . $sd[0], 1, 0, 'L');
            $this->Cell($mutuCols[2], 5, ' ' . $sd[1], 1, 0, 'L');
            $this->Cell($mutuCols[3], 5, '', 1);
            $this->Cell($mutuCols[4], 5, '', 1);
            $this->Ln();
        }

        // 7. Rekonsiliasi
        $this->checkPageBreak(44);
        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '7.  Rekonsiliasi', 0, 1, 'L');
        $this->Ln(2);

        $rekonCols = [94, 50, 50];
        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(230, 230, 230);
        $this->SetX($margin);
        $this->Cell($rekonCols[0], 6, 'Rekonsiliasi Hasil', 1, 0, 'C', true);
        $this->Cell($rekonCols[1], 6, 'Hasil', 1, 0, 'C', true);
        $this->Cell($rekonCols[2], 6, 'Ket', 1, 1, 'C', true);

        $this->SetFont('Arial', '', 8);
        $this->SetFillColor(255, 255, 255);

        $m = $margin;
        $dataY = $this->GetY();

        $this->SetX($m);
        $this->Cell($rekonCols[0], 6, 'Hasil teoritis : ' . $batchSize, 1, 0, 'L');
        $this->SetX($m + $rekonCols[0] + $rekonCols[1] + $rekonCols[2]);
        $this->Ln();

        $this->SetX($m);
        $this->Cell($rekonCols[0], 6, 'Hasil nyata : ................ gr', 1, 0, 'L');
        $this->SetX($m + $rekonCols[0] + $rekonCols[1] + $rekonCols[2]);
        $this->Ln();

        $this->SetX($m);
        $this->Cell($rekonCols[0], 6, 'Batas Hasil : 100-90%', 1, 0, 'L');
        $this->SetX($m + $rekonCols[0] + $rekonCols[1] + $rekonCols[2]);
        $this->Ln();

        $this->Rect($m + $rekonCols[0], $dataY, $rekonCols[1], 18);
        $this->Rect($m + $rekonCols[0] + $rekonCols[1], $dataY, $rekonCols[2], 18);

        $sigLineH = 4;
        $instW = $rekonCols[0] - 2;
        $instText = 'Bila hasil nyata di luar batas hasil tersebut diatas, lakukan "Penyelidikan terhadap Kegagalan"';
        $instNb = max(1, ceil($this->GetStringWidth($instText) / $instW));
        $instH = $instNb * $sigLineH + 2;

        $col2Text = "Ka. Quality Control\nTanggal :";
        $col3Text = "Ka. Bagian Produksi\nTanggal :";
        $sigH = 2 * $sigLineH + 2;

        $rowH = max($instH, $sigH);

        $this->checkPageBreak($rowH + 3);
        $x0 = $this->GetX();
        $y0 = $this->GetY();

        $this->Rect($x0, $y0, $rekonCols[0], $rowH);
        $this->SetXY($x0 + 1, $y0 + 1);
        $this->SetFont('Arial', 'I', 7);
        $this->MultiCell($instW, $sigLineH, $instText, 0, 'L');

        $this->SetXY($x0 + $rekonCols[0], $y0);
        $this->Rect($x0 + $rekonCols[0], $y0, $rekonCols[1], $rowH);
        $this->SetXY($x0 + $rekonCols[0] + 1, $y0 + ($rowH - $sigH) / 2);
        $this->SetFont('Arial', 'B', 8);
        $this->MultiCell($rekonCols[1] - 2, $sigLineH, $col2Text, 0, 'C');

        $this->SetXY($x0 + $rekonCols[0] + $rekonCols[1], $y0);
        $this->Rect($x0 + $rekonCols[0] + $rekonCols[1], $y0, $rekonCols[2], $rowH);
        $this->SetXY($x0 + $rekonCols[0] + $rekonCols[1] + 1, $y0 + ($rowH - $sigH) / 2);
        $this->SetFont('Arial', 'B', 8);
        $this->MultiCell($rekonCols[2] - 2, $sigLineH, $col3Text, 0, 'C');

        $this->SetY($y0 + $rowH);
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
