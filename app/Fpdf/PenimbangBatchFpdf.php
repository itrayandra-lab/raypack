<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Support\Collection;
use App\Helpers\QuantityFormatter;

class PenimbangBatchFpdf extends Fpdf
{
    protected $kop;
    protected $items;
    protected $preparedBySignature;
    protected $reviewedBySignature;
    protected $approvedBySignature;
    protected $margin   = 8;
    protected $pageW    = 210;
    protected $pageH    = 297;

    // layout constants
    protected $hdr = ['NO', 'NO BATCH BB', 'Fase', 'NAMA BAHAN', 'SUPPLIER', "JUMLAH\nKEBUTUHAN", 'SATUAN', 'PARAF'];
    protected $cw  = [8, 26, 10, 52, 40, 25, 13, 20];

    public function __construct($kop, $items, $preparedBySignature, $reviewedBySignature, $approvedBySignature)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->kop                  = $kop;
        $this->items                = $items;
        $this->preparedBySignature  = $preparedBySignature;
        $this->reviewedBySignature  = $reviewedBySignature;
        $this->approvedBySignature  = $approvedBySignature;
    }

    public function getFilename(): string
    {
        return 'CETAK-BATCH-' . date('dmy') . '.pdf';
    }

    public function build(): string
    {
        $this->SetMargins($this->margin, $this->margin, $this->margin);
        $this->SetAutoPageBreak(true, 15);
        $this->AliasNbPages();

        foreach ($this->items as $idx => $pi) {
            $this->AddPage('P', 'A4');
            $this->drawWatermark();
            $this->drawKopTable();
            $this->drawFormulirHeader($pi);
            $this->drawMaterialTable($pi);
            $this->Ln(4);
        }

        $this->drawSignatureSection();

        return $this->Output('S', $this->getFilename());
    }

    // ─── helpers ────────────────────────────────────────────────────────────

    protected function fmt($v): string
    {
        return QuantityFormatter::formatGoogleSheet($v);
    }

    protected function wrapText(string $text, float $maxW): array
    {
        $words = explode(' ', $text);
        $line  = '';
        $lines = [];
        foreach ($words as $w) {
            $test = $line === '' ? $w : $line . ' ' . $w;
            if ($this->GetStringWidth($test) > $maxW) {
                if ($line !== '') { $lines[] = $line; $line = $w; }
                else              { $lines[] = $w;    $line = ''; }
            } else {
                $line = $test;
            }
        }
        if ($line !== '') $lines[] = $line;
        return $lines ?: [''];
    }

    protected function drawTableHeader(): void
    {
        $m          = $this->margin;
        $cw         = $this->cw;
        $hdr        = $this->hdr;
        $hdrStartY  = $this->GetY();
        $xh         = $m;

        $this->SetFont('Arial', 'B', 7);
        $this->SetLineWidth(0.3);
        $this->SetFillColor(255, 255, 255);
        $this->SetTextColor(0, 0, 0);

        foreach ($hdr as $j => $h) {
            $this->Rect($xh, $hdrStartY, $cw[$j], 7);
            $xh += $cw[$j];
        }
        $xh = $m;
        foreach ($hdr as $j => $h) {
            if (strpos($h, "\n") !== false) {
                $lines      = explode("\n", $h);
                $totalLineH = count($lines) * 3.5;
                $startY     = $hdrStartY + (7 - $totalLineH) / 2;
                foreach ($lines as $li => $lv) {
                    $this->SetXY($xh, $startY + $li * 3.5);
                    $this->Cell($cw[$j], 3.5, $lv, 0, 0, 'C');
                }
            } else {
                $this->SetXY($xh, $hdrStartY + (7 - 4) / 2);
                $this->Cell($cw[$j], 4, $h, 0, 0, 'C');
            }
            $xh += $cw[$j];
        }
        $this->SetY($hdrStartY + 7);
    }

    protected function drawWatermark(): void
    {
        // watermark disabled
    }

    protected function drawKopTable(): void
    {
        $kop     = $this->kop;
        $m       = $this->margin;
        $totalW  = $this->pageW - $m * 2;
        $cW      = $totalW / 4;
        $x1      = $m;
        $x2      = $m + $cW;
        $x3      = $m + $cW * 2;
        $x4      = $m + $cW * 3;
        $cols    = [$x1, $x2, $x3, $x4];

        $kopNumber         = $kop->number ?? 'Lamp.PD.144.1.R3';
        $kopEffectiveDate  = $kop ? \Carbon\Carbon::parse($kop->effective_date)->locale('id')->isoFormat('D MMMM YYYY') : '10 Oktober 2024';
        $kopPreparedBy     = $kop->preparedBy?->name ?? '-';
        $kopReviewedBy     = $kop->reviewedBy?->name ?? '-';
        $kopApprovedBy     = $kop->approvedBy?->name ?? '-';
        $kopReplacesNumber = $kop->replaces->number ?? 'Lamp.PD.144.1.R2';
        $preparedBySig     = $this->preparedBySignature;
        $reviewedBySig     = $this->reviewedBySignature;
        $approvedBySig     = $this->approvedBySignature;

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.3);
        $this->SetTextColor(0, 0, 0);

        $rw = [14, 10, 10, 7, 12, 7, 7];
        $sy = $this->GetY();
        $r1y = $sy;

        // Row 1: Logo rowspan
        $this->Rect($x1, $r1y, $cW, 34);
        $lPath = public_path('assets/logo.png');
        if (file_exists($lPath)) {
            list($lW, $lH) = getimagesize($lPath);
            $imgW = 30; $imgH = $imgW * $lH / $lW;
            if ($imgH > 20) { $imgH = 20; $imgW = $imgH * $lW / $lH; }
            $imgX = $x1 + ($cW - $imgW) / 2;
            $imgY = $r1y + (34 - $imgH) / 2;
            $this->Image($lPath, $imgX, $imgY, $imgW, $imgH);
        }
        $this->Rect($x2, $r1y, $cW * 2, 24);
        $this->SetFont('Arial', 'B', 12);
        $this->SetXY($x2, $r1y + 3);
        $this->Cell($cW * 2, 6, 'LAMPIRAN', 0, 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($x2, $r1y + 10);
        $this->Cell($cW * 2, 5, 'Catatan Penimbangan Batch', 0, 0, 'C');
        $this->Rect($x4, $r1y, $cW, $rw[0]);
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x4, $r1y + 3);
        $this->Cell($cW, 6, 'Halaman ' . $this->PageNo() . ' / {nb}', 0, 0, 'C');

        // Row 2
        $r2y = $sy + 14;
        $this->Rect($x4, $r2y, $cW, $rw[1]);
        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x4 + 2, $r2y + 0.5);
        $this->Cell($cW - 4, 3, 'Nomor:', 0, 0, 'L');
        $this->SetFont('Arial', '', 8);
        $this->SetXY($x4 + 2, $r2y + 5);
        $this->Cell($cW - 4, 3, $kopNumber, 0, 0, 'L');

        // Row 3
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

        // Row 4-7: Signature rows...
        // (sama seperti di controller, disingkat untuk ringkas)
        $r4y = $sy + 34;
        $headers = ['Disusun Oleh', 'Diperiksa Oleh', 'Disetujui Oleh', 'Mengganti Nomor'];
        foreach ($headers as $i => $h) {
            $this->Rect($cols[$i], $r4y, $cW, $rw[3]);
            $this->SetFont('Arial', 'B', 9);
            $this->SetXY($cols[$i], $r4y + 1);
            $this->Cell($cW, 5, $h, 0, 0, 'C');
        }

        $r5y = $sy + 41;
        $sigNames = [$kopPreparedBy, $kopReviewedBy, $kopApprovedBy, $kopReplacesNumber];
        $sigImgs  = [$preparedBySig, $reviewedBySig, $approvedBySig, null];
        foreach ($sigImgs as $i => $sImg) {
            $this->Rect($cols[$i], $r5y, $cW, $rw[4]);
            if ($i < 3 && $sImg) {
                $sPath = \Storage::disk('public')->path(preg_replace('#^storage/#', '', $sImg));
                if (file_exists($sPath)) {
                    $imgW2 = 15; $imgH2 = 6;
                    $imgX2 = $cols[$i] + ($cW - $imgW2) / 2;
                    $this->Image($sPath, $imgX2, $r5y + 1, $imgW2, $imgH2);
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

        $r6y = $sy + 53;
        foreach ($cols as $i => $cx) {
            $this->Rect($cx, $r6y, $cW, $rw[5]);
            $this->SetFont('Arial', 'B', 9);
            $this->SetXY($cx, $r6y + 1);
            $this->Cell($cW, 5, 'Tanggal', 0, 0, 'C');
        }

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

    protected function drawFormulirHeader($pi): void
    {
        $m    = $this->margin;
        $prod = $pi->production;

        $productName        = $pi->product_name ?? '';
        $brandName          = mb_strtoupper($pi->brand_name ?? '');
        $displayProductName = $brandName ? "{$brandName} {$productName}" : $productName;
        $batchNo            = $pi->batch_no ?? '';
        $batchSizeVal       = $prod?->total_production ?: ($pi->qty ?: 0);
        $batchSize          = $batchSizeVal ? $this->fmt($batchSizeVal) . ' gr' : '';
        $formula            = $prod->formula ?? null;
        $spec               = $formula?->specification;
        $formType           = $spec?->form_types ?? '';
        $packaging          = $spec?->packagingType?->package_name ?? '';

        $this->SetY($this->GetY() + 8);
        $tw     = $this->pageW - $m * 2;
        $titleH = 12;
        $titleW = $tw * 0.7;
        $noW    = $tw * 0.3;
        $titleY = $this->GetY();

        $this->SetFont('Arial', 'B', 10);
        $this->SetLineWidth(0.3);
        $this->SetTextColor(0, 0, 0);
        $this->Rect($m, $titleY, $titleW, $titleH);
        $this->SetXY($m, $titleY + 3);
        $this->Cell($titleW, 6, 'FORMULIR PERMINTAAN BAHAN', 0, 0, 'C');

        $this->Rect($m + $titleW, $titleY, $noW, $titleH / 2);
        $this->Rect($m + $titleW, $titleY + $titleH / 2, $noW, $titleH / 2);
        $this->SetFont('Arial', '', 7);
        $this->SetXY($m + $titleW + 2, $titleY + 1);
        $this->Cell($noW - 4, 3, 'NO          :', 0, 0, 'L');
        $this->SetXY($m + $titleW + 2, $titleY + $titleH / 2 + 1);
        $this->Cell($noW - 4, 3, 'TANGGAL :', 0, 0, 'L');

        $this->SetY($titleY + $titleH);

        // Header kolom produk
        $hdrY    = $this->GetY();
        $hdrH    = 10;
        $colProd = [40, 20, 25, 25, 40, 44];
        $prodHeaders = ['Nama Produk', 'NO BATCH', "UKURAN\nBATCH (GR)", 'BENTUK SEDIAAN', 'UKURAN KEMASAN', 'TANGGAL PENYERAHAN'];

        $this->SetFont('Arial', 'B', 7);
        $xPos = $m;
        foreach ($prodHeaders as $i => $h) {
            $this->Rect($xPos, $hdrY, $colProd[$i], $hdrH);
            if (strpos($h, "\n") !== false) {
                $lines      = explode("\n", $h);
                $totalLH    = count($lines) * 3.5;
                $startY     = $hdrY + ($hdrH - $totalLH) / 2;
                foreach ($lines as $li => $lv) {
                    $this->SetXY($xPos, $startY + $li * 3.5);
                    $this->Cell($colProd[$i], 3.5, $lv, 0, 0, 'C');
                }
            } else {
                $this->SetXY($xPos, $hdrY + ($hdrH - 4) / 2);
                $this->Cell($colProd[$i], 4, $h, 0, 0, 'C');
            }
            $xPos += $colProd[$i];
        }

        // Data baris produk
        $dataY      = $hdrY + $hdrH;
        $lineH      = 3.5;
        $nameColW   = $colProd[0] - 2;
        $this->SetFont('Arial', '', 7);
        $nameLines  = $this->wrapText($displayProductName, $nameColW);
        $nbNameLines = max(1, count($nameLines));
        $dataH      = max(10, $nbNameLines * $lineH + 4);

        $xPos = $m;
        $this->Rect($xPos, $dataY, $colProd[0], $dataH);
        $lineY = $dataY + 2;
        foreach ($nameLines as $nl) {
            $this->SetXY($xPos + 1, $lineY);
            $this->Cell($nameColW, $lineH, $nl, 0, 0, 'L');
            $lineY += $lineH;
        }
        $xPos += $colProd[0];

        $this->Rect($xPos, $dataY, $colProd[1], $dataH);
        $this->SetXY($xPos, $dataY + ($dataH - 4) / 2);
        $this->Cell($colProd[1], 4, $batchNo, 0, 0, 'C');
        $xPos += $colProd[1];

        $this->Rect($xPos, $dataY, $colProd[2], $dataH);
        $this->SetXY($xPos, $dataY + ($dataH - 4) / 2);
        $this->Cell($colProd[2], 4, $batchSize, 0, 0, 'C');
        $xPos += $colProd[2];

        $this->Rect($xPos, $dataY, $colProd[3], $dataH);
        $this->SetXY($xPos, $dataY + ($dataH - 4) / 2);
        $this->Cell($colProd[3], 4, $formType, 0, 0, 'C');
        $xPos += $colProd[3];

        $this->Rect($xPos, $dataY, $colProd[4], $dataH);
        $this->SetXY($xPos, $dataY + ($dataH - 4) / 2);
        $this->Cell($colProd[4], 4, $packaging, 0, 0, 'C');
        $xPos += $colProd[4];

        $this->Rect($xPos, $dataY, $colProd[5], $dataH);

        $this->SetY($dataY + $dataH + 6);
        $this->SetTextColor(0, 0, 0);
        $this->SetFillColor(255, 255, 255);
    }

    protected function drawMaterialTable($pi): void
    {
        $m      = $this->margin;
        $cw     = $this->cw;
        $tw     = array_sum($cw);
        $prod   = $pi->production;
        $formula = $prod->formula ?? null;
        $check  = $prod?->check ?? $prod?->poItems->first()?->check;

        // Collect formula details from the primary check (same formula across checks)
        $formulaDetails = $check?->formula?->details ?? collect();

        // Collect ALL reserves from ALL checks (merged batches may have multiple checks)
        $allCheckIds = collect();
        if ($prod?->check_id) $allCheckIds->push($prod->check_id);
        $prod->poItems->each(fn($pi2) => $allCheckIds->push($pi2->check_id));
        $allCheckIds = $allCheckIds->filter()->unique()->values();

        $reserves = \App\Models\StockReserve::whereIn('ppic_material_check_id', $allCheckIds->toArray())
            ->where('status', '!=', 'Cancelled')
            ->with('stock.ingredientTechnical.ingredientMaster', 'stock.uom')
            ->get();
        $reservesByIng = $reserves->groupBy('stock.ingredientTechnical.ingredient_master_id');

        $uom       = $pi->uom_symbol ?? 'gr';
        $batchSize = (float) $pi->qty;
        $kgFactor  = in_array($uom, ['kg', 'L']) ? 1 : 0.001;
        $totalProduksiGram = (float) ($prod?->total_production ?? 0) > 0
            ? (float) $prod->total_production
            : ($batchSize / $kgFactor);

        // Build batch rows per ingredient — merge reserves with same batch_number
        $detailBatchRows = [];
        foreach ($formulaDetails as $fd) {
            $ingId = $fd->ingredient_master_id;
            $ingReserves = $reservesByIng->get($ingId, collect());
            $grouped = $ingReserves->groupBy(fn($r) => $r->stock?->batch_number ?? '-');
            $rows = $grouped->map(function ($group) {
                return [
                    'batch_no' => $group->first()->stock?->batch_number ?? '-',
                    'qty'      => (float) $group->sum(fn($r) => $r->qty_number ?? 0),
                ];
            })
                ->filter(fn($r) => $r['batch_no'] !== '-' && $r['qty'] > 0)
                ->values()
                ->toArray();
            $detailBatchRows[$fd->id] = $rows;
        }

        $unlimitedIngIds = \App\Models\IngredientsTechnical::whereIn('ingredient_master_id', $formulaDetails->pluck('ingredient_master_id'))
            ->where('is_unlimited', true)
            ->pluck('ingredient_master_id')
            ->unique()
            ->toArray();

        $this->drawTableHeader();

        if ($formulaDetails->count() === 0) {
            $this->SetFont('Arial', '', 7);
            $this->SetX($m);
            $this->Cell($tw, 5, 'Tidak ada data material', 1, 1, 'C');
            return;
        }

        $totalKebutuhan = 0;

        foreach ($formulaDetails as $d => $fd) {
            $batchRows    = $detailBatchRows[$fd->id] ?? [];
            $totalSubRows = max(1, count($batchRows));
            $namaBahan    = $fd->ingredientMaster?->name ?? '-';
            // $satuan       = $fd->formula->unit ?? $uom;
            $satuan       = 'gr';
            $fase         = $fd->phase ?? '-';
            $sup          = $fd->supplier;
            $supplierName = $sup ? trim(($sup->prefix ?? '') . ' ' . ($sup->supplier_name ?? '')) : '-';

            $qtyKebutuhanVal   = ((float) $fd->percentage / 100) * $totalProduksiGram;
            $qtyKebutuhan      = $this->fmt($qtyKebutuhanVal);
            $totalKebutuhan   += $qtyKebutuhanVal;

            $this->SetFont('Arial', '', 6.5);
            $namaW        = $cw[3] - 2;
            $suppW        = $cw[4] - 2;
            $namaWrapMain = $this->wrapText($namaBahan, $namaW);
            $suppWrapMain = $this->wrapText($supplierName, $suppW);
            $baseH        = 6;
            $maxLinesMain = max(count($namaWrapMain), count($suppWrapMain), 1);
            $rowHFirst    = max($baseH, $maxLinesMain * 3 + 2);

            $subRowHeights = [$rowHFirst];
            for ($r = 1; $r < $totalSubRows; $r++) $subRowHeights[$r] = $baseH;
            $totalIngH = array_sum($subRowHeights);

            // Page break
            if ($this->GetY() + $totalIngH > $this->pageH - 30) {
                $this->AddPage('P', 'A4');
                $this->drawKopTable();
                $this->drawFormulirHeader($pi);
                $this->drawTableHeader();
            }

            $ingStartY = $this->GetY();

            // ── Kolom yang di-merge (span semua sub-row): NO, Fase, NAMA BAHAN, SUPPLIER, JUMLAH KEBUTUHAN, SATUAN, PARAF ──

            // Col 0: NO
            $xh = $m;
            $this->Rect($xh, $ingStartY, $cw[0], $totalIngH);
            $this->SetXY($xh, $ingStartY + ($totalIngH - 4) / 2);
            $this->Cell($cw[0], 4, (string) ($d + 1), 0, 0, 'C');
            $xh += $cw[0];

            // Col 1: NO BATCH BB — di-loop per sub-row (tidak di-merge)
            $xh += $cw[1]; // reserve, gambar nanti di loop

            // Col 2: Fase — merged
            $this->Rect($xh, $ingStartY, $cw[2], $totalIngH);
            $this->SetXY($xh, $ingStartY + ($totalIngH - 4) / 2);
            $this->Cell($cw[2], 4, $fase, 0, 0, 'C');
            $xh += $cw[2];

            // Col 3: NAMA BAHAN — merged
            $this->Rect($xh, $ingStartY, $cw[3], $totalIngH);
            $lineY = $ingStartY + max(1, ($totalIngH - count($namaWrapMain) * 3) / 2);
            foreach ($namaWrapMain as $l) {
                $this->SetXY($xh + 1, $lineY);
                $this->Cell($namaW, 3, $l, 0, 0, 'L');
                $lineY += 3;
            }
            $xh += $cw[3];

            // Col 4: SUPPLIER — merged
            $this->Rect($xh, $ingStartY, $cw[4], $totalIngH);
            $lineY = $ingStartY + max(1, ($totalIngH - count($suppWrapMain) * 3) / 2);
            foreach ($suppWrapMain as $l) {
                $this->SetXY($xh + 1, $lineY);
                $this->Cell($suppW, 3, $l, 0, 0, 'L');
                $lineY += 3;
            }
            $xh += $cw[4];

            // Col 5: JUMLAH KEBUTUHAN — merged
            $this->Rect($xh, $ingStartY, $cw[5], $totalIngH);
            $this->SetXY($xh, $ingStartY + ($totalIngH - 4) / 2);
            $this->Cell($cw[5], 4, $qtyKebutuhan, 0, 0, 'C');
            $xh += $cw[5];

            // Col 6: SATUAN — merged
            $this->Rect($xh, $ingStartY, $cw[6], $totalIngH);
            $this->SetXY($xh, $ingStartY + ($totalIngH - 4) / 2);
            $this->Cell($cw[6], 4, $satuan, 0, 0, 'C');
            $xh += $cw[6];

            // Col 7: PARAF — merged
            $this->Rect($xh, $ingStartY, $cw[7], $totalIngH);

            // ── Loop hanya untuk kolom NO BATCH BB (col 1) ──
            $curY = $ingStartY;
            for ($r = 0; $r < $totalSubRows; $r++) {
                $rowH      = $subRowHeights[$r];
                $batchBbNo = count($batchRows) > 0 ? $batchRows[$r]['batch_no'] : '-';

                $xBatch = $m + $cw[0];
                $this->Rect($xBatch, $curY, $cw[1], $rowH);
                $this->SetXY($xBatch + 1, $curY + ($rowH - 4) / 2);
                $this->Cell($cw[1] - 2, 4, $batchBbNo, 0, 0, 'L');

                $curY += $rowH;
            }

            $this->SetY($curY);
        }

        // Baris Total
        $totalRowH = 7;
        if ($this->GetY() + $totalRowH > $this->pageH - 20) {
            $this->AddPage('P', 'A4');
            $this->drawKopTable();
            $this->drawFormulirHeader($pi);
            $this->drawTableHeader();
        }

        $yr      = $this->GetY();
        $xh      = $m;
        $mergeW  = $cw[0] + $cw[1] + $cw[2] + $cw[3] + $cw[4];
        $this->SetFont('Arial', 'B', 7);
        $this->Rect($xh, $yr, $mergeW, $totalRowH);
        $this->SetXY($xh, $yr + 2);
        $this->Cell($mergeW, 4, 'Total', 0, 0, 'C');
        $xh += $mergeW;
        $this->Rect($xh, $yr, $cw[5], $totalRowH);
        $this->SetXY($xh, $yr + 2);
        $this->Cell($cw[5], 4, $this->fmt($totalKebutuhan), 0, 0, 'C');
        $xh += $cw[5];
        $this->Rect($xh, $yr, $cw[6], $totalRowH);
        $this->SetXY($xh, $yr + 2);
        $this->Cell($cw[6], 4, 'gr', 0, 0, 'C');
        $xh += $cw[6];
        $this->Rect($xh, $yr, $cw[7], $totalRowH);
        $this->SetY($yr + $totalRowH);
    }

    protected function drawSignatureSection(): void
    {
        $kop      = $this->kop;
        $margin   = $this->margin;
        $pageW    = $this->pageW;
        $pageH    = $this->pageH;
        $sigBoxW  = 65;
        $sigBoxH  = 30;
        $leftX    = $margin + 5;
        $rightX   = $pageW - $margin - $sigBoxW - 5;

        if ($this->GetY() > $pageH - 65) {
            $this->AddPage('P', 'A4');
        } else {
            $this->Ln(8);
        }

        $sigStartY = $this->GetY();

        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($leftX, $sigStartY);
        $this->Cell($sigBoxW, 5, 'Diperiksa Oleh:', 0, 1, 'C');

        $boxStartY = $this->GetY() + 2;

        if ($kop?->reviewedBy?->employee?->signature) {
            $sigPath = public_path('storage/' . $kop->reviewedBy->employee->signature);
            if (file_exists($sigPath)) $this->Image($sigPath, $leftX + 5, $boxStartY + 2, $sigBoxW - 10, 15);
        }

        $this->SetLineWidth(0.2);
        $dashLen = 2; $gapLen = 1;
        $lineY   = $boxStartY + $sigBoxH;
        for ($x = $leftX; $x < $leftX + $sigBoxW; $x += ($dashLen + $gapLen)) {
            $this->Line($x, $lineY, min($x + $dashLen, $leftX + $sigBoxW), $lineY);
        }

        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($rightX, $sigStartY);
        $this->Cell($sigBoxW, 5, 'Disetujui Oleh Gudang:', 0, 1, 'C');

        if ($kop?->approvedBy?->employee?->signature) {
            $sigPath = public_path('storage/' . $kop->approvedBy->employee->signature);
            if (file_exists($sigPath)) $this->Image($sigPath, $rightX + 5, $boxStartY + 2, $sigBoxW - 10, 15);
        }

        for ($x = $rightX; $x < $rightX + $sigBoxW; $x += ($dashLen + $gapLen)) {
            $this->Line($x, $lineY, min($x + $dashLen, $rightX + $sigBoxW), $lineY);
        }
    }
}
