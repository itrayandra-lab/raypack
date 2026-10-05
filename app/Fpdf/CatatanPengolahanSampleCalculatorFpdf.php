<?php

namespace App\Fpdf;

use Codedge\Fpdf\Fpdf\Fpdf;
use App\Helpers\QuantityFormatter;

class CatatanPengolahanSampleCalculatorFpdf extends Fpdf
{
    protected $kop;
    protected $data;
    protected $preparedBySignature;
    protected $reviewedBySignature;
    protected $approvedBySignature;
    protected $margin = 8;
    protected $pageW = 210;
    protected $pageH = 297;

    public function __construct($kop, $data, $preparedBySignature, $reviewedBySignature, $approvedBySignature)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->kop = $kop;
        $this->data = $data;
        $this->preparedBySignature = $preparedBySignature;
        $this->reviewedBySignature = $reviewedBySignature;
        $this->approvedBySignature = $approvedBySignature;
    }

    public function Header()
    {
        if ($this->page == 1) return;

        $this->drawWatermark();
        $this->drawCompanyHeader();
        $this->drawLine();
        $this->Ln(3);
    }

    public function Footer()
    {
    }

    public function build(?array $datasets = null)
    {
        $this->SetMargins($this->margin, $this->margin, $this->margin);
        $this->SetAutoPageBreak(true, 20);
        $this->AliasNbPages();

        foreach ($datasets ?? [$this->data] as $ds) {
            $this->data = $ds;

            $this->AddPage();

            if ($this->page == 1) {
                $this->drawWatermark();
                $this->drawCompanyHeader();
                $this->drawLine();
            }

            $this->drawProductInfoTable();
            $this->drawContent();
        }

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        return 'Catatan_Pengolahan_Sample_' . date('Ymd') . '.pdf';
    }

    protected function drawWatermark()
    {
        $wmPath = public_path('assets/watermak.png');
        if (file_exists($wmPath)) {
            $this->Image($wmPath, ($this->pageW - 80) / 2, ($this->pageH - 50) / 2, 80, 50);
        }
    }

    protected function drawCompanyHeader()
    {
        $startY = $this->GetY();
        $logoPath = public_path('assets/logo.png');
        if (file_exists($logoPath)) {
            $this->Image($logoPath, $this->margin, $startY, 30);
        }

        $this->SetFont('Arial', 'B', 10);
        $this->SetXY(42, $startY + 1);
        $this->Cell(80, 5, 'Lunaray Beauty Factory', 0, 1, 'L');

        $this->SetFont('Arial', '', 6);
        $this->SetX(42);
        $this->MultiCell(80, 2.5, "Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih,\nKabupaten Bandung, Jawa Barat 40217", 0, 'L');
        $this->SetX(42);
        $this->Cell(80, 2.5, 'Telp. 0822-8959-4567 / (022) 86691991', 0, 1, 'L');
        $yKiri = $this->GetY();

        $this->SetY($startY);
        $this->SetX(105);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 7, 'CATATAN PENGOLAHAN SAMPLE', 0, 1, 'R');
        $this->SetX(105);
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 4, 'Hal ' . $this->PageNo() . ' / {nb}', 0, 1, 'R');
        $yKanan = $this->GetY();

        $this->SetY(max($yKiri, $yKanan) + 2);
    }

    protected function drawLine()
    {
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $this->Line($this->margin, $this->GetY(), $this->pageW - $this->margin, $this->GetY());
        $this->Ln(4);
    }

    protected function fmtRevs($revs): string
    {
        return trim(preg_replace('/\s*rpm$/i', '', (string) ($revs ?? '')));
    }

    protected function fmtAngle($angle): string
    {
        return trim(preg_replace('/%+$/', '', (string) ($angle ?? '')));
    }


    protected function drawProductInfoTable()
    {
        $data = $this->data;
        $m = $this->margin;

        $formula = $data['formula'];
        $productName = $data['product_name'] ?? $formula?->product_name ?? '';
        $productBrand = $data['product_brand'] ?? '';
        $brandText = $productBrand !== '' ? mb_strtoupper($productBrand) : '';
        $displayProductName = $productName;
        $batchNo = $data['batch_no'] ?? '';
        $totalProduksiGram = (float) ($data['total_produksi'] ?? 0);
        $fmt = function($v) {
            return QuantityFormatter::formatGoogleSheet($v);
        };
        $batchSize = $fmt($totalProduksiGram) . ' gr';
        $formType = $formula?->specification?->form_types ?? '';
        $packaging = $formula?->specification?->packagingType?->package_name ?? '';
        $formulaNo = $formula?->formula_no ?? '';
        $productCodePrefix = $productName ? ucfirst(substr(explode(' ', trim($productName))[0], 0, 3)) : '';
        $formulaSeq = $formulaNo ? explode('/', $formulaNo)[1] ?? '' : '';
        $productSku = $productCodePrefix . $formulaSeq;

        $this->SetY($this->GetY() + 8);
        $colP = [20, 48, 18, 22, 20, 18, 24, 24];

        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(230, 230, 230);
        $this->SetX($m);
        $pHeaders = ['Kode Produk', 'Nama produk', 'No. Batch', 'Besar Batch', 'Bentuk sediaan', 'Kemasan'];
        foreach ($pHeaders as $j => $ph) {
            $this->Cell($colP[$j], 7, $ph, 1, 0, 'C', true);
        }
        $mergedW = $colP[6] + $colP[7];
        $this->Cell($mergedW, 7, 'Tgl pengolahan', 1, 0, 'C', true);
        $this->Ln();

        $this->SetFont('Arial', '', 7);
        $nameW = $colP[1] - 2;
        $fullText = $brandText !== '' ? $brandText . ' ' . $displayProductName : $displayProductName;
        $fitsOneLine = $this->GetStringWidth($fullText) <= $nameW;
        if ($fitsOneLine) {
            $dataH = max(7, 2.5 + 1);
        } else {
            $brandLines = $brandText !== '' ? max(1, ceil($this->GetStringWidth($brandText) / $nameW)) : 0;
            $nbLines = max(1, ceil($this->GetStringWidth($displayProductName) / $nameW));
            $dataH = max(7, $brandLines * 3.2 + $nbLines * 2.5 + 1);
        }

        $x0 = $m;
        $y0 = $this->GetY();
        $pData = [$productSku, $displayProductName, $batchNo, $batchSize, $formType, $packaging, 'Mulai: ..........', 'Selesai: ..........'];

        foreach ($pData as $j => $pd) {
            $w = $colP[$j];
            if ($j === 1) {
                $this->Rect($x0, $y0, $w, $dataH);
                $cx = $x0 + 1;
                $cy = $y0 + 1;
                if ($fitsOneLine) {
                    $this->SetFont('Arial', '', 7);
                    $this->SetXY($cx, $y0 + ($dataH - 5) / 2);
                    $this->Cell($nameW, 5, $fullText, 0, 0, 'L');
                } else {
                    if ($brandText !== '') {
                        $this->SetFont('Arial', '', 7);
                        $this->SetXY($cx, $cy);
                        $this->MultiCell($nameW, 3.2, $brandText, 0, 'L');
                        $cy = $this->GetY();
                    }
                    $this->SetFont('Arial', '', 7);
                    $this->SetXY($cx, $cy);
                    $this->MultiCell($nameW, 2.5, $pd, 0, 'L');
                }
            } else {
                $a = in_array($j, [0, 2, 3, 4]) ? 'C' : 'L';
                $this->Rect($x0, $y0, $w, $dataH);
                $this->SetXY($x0, $y0 + ($dataH - 5) / 2);
                $this->Cell($w, 5, $pd, 0, 0, $a);
            }
            $x0 += $w;
        }
        $this->SetY($y0 + $dataH + 8);

        $this->SetTextColor(0, 0, 0);
        $this->SetFillColor(255, 255, 255);
    }

    protected function drawContent()
    {
        $data = $this->data;

        $formula = $data['formula'];
        if (!$formula) return;

        $spec = $formula?->specification;

        // Batch tersedia per ingredient_master_id (dari stock Release, qty > 0)
        $batchesByIng = $data['batches_by_ingredient'] ?? [];

        $formulaDetails = $formula?->details ?? collect();

        $detailBatchRows = [];
        foreach ($formulaDetails as $fd) {
            $ingId = $fd->ingredient_master_id;
            $rows = collect($batchesByIng[$ingId] ?? [])->map(function ($b) {
                return [
                    'batch_no' => $b['batch_number'] ?? '-',
                    'qty'      => null,
                ];
            })->filter(fn($r) => $r['batch_no'] !== '-')
              ->unique('batch_no')
              ->values()
              ->toArray();
            $detailBatchRows[$fd->id] = $rows;
        }
        $procedures = $formula?->procedures ?? collect();

        $pageW = $this->pageW;
        $margin = $this->margin;
        $colW = $pageW - $margin * 2;

        $fmt = function($v) {
            return QuantityFormatter::formatGoogleSheet($v);
        };

        $uomSymbol = 'gr';
        $totalProduksiGram = (float) ($data['total_produksi'] ?? 0);
        $batchSize = $fmt($totalProduksiGram) . ' ' . $uomSymbol;

        $this->checkPageBreak(60);

        // 1. Penimbangan
        $this->checkPageBreak(30);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '1.  Penimbangan', 0, 1, 'L');
        $this->Ln(2);

        $timbangCols = [7, 7, 78, 36, 20, 20, 13, 13];
        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(230, 230, 230);
        $headerY = $this->GetY();
        $headerH = 8;

        // Gambar semua border header sekaligus dengan Rect (fill + border)
        $xCurr = $margin;
        foreach ($timbangCols as $cw) {
            $this->Rect($xCurr, $headerY, $cw, $headerH, 'FD');
            $xCurr += $cw;
        }

        // Tulis teks per kolom
        $xCurr = $margin;

        // Kolom 0: No.
        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[0], 5, 'No.', 0, 0, 'C');
        $xCurr += $timbangCols[0];

        // Kolom 1: Fase
        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[1], 5, 'Fase', 0, 0, 'C');
        $xCurr += $timbangCols[1];

        // Kolom 2: Nama Bahan Baku
        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[2], 5, 'Nama Bahan Baku', 0, 0, 'C');
        $xCurr += $timbangCols[2];

        // Kolom 3: No. Batch
        $this->SetXY($xCurr, $headerY + ($headerH - 5) / 2);
        $this->Cell($timbangCols[3], 5, 'No. Batch', 0, 0, 'C');
        $xCurr += $timbangCols[3];

        // Kolom 4: Jumlah / Dibutuhkan (gr) — 2 baris teks
        $this->SetXY($xCurr, $headerY + 1);
        $this->Cell($timbangCols[4], 3, 'Jumlah', 0, 0, 'C');
        $this->SetXY($xCurr, $headerY + 4);
        $this->Cell($timbangCols[4], 3, 'Dibutuhkan (gr)', 0, 0, 'C');
        $xCurr += $timbangCols[4];

        // Kolom 5: Jumlah / Ditimbang — 2 baris teks
        $this->SetXY($xCurr, $headerY + 1);
        $this->Cell($timbangCols[5], 3, 'Jumlah', 0, 0, 'C');
        $this->SetXY($xCurr, $headerY + 4);
        $this->Cell($timbangCols[5], 3, 'Ditimbang', 0, 0, 'C');
        $xCurr += $timbangCols[5];

        // Kolom 6: Paraf / Operator — 2 baris teks
        $this->SetXY($xCurr, $headerY + 1);
        $this->Cell($timbangCols[6], 3, 'Paraf', 0, 0, 'C');
        $this->SetXY($xCurr, $headerY + 4);
        $this->Cell($timbangCols[6], 3, 'Operator', 0, 0, 'C');
        $xCurr += $timbangCols[6];

        // Kolom 7: Paraf / QC — 2 baris teks
        $this->SetXY($xCurr, $headerY + 1);
        $this->Cell($timbangCols[7], 3, 'Paraf', 0, 0, 'C');
        $this->SetXY($xCurr, $headerY + 4);
        $this->Cell($timbangCols[7], 3, 'QC', 0, 0, 'C');

        $this->SetY($headerY + $headerH);

        $rh = 7;

        $this->SetFont('Arial', '', 7);
        $i = 0;
        foreach ($formulaDetails as $fd) {
            $i++;
            $batchRows = $detailBatchRows[$fd->id] ?? [];
            $totalSubRows = 1;

            $ingName = ' ' . ($fd->ingredientMaster?->name ?? '-');
            $nameW = $timbangCols[2] - 2;
            $nbLines = max(1, ceil($this->GetStringWidth($ingName) / $nameW));
            $rowH = max($rh, $nbLines * 2.5 + 1);
            $totalH = $totalSubRows * $rowH;

            $this->checkPageBreak($totalH + 3);
            $yStart = $this->GetY();
            $y0 = $yStart;

            // --- Merged columns (No., Fase, Nama Bahan Baku) — span all sub-rows ---
            $mergeW = $timbangCols[0] + $timbangCols[1] + $timbangCols[2];
            $xCurr = $margin;
            // No.
            $this->Rect($xCurr, $yStart, $timbangCols[0], $totalH);
            $this->SetXY($xCurr, $yStart + ($totalH - 5) / 2);
            $this->Cell($timbangCols[0], 5, $i, 0, 0, 'C');
            $xCurr += $timbangCols[0];
            // Fase
            $this->Rect($xCurr, $yStart, $timbangCols[1], $totalH);
            $this->SetXY($xCurr, $yStart + ($totalH - 5) / 2);
            $this->Cell($timbangCols[1], 5, $fd->phase ?? '-', 0, 0, 'C');
            $xCurr += $timbangCols[1];
            // Nama Bahan Baku (wrap, vertically centered)
            $this->Rect($xCurr, $yStart, $timbangCols[2], $totalH);
            $this->SetXY($xCurr + 1, $yStart + ($totalH - $nbLines * 2.5) / 2);
            $this->MultiCell($nameW, 2.5, $ingName, 0, 'L');

            // --- Per sub-row columns (No. Batch, Dibutuhkan, etc.) ---
            for ($r = 0; $r < $totalSubRows; $r++) {
                $y0 = $yStart + $r * $rowH;
                $xCurr = $margin + $mergeW;

                // No. Batch (kosong di sample)
                $batchNo = '';
                $this->Rect($xCurr, $y0, $timbangCols[3], $rowH);
                $this->SetXY($xCurr, $y0 + ($rowH - 5) / 2);
                $this->Cell($timbangCols[3], 5, $batchNo, 0, 0, 'C');
                $xCurr += $timbangCols[3];

                // Dibutuhkan (gr) — total kebutuhan per bahan dari formula
                $qtyVal = $fmt(((float)$fd->percentage / 100) * $totalProduksiGram);
                $this->Rect($xCurr, $y0, $timbangCols[4], $rowH);
                $this->SetXY($xCurr, $y0 + ($rowH - 5) / 2);
                $this->Cell($timbangCols[4], 5, $qtyVal, 0, 0, 'C');
                $xCurr += $timbangCols[4];

                // Jml Ditimbang
                $this->Rect($xCurr, $y0, $timbangCols[5], $rowH);
                $xCurr += $timbangCols[5];

                // Paraf Operator
                $this->Rect($xCurr, $y0, $timbangCols[6], $rowH);
                $xCurr += $timbangCols[6];

                // Paraf QC
                $this->Rect($xCurr, $y0, $timbangCols[7], $rowH);
            }

            $this->SetY($yStart + $totalH);
        }

        $this->Ln(8);

        // 2. Spesifikasi
        $this->checkPageBreak(60);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '2.  Spesifikasi', 0, 1, 'L');
        $this->Ln(2);

        $this->SetFont('Arial', '', 8);
        $specItems = [
            ['Bentuk', $spec?->form_types ?? 'krim'],
            ['Warna', $spec?->color ?? 'putih'],
            ['Homogenitas', $spec?->homogeneity ?? 'homogen'],
            ['Viscosity', $spec?->range_standard ?: (($spec?->viscosity_standard_rotor ?? '130000-230000') . ' ' . ($spec?->revs_standard ? '@ ' . $this->fmtRevs($spec->revs_standard) . ' RPM' : ''))],
            ['pH', $spec?->ph_standard ?? '6-7'],
            ['Berat jenis (g/mL)', $spec?->density_standard ?? ''],
            ['Rotor visco/rpm', ($spec?->viscosity_standard_rotor ? $spec->viscosity_standard_rotor : 'R4') . ($spec?->revs_standard ? ', ' . $this->fmtRevs($spec->revs_standard) . ' rpm' : ', 1,5 rpm')],
            ['Torq/Angle', $spec?->angle_standard ? $this->fmtAngle($spec->angle_standard) . '%' : '10%'],
            ['Bau', $spec?->odor ?? 'khas bb'],
        ];

        $specCols = [60, 80];
        foreach ($specItems as $si) {
            $this->checkPageBreak(10);
            $this->SetX($margin);
            $this->Cell($specCols[0], 5, $si[0], 1, 0, 'L');
            $this->Cell($specCols[1], 5, ' ' . $si[1], 1, 1, 'L');
        }

        $this->Ln(4);

        // 3. Prosedur Pengolahan
        $this->checkPageBreak(54);
        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '3.  Prosedur Pengolahan', 0, 1, 'L');
        $this->Ln(2);

        $procCols = [7, 122, 25, 20, 20];
        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(230, 230, 230);
        $this->SetX($margin);
        $pHeaders = ['No.', 'Prosedur Pengolahan', 'Hasil', 'Paraf Operator', 'Paraf QC'];
        foreach ($pHeaders as $j => $ph) {
            $this->Cell($procCols[$j], 8, $ph, 1, 0, 'C', true);
        }
        $this->Ln();

        $this->SetFont('Arial', '', 7);
        $lineH = 4;
        foreach ($procedures as $proc) {
            $descW = $procCols[1] - 2;
            $nbLines = max(1, ceil($this->GetStringWidth($proc->description) / $descW));
            $rowH = max(12, $nbLines * $lineH + 2);

            $this->checkPageBreak($rowH + 3);

            $x0 = $this->GetX();
            $y0 = $this->GetY();

            // No.
            $this->Cell($procCols[0], $rowH, $proc->step_no, 1, 0, 'C');

            // Description (border via Rect, content via MultiCell)
            $xDesc = $this->GetX();
            $this->Rect($xDesc, $y0, $procCols[1], $rowH);
            $this->SetXY($xDesc + 1, $y0 + 1);
            $this->MultiCell($descW, $lineH, $proc->description, 0, 'L');

            // Hasil (3 baris: T=, t=, v=)
            $xHasil = $xDesc + $procCols[1];
            $this->Rect($xHasil, $y0, $procCols[2], $rowH);
            $this->SetXY($xHasil + 2, $y0 + 1);
            $this->MultiCell($procCols[2] - 4, 3, "T=\nt=\nv=", 0, 'L');

            // Paraf Operator
            $this->SetXY($xHasil + $procCols[2], $y0);
            $this->Cell($procCols[3], $rowH, '', 1, 0, 'C');

            // Paraf QC
            $this->Cell($procCols[4], $rowH, '', 1, 1, 'C');
        }

        // 4. Pelulusan dan Pengawasan Mutu
        $this->checkPageBreak(44);
        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '4.  Pelulusan dan Pengawasan Mutu', 0, 1, 'L');
        $this->Ln(2);

        $mutuCols = [10, 58, 50, 40, 36];
        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(230, 230, 230);
        $this->SetX($margin);
        $mHeaders = ['No.', 'Pengecekan', 'Standar', 'Hasil', 'Ket'];
        foreach ($mHeaders as $j => $mh) {
            $this->Cell($mutuCols[$j], 6, $mh, 1, 0, 'C', true);
        }
        $this->Ln();

        $this->SetFont('Arial', '', 8);
        $specData = [
            ['Bentuk', $spec?->form_types ?? 'krim'],
            ['Warna', $spec?->color ?? 'putih'],
            ['Homogenitas', $spec?->homogeneity ?? 'homogen'],
            ['Viscosity', $spec?->range_standard ?: (($spec?->viscosity_standard_rotor ?? '130000-230000') . ' mPa.s')],
            ['pH', $spec?->ph_standard ?? '6-7'],
            ['Berat jenis (g/mL)', $spec?->density_standard ?? ''],
            ['Rotor visco/rpm', ($spec?->viscosity_standard_rotor ? $spec->viscosity_standard_rotor : 'R4') . ($spec?->revs_standard ? ', ' . $this->fmtRevs($spec->revs_standard) . ' rpm' : '')],
            ['Torq/Angle', $spec?->angle_standard ? $this->fmtAngle($spec->angle_standard) . '%' : '10%'],
            ['Bau', $spec?->odor ?? 'khas bb'],
        ];

        foreach ($specData as $i => $sd) {
            $this->checkPageBreak(8);
            $this->SetX($margin);
            $this->Cell($mutuCols[0], 5, $i + 1, 1, 0, 'C');
            $this->Cell($mutuCols[1], 5, ' ' . $sd[0], 1, 0, 'L');
            $this->Cell($mutuCols[2], 5, ' ' . $sd[1], 1, 0, 'L');
            $this->Cell($mutuCols[3], 5, '', 1);
            $this->Cell($mutuCols[4], 5, '', 1);
            $this->Ln();
        }

        // Baris Kesimpulan — masih dalam tabel mutu
        // No(kosong) | Pengecekan("Kesimpulan") | Standar(kosong) | Hasil(☐ Diluluskan) | Ket(☐ Ditolak)
        $this->checkPageBreak(16);
        $rowKesH = 8;
        $boxSize = 4;

        $yKes = $this->GetY();

        // Kolom No — kosong
        $this->Rect($margin, $yKes, $mutuCols[0], $rowKesH);

        // Kolom Pengecekan — "Kesimpulan"
        $xPck = $margin + $mutuCols[0];
        $this->Rect($xPck, $yKes, $mutuCols[1], $rowKesH);
        $this->SetFont('Arial', '', 8);
        $this->SetXY($xPck + 1, $yKes + ($rowKesH - 5) / 2);
        $this->Cell($mutuCols[1] - 2, 5, 'Kesimpulan', 0, 0, 'L');

        // Kolom Standar — kosong
        $xStd = $xPck + $mutuCols[1];
        $this->Rect($xStd, $yKes, $mutuCols[2], $rowKesH);

        // Kolom Hasil — ☐ Diluluskan
        $xHasil = $xStd + $mutuCols[2];
        $this->Rect($xHasil, $yKes, $mutuCols[3], $rowKesH);
        $this->Rect($xHasil + 2, $yKes + ($rowKesH - $boxSize) / 2, $boxSize, $boxSize);
        $this->SetFont('Arial', '', 8);
        $this->SetXY($xHasil + 2 + $boxSize + 2, $yKes + ($rowKesH - 5) / 2);
        $this->Cell($mutuCols[3] - $boxSize - 6, 5, 'Diluluskan', 0, 0, 'L');

        // Kolom Ket — ☐ Ditolak
        $xKet = $xHasil + $mutuCols[3];
        $this->Rect($xKet, $yKes, $mutuCols[4], $rowKesH);
        $this->Rect($xKet + 2, $yKes + ($rowKesH - $boxSize) / 2, $boxSize, $boxSize);
        $this->SetXY($xKet + 2 + $boxSize + 2, $yKes + ($rowKesH - 5) / 2);
        $this->Cell($mutuCols[4] - $boxSize - 6, 5, 'Ditolak', 0, 0, 'L');

        $this->SetY($yKes + $rowKesH);

        // Baris keterangan: No(kosong) | Pengecekan(teks italic 2 baris) | Standar(kosong) | Hasil(kosong) | Ket(kosong)
        $this->checkPageBreak(14);
        $yKet2    = $this->GetY();
        $ketLineH = 4;
        $ketLines = ['- Ditolak, mengisi lampiran penyimpangan.', '- Diluluskan, diserahkan ke gudang produk jadi.'];
        $rowKetH  = count($ketLines) * $ketLineH + 4;

        // Kolom No — kosong
        $this->Rect($margin, $yKet2, $mutuCols[0], $rowKetH);

        // Kolom Pengecekan — teks italic
        $xPck = $margin + $mutuCols[0];
        $this->Rect($xPck, $yKet2, $mutuCols[1], $rowKetH);
        $this->SetFont('Arial', 'I', 7);
        $this->SetXY($xPck + 1, $yKet2 + 2);
        foreach ($ketLines as $kl) {
            $this->Cell($mutuCols[1] - 2, $ketLineH, $kl, 0, 1, 'L');
            $this->SetX($xPck + 1);
        }

        // Kolom Standar — kosong
        $xStd = $xPck + $mutuCols[1];
        $this->Rect($xStd, $yKet2, $mutuCols[2], $rowKetH);

        // Kolom Hasil — kosong
        $xHasil = $xStd + $mutuCols[2];
        $this->Rect($xHasil, $yKet2, $mutuCols[3], $rowKetH);

        // Kolom Ket — kosong
        $xKet = $xHasil + $mutuCols[3];
        $this->Rect($xKet, $yKet2, $mutuCols[4], $rowKetH);

        $this->SetY($yKet2 + $rowKetH);

        // 5. Keterangan Produksi
        $ketProduksi = trim((string)($data['keterangan'] ?? ''));
        $this->checkPageBreak(40);
        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, '5.  Keterangan Produksi', 0, 1, 'L');
        $this->Ln(2);

        $this->SetFont('Arial', '', 8);
        $ketSegments = $ketProduksi !== '' ? preg_split('/\R/', $ketProduksi) : [];
        $ketLines = 0;
        if (count($ketSegments) > 0) {
            foreach ($ketSegments as $seg) {
                $ketLines += (int)ceil($this->GetStringWidth($seg) / ($colW - 4));
            }
            $ketLines = max(count($ketSegments), $ketLines);
        }
        $ketBoxH = max(16, $ketLines * 4 + 8);
        $yKBox = $this->GetY();
        $this->Rect($margin, $yKBox, $colW, $ketBoxH);
        if ($ketProduksi !== '') {
            $this->SetFont('Arial', '', 8);
            $this->SetXY($margin + 2, $yKBox + 2);
            $this->MultiCell($colW - 4, 4, $ketProduksi, 0, 'L');
        }
        $this->SetY($yKBox + $ketBoxH);
    }

    protected function checkPageBreak($h)
    {
        if ($this->GetY() > $this->pageH - $this->bMargin - $h) {
            $this->AddPage('P', 'A4');
        }
    }
}
