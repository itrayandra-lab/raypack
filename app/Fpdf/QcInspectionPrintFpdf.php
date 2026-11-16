<?php

namespace App\Fpdf;

use App\Models\Stock;
use App\Models\MixingQc;
use Codedge\Fpdf\Fpdf\Fpdf;

/** Lembar pemeriksaan bahan baku: header info, tabel Tes/Spesifikasi/Hasil, kesimpulan. */
class QcInspectionPrintFpdf extends Fpdf
{
    public function __construct(protected Stock $stock, protected MixingQc $inspection)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->SetMargins(14, 14, 14);
        $this->SetAutoPageBreak(true, 14);
    }

    public function getFilename(): string
    {
        return 'QC_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $this->inspection->qc_no) . '.pdf';
    }

    public function build(): string
    {
        $s = $this->stock;
        $this->AddPage();
        $w = 182;

        $supplier = $s->supplier
            ? trim(($s->supplier->prefix ? $s->supplier->prefix . ' ' : '') . $s->supplier->supplier_name)
            : '-';
        $qty = rtrim(rtrim(number_format((float) $s->qty_total, 3, ',', '.'), '0'), ',');
        $name = match ($s->item_type) {
            'PackagingType' => $s->packagingType ? \App\Models\PackagingType::formatDisplayName($s->packagingType) : '-',
            default => $s->ingredientTechnical?->ingredient_name ?? $s->produk_label ?? '-',
        };

        $info = [
            'Nama Barang' => $name,
            'No. Batch' => $s->batch_number,
            'Supplier' => $supplier,
            'No. QC' => $this->inspection->qc_no,
            'Jumlah Barang' => $qty . ' ' . ($s->convertedUom?->symbol ?? $s->uom?->symbol ?? ''),
            'Tanggal Terima' => $s->date_in ? $s->date_in->format('d/m/Y') : '-',
        ];
        foreach ($info as $label => $value) {
            $this->SetFont('Arial', 'B', 10);
            $this->Cell(38, 8, $this->enc($label), 0, 0);
            $this->Cell(5, 8, ':', 0, 0);
            $this->SetFont('Arial', '', 10);
            $this->Cell($w - 43, 8, $this->enc($value), 0, 1);
        }
        $this->Ln(6);

        // Tabel tes
        $cols = [12, 48, 61, 61];
        $this->SetFont('Arial', '', 10);
        $this->SetFillColor(191, 191, 191);
        foreach (['No.', 'Tes', 'Spesifikasi', 'Hasil'] as $i => $h) {
            $this->Cell($cols[$i], 8, $h, 1, 0, 'C', true);
        }
        $this->Ln();
        foreach ($this->inspection->stockRows() as $n => $row) {
            $lines = max(
                count($this->wrap($row['spesifikasi'], $cols[2])),
                count($this->wrap($row['hasil'], $cols[3])),
                1
            );
            $h = max(8.5, $lines * 5 + 3.5);
            $x = $this->GetX();
            $y = $this->GetY();
            foreach ([(string) ($n + 1), $row['tes'], $row['spesifikasi'], $row['hasil']] as $i => $text) {
                $this->Rect($x, $y, $cols[$i], $h);
                if ($i < 2) {
                    $this->SetXY($x + 1.5, $y + 1.5);
                    $this->Cell($cols[$i] - 3, 5, $this->enc($text), 0, 0, 'L');
                } else {
                    $this->SetXY($x + 1.5, $y + 1.5);
                    foreach ($this->wrap($text, $cols[$i]) as $line) {
                        $this->Cell($cols[$i] - 3, 5, $this->enc($line), 0, 2, 'L');
                    }
                }
                $x += $cols[$i];
            }
            $this->SetXY(14, $y + $h);
        }

        // Kesimpulan + hasil pemeriksaan
        $y = $this->GetY();
        $leftW = 91;
        $rightW = $w - $leftW;
        $boxH = 36;
        $this->Rect(14, $y, $leftW, $boxH);
        $this->SetXY(15.5, $y + 1.5);
        $this->Cell($leftW - 3, 5, 'Kesimpulan :', 0, 2, 'L');
        foreach ($this->wrap((string) $this->inspection->kesimpulan, $leftW) as $line) {
            $this->Cell($leftW - 3, 5, $this->enc($line), 0, 2, 'L');
        }

        $rx = 14 + $leftW;
        $this->Rect($rx, $y, $rightW, 10);
        $this->SetXY($rx + 1.5, $y + 2.5);
        $this->Cell($rightW - 3, 5, 'Hasil Pemeriksaan :', 0, 0, 'L');

        $status = match ($this->stock->status_qc) {
            'Release' => 0,
            'Tolak' => 1,
            'Karantina' => 2,
            default => null,
        };
        $cw = $rightW / 3;
        $this->SetXY($rx, $y + 10 + 4);
        foreach (['Lulus', 'Tolak', 'Pending'] as $i => $label) {
            $this->Cell($cw, 8, $label, 1, 0, 'C');
        }
        $this->SetXY($rx, $y + 22);
        foreach ([0, 1, 2] as $i) {
            $this->Cell($cw, 8, $status === $i ? chr(149) : '', 1, 0, 'C');
        }

        return $this->Output('S', $this->getFilename());
    }

    protected function wrap(string $text, float $width): array
    {
        $max = $width - 4;
        $lines = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $paragraph) {
            $current = '';
            foreach (preg_split('/\s+/', trim($paragraph)) as $word) {
                $cand = $current === '' ? $word : $current . ' ' . $word;
                if ($this->GetStringWidth($this->enc($cand)) <= $max) {
                    $current = $cand;
                    continue;
                }
                if ($current !== '') {
                    $lines[] = $current;
                }
                while ($this->GetStringWidth($this->enc($word)) > $max && mb_strlen($word) > 1) {
                    $cut = mb_strlen($word);
                    while ($cut > 1 && $this->GetStringWidth($this->enc(mb_substr($word, 0, $cut))) > $max) {
                        $cut--;
                    }
                    $lines[] = mb_substr($word, 0, $cut);
                    $word = mb_substr($word, $cut);
                }
                $current = $word;
            }
            $lines[] = $current;
        }

        return $lines;
    }

    protected function enc($value): string
    {
        return iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', (string) $value) ?: '';
    }
}
