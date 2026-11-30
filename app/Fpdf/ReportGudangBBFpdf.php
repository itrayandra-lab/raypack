<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class ReportGudangBBFpdf extends Fpdf
{
    protected $title;
    protected $filters = [];
    protected $orientation = 'L';
    protected $margin = 8;
    protected $pageW = 297;
    protected $pageH = 210;

    public function __construct(string $title, array $filters = [], string $orientation = 'L')
    {
        parent::__construct($orientation, 'mm', 'A4');
        $this->orientation = $orientation;
        $this->pageW = $orientation === 'P' ? 210 : 297;
        $this->pageH = $orientation === 'P' ? 297 : 210;
        $this->title = $title;
        $this->filters = $filters;
    }

    public function Header()
    {
        $this->drawWatermark();
        $this->drawCompanyHeader();
        $this->drawLine();
    }

    public function Footer()
    {
    }

    public function build(array $rows, string $type)
    {
        $this->SetMargins($this->margin, $this->margin, $this->margin);
        $this->SetAutoPageBreak(true, 18);
        $this->AliasNbPages();

        $this->AddPage();
        $this->drawInfo();
        $this->drawTable($rows, $type);

        return $this->Output('S', $this->getFilename($type));
    }

    public function getFilename(string $type): string
    {
        return 'Laporan_Gudang_BB_' . $type . '_' . date('Ymd_His') . '.pdf';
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
        $titleX = $this->orientation === 'P' ? 105 : 160;
        $this->SetX($titleX);
        $size = 11;
        $this->SetFont('Arial', 'B', $size);
        $avail = $this->pageW - $titleX - $this->margin;
        while ($size > 8 && $this->GetStringWidth($this->title) > $avail) {
            $size--;
            $this->SetFont('Arial', 'B', $size);
        }
        $this->Cell(0, 7, $this->title, 0, 1, 'R');
        $this->SetX($titleX);
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 4, 'Hal ' . $this->PageNo() . ' / {nb}', 0, 1, 'R');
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

    protected function fmtIndoDate($date): string
    {
        if (empty($date)) return '-';
        $d = \Carbon\Carbon::parse($date);
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return $d->format('d') . ' ' . $months[$d->month - 1] . ' ' . $d->year;
    }

    protected function countLines(string $text, float $width): int
    {
        if ($text === '') return 1;
        $lines = 1;
        $cur = '';
        foreach (preg_split('/\s+/', trim($text)) as $word) {
            $test = $cur === '' ? $word : $cur . ' ' . $word;
            if ($this->GetStringWidth($test) <= $width) {
                $cur = $test;
            } else {
                $lines++;
                $cur = $word;
            }
        }
        return max(1, $lines);
    }

    protected function drawInfo()
    {
        $this->SetY($this->GetY() + 6);
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(30, 30, 30);

        $f = $this->filters;
        $parts = [];

        if (!empty($f['date_from']) || !empty($f['date_to'])) {
            $parts[] = 'Periode: ' . $this->fmtIndoDate($f['date_from']) . ' s/d ' . $this->fmtIndoDate($f['date_to']);
        }
        if (!empty($f['item']) && $f['item'] !== '-') {
            $parts[] = 'Item: ' . $f['item'];
        }
        if (!empty($f['supplier']) && $f['supplier'] !== '-') {
            $parts[] = 'Supplier: ' . $f['supplier'];
        }
        if (!empty($f['status_qc']) && $f['status_qc'] !== 'all') {
            $parts[] = 'Status QC: ' . $f['status_qc'];
        }
        if (!empty($f['movement']) && $f['movement'] !== 'all') {
            $parts[] = 'Jenis: ' . $f['movement'];
        }
        if (!empty($f['sort']) && $f['sort'] !== '-') {
            $parts[] = 'Urutan: ' . $f['sort'];
        }
        $parts[] = 'Tanggal Cetak: ' . $this->fmtIndoDate(date('Y-m-d')) . ' ' . date('H:i');

        $this->MultiCell(0, 4, implode('   |   ', $parts), 0, 'L');
        $this->Ln(3);
        $this->SetTextColor(0, 0, 0);
    }

    protected function tableDef(string $type): array
    {
        $defs = [
            'rekap' => [
                'headers' => ['No', 'Batch Number', 'Nama Item', 'Kategori', 'Supplier', 'Satuan', 'Qty Total', 'Qty Tersedia', 'Qty Reserved', 'Status QC', 'Tgl Masuk', 'Tgl Exp'],
                'widths'  => [10, 30, 56, 18, 45, 14, 18, 20, 18, 16, 18, 18],
                'keys'    => ['batch_number', 'item_name', 'item_category', 'supplier_name', 'uom_name', 'qty_total', 'qty_available', 'qty_reserved', 'status_qc', 'date_in', 'expiry_date'],
                'aligns'  => ['C', 'L', 'L', 'C', 'L', 'C', 'R', 'R', 'R', 'C', 'C', 'C'],
            ],
            'mutasi' => [
                'headers' => ['No', 'Nama Item', 'Jumlah Batch', 'Satuan', 'Saldo Awal', 'Masuk', 'Keluar', 'Saldo Akhir'],
                'widths'  => [10, 121, 22, 18, 28, 27, 27, 28],
                'keys'    => ['item_name', 'batch_count', 'uom_name', 'saldo_awal', 'masuk', 'keluar', 'saldo_akhir'],
                'aligns'  => ['C', 'L', 'C', 'C', 'R', 'R', 'R', 'R'],
            ],
            'pergerakan' => [
                'headers' => ['No', 'Tanggal', 'Batch Number', 'Nama Item', 'Jenis', 'Qty Perubahan', 'Sisa', 'No. Referensi', 'Catatan'],
                'widths'  => [10, 20, 28, 55, 22, 20, 20, 40, 66],
                'keys'    => ['tanggal', 'batch_number', 'item_name', 'movement_type', 'qty_change', 'sisa', 'reference_no', 'notes'],
                'aligns'  => ['C', 'C', 'L', 'L', 'C', 'R', 'R', 'C', 'L'],
            ],
            'opname' => [
                'headers' => ['No', 'Batch', 'Nama Dagang', 'Supplier', 'Stok', 'Stok Real (SO)', 'Selisih'],
                'widths'  => [10, 25, 58, 45, 20, 20, 16],
                'keys'    => ['batch_number', 'item_name', 'supplier_name', 'stok', 'stok_real', 'selisih'],
                'aligns'  => ['C', 'L', 'L', 'L', 'R', 'R', 'R'],
            ],
        ];

        return $defs[$type] ?? $defs['rekap'];
    }

    protected function drawTable(array $rows, string $type)
    {
        $def = $this->tableDef($type);
        [$headers, $widths, $keys, $aligns] = [$def['headers'], $def['widths'], $def['keys'], $def['aligns']];
        $lineH = 3.8;

        $this->drawTableHeader($headers, $widths, $aligns);

        $this->SetFont('Arial', '', 7);
        $rowNo = 1;

        foreach ($rows as $r) {
            $this->SetFont('Arial', '', 7);

            $texts = [(string) $rowNo];
            foreach ($keys as $k) {
                $texts[] = (string) ($r[$k] ?? '');
            }

            $rowH = $lineH + 1.2;
            foreach ($texts as $i => $t) {
                if ($t === '') continue;
                $nb = $this->countLines($t, $widths[$i] - 3.6);
                $rowH = max($rowH, $nb * $lineH + 1.4);
            }

            $y = $this->GetY();
            if ($y + $rowH > $this->PageBreakTrigger) {
                $this->AddPage();
                $this->drawTableHeader($headers, $widths, $aligns);
                $this->SetFont('Arial', '', 7);
                $y = $this->GetY();
            }

            $x = $this->margin;
            foreach ($texts as $i => $t) {
                $this->Rect($x, $y, $widths[$i], $rowH);
                $this->SetXY($x + 0.7, $y + 0.6);
                $this->MultiCell($widths[$i] - 1.4, $lineH, $t, 0, $aligns[$i]);
                $x += $widths[$i];
            }

            $this->SetY($y + $rowH);
            $rowNo++;
        }
    }

    protected function drawTableHeader(array $headers, array $widths, array $aligns)
    {
        $h = 8;
        $y = $this->GetY();
        $x = $this->margin;

        $this->SetFillColor(230, 230, 230);
        $this->SetTextColor(0, 0, 0);

        foreach ($headers as $i => $hText) {
            $size = 7;
            $this->SetFont('Arial', 'B', $size);
            $avail = $widths[$i] - 1.2;
            while ($size > 5 && $this->GetStringWidth($hText) > $avail) {
                $size--;
                $this->SetFont('Arial', 'B', $size);
            }
            $this->Rect($x, $y, $widths[$i], $h, 'FD');
            $this->SetXY($x, $y + ($h - 3.8) / 2);
            $this->Cell($widths[$i], 3.8, $hText, 0, 0, 'C');
            $x += $widths[$i];
        }

        $this->SetY($y + $h);
    }
}