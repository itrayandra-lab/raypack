<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class BookingReleaseFpdf extends Fpdf
{
    protected $check;
    protected $details;
    protected $detailBatchRows;
    protected $productionBatchNo;
    protected $margin = 8;
    protected $pageW = 210;
    protected $pageH = 297;

    public function __construct($check, $details, $detailBatchRows, $productionBatchNo = '-')
    {
        parent::__construct('P', 'mm', 'A4');
        $this->check = $check;
        $this->details = $details;
        $this->detailBatchRows = $detailBatchRows;
        $this->productionBatchNo = $productionBatchNo;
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
        $po = $this->check->purchaseOrder?->po_number ?? 'BR';
        return 'Booking_Release_' . $po . '_' . date('Ymd') . '.pdf';
    }

    protected function drawContent()
    {
        $m = $this->margin;
        $pageW = $this->pageW;
        $pageH = $this->pageH;

        $check = $this->check;
        $details = $this->details;
        $detailBatchRows = $this->detailBatchRows;

        $fmt = function($v) {
            $v = (float)$v;
            if ($v == (int)$v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        // === Watermark ===
        $wmPath = public_path('assets/watermak.png');
        if (file_exists($wmPath)) {
            $this->Image($wmPath, ($pageW - 80) / 2, ($pageH - 50) / 2, 80, 50);
        }

        // === Logo + Company + Title ===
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
        $this->Cell(0, 7, 'RELEASE BAHAN PENGEMAS', 0, 1, 'R');
        $yKanan = $this->GetY();
        $this->SetY(max($yKiri, $yKanan));
        $this->Ln(2);

        // Line separator
        $this->SetLineWidth(0.5);
        $this->Line($m, $this->GetY(), $pageW - $m, $this->GetY());
        $this->Ln(4);

        // === BATCH INFO SECTION ===
        $poItem = $check->poItem;
        $productName = $poItem && $poItem->product
            ? (($poItem->product->brand?->brand_name ?? '') . ' ' . $poItem->product->name)
            : '-';
        $formulaNo = $poItem && $poItem->formula ? $poItem->formula->formula_no : '-';
        $qtyProduksi = (float)($check->qty_produksi ?? 0);
        $nettoProduk = (float)($check->netto_produk ?? 0);
        $uomSymbol = $check->uom?->symbol ?? ($poItem?->uom?->symbol ?? 'gr');
        $poNumber = $check->purchaseOrder?->po_number ?? '-';
        $formTypes = $poItem && $poItem->formula?->specification ? $poItem->formula->specification->form_types : '-';
        $packagingName = $poItem && $poItem->formula?->specification?->packagingType
            ? $poItem->formula->specification->packagingType->package_name
            : '-';

        $this->SetFont('Arial', '', 9);
        $lineH = 5;
        $labelW = 32;
        $midX = $m + ($pageW - $m * 2) / 2;

        $left = [
            ['Nama Produk', $productName],
            ['No. Batch', $this->productionBatchNo],
            ['No. PO', $poNumber],
            ['No. Formula', $formulaNo],
        ];
        $right = [
            ['Ukuran Batch', $fmt($qtyProduksi) . ' ' . $uomSymbol],
            ['Bentuk Sediaan', $formTypes],
            ['Ukuran Kemasan', $packagingName],
            ['Netto PO', $fmt($nettoProduk) . ' ' . $uomSymbol],
        ];

        $maxRows = max(count($left), count($right));
        for ($r = 0; $r < $maxRows; $r++) {
            if ($this->GetY() > $pageH - 40) {
                $this->AddPage();
            }
            $yRow = $this->GetY();
            $yAfterLeft = $yRow;

            if (isset($left[$r])) {
                $this->SetFont('Arial', 'B', 9);
                $this->Cell($labelW, $lineH, $left[$r][0], 0, 0, 'L');
                $this->SetFont('Arial', '', 9);
                $leftVal = ':  ' . $left[$r][1];
                $leftAvailW = $midX - $m - $labelW;
                if ($r === 0) {
                    $this->MultiCell($leftAvailW, $lineH, $leftVal, 0, 'L');
                    $yAfterLeft = $this->GetY();
                } else {
                    $this->Cell($leftAvailW, $lineH, $leftVal, 0, 0, 'L');
                }
            } else {
                $this->Cell($midX - $m, $lineH, '', 0, 0, 'L');
            }

            $this->SetXY($midX, $yRow);
            if (isset($right[$r])) {
                $this->SetFont('Arial', 'B', 9);
                $this->Cell($labelW, $lineH, $right[$r][0], 0, 0, 'L');
                $this->SetFont('Arial', '', 9);
                $this->Cell(0, $lineH, ':  ' . $right[$r][1], 0, 1, 'L');
            } else {
                $this->Cell(0, $lineH, '', 0, 1, 'L');
            }

            $this->SetY(max($yAfterLeft, $this->GetY()));
        }

        $this->Ln(3);

        if ($this->GetY() > $pageH - 50) {
            $this->AddPage();
        }

        // === TABLE ===
        $hdr = ['No', 'Nama Bahan Pengemas', 'Supplier', 'No. Batch BK', 'Qty', 'Status'];
        $cw = [7, 50, 35, 32, 43, 27];
        $tw = array_sum($cw);

        $this->SetLineWidth(0.3);
        $this->Line($m, $this->GetY(), $m + $tw, $this->GetY());

        $this->SetFont('Arial', 'B', 7.5);
        $this->SetFillColor(230, 230, 230);
        $this->SetTextColor(0, 0, 0);
        $this->SetX($m);
        foreach ($hdr as $j => $h) {
            $a = in_array($j, [0, 4, 5]) ? 'C' : 'L';
            $this->Cell($cw[$j], 7, ($a === 'C' ? '' : '  ') . $h, 0, 0, $a, true);
        }
        $this->Ln();
        $hdrBot = $this->GetY();
        $this->Line($m, $hdrBot, $m + $tw, $hdrBot);
        $this->SetTextColor(0, 0, 0);

        // Preload reserve statuses
        $reserveIds = [];
        foreach ($details as $d) {
            $batchRows = $detailBatchRows[$d->id] ?? [];
            foreach ($batchRows as $br) {
                if (!empty($br['reserve_id'])) $reserveIds[] = $br['reserve_id'];
            }
        }
        $consumedReserveIds = [];
        if (!empty($reserveIds)) {
            $consumedReserveIds = \App\Models\StockReserve::whereIn('id', $reserveIds)
                ->where('status', 'Consumed')->pluck('id')->map(fn($v) => (int)$v)->toArray();
        }

        $rowIdx = 0;
        foreach ($details as $d) {
            $batchRows = $detailBatchRows[$d->id] ?? [];
            $totalSubRows = max(1, count($batchRows));

            $supplier = $d->supplier;
            $supplierName = $supplier
                ? trim(($supplier->prefix ?? '') . ' ' . ($supplier->supplier_name ?? $supplier->full_name ?? ''))
                : '-';
            $namaBahan = $d->packagingType ? \App\Models\PackagingType::formatDisplayName($d->packagingType) : '-';
            $status = $d->status_ketersediaan ?? '-';

            for ($r = 0; $r < $totalSubRows; $r++) {
                if ($this->GetY() > $pageH - 30) {
                    $this->Line($m, $this->GetY(), $m + $tw, $this->GetY());
                    $this->AddPage();
                    $this->SetFont('Arial', 'B', 7.5);
                    $this->SetFillColor(230, 230, 230);
                    $this->SetTextColor(0, 0, 0);
                    $this->SetX($m);
                    foreach ($hdr as $j => $h) {
                        $a = in_array($j, [0, 4, 5]) ? 'C' : 'L';
                        $this->Cell($cw[$j], 7, ($a === 'C' ? '' : '  ') . $h, 0, 0, $a, true);
                    }
                    $this->Ln();
                    $this->Line($m, $this->GetY(), $m + $tw, $this->GetY());
                    $this->SetTextColor(0, 0, 0);
                }

                $br = $batchRows[$r] ?? null;
                $batchNo = $br ? $br['batch_no'] : '-';
                $qty = $br ? (float)$br['qty'] : 0;

                // Calculate height for this row based on namaBahan length
                $nameW = $cw[1] - 2;
                $nameLines = max(1, ceil($this->GetStringWidth($namaBahan) / $nameW));
                $rowH = max(5, $nameLines * 3 + 2);

                $fillGray = ($rowIdx % 2 == 0);
                $this->SetFillColor(242, 242, 242);
                $this->SetFont('Arial', '', 6.5);

                $yr = $this->GetY();
                $xc = $m;

                // Draw alternating row background
                if ($fillGray) {
                    $this->Rect($xc, $yr, $tw, $rowH, 'F');
                }

                $colValues = [
                    0 => $r === 0 ? (string)($rowIdx + 1) : '',
                    1 => $r === 0 ? $namaBahan : '',
                    2 => $r === 0 ? $supplierName : '',
                    3 => $batchNo,
                    4 => $fmt($qty) . ' ' . $uomSymbol,
                    5 => $r === 0 ? $status : '',
                ];

                foreach ($colValues as $j => $val) {
                    if ($val !== '') {
                        $a = in_array($j, [0, 4, 5]) ? 'C' : 'L';
                        if ($j === 1) {
                            $this->SetXY($xc + 1, $yr + 1);
                            $this->MultiCell($cw[$j] - 2, 3, $val, 0, 'L');
                        } else {
                            $this->SetXY($xc + 1, $yr + ($rowH - 5) / 2);
                            $this->Cell($cw[$j] - 2, 5, $val, 0, 0, $a);
                        }
                    }
                    $xc += $cw[$j];
                }
                $this->SetY($yr + $rowH);
                $rowIdx++;
            }
        }

        $this->Line($m, $this->GetY(), $m + $tw, $this->GetY());
    }

    public function Header()
    {
    }

    public function Footer()
    {
    }
}
