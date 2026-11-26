<?php

namespace App\Fpdf;

use App\Models\Quotation;
use Codedge\Fpdf\Fpdf\Fpdf;

/**
 * Surat Penawaran Harga (quotation) dengan header & footer letterhead company.
 */
class QuotationPrintFpdf extends Fpdf
{
    protected Quotation $quotation;
    protected $company;
    protected string $signerName;
    protected ?string $signaturePath;
    protected array $color = [0, 84, 150];
    protected ?string $headerPath = null;
    protected ?string $footerPath = null;
    protected float $headerH = 0;
    protected float $footerH = 0;
    protected float $lm = 14;
    protected float $rm = 14;

    public function __construct(Quotation $quotation, string $signerName, ?string $signaturePath)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->quotation = $quotation;
        $this->company = $quotation->company;
        $this->signerName = $signerName;
        $this->signaturePath = $this->resolve($signaturePath);

        $hex = ltrim((string) ($this->company?->color ?? ''), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            $this->color = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
        }

        $this->headerPath = $this->resolve($this->company?->letterhead_portrait_header);
        $this->footerPath = $this->resolve($this->company?->letterhead_portrait_footer);
        $this->headerH = $this->imageHeight($this->headerPath);
        $this->footerH = $this->imageHeight($this->footerPath);

        $this->SetMargins($this->lm, $this->headerH > 0 ? $this->headerH + 4 : 32, $this->rm);
        $this->SetAutoPageBreak(true, $this->footerH > 0 ? $this->footerH + 4 : 14);
        $this->AliasNbPages();
    }

    public function getFilename(): string
    {
        return 'Quotation_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $this->quotation->label()) . '.pdf';
    }

    public function Header()
    {
        if ($this->headerPath) {
            $this->Image($this->headerPath, 0, 0, 210, $this->headerH);
            $this->SetTextColor(...$this->color);
            $this->SetFont('Arial', 'B', 24);
            $w = 120;
            $this->SetXY(210 - $this->rm - $w, max(2, $this->headerH / 2 - 6));
            $this->Cell($w, 12, 'PENAWARAN HARGA', 0, 0, 'R');
            $this->SetTextColor(0, 0, 0);
        } else {
            // Tanpa letterhead: nama company + judul + garis
            $this->SetTextColor(...$this->color);
            $this->SetFont('Arial', 'B', 16);
            $this->SetXY($this->lm, 10);
            $this->Cell(0, 8, $this->enc($this->company?->nama ?? ''), 0, 1, 'L');
            $this->SetFont('Arial', 'B', 20);
            $this->Cell(0, 10, 'PENAWARAN HARGA', 0, 1, 'R');
            $this->SetTextColor(0, 0, 0);
            $this->SetDrawColor(...$this->color);
            $this->Line($this->lm, 28, 210 - $this->rm, 28);
            $this->SetDrawColor(0, 0, 0);
        }
        $this->SetY($this->tMargin);
    }

    public function Footer()
    {
        if ($this->footerPath) {
            $this->Image($this->footerPath, 0, $this->h - $this->footerH, 210, $this->footerH);
        }
    }

    public function build(): string
    {
        $q = $this->quotation;
        $w = 210 - $this->lm - $this->rm;
        $this->AddPage();

        // Nomor & tanggal
        $this->SetFont('Times', 'B', 11);
        $this->Cell($w / 2, 6, $this->enc('Quotation No : ' . $q->label()), 0, 0, 'L');
        $this->Cell($w / 2, 6, $this->enc('Tangerang, ' . $q->created_at->locale('id')->isoFormat('D MMMM YYYY')), 0, 1, 'R');
        $this->Ln(3);
        $this->Cell(0, 6, $q->isJasa() ? 'Hal : Penawaran Harga Jasa' : 'Hal : Penawaran Harga Produk', 0, 1);
        $this->Ln(3);

        $this->SetFont('Times', '', 11);
        $this->MultiCell(0, 5.5, $this->enc("Kepada\nYth " . ($q->customer?->full_name ?: '-') . "\ndi Tempat"));
        $this->Ln(3);
        $this->Cell(0, 6, 'Dengan Hormat,', 0, 1);
        $this->Ln(1);
        $this->MultiCell(0, 5.5, $this->enc(($q->isJasa() ? 'Bersama surat ini kami lampirkan penawaran harga jasa di ' : 'Bersama surat ini kami lampirkan biaya manufaktur produk di ') . ($this->company?->nama ?? '-') . ':'));
        $this->Ln(3);

        if ($q->isJasa()) {
            $this->drawJasaTable($q->items, $w);
        } else {
            foreach ($q->items as $i => $item) {
                $this->drawItem($i + 1, $item, $w);
            }
        }

        $notes = $q->notes;
        if ($notes->count()) {
            $this->ensureSpace(8 + $notes->count() * 5.5);
            $this->SetFont('Times', 'B', 11);
            $this->Cell(0, 6, 'Note :', 0, 1);
            foreach ($notes as $note) {
                $this->MultiCell(0, 5.5, $this->enc('*' . $note->name));
            }
            $this->Ln(3);
        }

        $this->ensureSpace(60);
        $this->SetFont('Times', '', 11);
        $this->MultiCell(0, 5.5, $this->enc('Demikian penawaran harga dari kami, atas perhatian dan kerjasamanya kami ucapkan terima kasih.'));
        $this->Ln(4);
        $this->Cell(0, 6, 'Hormat Saya', 0, 1);
        if ($this->signaturePath) {
            $this->Image($this->signaturePath, $this->GetX(), $this->GetY() + 1, 0, 22);
        }
        $this->Ln(26);
        $this->SetFont('Times', 'U', 11);
        $this->Cell(0, 6, $this->enc($this->signerName), 0, 1);

        return $this->Output('S', $this->getFilename());
    }

    protected function drawItem(int $no, $item, float $w): void
    {
        $widths = [12, 26, 28, 44];
        $widths[] = $w - array_sum($widths);
        $rows = $item->hpp?->quotationRows ?? collect();

        $this->ensureSpace(30);
        $this->SetFont('Arial', 'B', 10);
        $this->MultiCell(0, 5, $this->enc($no . '. ' . ($item->hpp?->formula?->product_name ?? '-')));
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 4.5, $this->enc(($item->hpp?->hpp_no ?? '-') . ' - ' . ($item->hpp?->formula_number ?? '-')), 0, 1);
        $this->SetTextColor(0, 0, 0);
        $this->Ln(1);

        $this->tableHeader($widths);
        if ($rows->isEmpty()) {
            $this->SetFont('Arial', 'I', 9);
            $this->Cell($w, 7, 'Belum ada harga untuk produk ini.', 1, 1, 'L');
        }
        foreach ($rows as $n => $row) {
            $this->SetFont('Arial', '', 9);
            $ket = $this->wrap($row->keterangan ?: '-', $widths[4]);
            $h = max(7, count($ket) * 4.5 + 2.5);
            if ($this->GetY() + $h > $this->PageBreakTrigger) {
                $this->AddPage();
                $this->tableHeader($widths);
                $this->SetFont('Arial', '', 9);
            }
            $x = $this->GetX();
            $y = $this->GetY();
            $cells = [
                [(string) ($n + 1), 'C'],
                [number_format((float) $row->moq, 0, ',', '.'), 'R'],
                [rtrim(rtrim(number_format((float) $row->netto_ml, 3, ',', '.'), '0'), ','), 'R'],
                [number_format((float) $row->offer_price, 0, ',', '.'), 'R'],
            ];
            foreach ($cells as $i => [$text, $align]) {
                $this->Rect($x, $y, $widths[$i], $h);
                $this->SetXY($x, $y + ($h - 6) / 2);
                $this->SetFont('Arial', $i === 3 ? 'B' : '', 9);
                $this->Cell($widths[$i] - ($align === 'R' ? 2 : 0), 6, $this->enc($text), 0, 0, $align);
                $x += $widths[$i];
            }
            $this->SetFont('Arial', '', 9);
            $this->Rect($x, $y, $widths[4], $h);
            $this->SetXY($x + 1, $y + 1.5);
            foreach ($ket as $line) {
                $this->Cell($widths[4] - 2, 4.5, $this->enc($line), 0, 2, 'L');
            }
            $this->SetXY($this->lm, $y + $h);
        }
        $this->Ln(5);
    }

    /** Quotation jasa: satu tabel No, Nama Item, Harga, Keterangan. */
    protected function drawJasaTable($items, float $w): void
    {
        $widths = [12, 62, 36];
        $widths[] = $w - array_sum($widths);
        $header = function () use ($widths) {
            $this->SetFont('Arial', 'B', 9);
            $this->SetFillColor(245, 247, 250);
            foreach (['No', 'Nama Item', 'Harga (Rp)', 'Keterangan'] as $i => $label) {
                $this->Cell($widths[$i], 7, $this->enc($label), 1, 0, 'C', true);
            }
            $this->Ln();
        };

        $this->ensureSpace(30);
        $header();
        foreach ($items as $n => $item) {
            $this->SetFont('Arial', '', 9);
            $name = $this->wrap((string) ($item->item_name ?: '-'), $widths[1]);
            $ket = $this->wrap((string) ($item->keterangan ?: '-'), $widths[3]);
            $h = max(7, max(count($name), count($ket)) * 4.5 + 2.5);
            if ($this->GetY() + $h > $this->PageBreakTrigger) {
                $this->AddPage();
                $header();
                $this->SetFont('Arial', '', 9);
            }
            $x = $this->GetX();
            $y = $this->GetY();

            $this->Rect($x, $y, $widths[0], $h);
            $this->SetXY($x, $y + ($h - 6) / 2);
            $this->Cell($widths[0], 6, (string) ($n + 1), 0, 0, 'C');
            $x += $widths[0];

            $this->Rect($x, $y, $widths[1], $h);
            $this->SetXY($x + 1, $y + 1.5);
            foreach ($name as $line) {
                $this->Cell($widths[1] - 2, 4.5, $this->enc($line), 0, 2, 'L');
            }
            $x += $widths[1];

            $this->Rect($x, $y, $widths[2], $h);
            $this->SetXY($x, $y + ($h - 6) / 2);
            $this->SetFont('Arial', 'B', 9);
            $this->Cell($widths[2] - 2, 6, $this->enc(number_format((float) $item->price, 0, ',', '.')), 0, 0, 'R');
            $this->SetFont('Arial', '', 9);
            $x += $widths[2];

            $this->Rect($x, $y, $widths[3], $h);
            $this->SetXY($x + 1, $y + 1.5);
            foreach ($ket as $line) {
                $this->Cell($widths[3] - 2, 4.5, $this->enc($line), 0, 2, 'L');
            }
            $this->SetXY($this->lm, $y + $h);
        }
        $this->Ln(5);
    }

    protected function tableHeader(array $widths): void
    {
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(245, 247, 250);
        foreach (['No', 'MoQ (Pcs)', 'Netto (g/ml)', 'Penawaran Harga/Pcs', 'Ket'] as $i => $label) {
            $this->Cell($widths[$i], 7, $this->enc($label), 1, 0, 'C', true);
        }
        $this->Ln();
    }

    /** Pecah teks menjadi baris sesuai lebar kolom (kata terlalu panjang dipecah per karakter). */
    protected function wrap(string $text, float $width): array
    {
        $max = $width - 2;
        $lines = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $paragraph) {
            $current = '';
            foreach (preg_split('/\s+/', trim($paragraph)) as $word) {
                $candidate = $current === '' ? $word : $current . ' ' . $word;
                if ($this->GetStringWidth($this->enc($candidate)) <= $max) {
                    $current = $candidate;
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

    protected function ensureSpace(float $h): void
    {
        if ($this->GetY() + $h > $this->PageBreakTrigger) {
            $this->AddPage();
        }
    }

    protected function enc($value): string
    {
        return iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', (string) $value) ?: '';
    }

    protected function resolve($relative): ?string
    {
        if (empty($relative)) {
            return null;
        }
        $path = storage_path('app/public/' . ltrim(str_replace('storage/', '', $relative), '/'));

        return is_file($path) ? $path : null;
    }

    protected function imageHeight(?string $path): float
    {
        if (! $path) {
            return 0.0;
        }
        $info = @getimagesize($path);

        return ($info && ! empty($info[0])) ? 210 * ($info[1] / $info[0]) : 0.0;
    }
}
