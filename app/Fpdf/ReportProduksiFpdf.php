<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

class ReportProduksiFpdf extends Fpdf
{
    protected string $title;
    protected array $filters = [];
    protected string $orientation = 'L';
    protected float $margin = 8;
    protected float $pageW = 297;
    protected float $pageH = 210;

    private const HEADERS = [
        'No', 'Tgl', 'Batch', 'No PO', 'Kategori', 'Produk', 'Netto', 'Formula',
        'Qty', 'Lot', 'Mesin', 'Kemasan', 'Status', 'ED', 'Keterangan',
    ];

    private const WIDTHS = [8, 16, 18, 28, 18, 44, 16, 16, 16, 10, 20, 20, 16, 16, 19];

    private const KEYS = [
        'production_date', 'batch_no', 'po_numbers', 'category', 'product_name',
        'netto', 'formula_no', 'qty', 'total_lot', 'machine', 'packaging',
        'status', 'expired_date', 'notes',
    ];

    private const ALIGNS = [
        'C', 'C', 'L', 'L', 'C', 'L', 'C', 'C', 'R', 'C', 'L', 'L', 'C', 'C', 'L',
    ];

    public function __construct(string $title, array $filters = [])
    {
        parent::__construct('L', 'mm', 'A4');
        $this->title = $title;
        $this->filters = $filters;
    }

    public function Header()
    {
        $this->drawCompanyHeader();
        $this->drawLine();
    }

    public function Footer()
    {
    }

    public function build(array $rows): string
    {
        $this->SetMargins($this->margin, $this->margin, $this->margin);
        $this->SetAutoPageBreak(true, 18);
        $this->AliasNbPages();

        $this->AddPage();
        $this->drawInfo();
        $this->drawTable($rows);

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename(): string
    {
        return 'Laporan_Rekap_Produksi_' . date('Ymd_His') . '.pdf';
    }

    protected function drawCompanyHeader(): void
    {
        $startY = $this->GetY();
        $logo = public_path('assets/logo.png');
        if (file_exists($logo)) {
            $this->Image($logo, $this->margin, $startY, 30);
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
        $this->SetX(155);
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 7, $this->title, 0, 1, 'R');
        $this->SetX(155);
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 4, 'Hal ' . $this->PageNo() . ' / {nb}', 0, 1, 'R');
        $yKanan = $this->GetY();

        $this->SetY(max($yKiri, $yKanan) + 2);
    }

    protected function drawLine(): void
    {
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $this->Line($this->margin, $this->GetY(), $this->pageW - $this->margin, $this->GetY());
        $this->Ln(4);
    }

    protected function fmtIndoDate($date): string
    {
        if (empty($date)) {
            return '-';
        }
        return \Carbon\Carbon::parse($date)->format('d/m/Y');
    }

    protected function countLines(string $text, float $width): int
    {
        if ($text === '') {
            return 1;
        }
        $lines = 1;
        $current = '';
        foreach (preg_split('/\s+/', trim($text)) as $word) {
            $test = $current === '' ? $word : $current . ' ' . $word;
            if ($this->GetStringWidth($test) <= $width) {
                $current = $test;
            } else {
                $lines++;
                $current = $word;
            }
        }
        return max(1, $lines);
    }

    protected function drawInfo(): void
    {
        $this->SetY($this->GetY() + 5);
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(30, 30, 30);

        $f = $this->filters;
        $parts = [];

        if (!empty($f['date_from']) || !empty($f['date_to'])) {
            $parts[] = 'Periode: ' . $this->fmtIndoDate($f['date_from']) . ' s/d ' . $this->fmtIndoDate($f['date_to']);
        }
        if (!empty($f['status']) && $f['status'] !== 'all') {
            $parts[] = 'Status: ' . $f['status'];
        }
        if (!empty($f['category']) && $f['category'] !== 'all') {
            $parts[] = 'Kategori: ' . $f['category'];
        }
        if (!empty($f['product'])) {
            $parts[] = 'Produk: ' . $f['product'];
        }
        if (!empty($f['po_number'])) {
            $parts[] = 'PO: ' . $f['po_number'];
        }
        if (!empty($f['batch'])) {
            $parts[] = 'Batch: ' . $f['batch'];
        }
        $parts[] = 'Tanggal Cetak: ' . date('d/m/Y H:i');

        $this->MultiCell(0, 4, implode('   |   ', $parts), 0, 'L');
        $this->Ln(3);
        $this->SetTextColor(0, 0, 0);
    }

    protected function drawTable(array $rows): void
    {
        $headers = self::HEADERS;
        $widths = self::WIDTHS;
        $keys = self::KEYS;
        $aligns = self::ALIGNS;
        $lineH = 3.8;

        $this->drawTableHeader($headers, $widths);
        $this->SetFont('Arial', '', 7);

        $no = 1;
        foreach ($rows as $r) {
            $texts = [(string) $no];
            foreach ($keys as $key) {
                $texts[] = (string) ($r[$key] ?? '');
            }

            $rowH = $lineH + 1.2;
            foreach ($texts as $i => $text) {
                if ($text === '') {
                    continue;
                }
                $rowH = max($rowH, $this->countLines($text, $widths[$i] - 3.6) * $lineH + 1.4);
            }

            if ($this->GetY() + $rowH > $this->PageBreakTrigger) {
                $this->AddPage();
                $this->drawTableHeader($headers, $widths);
                $this->SetFont('Arial', '', 7);
            }

            $y = $this->GetY();
            $x = $this->margin;
            foreach ($texts as $i => $text) {
                $this->Rect($x, $y, $widths[$i], $rowH);
                $this->SetXY($x + 0.7, $y + 0.6);
                $this->MultiCell($widths[$i] - 1.4, $lineH, $text, 0, $aligns[$i]);
                $x += $widths[$i];
            }

            $this->SetY($y + $rowH);
            $no++;
        }
    }

    protected function drawTableHeader(array $headers, array $widths): void
    {
        $h = 8;
        $y = $this->GetY();
        $x = $this->margin;

        $this->SetFillColor(230, 230, 230);
        $this->SetTextColor(0, 0, 0);

        foreach ($headers as $i => $text) {
            $size = 7;
            $this->SetFont('Arial', 'B', $size);
            while ($size > 5 && $this->GetStringWidth($text) > $widths[$i] - 1.2) {
                $size--;
                $this->SetFont('Arial', 'B', $size);
            }
            $this->Rect($x, $y, $widths[$i], $h, 'FD');
            $this->SetXY($x, $y + ($h - 3.8) / 2);
            $this->Cell($widths[$i], 3.8, $text, 0, 0, 'C');
            $x += $widths[$i];
        }

        $this->SetY($y + $h);
    }
}
