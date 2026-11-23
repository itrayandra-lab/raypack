<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;
use App\Helpers\QuantityFormatter;

class CatatanPengolahanBatchFpdfV2 extends Fpdf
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
        return 'CATATAN-PENGOLAHAN-BATCH-' . date('dmy') . '.pdf';
    }

    protected function fmt($v): string
    {
        return QuantityFormatter::formatGoogleSheet($v);
    }

    protected function fmtRevs($revs): string
    {
        return trim(preg_replace('/\s*rpm$/i', '', (string) ($revs ?? '')));
    }

    protected function fmtAngle($angle): string
    {
        return trim(preg_replace('/%+$/', '', (string) ($angle ?? '')));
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

    /**
     * Hitung jumlah baris MultiCell dengan memperhatikan newline eksplisit
     * dan pembungkusan kata per segmen baris.
     */
    protected function countWrappedLines($text, float $width): int
    {
        $text = str_replace(["\r\n", "\r"], "\n", (string) ($text ?? ''));
        if ($text === '') return 1;

        $total = 0;
        foreach (explode("\n", $text) as $segment) {
            $words = preg_split('/\s+/', trim($segment)) ?: [];
            if (!$words) {
                $total++;
                continue;
            }

            $current = '';
            $segmentLines = 1;
            foreach ($words as $word) {
                $candidate = $current === '' ? $word : $current . ' ' . $word;
                if ($this->GetStringWidth($candidate) <= $width) {
                    $current = $candidate;
                } else {
                    $segmentLines++;
                    $current = $word;
                }
            }
            $total += $segmentLines;
        }

        return max(1, $total);
    }

    protected function drawProcedureTableHeader(array $cols)
    {
        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(230, 230, 230);
        $this->SetX($this->margin);

        $headers = ['No.', 'Prosedur Pengolahan', 'Hasil', 'Paraf Operator', 'Paraf QC'];
        foreach ($headers as $j => $label) {
            $this->Cell($cols[$j], 9, $label, 1, 0, 'C', true);
        }
        $this->Ln();

        $this->SetFillColor(255, 255, 255);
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
        $this->Cell($cW * 2, 5, 'Catatan Pengolahan Batch', 0, 0, 'C');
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

    protected function drawProductInfoTable()
    {
        $item = $this->item;
        $m = $this->margin;

        $productName = $item?->production?->product?->name ?? '';
        $brandName = mb_strtoupper($item?->production?->product?->brand?->brand_name ?? '');
        $displayProductName = $brandName ? "{$brandName} {$productName}" : $productName;
        $batchNo = $item?->batch_no ?? '';
        $batchSizeVal = $item?->production?->total_production ?: ($item->qty ?: 0);
        $batchSize = $batchSizeVal ? $this->fmt($batchSizeVal) : '';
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
        $colP = [12, 60, 16, 19, 23, 24, 20, 20];

        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(230, 230, 230);
        $headerY = $this->GetY();
        $headerH = 7;
        $xH = $m;
        $this->Rect($xH, $headerY, $colP[0], $headerH, 'FD');
        $this->SetXY($xH, $headerY + 0.8);
        $this->Cell($colP[0], 3, 'Kode', 0, 0, 'C');
        $this->SetXY($xH, $headerY + 3.6);
        $this->Cell($colP[0], 3, 'Produk', 0, 0, 'C');
        $xH += $colP[0];
        $pHeaders = [1 => 'Nama produk', 2 => 'No. Batch'];
        foreach ($pHeaders as $j => $ph) {
            $this->Rect($xH, $headerY, $colP[$j], $headerH, 'FD');
            $this->SetXY($xH, $headerY + ($headerH - 5) / 2);
            $this->Cell($colP[$j], 5, $ph, 0, 0, 'C');
            $xH += $colP[$j];
        }
        $this->Rect($xH, $headerY, $colP[3], $headerH, 'FD');
        $this->SetXY($xH, $headerY + 0.8);
        $this->Cell($colP[3], 3, 'Besar Batch', 0, 0, 'C');
        $this->SetXY($xH, $headerY + 3.6);
        $this->Cell($colP[3], 3, '(gr)', 0, 0, 'C');
        $xH += $colP[3];
        $this->Rect($xH, $headerY, $colP[4], $headerH, 'FD');
        $this->SetXY($xH, $headerY + 0.8);
        $this->Cell($colP[4], 3, 'Bentuk', 0, 0, 'C');
        $this->SetXY($xH, $headerY + 3.6);
        $this->Cell($colP[4], 3, 'sediaan', 0, 0, 'C');
        $xH += $colP[4];
        $this->Rect($xH, $headerY, $colP[5], $headerH, 'FD');
        $this->SetXY($xH, $headerY + ($headerH - 5) / 2);
        $this->Cell($colP[5], 5, 'Kemasan', 0, 0, 'C');
        $xH += $colP[5];
        $mergedW = $colP[6] + $colP[7];
        $this->Rect($xH, $headerY, $mergedW, $headerH, 'FD');
        $this->SetXY($xH, $headerY + ($headerH - 5) / 2);
        $this->Cell($mergedW, 5, 'Tgl pengolahan', 0, 0, 'C');
        $this->SetY($headerY + $headerH);
        $this->SetX($m);

        $this->SetFont('Arial', '', 7);
        $nameW = $colP[1] - 2;
        $nbLines = $this->countLines($displayProductName, $nameW);
        $formW = $colP[4] - 2;
        $formLines = $this->countLines($formType, $formW);
        $dataH = max(7, max($nbLines, $formLines) * 2.5 + 2);

        $x0 = $m;
        $y0 = $this->GetY();
        $pData = [$productSku, $displayProductName, $batchNo, $batchSize, $formType, $packaging, 'Mulai: ..........', 'Selesai: ..........'];

        foreach ($pData as $j => $pd) {
            $w = $colP[$j];
            if ($j === 1 || $j === 4) {
                $cellW = $j === 1 ? $nameW : $formW;
                $lines = $j === 1 ? $nbLines : $formLines;
                $this->Rect($x0, $y0, $w, $dataH);
                $this->SetXY($x0 + 1, $y0 + ($dataH - $lines * 2.5) / 2);
                $this->MultiCell($cellW, 2.5, $pd, 0, 'L');
            } else {
                $a = in_array($j, [0, 2, 3]) ? 'C' : 'L';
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
        $prod = $item?->production;

        // Collect ALL reserves from ALL checks (merged batches may have multiple checks)
        $allCheckIds = collect();
        if ($prod?->check_id) $allCheckIds->push($prod->check_id);
        $prod->poItems->each(fn($pi) => $allCheckIds->push($pi->check_id));
        $allCheckIds = $allCheckIds->filter()->unique()->values()->toArray();

        $reserves = \App\Models\StockReserve::whereIn('ppic_material_check_id', $allCheckIds)
            ->where('status', '!=', 'Cancelled')
            ->with('stock.ingredientTechnical.ingredientMaster', 'stock.uom')
            ->get();
        $reservesByIng = $reserves->groupBy('stock.ingredientTechnical.ingredient_master_id');

        $formulaDetails = $formula?->details ?? collect();

        // Jumlah ditimbang dari t_penimbangan_item, keyed by stock_id
        $weighedByStock = \App\Models\PenimbanganItem::where('production_item_id', $item->id)
            ->whereNotNull('stock_id')
            ->where('qty_actual', '>', 0)
            ->pluck('qty_actual', 'stock_id');

        $detailBatchRows = [];
        foreach ($formulaDetails as $fd) {
            $ingId = $fd->ingredient_master_id;
            $ingReserves = $reservesByIng->get($ingId, collect());
            
            // Gabungkan semua batch jadi 1 baris, jumlahkan qty
            $totalQty = $ingReserves->sum(function ($r) {
                return (float)($r->qty_number ?? 0);
            });
            
            $detailBatchRows[$fd->id] = [
                'total_qty' => $totalQty,
            ];
        }
        $procedures = $formula?->procedures ?? collect();

        $pageW = $this->pageW;
        $margin = $this->margin;
        $colW = $pageW - $margin * 2;

        $fmt = function($v) {
            return QuantityFormatter::formatGoogleSheet($v);
        };

        $clean = function ($v): string {
            $v = trim((string) ($v ?? ''));
            return preg_match('/^-+$/', $v) ? '' : $v;
        };

        $uomSymbol = 'gr';
        $batchQty = (float) ($item->qty ?? 0);
        $kgFactor = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;
        $totalProduksiGram = (float) ($item?->production?->total_production ?? 0) > 0
            ? (float) $item->production->total_production
            : ($batchQty / $kgFactor);
        $batchSize = $item ? $fmt($totalProduksiGram) . ' ' . $uomSymbol : '150000 gr';

        $this->checkPageBreak(60);

        // 1. Komposisi
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '1.  Komposisi', 0, 1, 'L');
        $this->Ln(2);

        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(230, 230, 230);
        $compCols = [10, 10, 144, 30];
        $this->SetX($margin);
        $this->Cell($compCols[0], 6, 'No.', 1, 0, 'C', true);
        $this->Cell($compCols[1], 6, 'Fase', 1, 0, 'C', true);
        $this->Cell($compCols[2], 6, 'Nama Bahan Baku', 1, 0, 'C', true);
        $this->Cell($compCols[3], 6, 'Persentase', 1, 1, 'C', true);

        $this->SetFont('Arial', '', 8);
        $i = 0;
        foreach ($formulaDetails as $fd) {
            $i++;
            $this->checkPageBreak(20);
            $this->SetX($margin);
            $this->Cell($compCols[0], 5, $i, 1, 0, 'C');
            $this->Cell($compCols[1], 5, $fd->phase ?? '-', 1, 0, 'C');
            $this->Cell($compCols[2], 5, ' ' . ($fd->ingredientMaster?->name ?? $fd->ingredient_master_id), 1, 0, 'L');
            $this->Cell($compCols[3], 5, $fmt($fd->percentage) . '%', 1, 1, 'C');
        }

        $this->Ln(4);

        // 2. Spesifikasi
        $this->checkPageBreak(60);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '2.  Spesifikasi', 0, 1, 'L');
        $this->Ln(2);

        $this->SetFont('Arial', '', 8);
        $specRotor = $clean($spec?->viscosity_standard_rotor);
        $specRevs = $clean($spec?->revs_standard);
        $specRotorRevs = implode(', ', array_filter([$specRotor, $specRevs], fn ($x) => $x !== ''));

        $specItems = [
            ['Bentuk', $clean($spec?->form_types)],
            ['Warna', $clean($spec?->color)],
            ['Homogenitas', $clean($spec?->homogeneity)],
            ['Viscosity', $clean($spec?->range_standard)],
            ['pH', $clean($spec?->ph_standard)],
            ['Berat jenis (g/mL)', $clean($spec?->density_standard)],
            ['Rotor visco/rpm', $specRotorRevs],
            ['Torq/Angle', $clean($spec?->angle_standard)],
            ['Bau', $clean($spec?->odor)],
        ];

        $specCols = [60, 80];
        foreach ($specItems as $si) {
            $this->checkPageBreak(10);
            $this->SetX($margin);
            $this->Cell($specCols[0], 5, $si[0], 1, 0, 'L');
            $this->Cell($specCols[1], 5, ' ' . $si[1], 1, 1, 'L');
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

        $timbangCols = [7, 7, 89, 25, 20, 20, 13, 13];
        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(230, 230, 230);
        $headerY = $this->GetY();
        $headerH = 8;

        // Gambar semua border header sekaligus dengan Rect (fill + border)
        $xCurr = $margin;
        foreach ($timbangCols as $cw) {
            $this->Rect($xCurr, $headerY, $cw, $headerH, 'FD');
            $xCurr += $cw;
        }

        // Tulis teks per kolom
        $xCurr = $margin;

        // Kolom 0: No.
        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[0], 5, 'No.', 0, 0, 'C');
        $xCurr += $timbangCols[0];

        // Kolom 1: Fase
        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[1], 5, 'Fase', 0, 0, 'C');
        $xCurr += $timbangCols[1];

        // Kolom 2: Nama Bahan Baku
        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[2], 5, 'Nama Bahan Baku', 0, 0, 'C');
        $xCurr += $timbangCols[2];

        // Kolom 3: No. Batch
        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[3], 5, 'No. Batch', 0, 0, 'C');
        $xCurr += $timbangCols[3];

        // Kolom 4: Jumlah / Dibutuhkan (gr) — 2 baris teks
        $this->SetXY($xCurr, $headerY + 1);
        $this->Cell($timbangCols[4], 3, 'Jumlah', 0, 0, 'C');
        $this->SetXY($xCurr, $headerY + 4);
        $this->Cell($timbangCols[4], 3, 'Dibutuhkan (gr)', 0, 0, 'C');
        $xCurr += $timbangCols[4];

        // Kolom 5: Jumlah / Ditimbang — 2 baris teks
        $this->SetXY($xCurr, $headerY + 1);
        $this->Cell($timbangCols[5], 3, 'Jumlah', 0, 0, 'C');
        $this->SetXY($xCurr, $headerY + 4);
        $this->Cell($timbangCols[5], 3, 'Ditimbang', 0, 0, 'C');
        $xCurr += $timbangCols[5];

        // Kolom 6: Paraf / Operator — 2 baris teks
        $this->SetXY($xCurr, $headerY + 1);
        $this->Cell($timbangCols[6], 3, 'Paraf', 0, 0, 'C');
        $this->SetXY($xCurr, $headerY + 4);
        $this->Cell($timbangCols[6], 3, 'Operator', 0, 0, 'C');
        $xCurr += $timbangCols[6];

        // Kolom 7: Paraf / QC — 2 baris teks
        $this->SetXY($xCurr, $headerY + 1);
        $this->Cell($timbangCols[7], 3, 'Paraf', 0, 0, 'C');
        $this->SetXY($xCurr, $headerY + 4);
        $this->Cell($timbangCols[7], 3, 'QC', 0, 0, 'C');

        $this->SetY($headerY + $headerH);

        $rh = 7;

        $this->SetFont('Arial', '', 7);
        $i = 0;
        foreach ($formulaDetails as $fd) {
            $i++;
            $batchData = $detailBatchRows[$fd->id] ?? ['total_qty' => 0];

            $ingName = ' ' . ($fd->ingredientMaster?->name ?? '-');
            $nameW = $timbangCols[2] - 2;
            $nbLines = max(1, ceil($this->GetStringWidth($ingName) / $nameW));
            $rowH = max($rh, $nbLines * 2.5 + 1);

            $this->checkPageBreak($rowH + 3);
            $yStart = $this->GetY();

            $xCurr = $margin;
            
            // No.
            $this->Rect($xCurr, $yStart, $timbangCols[0], $rowH);
            $this->SetXY($xCurr, $yStart + ($rowH - 5) / 2);
            $this->Cell($timbangCols[0], 5, $i, 0, 0, 'C');
            $xCurr += $timbangCols[0];
            
            // Fase
            $this->Rect($xCurr, $yStart, $timbangCols[1], $rowH);
            $this->SetXY($xCurr, $yStart + ($rowH - 5) / 2);
            $this->Cell($timbangCols[1], 5, $fd->phase ?? '-', 0, 0, 'C');
            $xCurr += $timbangCols[1];
            
            // Nama Bahan Baku (wrap, vertically centered)
            $this->Rect($xCurr, $yStart, $timbangCols[2], $rowH);
            $this->SetXY($xCurr + 1, $yStart + ($rowH - $nbLines * 2.5) / 2);
            $this->MultiCell($nameW, 2.5, $ingName, 0, 'L');
            $xCurr += $timbangCols[2];

            // No. Batch — kosong
            $this->Rect($xCurr, $yStart, $timbangCols[3], $rowH);
            $xCurr += $timbangCols[3];

            // Dibutuhkan (gr) — hitung dari percentage × totalProduksiGram (sama seperti PenimbangBatchFpdf)
            $qtyVal = $fmt(((float)$fd->percentage / 100) * $totalProduksiGram);
            $this->Rect($xCurr, $yStart, $timbangCols[4], $rowH);
            $this->SetXY($xCurr, $yStart + ($rowH - 5) / 2);
            $this->Cell($timbangCols[4], 5, $qtyVal, 0, 0, 'C');
            $xCurr += $timbangCols[4];

            // Jml Ditimbang — kosong
            $this->Rect($xCurr, $yStart, $timbangCols[5], $rowH);
            $xCurr += $timbangCols[5];

            // Paraf Operator
            $this->Rect($xCurr, $yStart, $timbangCols[6], $rowH);
            $xCurr += $timbangCols[6];

            // Paraf QC
            $this->Rect($xCurr, $yStart, $timbangCols[7], $rowH);

            $this->SetY($yStart + $rowH);
        }

        // 5. Prosedur Pengolahan
        $this->checkPageBreak(54);
        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '5.  Prosedur Pengolahan', 0, 1, 'L');
        $this->Ln(2);

        // Kolom prosedur diperlebar dan tinggi baris dihitung per baris teks
        // (termasuk newline eksplisit) agar tidak bertabrakan dengan baris berikutnya.
        $procCols = [7, 126, 21, 20, 20];
        $procLineH = 4.5;
        $procPadY = 1.6;
        $this->drawProcedureTableHeader($procCols);

        $this->SetFont('Arial', '', 7);
        foreach ($procedures as $proc) {
            $descCellW = $procCols[1] - 2; // padding kiri/kanan 1 mm
            $descTextW = $descCellW - 2;   // cMargin bawaan MultiCell
            $nbLines = $this->countWrappedLines($proc->description, $descTextW);
            $rowH = max(14, $nbLines * $procLineH + $procPadY * 2 + 1);

            $yBefore = $this->GetY();
            $this->checkPageBreak($rowH + 6);
            if ($this->GetY() < $yBefore - 0.1) {
                $this->drawProcedureTableHeader($procCols);
                $this->SetFont('Arial', '', 7);
            }

            $y0 = $this->GetY();
            $x0 = $margin;

            // No.
            $this->SetXY($x0, $y0);
            $this->Cell($procCols[0], $rowH, $proc->step_no, 1, 0, 'C');

            // Prosedur: border digambar setelah teks supaya mengikuti tinggi konten.
            $xDesc = $x0 + $procCols[0];
            $this->SetXY($xDesc + 1, $y0 + $procPadY);
            $this->MultiCell($descCellW, $procLineH, $proc->description, 0, 'L');
            $this->Rect($xDesc, $y0, $procCols[1], $rowH);

            // Hasil (T=, t=, v=) — rata tengah secara vertikal.
            $xHasil = $xDesc + $procCols[1];
            $hasilLineH = 3.4;
            $hasilH = 3 * $hasilLineH;
            $this->Rect($xHasil, $y0, $procCols[2], $rowH);
            $this->SetXY($xHasil + 2, $y0 + max($procPadY, ($rowH - $hasilH) / 2));
            $this->MultiCell($procCols[2] - 4, $hasilLineH, "T=\nt=\nv=", 0, 'L');

            // Paraf Operator & QC
            $this->Rect($xHasil + $procCols[2], $y0, $procCols[3], $rowH);
            $this->Rect($xHasil + $procCols[2] + $procCols[3], $y0, $procCols[4], $rowH);

            $this->SetY($y0 + $rowH);
            $this->SetX($margin);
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

        $rotor = $clean($spec?->viscosity_standard_rotor);
        $revs  = $clean($spec?->revs_standard);
        $rotorRevs = implode(', ', array_filter([$rotor, $revs], fn ($x) => $x !== ''));

        $specData = [
            ['Bentuk', $clean($spec?->form_types)],
            ['Warna', $clean($spec?->color)],
            ['Homogenitas', $clean($spec?->homogeneity)],
            ['Viscosity', $clean($spec?->range_standard)],
            ['pH', $clean($spec?->ph_standard)],
            ['Berat jenis (g/mL)', $clean($spec?->density_standard)],
            ['Rotor visco/rpm', $rotorRevs],
            ['Torq/Angle', $clean($spec?->angle_standard)],
            ['Bau', $clean($spec?->odor)],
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

        // Baris Kesimpulan — masih dalam tabel mutu
        // No(kosong) | Pengecekan("Kesimpulan") | Standar(kosong) | Hasil(☐ Diluluskan) | Ket(☐ Ditolak)
        $this->checkPageBreak(16);
        $rowKesH = 8;
        $boxSize = 4;

        $yKes = $this->GetY();

        // Kolom No — kosong
        $this->Rect($margin, $yKes, $mutuCols[0], $rowKesH);

        // Kolom Pengecekan — "Kesimpulan"
        $xPck = $margin + $mutuCols[0];
        $this->Rect($xPck, $yKes, $mutuCols[1], $rowKesH);
        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($xPck + 1, $yKes + ($rowKesH - 5) / 2);
        $this->Cell($mutuCols[1] - 2, 5, 'Kesimpulan', 0, 0, 'L');

        // Kolom Standar — "Hasil"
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
        $this->Cell($mutuCols[1] - 2, 4, '- Diluluskan, diserahkan ke gudang ruahan.', 0, 0, 'L');

        // Kolom Standar — "Penyerahan ke gudang ruahan"
        $xStd = $xPck + $mutuCols[1];
        $this->Rect($xStd, $yPenyerahan, $mutuCols[2], $rowPenyerahanH);
        $this->SetFont('Arial', '', 8);
        $this->SetXY($xStd + 1, $yPenyerahan + ($rowPenyerahanH - 5) / 2);
        $this->Cell($mutuCols[2] - 2, 5, 'Penyerahan ke gudang ruahan', 0, 0, 'L');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($xStd + 1, $yPenyerahan + ($rowPenyerahanH - 5) / 2);
        $this->Cell($mutuCols[2] - 2, 5, 'Penyerahan ke gudang ruahan', 0, 0, 'L');

        // Kolom Hasil — kosong
        $xHasil = $xStd + $mutuCols[2];
        $this->Rect($xHasil, $yPenyerahan, $mutuCols[3], $rowPenyerahanH);

        // Kolom Ket — kosong
        $xKet = $xHasil + $mutuCols[3];
        $this->Rect($xKet, $yPenyerahan, $mutuCols[4], $rowPenyerahanH);

        $this->SetY($yPenyerahan + $rowPenyerahanH);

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
        $splitW = 60;

        $this->SetX($m);
        $this->Cell($rekonCols[0], 6, 'Hasil teoritis : ' . $batchSize, 1, 0, 'L');
        $this->SetX($m + $rekonCols[0] + $rekonCols[1] + $rekonCols[2]);
        $this->Ln();

        $this->SetX($m);
        $this->Cell($splitW, 6, 'Hasil nyata   : ................ gr', 1, 0, 'L');
        $this->Cell($rekonCols[0] - $splitW, 6, '..............', 1, 0, 'C');
        $this->SetX($m + $rekonCols[0] + $rekonCols[1] + $rekonCols[2]);
        $this->Ln();

        $this->SetX($m);
        $this->Cell($rekonCols[0], 6, 'Batas Hasil   : 100-90%', 1, 0, 'L');
        $this->SetX($m + $rekonCols[0] + $rekonCols[1] + $rekonCols[2]);
        $this->Ln();

        $this->Rect($m + $rekonCols[0], $dataY, $rekonCols[1], 18);
        $this->Rect($m + $rekonCols[0] + $rekonCols[1], $dataY, $rekonCols[2], 18);

        // Row: instruction + signatures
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
