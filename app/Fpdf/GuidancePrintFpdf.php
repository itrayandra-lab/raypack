<?php

namespace App\Fpdf;

use App\Models\Guidance;
use Codedge\Fpdf\Fpdf\Fpdf;

class GuidancePrintFpdf extends Fpdf
{
    protected $guidance;
    protected $pw = 210;
    protected $lm = 10;
    protected $rm = 10;
    protected $printW;

    public function __construct($guidance)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->guidance = $guidance;
        $this->printW = $this->pw - $this->lm - $this->rm;
        $this->SetMargins($this->lm, 10, $this->rm);
        $this->SetAutoPageBreak(true, 15);
    }

    public function build()
    {
        $this->AddPage();
        $this->drawHeader();
        $this->drawIdentity();
        $this->drawPrimaryPackaging();
        $this->drawSecondaryPackaging();
        $this->drawMarkingDesign();
        $this->drawAdditionalNotes();
        $this->drawSignatures();

        return response($this->Output('S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="guidance_' . $this->guidance->doc_number . '.pdf"',
        ]);
    }

    protected function drawHeader()
    {
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, 'GUIDANCE KEMASAN', 0, 1, 'C');

        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 6, 'Doc No: ' . $this->guidance->doc_number, 0, 1, 'C');
        if ($this->guidance->effective_date) {
            $this->Cell(0, 6, 'Tanggal Berlaku: ' . $this->guidance->effective_date->format('d/m/Y'), 0, 1, 'C');
        }

        $this->Ln(3);
        $this->Line($this->lm, $this->GetY(), $this->pw - $this->rm, $this->GetY());
        $this->Ln(5);
    }

    protected function drawIdentity()
    {
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 8, 'Identitas Produk', 0, 1);

        $this->SetFont('Arial', '', 10);
        $data = [
            'Nama Merk' => $this->guidance->brand?->brand_name ?? '-',
            'Nama Produk' => $this->guidance->product?->name ?? '-',
            'No BPOM' => $this->guidance->bpom_number ?? '-',
        ];
        foreach ($data as $label => $value) {
            $this->Cell(40, 7, $label, 0, 0);
            $this->SetFont('Arial', 'B', 10);
            $this->Cell(0, 7, ': ' . $value, 0, 1);
            $this->SetFont('Arial', '', 10);
        }
        $this->Ln(4);
    }

    protected function drawPackagingSection($title, $packagingData)
    {
        if (!$packagingData) return;

        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 8, $title, 0, 1);
        $this->Ln(1);

        foreach ($packagingData as $bi => $block) {
            $this->SetFont('Arial', 'B', 9);
            $this->Cell(0, 6, 'Block ' . ($bi + 1), 0, 1);
            foreach ($block['details'] ?? [] as $d) {
                $this->SetFont('Arial', '', 9);
                $label = $d['label'] ?? '';
                $value = $d['value'] ?? '';
                $this->Cell(50, 6, $label);
                $this->MultiCell(0, 6, ': ' . $value, 0, 1);
            }
            $this->Ln(2);
        }
        $this->Ln(1);
    }

    protected function drawPrimaryPackaging()
    {
        $this->drawPackagingSection('Primary Packaging', $this->guidance->primary_packaging);
    }

    protected function drawSecondaryPackaging()
    {
        $this->drawPackagingSection('Secondary Packaging', $this->guidance->secondary_packaging);
    }

    protected function drawMarkingDesign()
    {
        $sections = $this->guidance->marking_design;
        if (!$sections) return;

        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 8, 'Marking Design', 0, 1);
        $this->Ln(1);

        foreach ($sections as $section) {
            $this->SetFont('Arial', 'B', 10);
            $this->Cell(0, 7, $section['section_title'] ?? '', 0, 1);

            foreach ($section['details'] ?? [] as $d) {
                $this->SetFont('Arial', '', 9);
                $this->Cell(50, 6, $d['label'] ?? '');
                $this->MultiCell(0, 6, ': ' . ($d['value'] ?? ''), 0, 1);
            }
            $this->Ln(2);
        }
    }

    protected function drawAdditionalNotes()
    {
        $notes = $this->guidance->additional_notes;
        if (!$notes) return;

        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 8, 'Additional Notes', 0, 1);
        $this->Ln(1);

        foreach ($notes as $note) {
            $this->SetFont('Arial', 'B', 10);
            $this->Cell(0, 7, $note['title'] ?? '', 0, 1);

            foreach ($note['points'] ?? [] as $point) {
                $this->SetFont('Arial', '', 9);
                $this->Cell(5, 6, chr(149), 0, 0);
                $this->MultiCell(0, 6, ' ' . $point, 0, 1);
            }
            $this->Ln(2);
        }
    }

    protected function drawSignatures()
    {
        $signatures = $this->guidance->signatures;
        if (!$signatures) return;

        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 8, 'Signatures', 0, 1);
        $this->Ln(1);

        $w = [45, 50, 50, 35];
        $this->SetFont('Arial', 'B', 8);
        $headers = ['Peran', 'Nama', 'Jabatan', 'Tanggal'];
        foreach ($headers as $i => $h) {
            $this->Cell($w[$i], 7, $h, 1, 0, 'C');
        }
        $this->Ln();

        $this->SetFont('Arial', '', 8);
        foreach ($signatures as $sig) {
            $this->Cell($w[0], 6, $sig['role'] ?? '', 1);
            $this->Cell($w[1], 6, $sig['name'] ?? '', 1);
            $this->Cell($w[2], 6, $sig['position'] ?? '', 1);
            $this->Cell($w[3], 6, $sig['date'] ?? '', 1, 0, 'C');
            $this->Ln();
        }
    }
}
