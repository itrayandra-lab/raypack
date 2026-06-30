<?php

namespace App\Fpdf;

use App\Models\Formula;
use Codedge\Fpdf\Fpdf\Fpdf;

class ProcedurePrintFpdf extends Fpdf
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
        $this->AddPage();
        $this->drawHeader();
        $this->drawNotes();
        $this->drawInfoFormulasi();
        $this->drawProsedur();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        $no = str_replace('/', '_', $this->formula->formula_no);
        return 'Prosedur_' . $no . '.pdf';
    }

    protected function getNbLines($w, $txt)
    {
        if ($w <= 0)
            return 1;
        $lines = 0;
        foreach (explode("\n", $txt) as $paragraph) {
            $lineText = '';
            foreach (explode(' ', $paragraph) as $word) {
                $test = $lineText === '' ? $word : $lineText . ' ' . $word;
                if ($this->GetStringWidth($test) > ($w - 1)) {
                    $lines++;
                    $lineText = $word;
                } else {
                    $lineText = $test;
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
        $rowH = max(max($lines1, $lines2) * 3, 4);
        $currY = $this->GetY();

        $this->SetFont('Arial', 'B', 6);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($colLabel, $rowH, ' ' . $label1, 0, 0, 'L', true);

        $this->SetFont('Arial', '', 6);
        $this->SetFillColor($this->lightBlue[0], $this->lightBlue[1], $this->lightBlue[2]);
        $this->SetTextColor(0, 0, 0);
        $vx = $this->GetX();
        $vy = $this->GetY();
        $this->Cell($colValue, $rowH, '', 0, 0, 'L', true);
        $this->SetXY($vx + 0.5, $vy + ($rowH - $lines1 * 3) / 2);
        $this->MultiCell($colValue - 1, 3, $value1, 0, 'L');

        $this->SetXY(3 + $colLabel + $colValue, $currY);

        $this->SetFont('Arial', 'B', 6);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($colLabel, $rowH, ' ' . $label2, 0, 0, 'L', true);

        $this->SetFont('Arial', '', 6);
        $this->SetFillColor($this->lightBlue[0], $this->lightBlue[1], $this->lightBlue[2]);
        $this->SetTextColor(0, 0, 0);
        $vx2 = $this->GetX();
        $vy2 = $this->GetY();
        $this->Cell($colValue, $rowH, '', 0, 1, 'L', true);
        $this->SetXY($vx2 + 0.5, $vy2 + ($rowH - $lines2 * 3) / 2);
        $this->MultiCell($colValue - 1, 3, $value2, 0, 'L');

        $this->SetY($currY + $rowH + 0.2);
    }

    protected function drawInfoFormulasi()
    {
        $formula = $this->formula;

        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($this->fullWidth, 4, ' INFORMASI FORMULASI', 0, 1, 'L', true);
        $this->Ln(0.3);

        $netto = rtrim(rtrim(number_format($formula->netto, 3), '0'), '.') . ' ' . $formula->unit;
        $this->drawInfoRow('No Formulasi', $formula->formula_no, 'Tanggal Trial', $formula->trial_date ? $formula->trial_date->format('d/m/Y') : '-');
        $this->drawInfoRow('Customer', $formula->customer->full_name ?? '-', 'Analyst', $formula->operator->name ?? '-');
        $this->drawInfoRow('Produk', $formula->product_name, 'Formulator', $formula->formulator->name ?? '-');
        $this->drawInfoRow('Netto', $netto, 'Sales', $formula->sales->nama ?? '-');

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

        $this->SetFont('Arial', 'B', 6);
        $this->SetFillColor($this->primaryBlue[0], $this->primaryBlue[1], $this->primaryBlue[2]);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($colStep, 6, 'Step', 1, 0, 'C', true);
        $this->Cell($colProc, 6, 'Prosedur', 1, 1, 'C', true);

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 6);

        foreach ($formula->procedures->sortBy('step_no') as $proc) {
            $nb = $this->getNbLines($colProc, $proc->description);
            $h = max($nb * 3, 7);

            if ($this->GetY() + $h > 287) {
                $this->AddPage();
            }

            $currY = $this->GetY();
            $this->Cell($colStep, $h, $proc->phase . ' - ' . $proc->step_no, 1, 0, 'C');

            $x = $this->GetX();
            $y = $this->GetY();
            $this->Cell($colProc, $h, '', 1, 0);
            $this->SetXY($x, $y + ($h - $nb * 3) / 2);
            $this->MultiCell($colProc, 3, $proc->description, 0, 'L');
            $this->SetY($currY + $h);
        }

        for ($i = 0; $i < 3; $i++) {
            if ($this->GetY() + 7 > 287) {
                $this->AddPage();
            }
            $this->Cell($colStep, 7, '', 1, 0, 'C');
            $this->Cell($colProc, 7, '', 1, 1, 'L');
        }
    }
}
