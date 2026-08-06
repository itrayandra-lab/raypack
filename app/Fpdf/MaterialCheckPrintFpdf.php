<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class MaterialCheckPrintFpdf extends Fpdf
{
    protected $check;
    protected $details;
    protected $reservesByIng;
    protected $margin = 8;
    protected $pageW = 210;
    protected $pageH = 297;

    public function __construct($check, $details, $reservesByIng)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->check = $check;
        $this->details = $details;
        $this->reservesByIng = $reservesByIng;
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
        $po = $this->check->purchaseOrder?->po_number ?? 'MC';
        return 'Material_Check_' . $po . '_' . date('Ymd') . '.pdf';
    }

    protected function drawContent()
    {
        $m = $this->margin;
        $pageW = $this->pageW;
        $pageH = $this->pageH;

        $check = $this->check;
        $details = $this->details;
        $reservesByIng = $this->reservesByIng;

        $fmt = function($v) {
            $v = (float)$v;
            if ($v == (int)$v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        // Watermark
        $wmPath = public_path('assets/watermak.png');
        if (file_exists($wmPath)) {
            $this->Image($wmPath, ($pageW - 80) / 2, ($pageH - 50) / 2, 80, 50);
        }

        // Logo + Company + Title
        $startY = $this->GetY();
        $logoPath = public_path('assets/logo.png');
        if (file_exists($logoPath)) {
            $this->Image($logoPath, $m, $startY, 30);
        }
        $this->SetFont('Arial', 'B', 10);
        $this->SetXY(42, $startY + 1);
        $this->Cell(80, 5, 'Lunaray Beauty Factory', 0, 1, 'L');
        $this->SetFont('Arial', '', 6);
        $this->SetX(42);
        $this->MultiCell(80, 2.5, 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217', 0, 'L');
        $this->SetX(42);
        $this->Cell(80, 2.5, 'Telp. 0822-8959-4567 / (022) 86691991', 0, 1, 'L');
        $yKiri = $this->GetY();

        $this->SetY($startY);
        $this->SetX(105);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 7, 'PENGECEKAN BAHAN BAKU', 0, 1, 'R');
        $yKanan = $this->GetY();
        $this->SetY(max($yKiri, $yKanan));
        $this->Ln(2);

        // Line separator
        $this->SetLineWidth(0.5);
        $this->Line($m, $this->GetY(), $pageW - $m, $this->GetY());
        $this->Ln(4);

        // === INFO SECTION ===
        $poItem = $check->poItem;
        $po = $check->purchaseOrder;
        $brandN = $poItem && $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : '';
        $prodN = $poItem && $poItem->product ? $poItem->product->name : '-';
        $productName = $brandN ? $brandN . ' ' . $prodN : $prodN;
        $uomSymbol = $check->uom?->symbol ?? ($poItem?->uom?->symbol ?? 'gr');

        $this->SetFont('Arial', '', 9);
        $infoH = 5.5;
        $labelW = 28;
        $midX = $m + ($pageW - $m * 2) / 2;
        $leftValW = $midX - $m - $labelW;
        $rightValW = $pageW - $m - $midX - $labelW;

        // Calculate overhead text
        $overheadType = $check->overhead_type ?? 'None';
        $overheadVal = (float)($check->overhead_value ?? 0);
        if ($overheadType === 'None' || $overheadVal == 0) {
            $overheadText = 'Tidak ada overhead';
        } elseif ($overheadType === 'Persentase') {
            $overheadText = $fmt($overheadVal) . '%';
        } else {
            $overheadText = $fmt($overheadVal) . ' ' . $uomSymbol;
        }
        $totalProduksi = (float)($check->total_produksi ?? 0);

        $rows = [
            ['Nomor PO', $po?->po_number ?? '-', 'Nama Produk', $productName],
            ['Qty Produksi', $fmt($check->qty_produksi) . ' pcs', 'Overhead', $overheadText],
            ['Total Produksi', $fmt($totalProduksi) . ' ' . $uomSymbol, 'Tanggal Cek', $check->created_at ? $check->created_at->format('d/m/Y H:i') : '-'],
            ['Dibuat Oleh', $check->creator?->name ?? '-', '', ''],
        ];

        foreach ($rows as $ri => $row) {
            if ($this->GetY() > $pageH - 45) {
                $this->AddPage();
            }
            $yRow = $this->GetY();
            $this->SetX($m);

            // Left label
            $this->SetFont('Arial', 'B', 8);
            $this->Cell($labelW, $infoH, $row[0], 0, 0, 'L');

            // Left value
            $this->SetFont('Arial', '', 8);
            $lv = $row[1];
            $sw = $this->GetStringWidth($lv);
            if ($sw <= $leftValW) {
                $this->Cell($leftValW, $infoH, $lv, 0, 0, 'L');
            } else {
                $this->MultiCell($leftValW, $infoH, $lv, 0, 'L');
            }
            $yAfterLeft = $this->GetY();

            // Right label
            $this->SetXY($midX, $yRow);
            $this->SetFont('Arial', 'B', 8);
            $this->Cell($labelW, $infoH, $row[2], 0, 0, 'L');

            // Right value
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

        $this->Ln(3);

        if ($this->GetY() > $pageH - 50) {
            $this->AddPage();
        }

        // Summary card
        $yCard = $this->GetY();
        $cardH = 10;
        $cardW = $pageW - $m * 2;

        $this->SetFillColor(235, 245, 255);
        $this->SetDrawColor(180, 210, 240);
        $this->SetLineWidth(0.4);
        $this->Rect($m, $yCard, $cardW, $cardH, 'DF');

        $yText = $yCard + ($cardH - 5) / 2;

        $total = $details->count();
        $cukup = $details->where('status_ketersediaan', 'CUKUP')->count();
        $kurang = $details->where('status_ketersediaan', 'KURANG')->count();

        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(50, 80, 120);
        $this->SetXY($m + 6, $yText);
        $this->Cell(0, 5, "Ringkasan: Total $total bahan", 0, 0, 'L');

        $labelCukup = "CUKUP: $cukup";
        $labelKurang = "KURANG: $kurang";
        $wCukup = $this->GetStringWidth($labelCukup) + 4;
        $wKurang = $this->GetStringWidth($labelKurang) + 4;

        $this->SetTextColor(50, 180, 50);
        $this->SetXY($m + $cardW - $wCukup - $wKurang - 8, $yText);
        $this->Cell($wCukup, 5, $labelCukup, 0, 0, 'C');

        $this->SetTextColor(220, 50, 50);
        $this->Cell($wKurang, 5, $labelKurang, 0, 0, 'C');

        $this->SetTextColor(0, 0, 0);
        $this->SetY($yCard + $cardH + 4);

        // === MATERIAL TABLE ===
        $hdr = ['No', 'Nama Bahan', 'Kebutuhan', 'Stok', 'Kekurangan', 'Sts', 'No. Batch', 'Qty'];
        $cw = [7, 62, 22, 20, 18, 13, 28, 24];
        $tw = array_sum($cw);

        $this->SetLineWidth(0.3);
        $this->Line($m, $this->GetY(), $m + $tw, $this->GetY());

        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(230, 230, 230);
        $this->SetTextColor(0, 0, 0);
        $this->SetX($m);
        foreach ($hdr as $j => $h) {
            $a = 'L';
            $this->Cell($cw[$j], 7, $h, 0, 0, $a, true);
        }
        $this->Ln();
        $hdrBot = $this->GetY();
        $this->Line($m, $hdrBot, $m + $tw, $hdrBot);
        $this->SetTextColor(0, 0, 0);

        $rowIdx = 0;
        if ($details->count() > 0) {
            foreach ($details as $cd) {
                $ingId = $cd['ingredient_master_id'];
                $reserves = $reservesByIng->get($ingId, collect());
                $batchRows = $reserves->map(function ($r) {
                    return [
                        'batch_no' => $r->stock?->batch_number ?? '-',
                        'qty'      => (float)($r->qty_number ?? 0),
                    ];
                })->filter(fn($r) => $r['batch_no'] !== '-' && $r['qty'] > 0)
                  ->unique('batch_no')
                  ->values()
                  ->toArray();

                $totalSubRows = max(1, count($batchRows));

                $isUnlimited = $cd['is_unlimited'] ?? false;
                $namaBahan = $cd['nama_bahan'] ?? '-';
                $supplierName = $cd['supplier_name'] ?? '-';
                $status = $isUnlimited ? 'UNLIMITED' : ($cd['status_ketersediaan'] ?? '-');
                $kebutuhan = $fmt($cd['qty_kebutuhan']) . ' ' . $uomSymbol;
                $stokTersedia = $isUnlimited ? 'Unlimited' : $fmt($cd['stok_gudang'] ?? 0) . ' ' . $uomSymbol;
                $kekurangan = $isUnlimited ? '-' : $fmt($cd['selisih_kekurangan'] ?? 0) . ' ' . $uomSymbol;

                for ($r = 0; $r < $totalSubRows; $r++) {
                    if ($this->GetY() > $pageH - 30) {
                        $this->Line($m, $this->GetY(), $m + $tw, $this->GetY());
                        $this->AddPage();
                        $this->SetFont('Arial', 'B', 7);
                        $this->SetFillColor(230, 230, 230);
                        $this->SetTextColor(0, 0, 0);
                        $this->SetX($m);
                        foreach ($hdr as $j => $h) {
                            $this->Cell($cw[$j], 7, $h, 0, 0, 'L', true);
                        }
                        $this->Ln();
                        $this->Line($m, $this->GetY(), $m + $tw, $this->GetY());
                        $this->SetTextColor(0, 0, 0);
                    }

                    $fill = ($rowIdx % 2 == 0);
                    $this->SetFillColor(242, 242, 242);

                    if (isset($batchRows[$r])) {
                        $batchNo = $batchRows[$r]['batch_no'];
                        $qtyBooking = $fmt($batchRows[$r]['qty']) . ' ' . $uomSymbol;
                    } else {
                        $batchNo = '-';
                        $qtyBooking = '-';
                    }

                    $isFirst = ($r === 0);
                    $noText = $isFirst ? (string)($rowIdx + 1) : '';
                    $namaText = $isFirst ? $namaBahan : '';
                    $suppText = $isFirst ? $supplierName : '';
                    $namaSupplier = $namaText ? ($suppText ? $namaText . "\n" . $suppText : $namaText) : '';
                    $kebText = $isFirst ? $kebutuhan : '';
                    $stokText = $isFirst ? $stokTersedia : '';
                    $kekText = $isFirst ? $kekurangan : '';
                    $stsText = $isFirst ? $status : '';

                    $this->SetFont('Arial', '', 6.5);
                    $rowH = 5;
                    $colW = $cw[1] - 5;
                    $namaH = $namaText ? max(1, ceil($this->GetStringWidth($namaText) / $colW)) * 3 + 2 : 0;
                    $suppH = $suppText ? max(1, ceil($this->GetStringWidth($suppText) / $colW)) * 2.5 + 1 : 0;
                    $rowH = max($rowH, $namaH + $suppH);

$yr = $this->GetY();
$xc = $m;

// Draw fill background
if ($fill) {
    $this->Rect($xc, $yr, $tw, $rowH, 'F');
}

$colData = [
    0 => ['val' => $noText, 'align' => 'L'],
    1 => ['val' => $namaSupplier, 'align' => 'L'],
    2 => ['val' => $kebText, 'align' => 'L'],
    3 => ['val' => $stokText, 'align' => 'L'],
    4 => ['val' => $kekText, 'align' => 'L'],
    5 => ['val' => $stsText, 'align' => 'L'],
    6 => ['val' => $batchNo, 'align' => 'L'],
    7 => ['val' => $qtyBooking, 'align' => 'L'],
];

                    foreach ($colData as $j => $col) {
                        $val = $col['val'];
                        $a = $col['align'];

                        if ($val === '') {
                            $xc += $cw[$j];
                            continue;
                        }

                        if ($j === 1) {
                            $x0 = $xc + 1;
                            $y0 = $yr + 1;
                            $w = $cw[$j] - 2;

                            $this->SetFont('Arial', 'B', 7);
                            $this->SetXY($x0, $y0);
                            $this->MultiCell($w, 3, $namaText, 0, 'L');

                            if ($suppText) {
                                $this->SetFont('Arial', 'I', 5.5);
                                $this->SetXY($x0, $this->GetY());
                                $this->MultiCell($w, 2.5, $suppText, 0, 'L');
                            }

                            $this->SetFont('Arial', '', 6.5);
                        } elseif ($j === 5) {
                            $tx = $xc + 1;
                            $ty = $yr + ($rowH - 4) / 2;
                            if ($stsText === 'KURANG') {
                                $this->SetTextColor(220, 50, 50);
                                $this->SetFont('Arial', 'B', 8);
                                $this->SetXY($tx, $ty);
                                $this->Cell($cw[$j] - 2, 4, 'X', 0, 0, 'L');
                            } elseif ($stsText === 'CUKUP' || $stsText === 'UNLIMITED') {
                                $this->SetTextColor(50, 180, 50);
                                $this->SetFont('zapfdingbats', '', 8);
                                $this->SetXY($tx, $ty);
                                $this->Cell($cw[$j] - 2, 4, chr(51), 0, 0, 'L');
                            } else {
                                $this->SetTextColor(0, 0, 0);
                                $this->SetFont('Arial', '', 6.5);
                                $this->SetXY($tx, $ty);
                                $this->Cell($cw[$j] - 2, 4, $val, 0, 0, 'L');
                            }
                            $this->SetTextColor(0, 0, 0);
                            $this->SetFont('Arial', '', 6.5);
                        } else {
                            $tx = ($a === 'C') ? $xc + ($cw[$j] - $this->GetStringWidth($val)) / 2 : $xc + 1;
                            $ty = $yr + ($rowH - 4) / 2;
                            $this->SetXY($tx, $ty);
                            $this->Cell($cw[$j] - 2, 4, $val, 0, 0, $a);
                        }

                        $xc += $cw[$j];
                    }

                    $this->SetY($yr + $rowH);
                }
                $rowIdx++;
            }
        } else {
            $this->SetFont('Arial', '', 7);
            $this->SetX($m);
            $this->Cell($tw, 5, 'Tidak ada data material', 0, 1, 'C');
        }

        $botY = $this->GetY();
        $this->Line($m, $botY, $m + $tw, $botY);
        $this->Ln(4);
    }

    public function Header() {}
    public function Footer() {}
}