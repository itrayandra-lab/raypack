<?php

namespace App\Fpdf;

use App\Models\CoaProdukJadi;
use App\Models\Company;
use Codedge\Fpdf\Fpdf\Fpdf;

class CoaFinishedGoodsPrintFpdf extends Fpdf
{
    protected $coa;
    protected $kop;
    protected $company;
    protected $fullWidth = 194;
    protected $companyColor = [60, 141, 188];
    protected $letterheadHeaderPath = null;
    protected $letterheadFooterPath = null;
    protected $headerH = 0;
    protected $footerH = 0;

    protected $checkedBy = '-';
    protected $checkedTitle = 'QC Leader';
    protected $checkedQr = null;
    protected $approvedBy = 'apt. Rina Susanti., S.Si';
    protected $approvedTitle = 'QA';
    protected $approvedQr = null;
    protected $signDate = '-';

    public function __construct(CoaProdukJadi $coa, string $kop = 'lca', array $sign = [])
    {
        parent::__construct('P', 'mm', 'A4');
        $this->coa = $coa;
        $this->kop = strtolower($kop);
        $this->company = Company::whereRaw('LOWER(code) = ?', [$this->kop])->first();
        $this->companyColor = $this->resolveCompanyColor();

        $this->letterheadHeaderPath = $this->resolveLetterhead($this->company->letterhead_portrait_header ?? null);
        $this->letterheadFooterPath = $this->resolveLetterhead($this->company->letterhead_portrait_footer ?? null);
        $this->headerH = $this->imageHeightForWidth($this->letterheadHeaderPath, 210);
        $this->footerH = $this->imageHeightForWidth($this->letterheadFooterPath, 210);

        $topMargin = $this->headerH > 0 ? $this->headerH + 4 : 8;
        $bottomMargin = $this->footerH > 0 ? $this->footerH + 4 : 12;

        $this->SetMargins(8, $topMargin, 8);
        $this->SetAutoPageBreak(true, $bottomMargin);
        $this->fullWidth = 210 - 8 - 8;

        $this->checkedBy = $sign['checked_by'] ?? '-';
        $this->checkedQr = $sign['checked_qr'] ?? null;
        $this->approvedQr = $sign['approved_qr'] ?? null;
        $this->signDate = $coa->created_at ? $coa->created_at->format('d F Y') : '-';
    }

    public function Header()
    {
        if ($this->letterheadHeaderPath) {
            $this->Image($this->letterheadHeaderPath, 0, 0, 210, $this->headerH);
            $this->drawLetterheadTitleOverlay();
            $this->SetY($this->tMargin);
            return;
        }

        $this->drawKopFallback();
    }

    public function Footer()
    {
        if ($this->letterheadFooterPath) {
            $this->Image($this->letterheadFooterPath, 0, $this->h - $this->footerH, 210, $this->footerH);
        }
    }

    protected function drawLetterheadTitleOverlay()
    {
        $this->SetFont('Arial', 'B', 20);
        $this->SetTextColor($this->companyColor[0], $this->companyColor[1], $this->companyColor[2]);

        $w = 140;
        $x = 210 - 8 - $w;
        $y = max(2, ($this->headerH / 2) - 5);

        $this->SetXY($x, $y);
        $this->Cell($w, 10, 'CERTIFICATE OF ANALYSIS', 0, 2, 'R');
    }

    protected function drawKopFallback()
    {
        $companyName = $this->company->nama ?? strtoupper($this->kop);
        $address = $this->company->address ?? '-';

        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor($this->companyColor[0], $this->companyColor[1], $this->companyColor[2]);
        $this->Cell($this->fullWidth, 7, 'CERTIFICATE OF ANALYSIS', 0, 1, 'C');

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(0, 0, 0);
        $this->Cell($this->fullWidth, 5, $companyName, 0, 1, 'C');
        $this->MultiCell($this->fullWidth, 4, $this->enc($address), 0, 'C');

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $this->Line(8, $this->GetY() + 1, 8 + $this->fullWidth, $this->GetY() + 1);
        $this->SetLineWidth(0.2);
        $this->SetY($this->GetY() + 4);
    }

    protected function resolveLetterhead($relative): ?string
    {
        if (empty($relative)) {
            return null;
        }

        $path = storage_path('app/public/' . ltrim(str_replace('storage/', '', $relative), '/'));

        return is_file($path) ? $path : null;
    }

    protected function imageHeightForWidth(?string $path, float $width): float
    {
        if (!$path) {
            return 0.0;
        }

        $info = @getimagesize($path);
        if (!$info || empty($info[0])) {
            return 0.0;
        }

        return $width * ($info[1] / $info[0]);
    }

    protected function resolveCompanyColor(): array
    {
        $hex = $this->company->color ?? null;

        if ($hex && preg_match('/^#?([0-9a-fA-F]{6})$/', trim($hex), $m)) {
            return [
                hexdec(substr($m[1], 0, 2)),
                hexdec(substr($m[1], 2, 2)),
                hexdec(substr($m[1], 4, 2)),
            ];
        }

        return [60, 141, 188];
    }

    public function build()
    {
        $this->AddPage();
        $this->SetTextColor(0, 0, 0);
        $this->drawInfo();
        $this->drawPhysicoChemical();
        $this->drawMicrobiology();
        $this->drawStorageCondition();
        $this->drawSignatures();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        $batch = str_replace('/', '_', $this->coa->batch_number ?: 'coa');

        return 'COA_Finished_Goods_' . $batch . '.pdf';
    }

    protected function enc($txt)
    {
        if ($txt === null || $txt === '') {
            return $txt;
        }

        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $txt);

        return $converted === false ? $txt : $converted;
    }

    public function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '')
    {
        parent::Cell($w, $h, $this->enc($txt), $border, $ln, $align, $fill, $link);
    }

    protected function getNbLines($w, $txt)
    {
        if ($w <= 0) {
            return 1;
        }

        $lines = 0;
        foreach (explode("\n", (string) $txt) as $paragraph) {
            $words = explode(' ', $paragraph);
            $lineText = '';
            foreach ($words as $word) {
                $testLine = ($lineText === '') ? $word : $lineText . ' ' . $word;
                if ($this->GetStringWidth($testLine) > ($w - 1)) {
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

    protected function infoRow($label, $value, $lineHeight = 5.5, $labelW = 42)
    {
        $infoWidth = $this->fullWidth * 0.85;
        $valueW = $infoWidth - $labelW;

        $this->SetFont('Arial', 'B', 9);
        $this->Cell($labelW, $lineHeight, $label, 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $this->Cell(2, $lineHeight, ':', 0, 0, 'L');

        $startX = $this->GetX();
        $currentY = $this->GetY();
        $this->Cell($valueW - 2, $lineHeight, (string) $value, 0, 1, 'L');

        $this->SetDrawColor(200, 200, 200);
        $this->Line($startX, $currentY + $lineHeight - 0.5, $startX + $valueW - 2, $currentY + $lineHeight - 0.5);
        $this->SetDrawColor(0, 0, 0);
    }

    protected function drawInfo()
    {
        $coa = $this->coa;
        $quantity = $coa->batch_quantity !== null
            ? number_format((float) $coa->batch_quantity, (float) $coa->batch_quantity == (int) $coa->batch_quantity ? 0 : 3, ',', '.') . ' ' . ($coa->uom ?? '')
            : '-';

        $this->infoRow('Brand', $coa->brand_name ?? '-');
        $this->infoRow('Name of Product', $coa->product_name ?? '-');
        $this->infoRow('Manufacturing Date', $coa->manufacturing_date ? $coa->manufacturing_date->format('F d, Y') : '-');
        $this->infoRow('Batch Number', $coa->batch_number ?? '-');
        $this->infoRow('Lot Number', $coa->lot_number ?: '-');
        $this->infoRow('Batch Quantity', $quantity);
        $this->infoRow('Expired Date', $coa->exp_date ? $coa->exp_date->format('F Y') : '-');
        $this->infoRow('Filling Date', $coa->filling_date ? $coa->filling_date->format('F d, Y') : '-');

        $this->Ln(3);
    }

    protected function sectionHeader($title)
    {
        if ($this->GetY() + 12 > $this->h - $this->bMargin) {
            $this->AddPage();
        }

        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(183, 204, 226);
        $this->Cell($this->fullWidth, 5, $title, 1, 1, 'C', true);
    }

    protected function tableHeaderRow(array $labels, array $widths)
    {
        $this->SetFont('Arial', 'B', 9);
        foreach ($labels as $i => $label) {
            $this->Cell($widths[$i], 5, $label, 1, $i === count($labels) - 1 ? 1 : 0, 'C');
        }
    }

    protected function tableRow(array $cells, array $widths, $lineH = 4)
    {
        $maxLines = 1;
        foreach ($cells as $i => $value) {
            $maxLines = max($maxLines, $this->getNbLines($widths[$i] - 2, $this->enc((string) $value)));
        }
        $rowH = max(5, $maxLines * $lineH);

        if ($this->GetY() + $rowH > $this->h - $this->bMargin) {
            $this->AddPage();
        }

        $x = $this->GetX();
        $y = $this->GetY();

        $this->SetFont('Arial', '', 9);
        foreach ($cells as $i => $value) {
            $cx = $x + array_sum(array_slice($widths, 0, $i));
            $this->Rect($cx, $y, $widths[$i], $rowH);
            $this->SetXY($cx + 1, $y + 1);
            $this->MultiCell($widths[$i] - 2, $lineH, $this->enc((string) $value), 0, 'L');
        }

        $this->SetXY($x, $y + $rowH);
    }

    protected function drawPhysicoChemical()
    {
        $params = ['Appearance', 'Color', 'Odor', 'Ph', 'Viscosity'];
        $items = $this->coa->items->keyBy(fn ($item) => $item->section . '|' . $item->parameter);

        $this->sectionHeader('BULK PHYSICO-CHEMICAL');
        $widths = [60, 55, 40, $this->fullWidth - 60 - 55 - 40];
        $this->tableHeaderRow(['Parameters Checking', 'Specification', 'Results', 'Remarks'], $widths);

        foreach ($params as $parameter) {
            $item = $items->get('physico_chemical|' . $parameter);
            $this->tableRow([
                $parameter,
                \App\Support\QcUnit::display($parameter, $item->specification ?? null) ?: '-',
                \App\Support\QcUnit::display($parameter, $item->result ?? null) ?: '-',
                $item->remarks ?? '-',
            ], $widths);
        }

        $this->Ln(3);
    }

    protected function drawMicrobiology()
    {
        $params = ['As', 'Cd', 'Pb', 'Alt', 'Kapang Khamir', 'Staphylococcus aureus', 'Psedomonas aeruginosa', 'Candida albicans'];
        $items = $this->coa->items->keyBy(fn ($item) => $item->section . '|' . $item->parameter);

        $this->sectionHeader('MICROBIOLOGY TEST');
        $colW = $this->fullWidth / 3;
        $widths = [$colW, $colW, $this->fullWidth - $colW - $colW];
        $this->tableHeaderRow(['Parameters', 'Results', 'Remarks'], $widths);

        foreach ($params as $parameter) {
            $item = $items->get('microbiology|' . $parameter);
            $this->tableRow([
                $parameter,
                ($item->result ?? null) ?: '-',
                ($item->remarks ?? null) ?: '-',
            ], $widths);
        }

        $this->Ln(3);
    }

    protected function drawStorageCondition()
    {
        if ($this->GetY() > $this->h - $this->bMargin - 25) {
            $this->AddPage();
        }

        $this->sectionHeader('STORAGE CONDITION');

        $content = 'The product should be stored at a temperature of 25°C and protected from direct light or exposure to sunlight.';
        $pad = 1.5;
        $innerW = $this->fullWidth - (2 * $pad);
        $lineH = 4;
        $lines = $this->getNbLines($innerW, $this->enc($content));
        $boxH = max(10, ($lines * $lineH) + (2 * $pad));

        $x = $this->GetX();
        $y = $this->GetY();

        $this->Rect($x, $y, $this->fullWidth, $boxH);
        $this->SetFont('Arial', '', 9);
        $this->SetXY($x + $pad, $y + $pad);
        $this->MultiCell($innerW, $lineH, $this->enc($content), 0, 'L');

        $this->SetY($y + $boxH);
        $this->Ln(4);
    }

    protected function signBlock($x, $y, $w, $role, $qrData, $name, $title)
    {
        $this->SetFont('Arial', '', 9);
        $this->SetXY($x, $y);
        $this->Cell($w, 5, $role . ' :', 0, 2, 'C');

        if (!empty($qrData)) {
            $qrFile = qr_generate_temp_file($qrData, ['size' => 400, 'ecc' => 'M']);
            if ($qrFile) {
                $qrSize = 22;
                $this->Image($qrFile, $x + ($w - $qrSize) / 2, $y + 6, $qrSize, $qrSize);
                @unlink($qrFile);
            }
        }

        $this->SetFont('Arial', 'B', 9);
        $this->SetXY($x, $y + 30);
        $this->Cell($w, 5, $name, 0, 2, 'C');

        $this->SetFont('Arial', '', 9);
        $this->SetXY($x, $y + 35);
        $this->Cell($w, 5, $title, 0, 2, 'C');

        $this->SetXY($x, $y + 40);
        $this->Cell($w, 5, $this->signDate, 0, 2, 'C');
    }

    protected function drawSignatures()
    {
        $half = $this->fullWidth / 2;
        $x0 = $this->GetX();
        $y0 = $this->GetY();

        if ($y0 > $this->h - $this->bMargin - 48) {
            $this->AddPage();
            $x0 = $this->GetX();
            $y0 = $this->GetY();
        }

        $this->signBlock($x0, $y0, $half, 'Checked by', $this->checkedQr, $this->checkedBy, $this->checkedTitle);
        $this->signBlock($x0 + $half, $y0, $half, 'Approved by', $this->approvedQr, $this->approvedBy, $this->approvedTitle);

        $this->SetY($y0 + 46);
    }
}
