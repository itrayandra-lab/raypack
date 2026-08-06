<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class MaterialCheckCalculatorPrintFpdf extends Fpdf
{
    protected $poItem;
    protected $totalProduksi;
    protected $netto;
    protected $qtyProduksi;
    protected $overheadType;
    protected $overheadValue;
    protected $details;
    protected $uomSymbol = 'gr';
    protected $margin = 8;
    protected $pageW = 210;
    protected $pageH = 297;

    public function __construct($poItem, $totalProduksi, $netto, $qtyProduksi, $overheadType, $overheadValue, $details, $uomSymbol)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->poItem = $poItem;
        $this->totalProduksi = $totalProduksi;
        $this->netto = $netto;
        $this->qtyProduksi = $qtyProduksi;
        $this->overheadType = $overheadType;
        $this->overheadValue = $overheadValue;
        $this->details = $details;
        $this->uomSymbol = $uomSymbol;
    }

    public function build()
    {
        $this->SetMargins($this->margin, $this->margin, $this->margin);
        $this->SetAutoPageBreak(true, 15);
        $this->AliasNbPages();
        $this->AddPage();
        $this->drawContent();
        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        $po = $this->poItem->purchaseOrder?->po_number ?? 'PO';
        return 'Kalkulator_Kebutuhan_' . $po . '_' . date('Ymd') . '.pdf';
    }

    protected function drawContent()
    {
        $m = $this->margin;
        $pageW = $this->pageW;
        $pageH = $this->pageH;
        $poItem = $this->poItem;
        $details = $this->details;

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $fmtPct = function ($v) {
            $v = (float) $v;
            $s = number_format($v, 3, ',', '.');
            $s = rtrim($s, '0');
            $s = rtrim($s, ',');
            return $s . '%';
        };

        $po = $poItem->purchaseOrder;
        $formula = $poItem->formula;
        $brandN = $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : '';
        $prodN = $poItem->product ? $poItem->product->name : '-';
        $productName = $brandN ? $brandN . ' ' . $prodN : $prodN;
        $formulaNo = $formula ? $formula->formula_no : '-';
        $netto = $this->netto;
        $qtyProd = $this->qtyProduksi;

        // Overhead text
        $overheadType = $this->overheadType;
        $overheadVal = (float) $this->overheadValue;
        if ($overheadType === 'None' || $overheadVal == 0) {
            $overheadText = 'Tidak ada overhead';
        } elseif ($overheadType === 'Persentase') {
            $overheadText = $fmt($overheadVal) . '%';
        } else {
            $overheadText = $fmt($overheadVal) . ' ' . $this->uomSymbol;
        }

        // Watermark
        $wmPath = public_path('assets/watermak.png');
        if (file_exists($wmPath)) {
            $this->Image($wmPath, ($pageW - 80) / 2, ($pageH - 50) / 2, 80, 50);
        }

        // Logo + Company + Title
        $startY = $this->GetY();
        $logoPath = public_path('assets/logo.png');
        if (file_exists($logoPath)) {
            $this->Image($logoPath, $m, $startY, 28);
        }
        $this->SetFont('Arial', 'B', 10);
        $this->SetXY(40, $startY + 1);
        $this->Cell(80, 5, 'Lunaray Beauty Factory', 0, 1, 'L');
        $this->SetFont('Arial', '', 6);
        $this->SetX(40);
        $this->MultiCell(80, 2.5, 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217', 0, 'L');
        $this->SetX(40);
        $this->Cell(80, 2.5, 'Telp. 0822-8959-4567 / (022) 86691991', 0, 1, 'L');
        $yKiri = $this->GetY();

        $this->SetY($startY);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 7, 'KALKULATOR KEBUTUHAN BAHAN BAKU', 0, 1, 'R');
        $yKanan = $this->GetY();
        $this->SetY(max($yKiri, $yKanan));
        $this->Ln(2);

        // Line separator
        $this->SetLineWidth(0.5);
        $this->Line($m, $this->GetY(), $pageW - $m, $this->GetY());
        $this->Ln(4);

        // === INFO SECTION ===
        $infoRows = [
            ['Nomor PO', $po?->po_number ?? '-', 'Nama Produk', $productName],
            ['Netto Produk', $fmt($netto) . ' ' . $this->uomSymbol, 'Qty Produksi', $fmt($qtyProd) . ' pcs'],
            ['Overhead', $overheadText, 'Total Produksi', $fmt($this->totalProduksi) . ' ' . $this->uomSymbol],
        ];

        $infoH = 5.5;
        $labelW = 28;
        $midX = $m + ($pageW - $m * 2) / 2;
        $leftValW = $midX - $m - $labelW;
        $rightValW = $pageW - $m - $midX - $labelW;

        foreach ($infoRows as $row) {
            if ($this->GetY() > $pageH - 45) {
                $this->AddPage();
            }
            $yRow = $this->GetY();
            $this->SetX($m);

            $this->SetFont('Arial', 'B', 8);
            $this->Cell($labelW, $infoH, $row[0], 0, 0, 'L');

            $this->SetFont('Arial', '', 8);
            $sw = $this->GetStringWidth($row[1]);
            if ($sw <= $leftValW) {
                $this->Cell($leftValW, $infoH, $row[1], 0, 0, 'L');
            } else {
                $this->MultiCell($leftValW, $infoH, $row[1], 0, 'L');
            }
            $yAfterLeft = $this->GetY();

            $this->SetXY($midX, $yRow);
            $this->SetFont('Arial', 'B', 8);
            $this->Cell($labelW, $infoH, $row[2], 0, 0, 'L');

            $this->SetFont('Arial', '', 8);
            $rv = $row[3];
            if ($rv !== '') {
                $sw = $this->GetStringWidth($rv);
                if ($sw <= $rightValW) {
                    $this->Cell($rightValW, $infoH, $rv, 0, 0, 'L');
                } else {
                    $this->MultiCell($rightValW, $infoH, $rv, 0, 'L');
                }
            } else {
                $this->Cell($rightValW, $infoH, '', 0, 0, 'L');
            }
            $yAfterRight = $this->GetY();

            $this->SetY(max($yAfterLeft, $yAfterRight, $yRow + $infoH));
        }

        $this->Ln(4);

        if ($this->GetY() > $pageH - 50) {
            $this->AddPage();
        }

        // Summary above table
        $totalItems = count($details);
        $preCukup = 0;
        $preKurang = 0;
        foreach ($details as $cd) {
            $s = $cd['is_unlimited'] ?? false ? 'UNLIMITED' : ($cd['status_ketersediaan'] ?? '-');
            if ($s === 'CUKUP' || $s === 'UNLIMITED') $preCukup++;
            elseif ($s === 'KURANG') $preKurang++;
        }
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(0, 5, 'Total Bahan: ' . $totalItems . ' | Cukup: ' . $preCukup . ' | Kurang: ' . $preKurang, 0, 1, 'L');
        $this->Ln(2);

        // === MATERIAL TABLE ===
        $hdr = ['No', 'Nama Bahan Baku', 'Persentase', 'Kebutuhan', 'Sisa Stok', 'Status', 'Kekurangan'];
        $cw = [7, 58, 22, 24, 24, 16, 24];

        $totalW = array_sum($cw);
        $pageAvail = $pageW - $m * 2;
        if ($totalW < $pageAvail) {
            $extra = $pageAvail - $totalW;
            $cw[1] += $extra;
        }

        $tw = array_sum($cw);

        // Table header
        $this->SetFont('Arial', 'B', 6.5);
        $this->SetFillColor(30, 100, 180);
        $this->SetTextColor(255, 255, 255);
        $xh = $m;
        $yh = $this->GetY();
        foreach ($hdr as $j => $h) {
            $this->SetXY($xh, $yh);
            $this->Cell($cw[$j], 6, $h, 1, 0, 'C', true);
            $xh += $cw[$j];
        }
        $this->SetTextColor(0, 0, 0);
        $this->SetY($yh + 6);

        // Table body
        $this->SetFont('Arial', '', 6.5);

        $rowH = 5;
        $totCukup = 0;
        $totKurang = 0;

        foreach ($details as $ri => $cd) {
            $namaBahan = $cd['nama_bahan'] ?? '-';
            $supplierName = $cd['supplier'] ?? '-';
            $percentage = $cd['percentage'] ?? 0;
            $isUnlimited = $cd['is_unlimited'] ?? false;
            $status = $isUnlimited ? 'UNLIMITED' : ($cd['status_ketersediaan'] ?? '-');
            $kebutuhan = $fmt($cd['qty_kebutuhan']) . ' ' . $this->uomSymbol;
            $stokTersedia = $isUnlimited ? 'Unlimited' : $fmt($cd['stok_gudang'] ?? 0) . ' ' . $this->uomSymbol;
            $kekurangan = $isUnlimited ? '-' : $fmt($cd['selisih_kekurangan'] ?? 0) . ' ' . $this->uomSymbol;

            if ($status === 'CUKUP' || $status === 'UNLIMITED') {
                $totCukup++;
            } elseif ($status === 'KURANG') {
                $totKurang++;
            }

            if ($this->GetY() > $pageH - 25) {
                $this->AddPage();
            }

            $noText = $ri + 1;
            $suppText = $supplierName && $supplierName !== '-' ? $supplierName : '';
            $namaText = $namaBahan;

            $colW = $cw[1] - 3;
            $namaH = max(1, ceil($this->GetStringWidth($namaText) / $colW)) * 3 + 1;
            $suppH = $suppText ? max(1, ceil($this->GetStringWidth($suppText) / $colW)) * 2.5 + 1 : 0;
            $rowH = max(5, $namaH + $suppH);

            $yr = $this->GetY();
            $xc = $m;

            $fill = ($ri % 2 == 0);
            $this->SetFillColor(242, 242, 242);
            if ($fill) {
                $this->Rect($xc, $yr, $tw, $rowH, 'F');
            }

            $this->SetTextColor(0, 0, 0);

            // Col 0: No
            $tx = $xc + ($cw[0] - $this->GetStringWidth((string) $noText)) / 2;
            $ty = $yr + ($rowH - 4) / 2;
            $this->SetXY($tx, $ty);
            $this->Cell($this->GetStringWidth((string) $noText), 4, (string) $noText, 0, 0, 'L');

            // Col 1: Nama Bahan + Supplier
            $x0 = $xc + $cw[0] + 1;
            $y0 = $yr + 1;
            $w = $cw[1] - 2;
            $this->SetFont('Arial', 'B', 7);
            $this->SetXY($x0, $y0);
            $this->MultiCell($w, 3, $namaText, 0, 'L');
            if ($suppText) {
                $this->SetFont('Arial', 'I', 5.5);
                $this->SetXY($x0, $this->GetY());
                $this->MultiCell($w, 2.5, $suppText, 0, 'L');
            }

            $xc += $cw[0] + $cw[1];

            // Col 2: Persentase
            $pctText = $fmtPct($percentage);
            $this->SetFont('Arial', '', 6.5);
            $tx = $xc + ($cw[2] - $this->GetStringWidth($pctText)) / 2;
            $ty = $yr + ($rowH - 4) / 2;
            $this->SetXY($tx, $ty);
            $this->Cell($cw[2], 4, $pctText, 0, 0, 'L');
            $xc += $cw[2];

            // Col 3: Kebutuhan
            $tx = $xc + 1;
            $ty = $yr + ($rowH - 4) / 2;
            $this->SetXY($tx, $ty);
            $this->Cell($cw[3] - 2, 4, $kebutuhan, 0, 0, 'L');
            $xc += $cw[3];

            // Col 4: Sisa Stok
            $tx = $xc + 1;
            $ty = $yr + ($rowH - 4) / 2;
            $this->SetXY($tx, $ty);
            $this->Cell($cw[4] - 2, 4, $stokTersedia, 0, 0, 'L');
            $xc += $cw[4];

            // Col 5: Status
            $tx = $xc + 1;
            $ty = $yr + ($rowH - 4) / 2;
            $this->SetXY($tx, $ty);
            if ($status === 'KURANG') {
                $this->SetTextColor(220, 50, 50);
                $this->SetFont('Arial', 'B', 8);
                $this->Cell($cw[5] - 2, 4, 'X', 0, 0, 'L');
            } elseif ($status === 'CUKUP' || $status === 'UNLIMITED') {
                $this->SetTextColor(50, 180, 50);
                $this->SetFont('zapfdingbats', '', 8);
                $this->Cell($cw[5] - 2, 4, chr(51), 0, 0, 'L');
            } else {
                $this->SetTextColor(0, 0, 0);
                $this->SetFont('Arial', '', 6.5);
                $this->Cell($cw[5] - 2, 4, $status, 0, 0, 'L');
            }
            $this->SetTextColor(0, 0, 0);
            $this->SetFont('Arial', '', 6.5);
            $xc += $cw[5];

            // Col 6: Kekurangan
            $tx = $xc + 1;
            $ty = $yr + ($rowH - 4) / 2;
            $this->SetXY($tx, $ty);
            $this->Cell($cw[6] - 2, 4, $kekurangan, 0, 0, 'L');
            $xc += $cw[6];

            $this->SetY($yr + $rowH);
        }

        // Footer note
        $this->SetFont('Arial', 'I', 7);
        $this->SetTextColor(120, 120, 120);
        $now = date('d/m/Y H:i');
        $userName = auth()->user()->name ?? '-';
        $this->MultiCell(0, 3.5, 'Dicetak oleh: ' . $userName . ' | ' . $now, 0, 'L');
        $this->SetTextColor(0, 0, 0);
    }
}
