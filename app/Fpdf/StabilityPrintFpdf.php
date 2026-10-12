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

    protected $groupMap = [
        'Suhu Ruangan'    => 'Suhu 25±2°C (Ruang)',
        'Climatic Chamber' => 'Suhu 40±2°C dan RH 70±5% (Climatic Chamber)',
        'Suhu Matahari'   => 'Paparan Sinar Matahari',
        'Suhu Kulkas'     => 'Suhu Kulkas',
    ];

    public function __construct(StabilityHeader $header, string $kop = 'lca')
    {
        parent::__construct('P', 'mm', 'A4');
        $this->header = $header;
        $this->kop = strtolower($kop);
        $this->company = Company::whereRaw('LOWER(code) = ?', [$this->kop])->first();
        $this->SetMargins(8, 8, 8);
        $this->SetAutoPageBreak(true, 12);
        $this->fullWidth = 210 - 8 - 8;
    }

    public function build()
    {
        $this->AddPage();
        $this->SetFont('Arial', '', 8);
        $this->drawKop();
        $this->drawTitle();
        $this->drawInfo();

        $details = $this->header->details
            ->sortBy('week')
            ->values();

        foreach ($this->groupMap as $key => $title) {
            $group = $details->filter(fn($d) => $d->temperature === $key);
            $this->drawGroupTable($title, $group);
        }

        $unmapped = $details->filter(fn($d) => !array_key_exists((string) $d->temperature, $this->groupMap));
        if ($unmapped->count()) {
            $this->drawGroupTable('Pengujian Lainnya', $unmapped);
        }

        $this->drawKeterangan();
        $this->drawSignatures();

        return $this->Output('S', $this->getFilename());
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
        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(0, 0, 0);
        $this->Cell($this->fullWidth, 7, 'DATA UJI STABILITAS PRODUK/KEMASAN', 0, 1, 'L');
        $this->Ln(2);
    }

    protected function firstDetail()
    {
        return $this->header->details->sortBy('week')->first();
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
        $this->Cell($valueW - 2, $lineHeight, '', 0, 1, 'L');
        $this->SetDrawColor(200, 200, 200);
        $this->Line($startX, $currentY + $lineHeight - 0.5, $startX + $valueW - 2, $currentY + $lineHeight - 0.5);
        $this->SetDrawColor(0, 0, 0);

        $this->Ln(3);

        // Section Pemerian (tabel dengan border)
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(255, 255, 255);
        $this->SetLineWidth(0.02); // Border sangat tipis
        $col1W = 45;
        $col2W = $this->fullWidth - $col1W;

        // Header Pemerian
        $this->Cell($this->fullWidth, 6, 'Pemerian', 1, 1, 'L', true);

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
        $tik0 = $this->firstDetail();
        
        $this->SetFont('Arial', 'B', 9);
        $this->SetLineWidth(0.02); // Border sangat tipis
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
        $this->Cell($colB, 6, '-', 1, 0, 'L', true);
        $this->Cell($colC, 6, '', 1, 1, 'L', true);

        // Viskositas/Melting Point
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($colA, 6, 'Viskositas/Melting Point', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 9);
        $this->Cell($colB, 6, $spec->range_standard ?? '-', 1, 0, 'L', true);
        $this->Cell($colC, 6, $tik0 ? ($tik0->physical_test_result ?: '') : '', 1, 1, 'L', true);

        // Berat Jenis
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($colA, 6, 'Berat Jenis', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 9);
        $this->Cell($colB, 6, '', 1, 0, 'L', true);
        $this->Cell($colC, 6, '', 1, 1, 'L', true);

        // Kadar Air
        $this->SetFont('Arial', 'B', 9);
        $this->Cell($colA, 6, 'Kadar Air', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 9);
        $this->Cell($colB, 6, '', 1, 0, 'L', true);
        $this->Cell($colC, 6, '', 1, 1, 'L', true);

        $this->SetLineWidth(0.2); // Reset ke default
        $this->Ln(3);
    }

    protected function drawGroupTable($title, $details)
    {
        // Group title bar
        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(70, 70, 70);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($this->fullWidth, 6, ' ' . $title, 0, 1, 'L', true);
        $this->SetTextColor(0, 0, 0);

        $wBulan = 14;
        $wTanggal = 20;
        $wBau = 18;
        $wWarna = 18;
        $wBentuk = 18;
        $wPh = 12;
        $wFisik = 26;
        $wHomo = 20;
        $wStatus = 24;
        $wKet = 24;

        $h = 4.5;
        $hBig = $h * 2;

        $x0 = $this->GetX();
        $y0 = $this->GetY();

        $this->SetFont('Arial', 'B', 6.5);
        $this->SetFillColor(225, 225, 225);

        // Tall cells (span 2 rows)
        $this->Cell($wBulan, $hBig, 'Bulan ke-', 1, 0, 'C', true);
        $this->Cell($wTanggal, $hBig, 'Tanggal', 1, 0, 'C', true);

        $px = $this->GetX();
        $py = $this->GetY();
        $paramW = $wBau + $wWarna + $wBentuk + $wPh + $wFisik + $wHomo;
        $this->Cell($paramW, $h, 'Parameter Uji', 1, 0, 'C', true);

        $this->Cell($wStatus, $hBig, 'Status Stabilitas', 1, 0, 'C', true);
        $this->Cell($wKet, $hBig, 'Keterangan', 1, 0, 'C', true);

        // Sub header row
        $this->SetXY($px, $py + $h);
        $this->Cell($wBau, $h, 'Bau', 1, 0, 'C', true);
        $this->Cell($wWarna, $h, 'Warna', 1, 0, 'C', true);
        $this->Cell($wBentuk, $h, 'Bentuk', 1, 0, 'C', true);
        $this->Cell($wPh, $h, 'pH', 1, 0, 'C', true);
        $this->Cell($wFisik, $h, 'Visc/Melting', 1, 0, 'C', true);
        $this->Cell($wHomo, $h, 'Homogenitas', 1, 1, 'C', true);

        $this->SetY($y0 + $hBig);
        $this->SetFont('Arial', '', 6.5);

        if ($details->isEmpty()) {
            $this->Cell($this->fullWidth, 6, 'Belum ada data', 1, 1, 'C');
            $this->Ln(3);
            return;
        }

        foreach ($details as $d) {
            $values = [
                $wBau => $d->odor ?: '-',
                $wWarna => $d->color ?: '-',
                $wBentuk => $d->texture ?: '-',
                $wPh => $d->ph_result ?: '-',
                $wFisik => $d->physical_test_result ?: '-',
                $wHomo => $d->homogeneity ?: '-',
                $wStatus => $d->visual_observation_status ?: '-',
                $wKet => $d->remarks ?: ($d->remarks_status ?: '-'),
            ];

            $maxLines = 1;
            foreach ($values as $w => $v) {
                $maxLines = max($maxLines, $this->getNbLines($w - 1, $v));
            }
            $rowH = max(5, 4 * $maxLines);

            if ($this->GetY() + $rowH > 280) {
                $this->AddPage();
            }

            $currX = $this->GetX();
            $currY = $this->GetY();

            $this->Cell($wBulan, $rowH, $d->week !== null ? $d->week : '-', 1, 0, 'C');
            $this->Cell($wTanggal, $rowH, $d->actual_date ? $d->actual_date->format('d/m/Y') : '-', 1, 0, 'C');

            foreach ($values as $w => $v) {
                $x = $this->GetX();
                $y = $this->GetY();
                $this->Cell($w, $rowH, '', 1, 0, 'L');
                $lines = $this->getNbLines($w - 1, $v);
                $offset = ($rowH - ($lines * 4)) / 2;
                $this->SetXY($x + 0.5, $y + max(0, $offset));
                $this->MultiCell($w - 1, 4, (string) $v, 0, 'L');
                $this->SetXY($x + $w, $y);
            }

            $this->SetXY($currX, $currY + $rowH);
        }

        $this->Ln(3);
    }

    protected function drawKeterangan()
    {
        if ($this->GetY() > 250) {
            $this->AddPage();
        }

        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(225, 225, 225);
        $this->SetTextColor(0, 0, 0);
        $this->Cell($this->fullWidth, 5, ' Keterangan', 1, 1, 'L', true);

        $note = "Pengujian stabilitas dilakukan pada titik 0, 1, 2, 4, 6, 8, 12, dan 24 minggu untuk 6 bulan pertama, "
            . "dilanjutkan pengujian jangka panjang hingga 3 tahun. Jenis pengujian fisik disesuaikan dengan bentuk "
            . "sediaan dan kondisi penyimpanan.";

        $this->SetFont('Arial', '', 7);
        $this->MultiCell($this->fullWidth, 4, $note, 1, 'L');
        $this->Ln(2);
    }

    protected function drawSignatures()
    {
        $this->SetFont('Arial', '', 8);
        $colW = $this->fullWidth / 3;

        $signers = [
            ['Disusun Oleh', 'Salwa Nurfitria, S.Si', 'Analis RnD Stabilitas'],
            ['Diperiksa Oleh', 'Putty Isma Qauly S.Farm', 'Head RnD'],
            ['Diketahui', 'apt. Rina Susanti, S.Si.', 'Penanggung Jawab Teknis'],
        ];

        $x0 = $this->GetX();
        $y0 = $this->GetY();

        foreach ($signers as $i => $s) {
            $x = $x0 + ($i * $colW);
            $this->SetXY($x, $y0);
            $this->Cell($colW, 5, $s[0] . ' :', 0, 2, 'C');
            $this->SetXY($x, $y0 + 20);
            $this->Cell($colW, 5, '( ' . $s[1] . ' )', 0, 2, 'C');
            $this->SetXY($x, $y0 + 25);
            $this->Cell($colW, 5, $s[2], 0, 2, 'C');
        }

        $this->SetY($y0 + 30);
    }
}
