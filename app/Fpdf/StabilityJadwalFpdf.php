<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;

/**
 * PDF jadwal pengecekan uji stabilitas: satu baris per data, satu kolom per titik uji.
 * Sel hijau = sudah dikerjakan, merah = terlambat, bingkai tebal = jatuh di rentang yang dipilih.
 */
class StabilityJadwalFpdf extends Fpdf
{
    private array $labels;
    private array $rows;
    private string $rangeLabel;

    private float $wNo = 8;
    private float $wProduct = 52;
    private float $wSummary = 46;
    private float $wPoint = 0;
    private float $rowLineH = 3.6;

    /**
     * @param  string[]  $labels  judul kolom titik uji
     * @param  array<int, array{product:string, code:string, summary:string, cells:array<int, array{date:string, status:string, highlight:bool}>}>  $rows
     */
    public function __construct(array $labels, array $rows, string $rangeLabel)
    {
        parent::__construct('L', 'mm', 'A4');
        $this->labels = $labels;
        $this->rows = $rows;
        $this->rangeLabel = $rangeLabel;

        $this->SetMargins(8, 8, 8);
        $this->SetAutoPageBreak(true, 12);
        $this->AliasNbPages();

        $usable = 297 - 16;
        $this->wPoint = ($usable - $this->wNo - $this->wProduct - $this->wSummary) / max(1, count($labels));
    }

    public function build(): string
    {
        $this->AddPage();

        if (empty($this->rows)) {
            $this->SetFont('Arial', 'I', 10);
            $this->Cell(0, 10, 'Tidak ada data jadwal pada filter ini.', 0, 1, 'C');
        }

        foreach ($this->rows as $index => $row) {
            $this->drawRow($index + 1, $row);
        }

        return $this->Output('S');
    }

    public function Header()
    {
        $this->SetFont('Arial', 'B', 13);
        $this->Cell(0, 7, $this->t('Form Pengecekan Uji Stabilitas Produk'), 0, 1, 'C');
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5, $this->t($this->rangeLabel . '  |  Dicetak: ' . now()->format('d/m/Y H:i')), 0, 1, 'C');
        $this->Ln(2);
        $this->drawTableHeader();
    }

    public function Footer()
    {
        $this->SetY(-9);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 5, $this->t('Halaman ' . $this->PageNo() . ' / {nb}'), 0, 0, 'R');
    }

    private function drawTableHeader(): void
    {
        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(217, 234, 243);
        $this->SetDrawColor(150, 150, 150);
        $this->SetTextColor(44, 62, 80);

        $h = 8;
        $this->Cell($this->wNo, $h, 'No.', 1, 0, 'C', true);
        $this->Cell($this->wProduct, $h, $this->t('Informasi Produk'), 1, 0, 'C', true);
        $this->Cell($this->wSummary, $h, $this->t('Ringkasan Stabtest'), 1, 0, 'C', true);
        foreach ($this->labels as $label) {
            $this->Cell($this->wPoint, $h, $this->t($label), 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
    }

    private function drawRow(int $no, array $row): void
    {
        $this->SetFont('Arial', 'B', 7);
        $productLines = $this->countLines($this->wProduct - 2, $row['product']);
        $this->SetFont('Arial', '', 6.5);
        $codeLines = $this->countLines($this->wProduct - 2, $row['code']);
        $summaryLines = $this->countLines($this->wSummary - 2, $row['summary']);

        $height = max(7.0, max($productLines + $codeLines, $summaryLines) * $this->rowLineH + 2);

        if ($this->GetY() + $height > $this->PageBreakTrigger) {
            $this->AddPage();
        }

        // Tinggi baris sudah dihitung dan dipastikan muat; cegah MultiCell memecah halaman di tengah baris.
        $this->SetAutoPageBreak(false, 12);

        $x = $this->GetX();
        $y = $this->GetY();
        $this->SetDrawColor(150, 150, 150);

        // No.
        $this->SetFont('Arial', '', 7);
        $this->Rect($x, $y, $this->wNo, $height);
        $this->SetXY($x, $y + ($height - 4) / 2);
        $this->Cell($this->wNo, 4, (string) $no, 0, 0, 'C');

        // Informasi produk
        $px = $x + $this->wNo;
        $this->Rect($px, $y, $this->wProduct, $height);
        $this->SetXY($px + 1, $y + 1);
        $this->SetFont('Arial', 'B', 7);
        $this->MultiCell($this->wProduct - 2, $this->rowLineH, $this->t($row['product']), 0, 'L');
        $this->SetX($px + 1);
        $this->SetFont('Arial', '', 6.5);
        $this->SetTextColor(90, 90, 90);
        $this->MultiCell($this->wProduct - 2, $this->rowLineH, $this->t($row['code']), 0, 'L');
        $this->SetTextColor(0, 0, 0);

        // Ringkasan
        $sx = $px + $this->wProduct;
        $this->Rect($sx, $y, $this->wSummary, $height);
        $this->SetXY($sx + 1, $y + 1);
        $this->SetFont('Arial', '', 6.5);
        $this->MultiCell($this->wSummary - 2, $this->rowLineH, $this->t($row['summary']), 0, 'L');

        // Titik uji
        $cx = $sx + $this->wSummary;
        foreach ($row['cells'] as $cell) {
            if ($cell['status'] === 'done') {
                $this->SetFillColor(200, 240, 200);
            } elseif ($cell['status'] === 'late') {
                $this->SetFillColor(248, 208, 208);
            } else {
                $this->SetFillColor(255, 255, 255);
            }
            $this->Rect($cx, $y, $this->wPoint, $height, 'DF');

            if ($cell['highlight']) {
                $this->SetDrawColor(51, 122, 183);
                $this->SetLineWidth(0.6);
                $this->Rect($cx + 0.3, $y + 0.3, $this->wPoint - 0.6, $height - 0.6);
                $this->SetLineWidth(0.2);
                $this->SetDrawColor(150, 150, 150);
            }

            $this->SetFont('Arial', $cell['highlight'] ? 'B' : '', 6.5);
            $this->SetXY($cx, $y + ($height - 4) / 2);
            $this->Cell($this->wPoint, 4, $cell['date'], 0, 0, 'C');
            $cx += $this->wPoint;
        }

        $this->SetXY($x, $y + $height);
        $this->SetAutoPageBreak(true, 12);
    }

    /** Konversi UTF-8 ke encoding yang dipahami FPDF. */
    private function t(string $text): string
    {
        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);

        return $converted === false ? $text : $converted;
    }

    /** Jumlah baris yang dipakai MultiCell untuk teks pada lebar tertentu (font sudah diatur). */
    private function countLines(float $width, string $text): int
    {
        $text = $this->t($text);
        if ($text === '') {
            return 1;
        }

        $lines = 0;
        foreach (explode("\n", $text) as $paragraph) {
            $current = '';
            $count = 1;
            foreach (preg_split('/\s+/', trim($paragraph)) ?: [''] as $word) {
                $candidate = $current === '' ? $word : $current . ' ' . $word;
                if ($this->GetStringWidth($candidate) <= $width) {
                    $current = $candidate;
                    continue;
                }
                if ($current !== '') {
                    $count++;
                }
                // Kata yang lebih panjang dari lebar kolom dipecah per karakter.
                $current = $word;
                while ($this->GetStringWidth($current) > $width && strlen($current) > 1) {
                    $count++;
                    $cut = strlen($current);
                    while ($cut > 1 && $this->GetStringWidth(substr($current, 0, $cut)) > $width) {
                        $cut--;
                    }
                    $current = substr($current, $cut);
                }
            }
            $lines += $count;
        }

        return max(1, $lines);
    }
}
