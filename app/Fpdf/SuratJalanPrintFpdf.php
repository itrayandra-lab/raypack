<?php

namespace App\Fpdf;

use App\Models\DeliveryNote;
use Codedge\Fpdf\Fpdf\Fpdf;

class SuratJalanPrintFpdf extends Fpdf
{
    protected $delivery;
    protected $company;
    protected $printableWidth;
    protected $pageHeight = 297;
    protected $lm = 10;
    protected $rm = 10;
    protected $printW;
    protected $blue = [0, 84, 150];
    protected $lblue = [210, 230, 245];
    protected $white = [255, 255, 255];
    protected $headerPath = null;
    protected $footerPath = null;
    protected $headerH = 0;
    protected $footerH = 0;

    public function __construct($delivery)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->delivery = $delivery;
        $this->company = $delivery->company ?? null;

        $companyColor = ($this->company && $this->company->color) ? ltrim($this->company->color, '#') : '005496';
        if (strlen($companyColor) === 3) {
            $companyColor = $companyColor[0] . $companyColor[0] . $companyColor[1] . $companyColor[1] . $companyColor[2] . $companyColor[2];
        }
        $hexR = hexdec(substr($companyColor, 0, 2));
        $hexG = hexdec(substr($companyColor, 2, 2));
        $hexB = hexdec(substr($companyColor, 4, 2));
        $this->blue = [$hexR, $hexG, $hexB];
        // Warna perusahaan yang dicerahkan untuk background kartu Penerima
        $this->lblue = [
            (int) ($hexR + (255 - $hexR) * 0.7),
            (int) ($hexG + (255 - $hexG) * 0.7),
            (int) ($hexB + (255 - $hexB) * 0.7),
        ];

        // Header & footer mengikuti letterhead company (kolom letterhead_portrait_header / _footer)
        $this->headerPath = $this->resolveLetterhead($this->company->letterhead_portrait_header ?? null);
        $this->footerPath = $this->resolveLetterhead($this->company->letterhead_portrait_footer ?? null);
        $this->headerH = $this->imageHeightForWidth($this->headerPath, 210);
        $this->footerH = $this->imageHeightForWidth($this->footerPath, 210);

        $topMargin = $this->headerH > 0 ? $this->headerH + 4 : 10;
        $bottomMargin = $this->footerH > 0 ? $this->footerH + 4 : 10;

        $this->SetMargins(10, $topMargin, 10);
        $this->SetAutoPageBreak(true, $bottomMargin);
        $this->AliasNbPages();
        $this->printableWidth = 210 - 10 - 10;
        $this->printW = 210 - $this->lm - $this->rm;
    }

    public function Header()
    {
        if (! $this->headerPath) {
            return;
        }

        $this->Image($this->headerPath, 0, 0, 210, $this->headerH);

        // Judul SURAT JALAN di atas letterhead (kanan), seperti COA.
        $this->SetTextColor(...$this->blue);
        $this->SetFont('Arial', 'B', 24);
        $w = 120;
        $this->SetXY(210 - $this->rm - $w, max(2, $this->headerH / 2 - 6));
        $this->Cell($w, 12, 'SURAT JALAN', 0, 0, 'R');
        $this->SetTextColor(0, 0, 0);

        $this->SetY($this->tMargin);
    }

    public function Footer()
    {
        if ($this->footerPath) {
            $this->Image($this->footerPath, 0, $this->h - $this->footerH, 210, $this->footerH);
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
        if (! $path) {
            return 0.0;
        }

        $info = @getimagesize($path);
        if (! $info || empty($info[0])) {
            return 0.0;
        }

        return $width * ($info[1] / $info[0]);
    }

    public function build()
    {
        $this->AddPage();

        // Tanpa letterhead: header lama (logo + judul + garis)
        if (! $this->headerPath) {
            $this->drawHeader();
        }
        $sectionY = $this->headerPath ? $this->tMargin : 37;

        $infoH = $this->drawInfoBox($sectionY);
        $this->drawContactDetails($sectionY);
        $afterContactY = $this->GetY();

        $kepY = max($sectionY + $infoH + 4, $afterContactY + 2);
        $boxH = $this->drawKepadaSection($kepY);

        $this->SetY($kepY + $boxH + 4);

        $this->drawTable();

        $this->Ln(10);

        $this->drawSignatureSection();

        $this->Ln(5);

        $this->drawNoteSection();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        $no = str_replace('/', '_', $this->delivery->sj_no);
        return 'SuratJalan_' . $no . '.pdf';
    }

    protected function drawWatermark()
    {
        $logoPath = public_path('assets/watermak.png');
        if (file_exists($logoPath)) {
            $logoWidth = 80;
            $logoHeight = 70;
            $this->Image($logoPath, (210 - $logoWidth) / 2, (297 - $logoHeight) / 2, $logoWidth, $logoHeight);
        }
    }

    protected function drawHeader()
    {
        $logoPath = $this->getLogoPath();

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.4);
        $this->Line($this->lm, 33, 210 - $this->rm, 33);

        if ($logoPath && file_exists($logoPath)) {
            $this->Image($logoPath, $this->lm + 2, 10, 36);
        }

        $this->SetTextColor(...$this->blue);
        $this->SetFont('Arial', 'B', 28);
        $this->SetXY($this->lm + 55, 13);
        $this->Cell($this->printW - 55, 14, 'SURAT JALAN', 0, 1, 'R');
        $this->SetTextColor(0, 0, 0);
    }

    protected function getLogoPath(): ?string
    {
        if ($this->company && $this->company->logo_path) {
            $companyLogo = storage_path('app/public/' . ltrim(str_replace('storage/', '', $this->company->logo_path), '/'));
            if (file_exists($companyLogo)) {
                return $companyLogo;
            }
        }

        $fallback = public_path('assets/logo.png');
        return file_exists($fallback) ? $fallback : null;
    }

    protected function drawInfoBox($sectionY)
    {
        $delivery = $this->delivery;
        $infoBoxX = $this->lm + $this->printW / 2;
        $infoBoxW = $this->printW / 2;

        $poDate = '-';
        if ($delivery->po && !empty($delivery->po->po_date)) {
            try {
                $poDate = \Carbon\Carbon::parse($delivery->po->po_date)->format('d M Y');
            } catch (\Exception $e) {
                $poDate = '-';
            }
        }

        $infoRows = [
            ['No. SJ', $delivery->sj_no],
            ['Tanggal', $delivery->delivery_date ? $delivery->delivery_date->format('d M Y') : '-'],
            ['No. PO', $delivery->po ? ($delivery->po->po_number ?: $delivery->po->so_number) : '-'],
            ['Tgl. PO', $poDate],
        ];
        $boxH = count($infoRows) * 6 + 2;

        $this->SetFillColor(...$this->white);
        $this->SetDrawColor(...$this->white);
        $this->SetLineWidth(0);
        $this->Rect($infoBoxX, $sectionY, $infoBoxW, $boxH, 'D');

        $this->SetTextColor(0, 0, 0);
        $iy = $sectionY + 1.5;
        foreach ($infoRows as $r) {
            $this->SetFont('Arial', 'B', 7);
            $this->SetXY($infoBoxX + 2, $iy);
            $this->Cell(28, 5.5, $r[0], 0, 0, 'L');
            $this->Cell(3, 5.5, ':', 0, 0, 'C');
            $this->SetFont('Arial', '', 7);
            $this->Cell($infoBoxW - 35, 5.5, $r[1], 0, 0, 'R');
            $iy += 6;
        }

        return $boxH;
    }

    protected function drawContactDetails($sectionY)
    {
        $company = $this->delivery->company;

        $this->SetTextColor(0, 0, 0);
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.2);
        $this->SetFont('Arial', 'B', 7);
        $this->SetXY($this->lm, $sectionY);
        $this->Cell(90, 5, $company?->nama ?: 'PT. Lunaray Cahya Abadi', 0, 1, 'L');

        $this->SetX($this->lm);
        $this->SetFont('Arial', 'B', 7);
        $this->Cell(18, 5, 'Telepon', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 7);
        $this->Cell(60, 5, $this->delivery->sender_phone_number ?: '-', 0, 1, 'L');

        // Alamat (wrapping)
        $alamat = $company?->address ?? 'Nanjung Industrial Park, Jl. Terusan Nanjung Sukabirus, Nanjung, Kec. Margaasih, Kab. Bandung - Jawa Barat, 40217';
        $this->SetX($this->lm);
        $this->SetFont('Arial', 'B', 7);
        $this->Cell(18, 5, 'Alamat', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 7);
        $this->MultiCell(70, 5, $alamat, 0, 'L');

        $this->SetX($this->lm);
        $this->SetFont('Arial', 'B', 7);
        $this->Cell(18, 5, 'Email', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 7);
        $this->Cell(70, 5, $company?->email_delivery_note ?? $company?->email ?? 'adm.lunaraycahyaabadi@gmail.com', 0, 1, 'L');
    }

    protected function drawKepadaSection($kepY)
    {
        $delivery = $this->delivery;
        $halfW = $this->printW / 2 - 3;
        // Pindah ke kanan agar sejajar dengan info box No. SJ / No. PO
        $boxX = $this->lm + $this->printW - $halfW;

        $toName = $delivery->receiver_name ?: ($delivery->customer ? $delivery->customer->full_name : '-');
        $toAddress = $delivery->delivery_address ?: ($delivery->customer ? $delivery->customer->address : '-');
        $toPhone = $delivery->phone_number ?: ($delivery->customer ? $delivery->customer->phone : '-');

        $addrLines = max(1, ceil(strlen($toAddress ?: '') / 42));
        $boxH = 5 + 5 + ($addrLines * 4) + 5 + 4;

        $this->SetFillColor(...$this->lblue);
        $this->SetDrawColor(...$this->lblue);
        $this->Rect($boxX, $kepY, $halfW, $boxH, 'F');

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($boxX + 3, $kepY + 2);
        $this->Cell($halfW - 6, 5, 'Penerima', 0, 1, 'L');
        $this->SetFont('Arial', 'B', 9);
        $this->SetX($boxX + 3);
        $this->Cell($halfW - 6, 5, $toName, 0, 1, 'L');
        $this->SetFont('Arial', '', 8);
        $this->SetX($boxX + 3);
        $this->MultiCell($halfW - 6, 4, ($toAddress ?: '-') . "\nTelp: " . ($toPhone ?: '-'), 0, 'L');

        return $boxH;
    }

    protected function drawTable()
    {
        $delivery = $this->delivery;

        // Registrasi (REG): kolom NA & Batch dihilangkan, lebarnya dialihkan ke Nama Barang & Keterangan
        $isReg = ($delivery->category_code->value ?? $delivery->category_code) === 'REG';

        $wNo = 10;
        $wProduk = $isReg ? 102 : 75;
        $wNa = $isReg ? 0 : 27;
        $wQty = 18;
        $wBatch = $isReg ? 0 : 20;
        $wKet = $isReg ? 60 : 40;

        $this->SetLineWidth(0.2);
        $this->SetDrawColor(200, 200, 200);

        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(230, 230, 230);

        $this->Cell($wNo, 7, 'No', 1, 0, 'C', true);
        $this->Cell($wProduk, 7, $isReg ? 'No. SPK / No. Addendum' : 'Nama Barang', 1, 0, 'L', true);
        if (!$isReg) $this->Cell($wNa, 7, 'No. NA', 1, 0, 'L', true);
        $this->Cell($wQty, 7, $isReg ? 'Qty' : 'Qty / Satuan', 1, 0, 'C', true);
        if (!$isReg) $this->Cell($wBatch, 7, 'No. Batch', 1, 0, 'L', true);
        $this->Cell($wKet, 7, 'Keterangan', 1, 1, 'L', true);

        $this->SetFont('Arial', '', 8);

        foreach ($delivery->items as $i => $item) {
            $no = $i + 1;
            $produk = $item->nama_produk;
            $na = $item->na_number ?: '-';
            $qty = (float) $item->qty;
            $qtyFmt = ($qty == floor($qty)) ? number_format($qty, 0, ',', '.') : number_format($qty, 2, ',', '.');
            $satuan = $item->uom ? ($item->uom->symbol ?: $item->uom->name) : '';
            $qtyWithSatuan = $qtyFmt . ($satuan ? ' ' . $satuan : '');
            $batch = $item->batch_no ?: '-';
            $ket = $item->keterangan ?? '';

            if ($this->GetY() > $this->pageHeight - 55) {
                $this->AddPage('P', 'A4');
            }

            $startY = $this->GetY();
            $startX = 10;
            $lineH = 5;

            $xProduk = $startX + $wNo;
            $xNa = $xProduk + $wProduk;
            $xQty = $xNa + $wNa;
            $xBatch = $xQty + $wQty;
            $xKet = $xBatch + $wBatch;

            // Tulis Nama Barang & Keterangan via MultiCell tanpa border dulu, catat Y akhir
            $this->SetXY($xProduk, $startY);
            $this->MultiCell($wProduk, $lineH, $produk, 0, 'L');
            $yAfterProduk = $this->GetY();

            $this->SetXY($xKet, $startY);
            $this->MultiCell($wKet, $lineH, $ket, 0, 'L');
            $yAfterKet = $this->GetY();

            // Tinggi baris = max dari kedua MultiCell
            $actualHeight = max($yAfterProduk - $startY, $yAfterKet - $startY, $lineH);

            // Gambar border untuk SEMUA kolom (inkl. No) dengan tinggi yg sama
            $this->Rect($startX, $startY, $wNo, $actualHeight);
            $this->Rect($xProduk, $startY, $wProduk, $actualHeight);
            if (!$isReg) $this->Rect($xNa, $startY, $wNa, $actualHeight);
            $this->Rect($xQty, $startY, $wQty, $actualHeight);
            if (!$isReg) $this->Rect($xBatch, $startY, $wBatch, $actualHeight);
            $this->Rect($xKet, $startY, $wKet, $actualHeight);

            // Tulis ulang isi kolom dengan vertikal center
            // No
            $this->SetXY($startX, $startY + ($actualHeight - $lineH) / 2);
            $this->Cell($wNo, $lineH, $no, 0, 0, 'C');

            // Nama Barang - sudah tertulis via MultiCell, skip

            // No. NA - vertikal center
            if (!$isReg) {
                $this->SetXY($xNa, $startY + ($actualHeight - $lineH) / 2);
                $this->Cell($wNa, $lineH, $na, 0, 0, 'L');
            }

            // Qty - vertikal center (dengan satuan)
            $this->SetXY($xQty, $startY + ($actualHeight - $lineH) / 2);
            $this->Cell($wQty, $lineH, $qtyWithSatuan, 0, 0, 'C');

            // No. Batch - vertikal center
            if (!$isReg) {
                $this->SetXY($xBatch, $startY + ($actualHeight - $lineH) / 2);
                $this->Cell($wBatch, $lineH, $batch, 0, 0, 'L');
            }

            // Keterangan - sudah tertulis via MultiCell, skip

            $this->SetY($startY + $actualHeight);
        }
    }

    protected function drawSignatureSection()
    {
        $delivery = $this->delivery;

        $so = fn($role) => $delivery->signoffFor($role);
        $soPengirim = $so('pengirim');
        $soGudang = $so('gudang');
        $soQc = $so('qc');
        $soDriver = $so('driver');
        $soPenerima = $so('penerima');

        $qrFor = function ($signoff, $url) {
            if (!$signoff || !$signoff->verification_code || !$url) {
                return null;
            }
            return qr_generate_temp_file($url, ['size' => 500, 'ecc' => 'M']);
        };

        $pengirimQrFile = $qrFor($soPengirim, $soPengirim ? route('verification.verify', $soPengirim->verification_code) : null);
        $qrFile = $qrFor($soPenerima, $soPenerima ? route('public.surat-jalan.receive', $soPenerima->verification_code) : null);
        $driverQrFile = $qrFor($soDriver, $soDriver ? route('public.surat-jalan.driver', $soDriver->verification_code) : null);
        $gudangQrFile = $qrFor($soGudang, $soGudang ? route('public.surat-jalan.role-sign', ['role' => 'gudang', 'code' => $soGudang->verification_code]) : null);
        $qcQrFile = $qrFor($soQc, $soQc ? route('public.surat-jalan.role-sign', ['role' => 'qc', 'code' => $soQc->verification_code]) : null);

        $fmtTs = function ($v) {
            if (!$v) return '';
            try {
                return \Carbon\Carbon::parse($v)->format('d/m/Y H:i');
            } catch (\Exception $e) {
                return '';
            }
        };

        $cleanName = function ($v) {
            $v = trim((string) $v);
            if ($v === '' || $v === '-' || strtolower($v) === 'n/a') {
                return '';
            }
            return $v;
        };

        $shortName = function ($v) {
            $v = trim((string) $v);
            if ($v === '') {
                return '';
            }

            $words = preg_split('/\s+/u', $v);
            if (count($words) > 2) {
                $initials = '';
                foreach (array_slice($words, 2) as $word) {
                    $initials .= mb_substr($word, 0, 1);
                }
                $v = trim(implode(' ', array_slice($words, 0, 2)) . ' ' . $initials);
            }

            return mb_substr($v, 0, 22);
        };

        $signers = [
            [
                'title' => 'Pengirim',
                'name'  => $cleanName($soPengirim ? $soPengirim->displayName() : ($delivery->sender?->name ?? '')),
                'at'    => $fmtTs($soPengirim?->signed_at),
                'img'   => $pengirimQrFile,
            ],
            [
                'title' => 'Gudang',
                'name'  => $cleanName($soGudang ? $soGudang->displayName() : ''),
                'at'    => $fmtTs($soGudang?->signed_at),
                'img'   => $gudangQrFile,
            ],
            [
                'title' => 'QC',
                'name'  => $cleanName($soQc ? $soQc->displayName() : ''),
                'at'    => $fmtTs($soQc?->signed_at),
                'img'   => $qcQrFile,
            ],
            [
                'title' => 'Driver',
                'name'  => $cleanName($soDriver ? $soDriver->displayName() : ($delivery->receiver_name ?? '')),
                'at'    => $fmtTs($soDriver?->signed_at),
                'img'   => $driverQrFile,
            ],
            [
                'title' => 'Penerima',
                'name'  => $cleanName($soPenerima ? $soPenerima->displayName() : ($delivery->receiver_name ?? '')),
                'at'    => $fmtTs($soPenerima?->signed_at),
                'img'   => $this->receiverSignatureImage($soPenerima) ?: $qrFile,
            ],
        ];

        $colW = $this->printableWidth / 5;

        // Judul kolom
        $this->SetFont('Arial', 'B', 9);
        $startX = $this->GetX();
        foreach ($signers as $s) {
            $this->SetX($startX);
            $this->Cell($colW, 5, $s['title'], 0, 0, 'C');
            $startX += $colW;
        }
        $this->Ln(7);

        // Gambar QR / foto (tinggi area 26mm)
        $imgY = $this->GetY();
        $startX = 10;
        foreach ($signers as $s) {
            if (!empty($s['img']) && file_exists($s['img'])) {
                $this->Image($s['img'], $startX + ($colW - 24) / 2, $imgY, 24, 24);
            }
            $startX += $colW;
        }
        $this->SetY($imgY + 26);

        // Nama + waktu (kosongkan jika belum ada data, tanpa "( - )" / "-")
        $this->SetFont('Arial', 'B', 8);
        $startX = 10;
        foreach ($signers as $s) {
            $this->SetX($startX);
            $short = $shortName($s['name'] ?? '');
            $label = $short !== '' ? '( ' . $short . ' )' : '';
            $this->Cell($colW, 5, $label, 0, 0, 'C');
            $startX += $colW;
        }
        $this->Ln();
        $this->SetFont('Arial', '', 7);
        $startX = 10;
        foreach ($signers as $s) {
            $this->SetX($startX);
            $this->Cell($colW, 4, $s['at'] ?? '', 0, 0, 'C');
            $startX += $colW;
        }
        $this->Ln(6);

        foreach ([$pengirimQrFile, $qrFile, $driverQrFile, $gudangQrFile, $qcQrFile] as $f) {
            if ($f && file_exists($f)) {
                @unlink($f);
            }
        }
    }

    protected function receiverSignatureImage($signoff = null): ?string
    {
        if ($signoff && $signoff->sign_method === 'wet' && $signoff->photo) {
            $p = storage_path('app/public/' . $signoff->photo);
            return file_exists($p) ? $p : null;
        }
        return null;
    }

    protected function drawNoteSection()
    {
        $delivery = $this->delivery;
        
        // Jika tidak ada note, skip
        if (empty($delivery->note)) {
            return;
        }

        $boxX = $this->lm;
        $boxW = $this->printW;

        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(0, 0, 0);
        $this->SetX($boxX);
        $this->Cell($boxW, 6, 'NOTE:', 0, 1, 'L');

        $this->SetFont('Arial', '', 8);
        $this->SetX($boxX);
        
        // MultiCell untuk note yang bisa multi-baris, tanpa border
        $this->MultiCell($boxW, 5, $delivery->note, 0, 'L');
    }

}
