<?php

namespace App\Fpdf;

use App\Models\KopBatchRecord;
use App\Models\MixingQc;
use App\Models\PackagingType;
use App\Models\QcSpecification;

/**
 * Lampiran Spesifikasi (bahan baku, bahan pengemas, ruahan, produk jadi).
 * Memakai kop Batch Record (type *_specification) dari QcInspectionPrintFpdf,
 * lalu blok info subjek dan tabel No | Tes | Spesifikasi | Metode.
 */
class QcSpecificationPrintFpdf extends QcInspectionPrintFpdf
{
    protected QcSpecification $spec;

    protected array $tblW = [14, 50, 70, 56];

    public function __construct(QcSpecification $spec, ?KopBatchRecord $kop = null)
    {
        // Lembar pemeriksaan kosong hanya untuk memenuhi konstruktor induk; isi kop memakai $kop.
        parent::__construct(null, new MixingQc(), $kop);
        $this->spec = $spec;
    }

    protected function kopTitle(): string
    {
        return $this->spec->config()['label'];
    }

    protected function kopDepartment(): string
    {
        return $this->spec->config()['department'];
    }

    public function getFilename(): string
    {
        $name = preg_replace('/[^A-Za-z0-9_-]/', '_', $this->spec->subjectName());

        return 'Spesifikasi_' . $this->spec->config()['slug'] . '_' . $name . '.pdf';
    }

    public function build(): string
    {
        $this->AddPage();
        $this->SetTextColor(0, 0, 0);

        $this->drawInfo();
        $this->drawTable();
        $this->drawAttachment();

        return $this->Output('S', $this->getFilename());
    }

    protected function drawInfo(): void
    {
        $spec = $this->spec;

        $rows = match ($spec->type) {
            QcSpecification::TYPE_RAW_MATERIAL => [
                'Nama Bahan Baku' => $spec->subjectName(),
                'Suplier' => $spec->supplierName(),
                'Bentuk Sediaan' => $spec->physical_form ?: ($spec->ingredientTechnical?->dosage_form ?: '-'),
            ],
            QcSpecification::TYPE_PACKAGING => [
                'Nama Bahan Pengemas' => $spec->subjectName(),
                'Suplier' => $spec->supplierName(),
                'Jenis Kemasan' => $spec->physical_form ?: ($spec->packagingType?->package_name ?: '-'),
            ],
            QcSpecification::TYPE_BULK => [
                'Nama Produk' => $spec->subjectName(),
                'No Formulasi' => $spec->formula?->formula_no ?: '-',
                'Penampakan' => $spec->physical_form ?: '-',
            ],
            default => [
                'Nama Produk' => $spec->subjectName(),
                'Bentuk Sediaan' => $spec->physical_form ?: '-',
            ],
        };

        foreach ($rows as $label => $value) {
            $this->SetFont('Arial', 'B', 9);
            $this->Cell(42, 6.5, $this->enc($label), 0, 0, 'L');
            $this->SetFont('Arial', '', 9);
            $this->Cell(4, 6.5, ':', 0, 0, 'L');
            $this->MultiCell(0, 6.5, $this->enc((string) $value), 0, 'L');
        }

        $this->Ln(6);
    }

    /** Bahan pengemas & produk jadi: foto di bawah tabel (kotak LAMPIRAN). Tanpa foto, judul LAMPIRAN tidak dicetak. */
    protected function drawAttachment(): void
    {
        if (! in_array($this->spec->type, [QcSpecification::TYPE_PACKAGING, QcSpecification::TYPE_FINISHED_GOOD], true) || ! $this->spec->image) {
            return;
        }
        $path = storage_path('app/public/' . ltrim($this->spec->image, '/'));
        if (! is_file($path)) {
            return;
        }

        $w = array_sum($this->tblW);
        $boxH = 85;
        $this->Ln(6);
        $this->ensureSpace(8 + $boxH);
        $x = $this->GetX();
        $y = $this->GetY();
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(255, 255, 0);
        $this->Cell($w, 8, 'LAMPIRAN', 1, 1, 'C', true);
        $this->Rect($x, $y + 8, $w, $boxH);
        $this->fitImage($path, $x + 2, $y + 10, $w - 4, $boxH - 4);
        $this->SetXY($x, $y + 8 + $boxH);
    }

    protected function drawTable(): void
    {
        $w = $this->tblW;
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(190, 190, 190);
        foreach (['No.', 'Tes', 'Spesifikasi', 'Metode'] as $i => $label) {
            $this->Cell($w[$i], 8, $label, 1, $i === 3 ? 1 : 0, 'C', true);
        }

        $this->SetFont('Arial', '', 9);
        $isPackaging = $this->spec->type === QcSpecification::TYPE_PACKAGING;
        $section = null;
        $no = 0;

        foreach ($this->spec->items as $item) {
            $point = (string) $item->specification_point;

            // Kemasan: "WADAH - Bentuk" -> baris judul kuning WADAH, nomor mulai dari 1 per bagian.
            if ($isPackaging && str_contains($point, ' - ')) {
                [$sec, $point] = explode(' - ', $point, 2);
                if ($sec !== $section) {
                    $section = $sec;
                    $no = 0;
                    $this->ensureSpace(16);
                    $this->SetFont('Arial', 'B', 9);
                    $this->SetFillColor(255, 255, 0);
                    $this->Cell(array_sum($w), 7, $this->enc($section), 1, 1, 'C', true);
                    $this->SetFont('Arial', '', 9);
                }
            }
            $no++;

            $cells = [$no, $point, (string) \App\Support\QcUnit::display($point, (string) $item->specification), (string) $item->method];
            $lines = 1;
            foreach ($cells as $k => $v) {
                $lines = max($lines, $this->getNbLines($w[$k] - 3, $this->enc((string) $v)));
            }
            $h = max(8, $lines * 4.5 + 3.5);
            $this->ensureSpace($h);
            $x = $this->GetX();
            $y = $this->GetY();
            foreach ($cells as $k => $v) {
                $cx = $x + array_sum(array_slice($w, 0, $k));
                $this->Rect($cx, $y, $w[$k], $h);
                $this->SetXY($cx + 1.5, $y + 2);
                $this->MultiCell($w[$k] - 3, 4.5, $this->enc((string) $v), 0, $k === 0 ? 'C' : 'L');
            }
            $this->SetXY($x, $y + $h);
        }
    }
}
