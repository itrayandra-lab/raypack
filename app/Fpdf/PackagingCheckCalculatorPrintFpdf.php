<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class PackagingCheckCalculatorPrintFpdf extends Fpdf
{
    protected $poItem;
    protected $qtyProduksi;
    protected $details;
    protected $margin = 8;
    protected $pageW = 210;
    protected $pageH = 297;

    public function __construct($poItem, $qtyProduksi, $details)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->poItem = $poItem;
        $this->qtyProduksi = $qtyProduksi;
        $this->details = $details;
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
        return 'Kalkulator_Kebutuhan_Kemasan_' . $po . '_' . date('Ymd') . '.pdf';
    }

    /**
     * Hitung jumlah baris yang dibutuhkan MultiCell untuk teks tertentu
     */
    protected function countMultiCellLines(float $w, string $txt, float $lineH = 3): int
    {
        $lines = explode("\n", $txt);
        $total = 0;
        foreach ($lines as $line) {
            if ($line === '') {
                $total++;
                continue;
            }
            $words = explode(' ', $line);
            $cur = '';
            foreach ($words as $word) {
                $test = $cur === '' ? $word : $cur . ' ' . $word;
                if ($this->GetStringWidth($test) > $w) {
                    $total++;
                    $cur = $word;
                } else {
                    $cur = $test;
                }
            }
            if ($cur !== '') $total++;
        }
        return max(1, $total);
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

        $po = $poItem->purchaseOrder;
        $brandN = $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : '';
        $prodN = $poItem->product ? $poItem->product->name : '-';
        $productName = $brandN ? $brandN . ' ' . $prodN : $prodN;
        $formula = $poItem->formula;
        $formulaNo = $formula ? $formula->formula_no : '-';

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
        $this->Cell(0, 7, 'KALKULATOR KEBUTUHAN KEMASAN', 0, 1, 'R');
        $yKanan = $this->GetY();
        $this->SetY(max($yKiri, $yKanan));
        $this->Ln(2);

        // Line separator
        $this->SetLineWidth(0.5);
        $this->Line($m, $this->GetY(), $pageW - $m, $this->GetY());
        $this->Ln(4);

        // INFO SECTION
        $infoRows = [
            ['Nomor PO', $po?->po_number ?? '-', 'Nama Produk', $productName],
            ['Qty Produksi', $fmt($this->qtyProduksi) . ' pcs', 'Formula', $formulaNo],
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

        // Summary
        $totalItems = count($details);
        $preCukup = 0;
        $preKurang = 0;
        foreach ($details as $cd) {
            $s = $cd['status_ketersediaan'] ?? '-';
            if ($s === 'CUKUP') $preCukup++;
            elseif ($s === 'KURANG') $preKurang++;
        }
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(0, 5, 'Total Kemasan: ' . $totalItems . ' | Cukup: ' . $preCukup . ' | Kurang: ' . $preKurang, 0, 1, 'L');
        $this->Ln(2);

        // TABLE
        $hdr = ['No', 'Nama Kemasan', 'Kebutuhan', 'Stok Tersedia', 'Status', 'Kekurangan'];
        $cw = [7, 80, 24, 24, 16, 24];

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

        foreach ($details as $ri => $cd) {
            $namaKemasan = $cd['nama_kemasan'] ?? '-';
            $supplierName = $cd['supplier_name'] ?? null;
            // Pisahkan nama kemasan dan supplier (tidak digabung lagi)
            $status = $cd['status_ketersediaan'] ?? '-';
            $kebutuhan = $fmt($cd['qty_kebutuhan']) . ' pcs';
            $stokTersedia = $fmt($cd['stok_gudang'] ?? 0) . ' pcs';
            $kekurangan = ($status === 'CUKUP')
                ? '-'
                : $fmt($cd['selisih_kekurangan'] ?? 0) . ' pcs';

            if ($this->GetY() > $pageH - 25) {
                $this->AddPage();
            }

            $noText = (string)($ri + 1);
            $suppText = $supplierName ?? '';
            $namaText = $namaKemasan;

            $colW = $cw[1] - 3;
            $this->SetFont('Arial', 'B', 7);
            $namaH = max(1, ceil($this->GetStringWidth($namaText) / $colW)) * 3 + 1;
            $this->SetFont('Arial', 'I', 5.5);
            $suppH = $suppText ? max(1, ceil($this->GetStringWidth($suppText) / $colW)) * 2.5 + 1 : 0;
            $rowH = max(5, $namaH + $suppH);

            $yr = $this->GetY();
            $xc = $m;

            // Selang-seling warna: ganjil = abu muda, genap = putih (sama seperti material check)
            $fill = ($ri % 2 == 0);
            $this->SetFillColor(242, 242, 242);
            if ($fill) {
                $this->Rect($xc, $yr, $tw, $rowH, 'F');
            }

            $this->SetTextColor(0, 0, 0);

            // --- Col 0: No ---
            $this->SetFont('Arial', '', 6.5);
            $tx = $xc + ($cw[0] - $this->GetStringWidth($noText)) / 2;
            $ty = $yr + ($rowH - 4) / 2;
            $this->SetXY($tx, $ty);
            $this->Cell($this->GetStringWidth($noText), 4, $noText, 0, 0, 'L');

            // --- Col 1: Nama Kemasan (bold) + Supplier (italic kecil) ---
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

            // --- Col 2: Kebutuhan ---
            $this->SetFont('Arial', '', 6.5);
            $tx = $xc + 1;
            $ty = $yr + ($rowH - 4) / 2;
            $this->SetXY($tx, $ty);
            $this->Cell($cw[2] - 2, 4, $kebutuhan, 0, 0, 'L');
            $xc += $cw[2];

            // --- Col 3: Stok Tersedia ---
            $tx = $xc + 1;
            $ty = $yr + ($rowH - 4) / 2;
            $this->SetXY($tx, $ty);
            $this->Cell($cw[3] - 2, 4, $stokTersedia, 0, 0, 'L');
            $xc += $cw[3];

            // --- Col 4: Status (simbol ✓ / ✗) ---
            $ty = $yr + ($rowH - 4) / 2;
            $this->SetXY($xc + 1, $ty);
            if ($status === 'KURANG') {
                $this->SetTextColor(220, 50, 50);
                $this->SetFont('Arial', 'B', 8);
                $this->Cell($cw[4] - 2, 4, 'X', 0, 0, 'C');
            } elseif ($status === 'CUKUP') {
                $this->SetTextColor(50, 180, 50);
                $this->SetFont('zapfdingbats', '', 8);
                $this->Cell($cw[4] - 2, 4, chr(51), 0, 0, 'C');
            } else {
                $this->SetTextColor(0, 0, 0);
                $this->SetFont('Arial', '', 6.5);
                $this->Cell($cw[4] - 2, 4, $status, 0, 0, 'C');
            }
            $this->SetTextColor(0, 0, 0);
            $this->SetFont('Arial', '', 6.5);
            $xc += $cw[4];

            // --- Col 5: Kekurangan ---
            $tx = $xc + 1;
            $ty = $yr + ($rowH - 4) / 2;
            $this->SetXY($tx, $ty);
            $this->Cell($cw[5] - 2, 4, $kekurangan, 0, 0, 'L');
            $xc += $cw[5];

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
