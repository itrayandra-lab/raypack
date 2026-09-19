<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class ProduksiRencanaPrintFpdf extends Fpdf
{
    protected $items;
    protected $user;
    protected $periode;

    protected $pageW = 297;
    protected $pageH = 210;
    protected $margin = 8;
    protected $tableX;
    protected $tableW;
    protected $colX = [];
    protected $header = ['No', 'Batch', 'Nama Produk', 'Netto', 'Qty Batch (gr)', 'Estimasi (pcs)', 'Rencana Produksi', 'Keterangan'];
    protected $colW = [8, 32, 65, 28, 28, 32, 32, 56];

    public function __construct($items, $user, $periode)
    {
        parent::__construct('L', 'mm', 'A4');
        $this->items = $items;
        $this->user = $user;
        $this->periode = $periode;
        $this->tableX = $this->margin;
        $this->tableW = array_sum($this->colW);
        $this->colX = [$this->tableX];
        foreach ($this->colW as $width) {
            $this->colX[] = end($this->colX) + $width;
        }

        $this->SetMargins($this->margin, $this->margin, $this->margin);
        $this->SetAutoPageBreak(true, 15);
        $this->AliasNbPages();
    }

    public function build()
    {
        $this->AddPage();
        $this->drawWatermark();
        $this->drawCompanyHeader();
        $this->drawLine();
        $this->drawTable();
        $this->drawSignature();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        return 'RENCANA-PRODUKSI-' . date('dmy') . '.pdf';
    }

    protected function drawWatermark()
    {
        $wmPath = public_path('assets/watermak.png');
        if (file_exists($wmPath)) {
            $this->Image($wmPath, ($this->pageW - 80) / 2, ($this->pageH - 50) / 2, 80, 50);
        }
    }

    protected function drawCompanyHeader()
    {
        $startY = $this->GetY();
        $logoPath = public_path('assets/logo.png');
        if (file_exists($logoPath)) {
            $this->Image($logoPath, $this->margin, $startY, 30);
        }

        $this->SetFont('Arial', 'B', 10);
        $this->SetXY(42, $startY + 1);
        $this->Cell(80, 5, 'Lunaray Beauty Factory', 0, 1, 'L');

        $this->SetFont('Arial', '', 6);
        $this->SetX(42);
        $this->MultiCell(80, 2.5, "Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih,\nKabupaten Bandung, Jawa Barat 40217", 0, 'L');
        $this->SetX(42);
        $this->Cell(80, 2.5, 'Telp. 0822-8959-4567 / (022) 86691991', 0, 1, 'L');
        $yKiri = $this->GetY();

        $this->SetY($startY);
        $this->SetX(105);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 7, 'RENCANA PRODUKSI', 0, 1, 'R');
        $this->SetX(105);
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 4, 'Periode: ' . $this->periode, 0, 1, 'R');
        $yKanan = $this->GetY();

        $this->SetY(max($yKiri, $yKanan) + 2);
    }

    protected function drawLine()
    {
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $this->Line($this->margin, $this->GetY(), $this->pageW - $this->margin, $this->GetY());
        $this->Ln(4);
    }

    protected function printTableHeader()
    {
        $this->SetDrawColor(180, 180, 180);
        $this->SetLineWidth(0.3);

        $y = $this->GetY();
        $h = 8;

        // Top line
        $this->Line($this->tableX, $y, $this->tableX + $this->tableW, $y);

        // Left vertical line
        $this->Line($this->tableX, $y, $this->tableX, $y + $h);

        $this->SetFont('Arial', 'B', 8.5);
        $this->SetFillColor(230, 230, 230);
        $this->SetTextColor(0, 0, 0);
        $this->SetX($this->tableX);

        foreach ($this->header as $i => $title) {
            $align = in_array($i, [0, 2, 4, 5, 6]) ? 'C' : 'L';
            $pad = ($align === 'L') ? '  ' : '';
            $this->Cell($this->colW[$i], $h, $pad . $title, 0, 0, $align, true);
        }

        // Bottom header line
        $this->SetY($y + $h);
        $this->Line($this->tableX, $this->GetY(), $this->tableX + $this->tableW, $this->GetY());

        // Right vertical line
        $this->Line($this->tableX + $this->tableW, $y, $this->tableX + $this->tableW, $y + $h);
    }

    protected function drawTable()
    {
        $this->printTableHeader();
        $this->SetTextColor(0, 0, 0);

        $rowH = 6;
        $colCount = count($this->header);

        foreach ($this->items as $i => $pi) {
            if ($this->GetY() > $this->pageH - 35) {
                $this->SetDrawColor(180, 180, 180);
                $this->SetLineWidth(0.3);
                $this->Line($this->tableX, $this->GetY(), $this->tableX + $this->tableW, $this->GetY());
                $this->AddPage();
                $this->printTableHeader();
            }

            $uom = $pi->uom_symbol ?? 'gr';
            $kgFactor = in_array($uom, ['kg', 'L']) ? 1 : 0.001;
            $product = trim((mb_strtoupper($pi->brand_name ?? '')) . ' ' . ($pi->product_name ?? '-'));
            $qtyInUom = (float)($pi->production_total_production ?? 0) > 0
                ? (float) $pi->production_total_production
                : ((float)$pi->qty / $kgFactor);
            $nettoVal = (float)($pi->production_netto ?? 0);
            $estimasi = ($nettoVal > 0) ? number_format(round($qtyInUom / $nettoVal), 0, ',', '.') . ' pcs' : '-';

            $rowData = [
                $i + 1,
                $pi->batch_no,
                $product,
                $pi->production_netto ? $this->fmtNum($pi->production_netto) . ' ' . $uom : '-',
                $this->fmtNum($qtyInUom) . ' ' . $uom,
                $estimasi,
                $pi->production_date ? $this->fmtDateId($pi->production_date) : '-',
                $pi->production_notes ?? $pi->notes ?? '-',
            ];

            $fill = ($i % 2 == 0) ? [242, 242, 242] : [255, 255, 255];
            $this->SetFillColor($fill[0], $fill[1], $fill[2]);
            $this->SetFont('Arial', '', 7.5);

            $rowY = $this->GetY();

            // Pre-calculate actual row height based on multi-line columns (Nama Produk & Keterangan)
            $this->SetFont('Arial', '', 7.5);
            $productLines = $this->countCellLines($this->colW[2] - 2, $rowData[2]);
            $notesLines   = $this->countCellLines($this->colW[7] - 2, $rowData[7]);
            $textRowH     = max($productLines, $notesLines) * 4.5 + 1;
            $actualRowH   = max($rowH, $textRowH);
            $actualEndY   = $rowY + $actualRowH;

            // Draw fills for all columns, covering full actualRowH
            $this->SetFillColor($fill[0], $fill[1], $fill[2]);
            for ($j = 0; $j < $colCount; $j++) {
                $this->Rect($this->colX[$j], $rowY, $this->colW[$j], $actualRowH, 'F');
            }

            $this->SetTextColor(0, 0, 0);

            // Nama Produk (multi-line, col 2) - vertically centered within row
            $productBlockH = $productLines * 4.5;
            $productStartY = $rowY + max(0, ($actualRowH - $productBlockH) / 2);
            $this->SetXY($this->colX[2], $productStartY);
            $this->MultiCell($this->colW[2], 4.5, $rowData[2], 0, 'C', false);

            // Single-line columns 0, 1, 3, 4, 5, 6
            for ($j = 0; $j <= 6; $j++) {
                if ($j == 2) continue;
                $align = in_array($j, [0, 4, 5, 6]) ? 'C' : 'L';
                $pad = ($align === 'L' && $j !== 0) ? '  ' : '';
                $this->SetXY($this->colX[$j], $rowY + ($actualRowH - 5) / 2);
                $this->Cell($this->colW[$j], 5, $pad . $rowData[$j], 0, 0, $align, false);
            }

            // Keterangan (multi-line, col 7)
            $this->SetXY($this->colX[7] + 1, $rowY + 0.5);
            $this->MultiCell($this->colW[7] - 2, 4.5, $rowData[7], 0, 'L', false);

            // Left vertical line
            $this->SetDrawColor(180, 180, 180);
            $this->SetLineWidth(0.3);
            $this->Line($this->tableX, $rowY, $this->tableX, $actualEndY);

            // Right vertical line
            $this->Line($this->tableX + $this->tableW, $rowY, $this->tableX + $this->tableW, $actualEndY);

            $this->SetY($actualEndY);
        }

        // Bottom table line
        $this->SetDrawColor(180, 180, 180);
        $this->SetLineWidth(0.3);
        $this->Line($this->tableX, $this->GetY(), $this->tableX + $this->tableW, $this->GetY());
        $this->Ln(3);
    }

    protected function drawSignature()
    {
        if ($this->GetY() > $this->pageH - 45) {
            $this->AddPage();
        } else {
            $this->Ln(8);
        }

        $signX = $this->pageW - $this->margin - 80;
        $name = $this->user->name ?? $this->user->username ?? '( _______________ )';
        $divisi = $this->user->division_name ?? 'PPIC';

        $this->SetX($signX);
        $this->SetFont('Arial', '', 10);
        $this->Cell(80, 5, 'Dibuat Oleh,', 0, 1, 'C');

        $this->Ln(15);

        $lineY = $this->GetY();
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $this->Line($signX, $lineY, $signX + 80, $lineY);
        $this->Ln(1);

        $this->SetX($signX);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(80, 5, $name, 0, 1, 'C');

        $this->SetX($signX);
        $this->SetFont('Arial', 'I', 9);
        $this->Cell(80, 5, $divisi, 0, 1, 'C');
    }

    protected function countCellLines($w, $text)
    {
        $text = str_replace("\r", '', (string)$text);
        $cw = $this->CurrentFont['cw'];
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $nb = strlen($text);
        if ($nb > 0 && $text[$nb - 1] === "\n") $nb--;
        $l = 0;
        $nl = 1;
        for ($i = 0; $i < $nb; $i++) {
            $c = $text[$i];
            if ($c === "\n") {
                $l = 0;
                $nl++;
                continue;
            }
            $l += $cw[$c];
            if ($l > $wmax) {
                $l = 0;
                $nl++;
            }
        }
        return $nl;
    }

    protected function fmtDateId($date)
    {
        if (!$date) return '-';
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $t = strtotime($date);
        return date('d', $t) . ' ' . $months[(int)date('m', $t) - 1] . ' ' . date('Y', $t);
    }

    protected function fmtNum($v)
    {
        $v = (float)$v;
        if ($v == (int)$v) return number_format($v, 0, ',', '.');
        return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
    }
}
