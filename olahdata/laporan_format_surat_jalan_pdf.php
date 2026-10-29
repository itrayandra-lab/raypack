<?php

require __DIR__ . '/../vendor/autoload.php';

use Codedge\Fpdf\Fpdf\Fpdf;

class FormatSuratJalanPdf extends Fpdf
{
    private float $margin = 15;

    public function __construct()
    {
        parent::__construct('P', 'mm', 'A4');
        $this->CreationDate = strtotime('2026-10-05 00:00:00');
        $this->SetMargins($this->margin, 25, $this->margin);
        $this->SetAutoPageBreak(true, 15);
        $this->AliasNbPages();
    }

    protected function _putinfo()
    {
        $this->CreationDate = strtotime('2026-10-05 00:00:00');
        parent::_putinfo();
    }

    public function Header(): void
    {
        $logo = dirname(__DIR__) . '/public/assets/logo.png';
        if (is_file($logo)) {
            $this->Image($logo, $this->margin, 10, 16);
        }

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 11);
        $this->SetXY(35, 10);
        $this->Cell(120, 5, 'Lunaray Beauty Factory', 0, 0, 'L');

        $this->SetFont('Arial', '', 7);
        $this->SetXY(35, 15);
        $this->Cell(160, 3, 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kab. Bandung, Jawa Barat 40217', 0, 0, 'L');

        $this->SetDrawColor(180, 192, 204);
        $this->SetLineWidth(0.4);
        $this->Line($this->margin, 23, 195, 23);
        $this->SetY(28);
    }

    public function Footer(): void
    {
        $this->SetY(-12);
        $this->SetDrawColor(215, 222, 229);
        $this->SetLineWidth(0.3);
        $this->Line($this->margin, $this->GetY(), 195, $this->GetY());
        $this->SetY(-10);
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(120, 4, 'Dicetak: 05/10/2026', 0, 0, 'L');
        $this->Cell(0, 4, 'Halaman ' . $this->PageNo() . ' / {nb}', 0, 0, 'R');
        $this->SetTextColor(0, 0, 0);
    }

    public function generate(string $path): void
    {
        $this->AddPage();
        $this->drawContent();
        $this->Output('F', $path);
    }

    private function sectionTitle(string $title): void
    {
        $this->Ln(2);
        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(180, 6, $title, 0, 1, 'L');
        $this->SetTextColor(0, 0, 0);
    }

    private function drawContent(): void
    {
        $this->SetFont('Arial', 'B', 18);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(180, 9, 'FORMAT & ATURAN NOMOR SURAT JALAN', 0, 1, 'L');

        $this->SetFont('Arial', '', 8.5);
        $this->SetTextColor(80, 80, 80);
        $this->MultiCell(180, 4.5, 'Dokumen ringkas untuk pembuatan nomor surat jalan pada ERP.', 0, 'L');
        $this->SetTextColor(0, 0, 0);

        $this->sectionTitle('1. Format Nomor');
        $this->SetFillColor(238, 244, 250);
        $this->SetDrawColor(185, 202, 217);
        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(180, 12, '{urut}/SJ-{kategori}/{kode company}/{bulan romawi}/{tahun}', 1, 1, 'C', true);
        $this->SetFont('Arial', '', 8.5);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(180, 6, 'Contoh: 001/SJ-FG/LCA/X/2026', 0, 1, 'C');
        $this->SetTextColor(0, 0, 0);

        $this->sectionTitle('2. Komponen');
        $this->SetDrawColor(185, 202, 217);
        $this->SetFillColor(11, 79, 138);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 7.5);
        $headers = ['Komponen', 'Keterangan', 'Contoh'];
        $widths = [32, 118, 30];
        foreach ($headers as $i => $header) {
            $this->Cell($widths[$i], 7, $header, 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 8);
        $rows = [
            ['urut', '3 digit, reset setiap bulan per kategori per company', '001'],
            ['SJ', 'Prefix tetap surat jalan', 'SJ'],
            ['kategori', 'BB (Bahan Baku), FG (Finish Good), KMS (Kemasan), BRG (Barang)', 'FG'],
            ['kode company', 'Kode dari m_company; fallback LCA bila kosong', 'LCA'],
            ['bulan romawi', 'Bulan dari tanggal surat jalan (I-XII)', 'X'],
            ['tahun', 'Tahun dari tanggal surat jalan', '2026'],
        ];
        foreach ($rows as $index => $row) {
            $this->SetFillColor($index % 2 === 0 ? 247 : 255, $index % 2 === 0 ? 250 : 255, $index % 2 === 0 ? 252 : 255);
            $this->Cell($widths[0], 8, $row[0], 1, 0, 'L', true);
            $this->Cell($widths[1], 8, $row[1], 1, 0, 'L', true);
            $this->Cell($widths[2], 8, $row[2], 1, 0, 'C', true);
            $this->Ln();
        }

        $this->sectionTitle('3. Aturan');
        $this->SetFont('Arial', '', 8.5);
        $rules = [
            'Nomor dibuat otomatis dari tanggal surat jalan, kategori, dan company.',
            'Urutan 3 digit dan di-reset setiap bulan, per kategori, per company.',
            'Nomor boleh diubah manual; wajib unik dan maksimal 100 karakter.',
            'Nomor manual yang sesuai format melanjutkan urutan berikutnya.',
            'Nomor manual bebas tidak menggeser urutan otomatis.',
            'Urutan tidak dipisah per customer atau PO.',
            'order_number internal harus sama dengan urutan yang tertulis pada nomor.',
            'Nomor yang sudah dipakai tidak boleh dipakai lagi; saat edit tetap divalidasi unik.',
        ];
        foreach ($rules as $i => $rule) {
            $this->MultiCell(180, 5.2, ($i + 1) . '. ' . $rule, 0, 'L');
        }

        $this->sectionTitle('4. Contoh Nomor Surat Jalan per Kategori & Company');
        $this->SetDrawColor(185, 202, 217);
        $this->SetFillColor(11, 79, 138);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 7.5);
        $exampleHeaders = ['Kategori', 'Company', 'Contoh Nomor', 'Mulai'];
        $exampleWidths = [25, 25, 95, 35];
        foreach ($exampleHeaders as $i => $header) {
            $this->Cell($exampleWidths[$i], 7, $header, 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 8);
        $sjExamples = [
            ['BB', 'LCA', '001/SJ-BB/LCA/X/2026'],
            ['BB', 'DIA', '001/SJ-BB/DIA/X/2026'],
            ['FG', 'LCA', '001/SJ-FG/LCA/X/2026'],
            ['FG', 'DIA', '001/SJ-FG/DIA/X/2026'],
            ['KMS', 'LCA', '001/SJ-KMS/LCA/X/2026'],
            ['KMS', 'DIA', '001/SJ-KMS/DIA/X/2026'],
            ['BRG', 'LCA', '001/SJ-BRG/LCA/X/2026'],
            ['BRG', 'DIA', '001/SJ-BRG/DIA/X/2026'],
        ];
        foreach ($sjExamples as $index => $example) {
            $this->SetFillColor($index % 2 === 0 ? 247 : 255, $index % 2 === 0 ? 250 : 255, $index % 2 === 0 ? 252 : 255);
            $this->Cell($exampleWidths[0], 7.5, $example[0], 1, 0, 'C', true);
            $this->Cell($exampleWidths[1], 7.5, $example[1], 1, 0, 'C', true);
            $this->Cell($exampleWidths[2], 7.5, $example[2], 1, 0, 'L', true);
            $this->Cell($exampleWidths[3], 7.5, '001', 1, 0, 'C', true);
            $this->Ln();
        }
        $this->SetFont('Arial', '', 7.5);
        $this->SetTextColor(80, 80, 80);
        $this->MultiCell(180, 4.5, 'Bulan romawi mengikuti tanggal surat jalan. Contoh di atas memakai Oktober 2026 (X).', 0, 'L');
        $this->SetTextColor(0, 0, 0);


    }
}

$outputDir = __DIR__ . '/output';
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}
$outputPath = $outputDir . '/Format_Nomor_Surat_Jalan.pdf';

$pdf = new FormatSuratJalanPdf();
$pdf->generate($outputPath);

echo 'PDF: ' . $outputPath . PHP_EOL;
