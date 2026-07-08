<?php

namespace App\Fpdf;

use App\Models\Formula;
use Codedge\Fpdf\Fpdf\Fpdf;

class FormulaPrintFpdf extends Fpdf
{
    protected $formula;
    protected $fullWidth = 204;
    protected $primaryBlue = [17, 85, 204];
    protected $lightBlue = [238, 243, 252];
    protected $colLabel = 35;
    protected $colValue = 67;

    public function __construct($formula)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->formula = $formula;
        $this->SetMargins(3, 3, 3);
        $this->SetAutoPageBreak(true, 3);
    }

    public function build()
    {
        $formula = $this->formula;

        $packagingName = $formula->specification && $formula->specification->packagingType
            ? $formula->specification->packagingType->package_name
            : '-';

        $this->AddPage();

        $this->drawHeader();
        $this->drawNotes();
        $this->drawInfoFormulasi($packagingName);
        $this->drawSpesifikasi();
        $this->drawFormulasiTable();
        $this->drawProsedur();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        $no = str_replace('/', '_', $this->formula->formula_no);
        return 'Formula_' . $no . '.pdf';
    }

    protected function getNbLines($w, $txt)
    {
        if ($w <= 0)
            return 1;
        $lines = 0;
        $paragraphs = explode("\n", $txt);
        foreach ($paragraphs as $paragraph) {
            $words = explode(' ', $paragraph);
            $lineText = '';
            foreach ($words as $word) {
                $testLine = ($lineText === '') ? $word : $lineText . ' ' . $word;
                $testWidth = $this->GetStringWidth($testLine);
                if ($testWidth > ($w - 1)) {
                    $lines++;
                    $lineText = $word;
                } else {
                    $lineText = $testLine;
                }
            }
            $lines++;
        }
        return max(1, $lines);
    }

    protected function drawHeader()
    {
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->Rect(3, 3, $this->fullWidth, 12, 'F');

        $logoPath = public_path('assets/Asset 1@3x.png');
        if (file_exists($logoPath)) {
            $this->Image($logoPath, 177, 4, 25);
        }

        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(255, 255, 255);
        $this->SetXY(6, 8);
        $this->Cell(100, 5, 'Research & Development', 0, 1, 'L');

        $this->SetTextColor(0, 0, 0);
        $this->SetY(18);
    }

    protected function drawNotes()
    {
        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($this->fullWidth, 4, ' KETERANGAN', 0, 1, 'L', true);
        $this->Ln(0.3);

        $this->SetFont('Arial', '', 6);
        $this->SetFillColor($this->lightBlue[0], $this->lightBlue[1], $this->lightBlue[2]);
        $this->SetTextColor(0, 0, 0);
        $this->Cell($this->fullWidth, 20, '', 1, 1, 'L', true);
        $this->Ln(2);
    }

    protected function drawInfoRow($label1, $value1, $label2, $value2)
    {
        $colLabel = $this->colLabel;
        $colValue = $this->colValue;

        $this->SetFont('Arial', '', 6);
        $lines1 = $this->getNbLines($colValue - 2, $value1);
        $lines2 = $this->getNbLines($colValue - 2, $value2);
        $maxLines = max($lines1, $lines2);
        $rowHeight = $maxLines * 3;
        if ($rowHeight < 4)
            $rowHeight = 4;

        $currX = $this->GetX();
        $currY = $this->GetY();

        // Left Pair
        $this->SetFont('Arial', 'B', 6);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($colLabel, $rowHeight, ' ' . $label1, 0, 0, 'L', true);

        $this->SetFont('Arial', '', 6);
        $this->SetFillColor($this->lightBlue[0], $this->lightBlue[1], $this->lightBlue[2]);
        $this->SetTextColor(0, 0, 0);

        $valX = $this->GetX();
        $valY = $this->GetY();
        $this->Cell($colValue, $rowHeight, '', 0, 0, 'L', true);
        $this->SetXY($valX + 0.5, $valY + ($rowHeight - ($lines1 * 3)) / 2);
        $this->MultiCell($colValue - 1, 3, $value1, 0, 'L');

        $this->SetXY($currX + $colLabel + $colValue, $currY);

        // Right Pair
        $this->SetFont('Arial', 'B', 6);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($colLabel, $rowHeight, ' ' . $label2, 0, 0, 'L', true);

        $this->SetFont('Arial', '', 6);
        $this->SetFillColor($this->lightBlue[0], $this->lightBlue[1], $this->lightBlue[2]);
        $this->SetTextColor(0, 0, 0);

        $valX2 = $this->GetX();
        $valY2 = $this->GetY();
        $this->Cell($colValue, $rowHeight, '', 0, 1, 'L', true);
        $this->SetXY($valX2 + 0.5, $valY2 + ($rowHeight - ($lines2 * 3)) / 2);
        $this->MultiCell($colValue - 1, 3, $value2, 0, 'L');

        $this->SetY($currY + $rowHeight + 0.2);
    }

    protected function drawInfoFormulasi($packagingName)
    {
        $formula = $this->formula;

        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($this->fullWidth, 4, ' INFORMASI FORMULASI', 0, 1, 'L', true);
        $this->Ln(0.3);

        $devDate = $formula->specification && $formula->specification->dev_rnd_date
            ? $formula->specification->dev_rnd_date->format('d/m/Y') : '-';
        $netto = rtrim(rtrim(number_format($formula->netto, 3), '0'), '.') . ' ' . $formula->unit;

        $this->drawInfoRow('No Formulasi', $formula->formula_no, 'Tanggal Develop', $devDate);
        $this->drawInfoRow('Customer', $formula->customer->full_name ?? '-', 'Kemasan', $packagingName);
        $this->drawInfoRow('Produk', $formula->product_name, 'Analyst', $formula->operator->name ?? '-');
        $this->drawInfoRow('Netto', $netto, 'Formulator', $formula->formulator->name ?? '-');

        $this->Ln(1);
    }

    protected function drawSpesifikasi()
    {
        $formula = $this->formula;

        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($this->fullWidth, 4, ' SPESIFIKASI', 0, 1, 'L', true);
        $this->Ln(0.3);

        $spec = $formula->specification;
        $viscosity = ($spec->range_standard ?? '-') . ' | ' . ($spec->range_result ?? '-');
        $ph = ($spec->ph_standard ?? '-') . ' | ' . ($spec->ph_result ?? '-');

        $this->drawInfoRow('Bentuk', $spec->form_types ?? '-', 'Aroma', $spec->odor ?? '-');
        $this->drawInfoRow('Warna', $spec->color ?? '-', 'Viskositas', $viscosity);
        $this->drawInfoRow('pH', $ph, 'Homogenitas', $spec->homogeneity ?? '-');

        $this->Ln(1);
    }

    protected function drawFormulasiTable()
    {
        $formula = $this->formula;
        $fullWidth = $this->fullWidth;

        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($fullWidth, 4, ' FORMULASI', 0, 1, 'L', true);
        $this->Ln(0.3);

        $colNo = 6;
        $colFase = 8;
        $colBahan = 62;
        $colPersen = 12;
        $colTimbang = 16;
        $colFungsi = 34;
        $colSupplier = 36;
        $colUpdate = 30;

        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 6);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);

        $this->Cell($colNo, 6, 'No', 1, 0, 'C', true);
        $this->Cell($colFase, 6, 'Fase', 1, 0, 'C', true);
        $this->Cell($colBahan, 6, 'Nama Bahan Baku', 1, 0, 'C', true);
        $this->Cell($colPersen, 6, '%', 1, 0, 'C', true);
        $this->Cell($colTimbang, 6, 'Ditimbang', 1, 0, 'C', true);
        $this->Cell($colFungsi, 6, 'Fungsi', 1, 0, 'C', true);
        $this->Cell($colSupplier, 6, 'Supplier', 1, 0, 'C', true);
        $this->Cell($colUpdate, 6, 'Penambahan', 1, 1, 'C', true);

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 6);

        foreach ($formula->details as $index => $detail) {
            $bahan = $detail->ingredientMaster ? $detail->ingredientMaster->name : '-';
            $fungsi = $detail->function ? $detail->function->function_name : '-';
            $supplier = $detail->supplier ? $detail->supplier->full_name : '-';
            $update = $detail->note_change ?: '-';

            $nbBahan = $this->getNbLines($colBahan, $bahan);
            $nbFungsi = $this->getNbLines($colFungsi, $fungsi);
            $nbSupplier = $this->getNbLines($colSupplier, $supplier);
            $nbUpdate = $this->getNbLines($colUpdate, $update);
            $maxNb = max($nbBahan, $nbFungsi, $nbSupplier, $nbUpdate);
            $h = 3 * $maxNb;
            if ($h < 5)
                $h = 5;

            $currX = $this->GetX();
            $currY = $this->GetY();

            if ($currY + $h > 287) {
                $this->AddPage();
                $currY = $this->GetY();
            }

            $this->Cell($colNo, $h, $index + 1, 1, 0, 'C');
            $this->Cell($colFase, $h, $detail->phase, 1, 0, 'C');

            $x = $this->GetX();
            $y = $this->GetY();
            $this->Cell($colBahan, $h, '', 1, 0);
            $offsetBahan = ($h - ($nbBahan * 3)) / 2;
            $this->SetXY($x + 0.5, $y + $offsetBahan);
            $this->MultiCell($colBahan - 1, 3, $bahan, 0, 'L');
            $this->SetXY($x + $colBahan, $y);

            $this->Cell($colPersen, $h, rtrim(rtrim(number_format($detail->percentage, 3), '0'), '.'), 1, 0, 'R');
            $this->Cell($colTimbang, $h, rtrim(rtrim(number_format($detail->quantity_weighted, 3), '0'), '.'), 1, 0, 'R');

            $x = $this->GetX();
            $y = $this->GetY();
            $this->Cell($colFungsi, $h, '', 1, 0);
            $offsetFungsi = ($h - ($nbFungsi * 3)) / 2;
            $this->SetXY($x + 0.5, $y + $offsetFungsi);
            $this->MultiCell($colFungsi - 1, 3, $fungsi, 0, 'L');
            $this->SetXY($x + $colFungsi, $y);

            $x = $this->GetX();
            $y = $this->GetY();
            $this->Cell($colSupplier, $h, '', 1, 0);
            $offsetSupplier = ($h - ($nbSupplier * 3)) / 2;
            $this->SetXY($x + 0.5, $y + $offsetSupplier);
            $this->MultiCell($colSupplier - 1, 3, $supplier, 0, 'L');
            $this->SetXY($x + $colSupplier, $y);

            $x = $this->GetX();
            $y = $this->GetY();
            $this->Cell($colUpdate, $h, '', 1, 0);
            $offsetUpdate = ($h - ($nbUpdate * 3)) / 2;
            $this->SetXY($x + 0.5, $y + $offsetUpdate);
            $this->MultiCell($colUpdate - 1, 3, $update, 0, 'L');

            $this->SetY($currY + $h);
        }

        for ($i = 1; $i <= 5; $i++) {
            $emptyRowHeight = 7;

            $currY = $this->GetY();
            if ($currY + $emptyRowHeight > 287) {
                $this->AddPage();
                $currY = $this->GetY();
            }

            $this->SetFont('Arial', '', 6);
            $this->SetTextColor(0, 0, 0);

            $this->Cell($colNo, $emptyRowHeight, '', 1, 0, 'C');
            $this->Cell($colFase, $emptyRowHeight, '', 1, 0, 'C');
            $this->Cell($colBahan, $emptyRowHeight, '', 1, 0, 'L');
            $this->Cell($colPersen, $emptyRowHeight, '', 1, 0, 'R');
            $this->Cell($colTimbang, $emptyRowHeight, '', 1, 0, 'R');
            $this->Cell($colFungsi, $emptyRowHeight, '', 1, 0, 'L');
            $this->Cell($colSupplier, $emptyRowHeight, '', 1, 0, 'L');
            $this->Cell($colUpdate, $emptyRowHeight, '', 1, 1, 'L');
        }

        $this->SetFont('Arial', 'B', 6);
        $this->Cell($colNo + $colFase + $colBahan, 6, 'TOTAL', 1, 0, 'R');
        $this->Cell($colPersen, 6, rtrim(rtrim(number_format($formula->total_percentage, 3), '0'), '.') . '%', 1, 0, 'R');
        $this->Cell($colTimbang, 6, rtrim(rtrim(number_format($formula->netto, 3), '0'), '.'), 1, 0, 'R');
        $this->Cell($colFungsi + $colSupplier + $colUpdate, 6, '', 1, 1, 'C');

        $this->Ln(1);
    }

    protected function drawProsedur()
    {
        $formula = $this->formula;

        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($this->fullWidth, 4, ' PROSEDUR PEMBUATAN', 0, 1, 'L', true);
        $this->Ln(0.3);

        $colStep = 24;
        $colProc = $this->fullWidth - $colStep;

        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 6);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->Cell($colStep, 6, 'Step', 1, 0, 'C', true);
        $this->Cell($colProc, 6, 'Prosedur', 1, 1, 'C', true);

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 6);

        foreach ($formula->procedures as $proc) {
            $nb = $this->getNbLines($colProc, $proc->description);
            $h = 3 * $nb;
            if ($h < 7)
                $h = 7;

            $currX = $this->GetX();
            $currY = $this->GetY();
            if ($currY + $h > 287) {
                $this->AddPage();
                $currY = $this->GetY();
            }

            $this->Cell($colStep, $h, $proc->phase, 1, 0, 'C');

            $x = $this->GetX();
            $y = $this->GetY();
            $this->Cell($colProc, $h, '', 1, 0);
            $offsetProc = ($h - ($nb * 3)) / 2;
            $this->SetXY($x, $y + $offsetProc);
            $this->MultiCell($colProc, 3, $proc->description, 0, 'L');

            $this->SetY($currY + $h);
        }
    }
}
