<?php

namespace App\Fpdf;

use App\Models\DeliveryNote;
use Codedge\Fpdf\Fpdf\Fpdf;

class SuratJalanPrintFpdf extends Fpdf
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

        $this->drawWatermark();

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

        $this->SetX(45);
        $appUrl = env('URL_PRINT', env('APP_URL', 'https://lunaray.com'));
        $this->Cell(100, 4, $appUrl, 0, 1, 'L');

        return $this->GetY();
    }

    protected function drawTitleBlock($startY)
    {
        $this->SetY($startY);
        $this->SetX(108);
        $this->SetFont('Arial', 'B', 13);
        $this->Cell(92, 10, 'SURAT JALAN', 0, 1, 'R');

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
        $customerName = $delivery->receiver_name ?: ($delivery?->customer?->full_name ?: 'N/A');
        $this->Cell($colWidthInfo, 5.5, $customerName, 0, 1, 'L');

        $this->SetFont('Arial', '', 9);
        $address = $delivery->delivery_address ?: $delivery?->customer?->address;
        if ($address) {
            $this->MultiCell($colWidthInfo, 4.5, $address, 0, 'L');
        }

        $this->SetFont('Arial', '', 9);
        $this->SetX(10);
        $this->Cell($colWidthInfo, 5.5, 'Telp: ' . ($delivery->phone_number ?: $delivery?->customer?->phone), 0, 1, 'L');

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
        $this->Cell(35, 5.5, 'Kategori', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5.5, ': ' . ($delivery->category->name ?? '-'), 0, 1, 'L');

        $this->SetX(10 + $colWidthInfo + 5);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(35, 5.5, 'No. PO', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $poNumber = $delivery->po?->po_number ?? $delivery->po?->so_number ?? '-';
        $this->Cell(0, 5.5, ': ' . $poNumber, 0, 1, 'L');

        $this->SetX(10 + $colWidthInfo + 5);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(35, 5.5, 'Pengirim', 0, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $senderName = $delivery->sender->name ?? 'N/A';
        $this->Cell(0, 5.5, ': ' . $senderName, 0, 1, 'L');

        return $this->GetY();
    }

    protected function drawTable()
    {
        $delivery = $this->delivery;

        $wNo = 10;
        $wProduk = 75;
        $wNa = 27;
        $wQty = 18;
        $wBatch = 20;
        $wKet = 40;

        $this->SetLineWidth(0.3);
        $this->Line(10, $this->GetY(), 200, $this->GetY());

        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(230, 230, 230);

        $this->Cell($wNo, 7, 'No', 0, 0, 'C', true);
        $this->Cell($wProduk, 7, 'Nama Barang', 0, 0, 'L', true);
        $this->Cell($wNa, 7, 'No. NA', 0, 0, 'L', true);
        $this->Cell($wQty, 7, 'Qty', 0, 0, 'C', true);
        $this->Cell($wBatch, 7, 'No. Batch', 0, 0, 'L', true);
        $this->Cell($wKet, 7, 'Keterangan', 0, 1, 'L', true);

        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(1);

        $this->SetFont('Arial', '', 8);

        foreach ($delivery->items as $i => $item) {
            $no = $i + 1;
            $produk = $item->nama_produk;
            $na = $item->na_number ?: '-';
            $qty = (float) $item->qty;
            $qtyFmt = ($qty == floor($qty)) ? number_format($qty, 0, ',', '.') : number_format($qty, 2, ',', '.');
            $batch = $item->batch_no ?: '-';
            $ket = $item->keterangan ?? '';

            if ($this->GetY() > $this->pageHeight - 55) {
                $this->AddPage('P', 'A4');
            }

            $startY = $this->GetY();
            $startX = 10;
            $lineH = 5;

            $prodStrWidth = $this->GetStringWidth($produk);
            $prodLines = max(1, (int) ceil($prodStrWidth / ($wProduk - 1)));
            $prodTextHeight = $prodLines * $lineH;

            $remStrWidth = $this->GetStringWidth($ket);
            $remLines = $ket ? max(1, (int) ceil($remStrWidth / ($wKet - 1))) : 0;
            $remTextHeight = $remLines * $lineH;

            $cellHeight = max($prodTextHeight, $remTextHeight, $lineH);

            $this->SetXY($startX, $startY);
            $this->Cell($wNo, $cellHeight, $no, 0, 0, 'C');
            $this->Cell($wProduk, $cellHeight, $produk, 0, 0, 'L');
            $this->Cell($wNa, $cellHeight, $na, 0, 0, 'L');
            $this->Cell($wQty, $cellHeight, $qtyFmt, 0, 0, 'C');
            $this->Cell($wBatch, $cellHeight, $batch, 0, 0, 'L');
            $this->MultiCell($wKet, $lineH, $ket, 0, 'L');

            $endY = max($this->GetY(), $startY + $cellHeight);
            $this->SetY($endY);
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
        $this->Cell($boxWidth, 4, 'BUKTI PENERIMAAN BARANG', 0, 1, 'C');
        $this->Ln(0.5);

        $this->SetFont('Arial', '', 7);

        $this->Cell(20, 3.5, 'No. SJ', 0, 0, 'L');
        $this->Cell($boxWidth - 20, 3.5, ': ' . $delivery->sj_no, 0, 1, 'L');

        $this->Cell(20, 3.5, 'Tanggal', 0, 0, 'L');
        $this->Cell($boxWidth - 20, 3.5, ': ' . $delivery->delivery_date->format('d/m/Y'), 0, 1, 'L');

        $senderPhone = $delivery->sender && $delivery->sender->phone ? ' (' . $delivery->sender->phone . ')' : '';
        $this->Cell(20, 3.5, 'Pengirim', 0, 0, 'L');
        $this->Cell($boxWidth - 20, 3.5, ': ' . $senderName . $senderPhone, 0, 1, 'L');

        $customerPhone = $delivery->phone_number ?: $delivery?->customer?->phone;
        $receiver = $receiverName . ($customerPhone ? ' (' . $customerPhone . ')' : '');
        $this->Cell(20, 3.5, 'Penerima', 0, 0, 'L');
        $this->Cell($boxWidth - 20, 3.5, ': ' . $receiver, 0, 1, 'L');

        $alamat = $delivery->delivery_address ?: $delivery?->customer?->address;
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
