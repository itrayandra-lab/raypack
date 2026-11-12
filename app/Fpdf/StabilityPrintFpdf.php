<?php

namespace App\Fpdf;

use App\Models\Company;
use App\Models\StabilityHeader;
use Codedge\Fpdf\Fpdf\Fpdf;

class StabilityPrintFpdf extends Fpdf
{
    protected $header;
    protected $kop;
    protected $company;
    protected $fullWidth = 194;
    protected $lampiranFiles = null;
    protected $tempImages = [];
    protected $companyColor = [60, 141, 188];
    protected $letterheadHeaderPath = null;
    protected $letterheadFooterPath = null;
    protected $headerH = 0;
    protected $footerH = 0;

    protected $groupMap = [
        'Suhu Ruangan'    => 'SUHU 25±2°C (RUANG)',
        'Climatic Chamber' => 'SUHU 40±2°C dan RH 70±5% (CLIMATIC CHAMBER)',
        'Suhu Matahari'   => 'PAPARAN SINAR MATAHARI',
    ];

    public function __construct(StabilityHeader $header, string $kop = 'lca', $lampiranFiles = null)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->header = $header;
        $this->kop = strtolower($kop);
        $this->lampiranFiles = $lampiranFiles;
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
    }

    public function Header()
    {
        if ($this->letterheadHeaderPath) {
            $this->Image($this->letterheadHeaderPath, 0, 0, 210, $this->headerH);
            $this->drawLetterheadTitleOverlay();
            $this->SetY($this->tMargin);
            return;
        }

        $this->SetFont('Arial', '', 8);
        $this->drawKop();
    }

    protected function drawLetterheadTitleOverlay()
    {
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor($this->companyColor[0], $this->companyColor[1], $this->companyColor[2]);

        $w = 120;
        $x = 210 - 8 - $w;
        $y = max(2, ($this->headerH / 2) - 7);

        $this->SetXY($x, $y);
        $this->Cell($w, 7, 'LAPORAN STABILITAS', 0, 2, 'R');
        $this->SetX($x);
        $this->Cell($w, 7, 'PRODUK/KEMASAN', 0, 2, 'R');
    }

    public function Footer()
    {
        if ($this->letterheadFooterPath) {
            $this->Image($this->letterheadFooterPath, 0, $this->h - $this->footerH, 210, $this->footerH);
        }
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
        $this->SetFont('Arial', '', 8);
        $this->drawTitle();
        $this->drawInfo();

        $details = $this->header->details
            ->sortBy('point_type_weeks')
            ->reject(fn($d) => $this->isEmptyRow($d))
            ->values();

        foreach ($this->groupMap as $key => $title) {
            $group = $details->filter(fn($d) => $d->temperature === $key);
            $this->drawGroupTable($title, $group);
        }

        $this->drawKeterangan();
        $this->drawHasilPengujian();
        $this->drawSignatures();
        $this->drawLampiranGambar();

        $output = $this->Output('S', $this->getFilename());
        $this->cleanupTempImages();

        return $output;
    }

    public function getFilename()
    {
        $no = str_replace('/', '_', $this->header->data_no ?: 'stability');
        return 'Data_Uji_Stabilitas_' . strtoupper($this->kop) . '_' . $no . '.pdf';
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

    protected function logoPath(): ?string
    {
        if ($this->company && $this->company->logo_path) {
            $path = storage_path('app/public/' . ltrim(str_replace('storage/', '', $this->company->logo_path), '/'));
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function letterheadPath(): ?string
    {
        if ($this->kop === 'lca') {
            $path = public_path('assets/kop-surat-lca.jpg');
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function drawKop()
    {
        $letterhead = $this->letterheadPath();
        if ($letterhead) {
            $info = @getimagesize($letterhead);
            $imgW = ($info && $info[0]) ? $info[0] : 1792;
            $imgH = ($info && $info[1]) ? $info[1] : 257;

            // KOP surat: tanpa margin, full dari tepi kiri-atas-kanan.
            $w = 210;
            $h = $w * ($imgH / $imgW);

            $this->Image($letterhead, 0, 0, $w);

            // Polos: tanpa border dan tanpa shadow.
            $this->SetY($h + 4);
            return;
        }

        $companyName = $this->company->nama ?? strtoupper($this->kop);
        $address = $this->company->address ?? '-';
        $logo = $this->logoPath();

        $topY = 10;
        $nameX = 8;
        $nameW = 46;

        if ($logo) {
            $this->Image($logo, 8, $topY, 20);
            $nameX = 32;
            $nameW = 40;
        }

        // Nama perusahaan vertikal per baris (kiri)
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(0, 0, 0);
        $nameLines = preg_split('/\s+/', trim($companyName));
        $this->SetXY($nameX, $topY + 1);
        foreach ($nameLines as $line) {
            $this->Cell($nameW, 5, $line, 0, 2, 'L');
        }

        $titleX = $nameX + $nameW + 2;
        $titleW = (8 + $this->fullWidth) - $titleX;

        // Judul dokumen (kanan)
        $this->SetFont('Arial', 'B', 15);
        $this->SetXY($titleX, $topY + 1);
        $this->Cell($titleW, 7, 'DATA UJI STABILITAS', 0, 2, 'R');
        $this->SetX($titleX);
        $this->Cell($titleW, 7, 'PRODUK/KEMASAN', 0, 2, 'R');

        // Alamat (kanan bawah judul)
        $this->SetFont('Arial', '', 8);
        $this->SetX($titleX);
        $this->MultiCell($titleW, 4, $address, 0, 'R');

        $lineY = max($this->GetY() + 1, $topY + 22);
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $this->Line(8, $lineY, 8 + $this->fullWidth, $lineY);
        $this->SetLineWidth(0.2);
        $this->SetY($lineY + 3);
    }

    protected function drawTitle()
    {
        $this->SetTextColor(0, 0, 0);

        $dataNo = $this->header->data_no ?: '-';
        $titleW = 128;
        $noW = $this->fullWidth - $titleW;

        $this->SetFont('Arial', 'B', 12);
        $this->Cell($titleW, 7, 'DATA UJI STABILITAS PRODUK/KEMASAN', 0, 0, 'L');

        $this->SetFont('Arial', 'B', 10);
        $this->Cell($noW, 7, 'No. Data: ' . $dataNo, 0, 1, 'R');

        $this->Ln(2);
    }

    protected function firstDetail()
    {
        return $this->header->details->sortBy('point_type_weeks')->first();
    }

    protected function productNotifLabel(): string
    {
        $name = $this->header->product_notif_name ?? null;

        if (blank($name)) {
            return '-';
        }

        $brand = $this->header->product_notif_brand ?? null;

        return trim(($brand ? mb_strtoupper($brand) . ' ' : '') . $name);
    }

    protected function monthOf($detail): ?int
    {
        if ($detail->point_type_weeks === null) {
            return null;
        }

        return max(1, (int) ceil($detail->point_type_weeks / 4));
    }

    protected function isEmptyRow($detail): bool
    {
        if (filled($detail->actual_date)) {
            return false;
        }

        foreach (['odor', 'color', 'texture', 'ph_result', 'physical_test_result', 'homogeneity', 'visual_observation_status', 'remarks', 'remarks_status'] as $field) {
            if (filled($detail->{$field})) {
                return false;
            }
        }

        return true;
    }

    protected function drawInfo()
    {
        $header = $this->header;
        $formula = $header->formula;
        $spec = $formula ? $formula->specification : null;

        $brandName = $formula && $formula->product && $formula->product->brand
            ? $formula->product->brand->brand_name
            : null;
        $productName = $formula ? trim(($brandName ? $brandName . ' ' : '') . $formula->product_name) : '-';

        $requestNo = $header->request ? $header->request->no_request : ($formula && $formula->sampleRequest ? $formula->sampleRequest->no_request : '-');

        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(0, 0, 0);
        $lineHeight = 5.5;
        $labelW = 40;
        $infoWidth = $this->fullWidth * 0.8; // 80% dari full width
        $valueW = $infoWidth - $labelW;

        // Row 1: Nama Produk
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($labelW, $lineHeight, 'Nama Produk', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $this->Cell(2, $lineHeight, ':', 0, 0, 'L');
        $startX = $this->GetX();
        $currentY = $this->GetY();
        $this->Cell($valueW - 2, $lineHeight, $productName, 0, 1, 'L');
        // Garis abu-abu samar
        $this->SetDrawColor(200, 200, 200);
        $this->Line($startX, $currentY + $lineHeight - 0.5, $startX + $valueW - 2, $currentY + $lineHeight - 0.5);
        $this->SetDrawColor(0, 0, 0);

        // Row 2: No Formulasi
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($labelW, $lineHeight, 'No Formulasi', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $this->Cell(2, $lineHeight, ':', 0, 0, 'L');
        $startX = $this->GetX();
        $currentY = $this->GetY();
        $this->Cell($valueW - 2, $lineHeight, $formula ? $formula->formula_no : '-', 0, 1, 'L');
        $this->SetDrawColor(200, 200, 200);
        $this->Line($startX, $currentY + $lineHeight - 0.5, $startX + $valueW - 2, $currentY + $lineHeight - 0.5);
        $this->SetDrawColor(0, 0, 0);

        // Row 3: Customer
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($labelW, $lineHeight, 'Customer', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $this->Cell(2, $lineHeight, ':', 0, 0, 'L');
        $startX = $this->GetX();
        $currentY = $this->GetY();
        $this->Cell($valueW - 2, $lineHeight, $formula && $formula->customer ? $formula->customer->full_name : '-', 0, 1, 'L');
        $this->SetDrawColor(200, 200, 200);
        $this->Line($startX, $currentY + $lineHeight - 0.5, $startX + $valueW - 2, $currentY + $lineHeight - 0.5);
        $this->SetDrawColor(0, 0, 0);

        // Row 4: No. Request Sampel
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($labelW, $lineHeight, 'No. Request Sampel', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $this->Cell(2, $lineHeight, ':', 0, 0, 'L');
        $startX = $this->GetX();
        $currentY = $this->GetY();
        $this->Cell($valueW - 2, $lineHeight, $requestNo ?: '-', 0, 1, 'L');
        $this->SetDrawColor(200, 200, 200);
        $this->Line($startX, $currentY + $lineHeight - 0.5, $startX + $valueW - 2, $currentY + $lineHeight - 0.5);
        $this->SetDrawColor(0, 0, 0);

        // Row 5: Nama Produk Notif
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($labelW, $lineHeight, 'Nama Produk Notif', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $this->Cell(2, $lineHeight, ':', 0, 0, 'L');
        $startX = $this->GetX();
        $currentY = $this->GetY();
        $this->Cell($valueW - 2, $lineHeight, $this->productNotifLabel(), 0, 1, 'L');
        $this->SetDrawColor(200, 200, 200);
        $this->Line($startX, $currentY + $lineHeight - 0.5, $startX + $valueW - 2, $currentY + $lineHeight - 0.5);
        $this->SetDrawColor(160, 160, 160);

        $this->Ln(3);

        // Section Pemerian (tabel dengan border)
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(255, 255, 255);
        $this->SetLineWidth(0.01); // Border sangat tipis
        $col1W = 45;
        $col2W = $this->fullWidth - $col1W;

        // Header Pemerian
        $this->Cell($this->fullWidth, 6, 'Spesifikasi', 1, 1, 'L', true);

        // Bentuk
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($col1W, 6, 'Bentuk', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 9);
        $this->Cell($col2W, 6, $spec->form_types ?? '-', 1, 1, 'L', true);

        // Warna
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($col1W, 6, 'Warna', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 9);
        $this->Cell($col2W, 6, $spec->color ?? '-', 1, 1, 'L', true);

        // Bau
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($col1W, 6, 'Bau', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 9);
        $this->Cell($col2W, 6, $spec->odor ?? '-', 1, 1, 'L', true);

        // Homogenitas
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($col1W, 6, 'Homogenitas', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 9);
        $this->Cell($col2W, 6, $spec->homogeneity ?? '-', 1, 1, 'L', true);

        $this->Ln(3);

        // Section Data T0 (tabel dengan 3 kolom)
        $this->SetFont('Arial', 'B', 9);
        $this->SetLineWidth(0.01); // Border sangat tipis
        $this->Cell($this->fullWidth, 6, 'Data T0', 1, 1, 'L', true);

        // Header row
        $colA = 55;
        $colB = 70;
        $colC = $this->fullWidth - $colA - $colB;

        $this->SetFont('Arial', 'B', 9);
        $this->Cell($colA, 6, '', 1, 0, 'C', true);
        $this->Cell($colB, 6, 'Spesifikasi', 1, 0, 'C', true);
        $this->Cell($colC, 6, 'Hasil Uji T0', 1, 1, 'C', true);

        // pH
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($colA, 6, 'pH', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 9);
        $this->Cell($colB, 6, $spec->ph_standard ?? '-', 1, 0, 'L', true);
        $this->Cell($colC, 6, $spec->ph_result ?? '', 1, 1, 'L', true);

        // Viskositas/Melting Point
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($colA, 6, 'Viskositas/Melting Point', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 9);
        $this->Cell($colB, 6, $spec->range_standard ?? '-', 1, 0, 'L', true);
        $this->Cell($colC, 6, $spec->range_result ?? '', 1, 1, 'L', true);

        // Berat Jenis
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($colA, 6, 'Berat Jenis', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 9);
        $this->Cell($colB, 6, $spec->density_standard ?? '-', 1, 0, 'L', true);
        $this->Cell($colC, 6, $spec->density_result ?? '', 1, 1, 'L', true);

        $this->SetLineWidth(0.2); // Reset ke default
        $this->SetDrawColor(0, 0, 0); // Kembalikan border tabel lain ke hitam
        $this->Ln(3);
    }

    protected function headerTallCell($w, $h, $label)
    {
        $x = $this->GetX();
        $y = $this->GetY();

        $this->Cell($w, $h, '', 1, 0, 'C');

        $lines = $this->getNbLines($w, $label);
        if ($lines <= 1) {
            $this->SetXY($x, $y);
            $this->Cell($w, $h, $label, 0, 0, 'C');
        } else {
            $lh = 3.6;
            $offset = max(0, ($h - $lines * $lh) / 2);
            $this->SetXY($x, $y + $offset);
            $this->MultiCell($w, $lh, $label, 0, 'C');
        }

        $this->SetXY($x + $w, $y);
    }

    protected function drawGroupTable($title, $details)
    {
        $savedMargin = $this->bMargin;
        $bottom = $this->h - $savedMargin;

        $wBulan = 11;
        $wTanggal = 19;
        $wBau = 18;
        $wWarna = 18;
        $wBentuk = 18;
        $wPh = 12;
        $wFisik = 26;
        $wHomo = 21;
        $wStatus = 15;
        $wKet = 36;

        $viscLabel = 'Viscositas/Melting Point/Drop Test/Caking Test';

        $h = 5;
        $lineH = 4;
        $dataLineH = 4.5;

        $this->SetFont('Arial', 'B', 7.5);
        $viscLines = $this->getNbLines($wFisik - 1, $viscLabel);
        $subH = max($h, $viscLines * $lineH);
        $tallH = $h + $subH;

        // Perlu ruang untuk judul grup + header tabel + minimal satu baris data.
        if ($this->GetY() + 3.5 + 6 + 2.5 + $tallH + 6 > $bottom) {
            $this->AddPage();
        }

        $this->SetAutoPageBreak(false);

        // Group title (polos, tanpa background)
        $this->SetFont('Arial', 'B', 9.5);
        $this->SetTextColor(0, 0, 0);
        $this->Ln(3.5);
        $this->Cell($this->fullWidth, 6, $title, 0, 1, 'C');
        $this->Ln(2.5);

        $x0 = $this->GetX();
        $y0 = $this->GetY();

        $this->SetFont('Arial', 'B', 7.5);
        $this->SetLineWidth(0.01);
        $this->SetDrawColor(160, 160, 160);

        // Tall cells (span 2 rows)
        $this->headerTallCell($wBulan, $tallH, 'Bulan ke-');
        $this->headerTallCell($wTanggal, $tallH, 'Tanggal');

        $px = $this->GetX();
        $py = $this->GetY();
        $paramW = $wBau + $wWarna + $wBentuk + $wPh + $wFisik + $wHomo;
        $this->Cell($paramW, $h, 'Parameter Uji', 1, 0, 'C');

        $this->headerTallCell($wStatus, $tallH, 'Status Stabilitas');
        $this->headerTallCell($wKet, $tallH, 'Keterangan');

        // Sub header row
        $this->SetXY($px, $py + $h);
        $this->Cell($wBau, $subH, 'Bau', 1, 0, 'C');
        $this->Cell($wWarna, $subH, 'Warna', 1, 0, 'C');
        $this->Cell($wBentuk, $subH, 'Bentuk', 1, 0, 'C');
        $this->Cell($wPh, $subH, 'pH', 1, 0, 'C');

        $vx = $this->GetX();
        $vy = $this->GetY();
        $this->Cell($wFisik, $subH, '', 1, 0, 'C');
        $offset = max(0, ($subH - $viscLines * $lineH) / 2);
        $this->SetXY($vx, $vy + $offset);
        $this->MultiCell($wFisik, $lineH, $viscLabel, 0, 'C');
        $this->SetXY($vx + $wFisik, $vy);

        $this->Cell($wHomo, $subH, 'Homogenitas', 1, 1, 'C');

        $this->SetY($y0 + $tallH);
        $this->SetFont('Arial', '', 7.5);

        if ($details->isEmpty()) {
            $this->Cell($this->fullWidth, 6, 'Belum ada data', 1, 1, 'C');
            $this->SetLineWidth(0.2);
            $this->SetDrawColor(0, 0, 0);
            $this->SetAutoPageBreak(true, $savedMargin);
            $this->Ln(3);
            return;
        }

        // Susun baris lalu kelompokkan per bulan agar sel "Bulan ke-" dapat di-merge vertikal.
        $rowData = [];
        foreach ($details as $d) {
            $cells = [
                [$wBau, $d->odor ?: '-'],
                [$wWarna, $d->color ?: '-'],
                [$wBentuk, $d->texture ?: '-'],
                [$wPh, $d->ph_result ?: '-'],
                [$wFisik, $d->physical_test_result ?: '-'],
                [$wHomo, $d->homogeneity ?: '-'],
                [$wStatus, $d->visual_observation_status ?: '-'],
                [$wKet, $d->remarks ?: ($d->remarks ?: '-')],
            ];

            $maxLines = 1;
            foreach ($cells as [$w, $v]) {
                $maxLines = max($maxLines, $this->getNbLines($w - 1, $v));
            }

            $month = $this->monthOf($d);
            $rowData[] = [
                'month'  => $month === null ? '-' : $month,
                'detail' => $d,
                'cells'  => $cells,
                'rowH'   => max(6, $dataLineH * $maxLines),
            ];
        }

        $groups = [];
        foreach ($rowData as $row) {
            $lastIndex = count($groups) - 1;
            if ($lastIndex >= 0 && $groups[$lastIndex]['month'] === $row['month']) {
                $groups[$lastIndex]['rows'][] = $row;
            } else {
                $groups[] = ['month' => $row['month'], 'rows' => [$row]];
            }
        }

        foreach ($groups as $group) {
            $pending = $group['rows'];

            while (!empty($pending)) {
                $available = ($this->h - $savedMargin) - $this->GetY();

                if ($available < $pending[0]['rowH'] && $this->GetY() > $this->tMargin + 0.01) {
                    $this->AddPage();
                    $available = ($this->h - $savedMargin) - $this->GetY();
                }

                $block = [];
                $usedH = 0;
                foreach ($pending as $row) {
                    if (!empty($block) && ($usedH + $row['rowH']) > $available) {
                        break;
                    }
                    $block[] = $row;
                    $usedH += $row['rowH'];
                }

                $this->drawGroupBlock($group['month'], $block, $wBulan, $wTanggal, $dataLineH);
                $pending = array_slice($pending, count($block));
            }
        }

        $this->SetLineWidth(0.2);
        $this->SetDrawColor(0, 0, 0);
        $this->SetAutoPageBreak(true, $savedMargin);
        $this->Ln(3);
    }

    protected function drawGroupBlock($month, $rows, $wBulan, $wTanggal, $dataLineH)
    {
        $groupH = 0;
        foreach ($rows as $row) {
            $groupH += $row['rowH'];
        }

        $gx = $this->GetX();
        $gy = $this->GetY();

        // Sel bulan di-merge vertikal (border satu sel setinggi seluruh grup),
        // teks bulan rata atas sejajar baris pertama.
        $this->Rect($gx, $gy, $wBulan, $groupH);
        $this->SetXY($gx, $gy);
        $this->Cell($wBulan, $rows[0]['rowH'], $month, 0, 0, 'C');
        $this->SetXY($gx + $wBulan, $gy);

        foreach ($rows as $row) {
            $d = $row['detail'];
            $rowH = $row['rowH'];

            $rx = $this->GetX();
            $ry = $this->GetY();

            $this->Cell($wTanggal, $rowH, $d->actual_date ? $d->actual_date->format('d/m/Y') : '-', 1, 0, 'C');

            foreach ($row['cells'] as [$w, $v]) {
                $x = $this->GetX();
                $y = $this->GetY();
                $this->Cell($w, $rowH, '', 1, 0, 'L');
                $lines = $this->getNbLines($w - 1, $v);
                $offset = ($rowH - ($lines * $dataLineH)) / 2;
                $this->SetXY($x + 0.5, $y + max(0, $offset));
                $this->MultiCell($w - 1, $dataLineH, (string) $v, 0, 'L');
                $this->SetXY($x + $w, $y);
            }

            $this->SetXY($rx, $ry + $rowH);
        }

        $this->SetXY($gx, $gy + $groupH);
    }

    protected function drawKeterangan()
    {
        if ($this->GetY() > 250) {
            $this->AddPage();
        }

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell($this->fullWidth, 5, 'Keterangan:', 0, 1, 'L');

        $notes = [
            'Pengujian dilakukan selama 6 bulan dengan ketentuan titik pengujian pada 0, 1, 2, 4, 6, 8, 12, dan 24 minggu, dan pada suhu ruang dilanjutkan stabilitas jangka panjang selama 3 tahun dengan ketentuan titik pengujian 9, 12, 18, 24, dan 36 bulan.',
            'Pengujian viscositas/melting point/ Drop Test/ Caking Test disesuaikan dengan jenis sediaan yang di uji.',
            'Pengujian pada suhu dingin tidak dilakukan untuk semua jenis sediaan, hanya untuk produk tertentu yang kemungkinan membutuhkan penyimpanan dibawah suhu ruang.',
        ];

        $this->SetFont('Arial', '', 7);
        $baseMargin = 8;
        $indent = 5;

        foreach ($notes as $note) {
            $this->SetXY($baseMargin, $this->GetY());
            $this->Cell($indent, 4, '-', 0, 0, 'L');
            $this->SetLeftMargin($baseMargin + $indent);
            $this->SetX($baseMargin + $indent);
            $this->MultiCell($this->fullWidth - $indent, 4, $note, 0, 'L');
            $this->SetLeftMargin($baseMargin);
            $this->Ln(0.5);
        }

        $this->Ln(1.5);
    }

    protected function drawHasilPengujian()
    {
        if ($this->GetY() > 230) {
            $this->AddPage();
        }

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell($this->fullWidth, 5, 'Hasil Pengujian:', 0, 1, 'L');

        $content = trim((string) ($this->header->final_conclusion ?: ''));
        if ($content === '') {
            $content = '-';
        }

        $this->SetFont('Arial', '', 8);

        $pad = 2;
        $innerW = $this->fullWidth - (2 * $pad);
        $lineH = 4;
        $lines = $this->getNbLines($innerW, $content);
        $boxH = max(18, ($lines * $lineH) + (2 * $pad));

        $x = $this->GetX();
        $y = $this->GetY();

        $this->SetLineWidth(0.01);
        $this->SetDrawColor(160, 160, 160);
        $this->Rect($x, $y, $this->fullWidth, $boxH);

        $this->SetXY($x + $pad, $y + $pad);
        $this->MultiCell($innerW, $lineH, $content, 0, 'L');

        $this->SetLineWidth(0.2);
        $this->SetDrawColor(0, 0, 0);
        $this->SetY($y + $boxH);
        $this->Ln(3);
    }

    protected function drawSignatures()
    {
        $this->SetFont('Arial', '', 8);
        $colW = $this->fullWidth / 3;

        $signoffs = ($this->header->relationLoaded('signoffs') ? $this->header->signoffs : collect())
            ->keyBy('role');

        $defaults = [
            'prepared'     => ['Disusun Oleh', 'Salwa Nurfitria, S.Si', 'Analis RnD Stabilitas'],
            'reviewed'     => ['Diperiksa Oleh', 'Putty Isma Qauly S.Farm', 'Head RnD'],
            'acknowledged' => ['Diketahui', 'apt. Rina Susanti, S.Si.', 'Penanggung Jawab Teknis'],
        ];

        $signers = [];
        foreach ($defaults as $role => $d) {
            $signoff = $signoffs->get($role);
            $name = $signoff?->employee?->name ?? $signoff?->signed_name ?? $d[1];
            $signers[] = [$d[0], $name, $signoff?->title ?: $d[2], $signoff?->verification_code];
        }

        $x0 = $this->GetX();
        $y0 = $this->GetY();

        if ($y0 > $this->h - $this->bMargin - 50) {
            $this->AddPage();
            $x0 = $this->GetX();
            $y0 = $this->GetY();
        }

        foreach ($signers as $i => $s) {
            $x = $x0 + ($i * $colW);
            $this->SetXY($x, $y0);
            $this->Cell($colW, 5, $s[0] . ' :', 0, 2, 'C');

            $qrFile = null;
            if (!empty($s[3])) {
                $qrFile = qr_generate_temp_file(route('verification.verify', $s[3]), ['size' => 400, 'ecc' => 'M']);
            }
            if ($qrFile) {
                $qrSize = 30;
                $this->Image($qrFile, $x + ($colW - $qrSize) / 2, $y0 + 6, $qrSize, $qrSize);
                @unlink($qrFile);
            }

            $this->SetFont('Arial', 'B', 8);
            $this->SetXY($x, $y0 + 37);
            $this->Cell($colW, 5, '( ' . $s[1] . ' )', 0, 2, 'C');
            $this->SetFont('Arial', '', 8);
            $this->SetXY($x, $y0 + 42);
            $this->Cell($colW, 5, $s[2], 0, 2, 'C');
        }

        $this->SetY($y0 + 47);
    }

    protected function lampiranGridItems(): array
    {
        return [
            [0, '0 minggu'], [1, '1 minggu'],
            [2, '2 minggu'], [4, '4 minggu'],
            [6, '6 minggu'], [8, '8 minggu'],
            [12, '3 bulan'], [24, '6 bulan'],
            [36, '9 bulan'], [48, '12 bulan'],
            [72, '18 bulan'], [96, '24 bulan'],
            [144, '36 bulan'],
        ];
    }

    protected function drawLampiranGambar()
    {
        $items = [];
        foreach ($this->lampiranGridItems() as $item) {
            if ($this->lampiranFileFor($item[0]) !== null) {
                $items[] = $item;
            }
        }

        if (empty($items)) {
            return;
        }

        $this->AddPage();
        $this->SetTextColor(0, 0, 0);

        $this->SetFont('Arial', 'B', 11);
        $this->Cell($this->fullWidth, 7, 'LAMPIRAN GAMBAR HASIL UJI STABILITAS PRODUK', 0, 1, 'C');

        $ruleY = $this->GetY();
        $cx = $this->GetX() + ($this->fullWidth / 2);
        $this->SetDrawColor($this->companyColor[0], $this->companyColor[1], $this->companyColor[2]);
        $this->SetLineWidth(0.7);
        $this->Line($cx - 45, $ruleY, $cx + 45, $ruleY);
        $this->SetLineWidth(0.2);
        $this->SetDrawColor(0, 0, 0);
        $this->Ln(2);

        $this->drawLampiranLegend();
        $this->Ln(2.5);

        $gap = 6;
        $colW = ($this->fullWidth - $gap) / 2;
        $labelH = 7;
        $imgH = 48;
        $rowH = $labelH + $imgH + 5;

        foreach (array_chunk($items, 2) as $row) {
            if ($this->GetY() + $labelH + $imgH > $this->h - $this->bMargin) {
                $this->AddPage();
            }

            $x = $this->GetX();
            $y = $this->GetY();

            foreach ($row as $i => $item) {
                $this->drawLampiranCell(
                    $x + ($i * ($colW + $gap)),
                    $y,
                    $colW,
                    $labelH,
                    $imgH,
                    $item[1],
                    $this->lampiranFileFor($item[0])
                );
            }

            $this->SetY($y + $rowH);
        }
    }

    protected function drawLampiranLegend()
    {
        $segments = [
            ['Keterangan Gambar (', ''],
            ['R', 'B'],
            ['uangan, ', ''],
            ['O', 'B'],
            ['ven, ', ''],
            ['M', 'B'],
            ['atahari)', ''],
        ];

        $total = 0;
        foreach ($segments as $seg) {
            $this->SetFont('Arial', $seg[1], 8);
            $total += $this->GetStringWidth($seg[0]);
        }

        $y = $this->GetY();
        $x = $this->GetX() + ($this->fullWidth - $total) / 2;

        foreach ($segments as $seg) {
            $this->SetFont('Arial', $seg[1], 8);
            $w = $this->GetStringWidth($seg[0]);
            $this->SetXY($x, $y);
            $this->Cell($w, 5, $seg[0], 0, 0, 'L');
            $x += $w;
        }

        $this->SetY($y + 5);
    }

    protected function drawLampiranCell($x, $y, $w, $labelH, $imgH, $label, $file)
    {
        $pad = 2;
        $cellH = $labelH + $imgH;
        $px = $x + $pad;
        $py = $y + $labelH + $pad;
        $pw = $w - (2 * $pad);
        $ph = $imgH - (2 * $pad);

        $this->SetLineWidth(0.15);
        $this->SetDrawColor(150, 150, 150);
        $this->SetTextColor(0, 0, 0);

        $this->Rect($x, $y, $w, $cellH, 'D');
        $this->Line($x, $y + $labelH, $x + $w, $y + $labelH);

        $this->SetFont('Arial', 'B', 8.5);
        $this->SetXY($x, $y);
        $this->Cell($w, $labelH, $label, 0, 0, 'C');

        $path = $this->imagePathForFpdf($file);
        if ($path) {
            $info = @getimagesize($path);
            $iw = $info ? (int) $info[0] : 0;
            $ih = $info ? (int) $info[1] : 0;

            if ($iw > 0 && $ih > 0) {
                $scale = min($pw / $iw, $ph / $ih);
                $dw = $iw * $scale;
                $dh = $ih * $scale;
                $ix = $px + ($pw - $dw) / 2;
                $iy = $py + ($ph - $dh) / 2;

                try {
                    $this->Image($path, $ix, $iy, $dw, $dh);
                } catch (\Throwable $e) {
                    // lewati gambar yang gagal dirender
                }
            }
        } else {
            $this->SetFont('Arial', '', 7);
            $this->SetTextColor(120, 120, 120);
            $this->SetXY($x, $py + ($ph / 2) - 2);
            $this->Cell($w, 4, 'Tidak ada gambar', 0, 0, 'C');
        }

        $this->SetLineWidth(0.2);
        $this->SetDrawColor(0, 0, 0);
        $this->SetTextColor(0, 0, 0);
    }

    protected function RoundedRect($x, $y, $w, $h, $r, $style = '')
    {
        $k = $this->k;
        $hp = $this->h;

        if ($style === 'F') {
            $op = 'f';
        } elseif ($style === 'FD' || $style === 'DF') {
            $op = 'B';
        } else {
            $op = 'S';
        }

        $r = min($r, $w / 2, $h / 2);
        $myArc = 4 / 3 * (sqrt(2) - 1);

        $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
        $xc = $x + $w - $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
        $this->_Arc($xc + $r * $myArc, $yc - $r, $xc + $r, $yc - $r * $myArc, $xc + $r, $yc);
        $xc = $x + $w - $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
        $this->_Arc($xc + $r, $yc + $r * $myArc, $xc + $r * $myArc, $yc + $r, $xc, $yc + $r);
        $xc = $x + $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
        $this->_Arc($xc - $r * $myArc, $yc + $r, $xc - $r, $yc + $r * $myArc, $xc - $r, $yc);
        $xc = $x + $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
        $this->_Arc($xc - $r, $yc - $r * $myArc, $xc - $r * $myArc, $yc - $r, $xc, $yc - $r);
        $this->_out($op);
    }

    protected function _Arc($x1, $y1, $x2, $y2, $x3, $y3)
    {
        $h = $this->h;
        $this->_out(sprintf(
            '%.2F %.2F %.2F %.2F %.2F %.2F c',
            $x1 * $this->k,
            ($h - $y1) * $this->k,
            $x2 * $this->k,
            ($h - $y2) * $this->k,
            $x3 * $this->k,
            ($h - $y3) * $this->k
        ));
    }

    protected function lampiranFileFor($weeks)
    {
        if (!$this->lampiranFiles) {
            return null;
        }

        $group = $this->lampiranFiles->get((int) $weeks);

        return $group ? $group->first() : null;
    }

    protected function imagePathForFpdf($file): ?string
    {
        if (!$file || !$file->file_path) {
            return null;
        }

        $path = storage_path('app/public/' . ltrim($file->file_path, '/'));
        if (!is_file($path)) {
            return null;
        }

        $converted = $this->convertToJpeg($path);
        if ($converted) {
            return $converted;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true) ? $path : null;
    }

    protected function convertToJpeg(string $path): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }

        $data = @file_get_contents($path);
        if ($data === false) {
            return null;
        }

        $img = @imagecreatefromstring($data);
        if (!$img) {
            return null;
        }

        // GD mengabaikan EXIF Orientation; foto HP lama yang belum dinormalisasi
        // saat upload akan miring di PDF. Putar sesuai tag (imagerotate = CCW).
        if (function_exists('exif_read_data') && function_exists('imagerotate')
            && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg'], true)) {
            $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            $angle = [3 => 180, 6 => 270, 8 => 90][$orientation] ?? null;
            if ($angle !== null && ($rot = imagerotate($img, $angle, 0))) {
                imagedestroy($img);
                $img = $rot;
            }
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $maxDim = 1600;

        if ($w > $maxDim || $h > $maxDim) {
            $scale = min($maxDim / $w, $maxDim / $h);
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $resized = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $resized;
            $w = $nw;
            $h = $nh;
        }

        $canvas = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $w, $h, $white);
        imagecopy($canvas, $img, 0, 0, 0, 0, $w, $h);

        $tmp = tempnam(sys_get_temp_dir(), 'stapl');
        if ($tmp === false) {
            imagedestroy($canvas);
            imagedestroy($img);
            return null;
        }
        $tmp .= '.jpg';

        $ok = imagejpeg($canvas, $tmp, 82);
        imagedestroy($canvas);
        imagedestroy($img);

        if (!$ok) {
            return null;
        }

        $this->tempImages[] = $tmp;

        return $tmp;
    }

    protected function cleanupTempImages(): void
    {
        foreach ($this->tempImages as $tmp) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }

        $this->tempImages = [];
    }
}
