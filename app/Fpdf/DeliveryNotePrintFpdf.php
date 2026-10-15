<?php

namespace App\Fpdf;

use App\Models\SampleDelivery;
use Codedge\Fpdf\Fpdf\Fpdf;

class DeliveryNotePrintFpdf extends Fpdf
{
    protected $delivery;
    protected $printableWidth;
    protected $pageHeight = 297;

    public function __construct($delivery)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->delivery = $delivery;
        $this->SetMargins(10, 10, 10);
        $this->SetAutoPageBreak(true, 10);
        $this->AliasNbPages();
        $this->printableWidth = 210 - 10 - 10;
    }

    public function build()
    {
        $this->AddPage();

        $startY = $this->GetY();
        $endYKiri = $this->drawCompanyHeader($startY);
        $endYKanan = $this->drawTitleBlock($startY);
        $this->SetY(max($endYKiri, $endYKanan));
        $this->Ln(3);

        $this->drawHorizontalLine(0.5);
        $this->Ln(2);

        $startY = $this->GetY();
        $endYKiri = $this->drawAddressLeft($startY);
        $endYKanan = $this->drawAddressRight($startY);
        $this->SetY(max($endYKiri, $endYKanan));
        $this->Ln(4);

        $this->drawTable();

        $this->Ln(10);

        $this->drawSignatureSection();

        $this->Ln(5);

        $this->drawDashedLine();

        $this->Ln(2);

        $this->drawReceiptBox();

        $this->SetY(282);
        $this->SetFont('Arial', 'I', 7);
        $this->SetX(10);
        $this->Cell(100, 4, 'Dicetak pada: ' . now()->format('d/m/Y H:i:s'), 0, 1, 'L');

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

    protected function drawCompanyHeader($startY)
    {
        $logoCompanyPath = public_path('assets/logo.png');
        if (file_exists($logoCompanyPath)) {
            $this->Image($logoCompanyPath, 10, $startY, 30);
        }

        $this->SetFont('Arial', 'B', 11);
        $this->SetXY(45, $startY);
        $this->Cell(100, 6, 'Lunaray Beauty Factory', 0, 1, 'L');

        $this->SetFont('Arial', '', 8);
        $this->SetX(45);
        $alamat = 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217';
        $this->MultiCell(100, 4, $alamat, 0, 'L');

        $this->SetX(45);
        $this->Cell(100, 4, 'Telp. 0822-8959-4567 / (022) 86691991', 0, 1, 'L');

        return $this->GetY();
    }

    protected function drawTitleBlock($startY)
    {
        $this->SetY($startY);
        $this->SetX(108);
        $this->SetFont('Arial', 'B', 13);
        $this->Cell(92, 10, 'SURAT JALAN SAMPEL', 0, 1, 'R');

        $this->SetX(108);
        $this->SetFont('Arial', '', 9);
        $this->Cell(92, 5, $this->delivery->sj_no, 0, 1, 'R');

        return $this->GetY();
    }

    protected function drawHorizontalLine($width)
    {
        $this->SetLineWidth($width);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
    }

    protected function drawAddressLeft($startY)
    {
        $delivery = $this->delivery;
        $colWidthInfo = $this->printableWidth / 2;

        $this->SetFont('Arial', 'B', 9);
        $this->Cell($colWidthInfo, 5.5, 'Kepada Yth:', 0, 1, 'L');

        $this->SetFont('Arial', '', 9);
        $customerName = $delivery?->customer?->greeting . ' ' . $delivery->customer->nama_customer ?? 'N/A';
        $this->Cell($colWidthInfo, 5.5, $customerName, 0, 1, 'L');

        if ($delivery->delivery_address) {
            $this->MultiCell($colWidthInfo, 4.5, $delivery->delivery_address, 0, 'L');
        }

        $this->SetFont('Arial', '', 9);
        $this->SetX(10);
        $this->Cell($colWidthInfo, 5.5, 'Telp: ' . $delivery?->customer?->phone, 0, 1, 'L');

        return $this->GetY();
    }

    protected function drawAddressRight($startY)
    {
        $delivery = $this->delivery;
        $colWidthInfo = $this->printableWidth / 2;

        $this->SetY($startY);
        $this->SetX(10 + $colWidthInfo + 5);

        $this->SetFont('Arial', 'B', 9);
        $this->Cell(35, 5.5, 'No. Surat Jalan', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5.5, ': ' . $delivery->sj_no, 0, 1, 'L');

        $this->SetX(10 + $colWidthInfo + 5);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(35, 5.5, 'Tanggal', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5.5, ': ' . $delivery->delivery_date->format('d F Y'), 0, 1, 'L');

        $this->SetX(10 + $colWidthInfo + 5);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(35, 5.5, 'Pengirim', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $senderName = $delivery->sender->name ?? 'N/A';
        $this->Cell(0, 5.5, ': ' . $senderName, 0, 1, 'L');

        $this->SetX(10 + $colWidthInfo + 5);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(35, 5.5, 'Penerima (di Lokasi)', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $receiverName = $delivery->receiver_name ?: '-';
        $this->Cell(0, 5.5, ': ' . $receiverName, 0, 1, 'L');

        return $this->GetY();
    }

    protected function drawTable()
    {
        $delivery = $this->delivery;

        $wFormulasi = 35;
        $wTanggal = 22;
        $wProduk = 73;
        $wNetto = 12;
        $wQty = 12;
        $wKet = 36;

        $this->SetLineWidth(0.3);
        $this->Line(10, $this->GetY(), 200, $this->GetY());

        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(230, 230, 230);

        $this->Cell($wFormulasi, 7, 'Formulasi', 0, 0, 'L', true);
        $this->Cell($wTanggal, 7, 'Tanggal', 0, 0, 'L', true);
        $this->Cell($wProduk, 7, 'Produk', 0, 0, 'L', true);
        $this->Cell($wNetto, 7, 'Netto', 0, 0, 'L', true);
        $this->Cell($wQty, 7, 'QTY', 0, 0, 'L', true);
        $this->Cell($wKet, 7, 'Keterangan', 0, 1, 'L', true);

        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(1);

        $this->SetFont('Arial', '', 8);

        $senderName = $delivery->sender->name ?? 'N/A';
        $receiverName = $delivery->receiver_name ?: '-';

        foreach ($delivery->items as $item) {
            $formulaNo = $item->formula->formula_no ?? 'N/A';
            $formulaDate = $item->date ? $item->date->format('d-m-Y') : ($item->formula->created_at ? $item->formula->created_at->format('d-m-Y') : '-');
            $productName = $item->formula->product_name ?? 'N/A';
            $netto = $item->netto_custom;
            $nettoFormatted = ($netto == floor($netto)) ? number_format($netto, 0) : number_format($netto, 2);
            $nettoSatuan = $nettoFormatted . ' ' . ($item->unit->symbol ?? $item->unit->name ?? '');
            $qty = $item->qty_send;
            $remark = $item->remark_item ?? '';

            if ($this->GetY() > $this->pageHeight - 55) {
                $this->AddPage('P', 'A4');
            }

            $startY = $this->GetY();
            $startX = 10;
            $lineH = 5;

            $xFormulasi = $startX;
            $xTanggal = $xFormulasi + $wFormulasi;
            $xProduk = $xTanggal + $wTanggal;
            $xNetto = $xProduk + $wProduk;
            $xQty = $xNetto + $wNetto;
            $xKet = $xQty + $wQty;

            // Tulis Produk & Keterangan via MultiCell tanpa border dulu
            $this->SetXY($xProduk, $startY);
            $this->MultiCell($wProduk, $lineH, $productName, 0, 'L');
            $yAfterProduk = $this->GetY();

            $this->SetXY($xKet, $startY);
            $this->MultiCell($wKet, $lineH, $remark, 0, 'L');
            $yAfterKet = $this->GetY();

            $actualHeight = max($yAfterProduk - $startY, $yAfterKet - $startY, $lineH);

            // Gambar border untuk SEMUA kolom dengan tinggi yg sama
            $this->Rect($xFormulasi, $startY, $wFormulasi, $actualHeight);
            $this->Rect($xTanggal, $startY, $wTanggal, $actualHeight);
            $this->Rect($xProduk, $startY, $wProduk, $actualHeight);
            $this->Rect($xNetto, $startY, $wNetto, $actualHeight);
            $this->Rect($xQty, $startY, $wQty, $actualHeight);
            $this->Rect($xKet, $startY, $wKet, $actualHeight);

            // Tulis ulang isi kolom dengan vertikal center
            // Formulasi
            $this->SetXY($xFormulasi, $startY + ($actualHeight - $lineH) / 2);
            $this->Cell($wFormulasi, $lineH, $formulaNo, 0, 0, 'L');

            // Tanggal
            $this->SetXY($xTanggal, $startY + ($actualHeight - $lineH) / 2);
            $this->Cell($wTanggal, $lineH, $formulaDate, 0, 0, 'L');

            // Produk - sudah tertulis via MultiCell

            // Netto
            $this->SetXY($xNetto, $startY + ($actualHeight - $lineH) / 2);
            $this->Cell($wNetto, $lineH, $nettoSatuan, 0, 0, 'L');

            // QTY
            $this->SetXY($xQty, $startY + ($actualHeight - $lineH) / 2);
            $this->Cell($wQty, $lineH, $qty, 0, 0, 'L');

            // Keterangan - sudah tertulis via MultiCell

            $this->SetY($startY + $actualHeight);
        }

        $this->Line(10, $this->GetY(), 200, $this->GetY());
    }

    protected function drawSignatureSection()
    {
        $delivery = $this->delivery;
        $senderName = $delivery->sender->name ?? 'N/A';
        $receiverName = $delivery->receiver_name ?: '-';
        $colWidth = $this->printableWidth / 2;

        $this->SetFont('Arial', '', 10);
        $this->Cell($colWidth, 6, 'Dibuat Oleh,', 0, 0, 'C');
        $this->Cell($colWidth, 6, 'Diterima Oleh,', 0, 1, 'C');

        $this->Ln(15);

        $this->SetFont('Arial', 'B', 10);
        $this->Cell($colWidth, 6, '( ' . $senderName . ' )', 0, 0, 'C');
        $this->Cell($colWidth, 6, '( ' . $receiverName . ' )', 0, 1, 'C');

        $this->SetFont('Arial', '', 10);
        $this->Cell($colWidth, 6, 'Pengirim', 0, 0, 'C');
        $this->Cell($colWidth, 6, 'Penerima', 0, 1, 'C');
    }

    protected function drawDashedLine()
    {
        $this->SetLineWidth(0.5);
        $dashY = $this->GetY();
        for ($x = 10; $x < 200; $x += 4) {
            $this->Line($x, $dashY, min($x + 2, 200), $dashY);
        }
    }

    protected function drawReceiptBox()
    {
        $delivery = $this->delivery;
        $senderName = $delivery->sender->name ?? 'N/A';
        $receiverName = $delivery->receiver_name ?: '-';
        $boxWidth = $this->printableWidth / 2;

        $this->SetLineWidth(0.3);
        $boxStartY = $this->GetY();
        $boxStartX = 10;

        $this->Ln(1);

        $this->SetFont('Arial', 'B', 8);
        $this->Cell($boxWidth, 4, 'BUKTI PENERIMAAN SAMPEL', 0, 1, 'C');
        $this->Ln(0.5);

        $this->SetFont('Arial', '', 7);

        $this->Cell(20, 3.5, 'No. SJ', 0, 0, 'L');
        $this->Cell($boxWidth - 20, 3.5, ': ' . $delivery->sj_no, 0, 1, 'L');

        $this->Cell(20, 3.5, 'Tanggal', 0, 0, 'L');
        $this->Cell($boxWidth - 20, 3.5, ': ' . $delivery->delivery_date->format('d/m/Y'), 0, 1, 'L');

        $senderPhone = $delivery->sender && $delivery->sender->phone ? ' (' . $delivery->sender->phone . ')' : '';
        $this->Cell(20, 3.5, 'Pengirim', 0, 0, 'L');
        $this->Cell($boxWidth - 20, 3.5, ': ' . $senderName . $senderPhone, 0, 1, 'L');

        $customerPhone = $delivery?->customer?->phone;
        $receiver = $receiverName . ($customerPhone ? ' (' . $customerPhone . ')' : '');
        $this->Cell(20, 3.5, 'Penerima', 0, 0, 'L');
        $this->Cell($boxWidth - 20, 3.5, ': ' . $receiver, 0, 1, 'L');

        $alamat = $delivery?->customer?->address ?? '';
        $this->Cell(20, 3.5, 'Alamat', 0, 0, 'L');
        $this->SetX($boxStartX + 20);
        $this->MultiCell($boxWidth - 20, 3.5, ': ' . $alamat, 0, 'L');

        $this->Ln(1);
        $boxEndY = $this->GetY();
        $boxHeight = $boxEndY - $boxStartY;

        for ($x = $boxStartX; $x < $boxStartX + $boxWidth; $x += 4) {
            $this->Line($x, $boxStartY, min($x + 2, $boxStartX + $boxWidth), $boxStartY);
        }
        for ($x = $boxStartX; $x < $boxStartX + $boxWidth; $x += 4) {
            $this->Line($x, $boxEndY, min($x + 2, $boxStartX + $boxWidth), $boxEndY);
        }
        for ($y = $boxStartY; $y < $boxEndY; $y += 4) {
            $this->Line($boxStartX, $y, $boxStartX, min($y + 2, $boxEndY));
        }
        for ($y = $boxStartY; $y < $boxEndY; $y += 4) {
            $this->Line($boxStartX + $boxWidth, $y, $boxStartX + $boxWidth, min($y + 2, $boxEndY));
        }
    }
}
