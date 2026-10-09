<?php

namespace App\Fpdf;

use App\Models\Receipt;
use Codedge\Fpdf\Fpdf\Fpdf;

class ReceiptPrintFpdf extends Fpdf
{
    protected $receipt;
    protected $pageWidth = 80; // mm (thermal printer 80mm)
    protected $pageHeight = 297; // mm (continuous, akan dipotong)
    protected $lm = 5;
    protected $rm = 5;
    protected $printW;

    public function __construct(Receipt $receipt)
    {
        parent::__construct('P', 'mm', [$this->pageWidth, $this->pageHeight]);
        $this->receipt = $receipt->loadMissing(['invoice.po.supplier', 'invoice.po.customer', 'invoice.company', 'supplier', 'paymentLog']);
        $this->SetMargins($this->lm, 5, $this->rm);
        $this->SetAutoPageBreak(false);
        $this->AliasNbPages();
        $this->printW = $this->pageWidth - $this->lm - $this->rm;
    }

    public function build()
    {
        $this->AddPage();
        $y = 5;

        // Header - Supplier Logo
        $y = $this->drawLogo($y);

        // Company info
        $y = $this->drawCompanyInfo($y);

        $this->Ln(2);
        $this->drawLine($y);
        $y = $this->GetY() + 1;

        // Receipt title
        $this->SetFont('Arial', 'B', 11);
        $this->Cell($this->printW, 6, 'KUITANSI', 0, 1, 'C');
        $y = $this->GetY();

        $this->drawLine($y);
        $y = $this->GetY() + 1;

        // Receipt details
        $y = $this->drawDetails($y);

        $this->drawLine($y);
        $y = $this->GetY() + 1;

        // Items / Payment for
        $y = $this->drawPaymentFor($y);

        $this->drawLine($y);
        $y = $this->GetY() + 1;

        // Amount in words
        $y = $this->drawAmountInWords($y);

        $this->drawLine($y);
        $y = $this->GetY() + 1;

        // Signature
        $y = $this->drawSignature($y);

        // QR Code at bottom
        $this->drawQrCode($y + 5);

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        $no = str_replace('/', '_', $this->receipt->receipt_no);
        return 'Kuitansi_' . $no . '.pdf';
    }

    protected function drawLogo($y)
    {
        $receipt = $this->receipt;
        $supplier = $receipt->supplier ?? $receipt->invoice->po->supplier ?? null;
        
        $logoPath = $this->getLogoPath($supplier);
        if ($logoPath && file_exists($logoPath)) {
            $this->Image($logoPath, ($this->pageWidth - 25) / 2, $y, 25);
            $y += 18;
        }
        
        $this->SetY($y);
        return $y;
    }

    protected function getLogoPath($supplier)
    {
        if ($supplier) {
            foreach (['logo_path', 'logo', 'logo_url'] as $col) {
                if (isset($supplier->getAttributes()[$col]) && $supplier->getAttributes()[$col]) {
                    $candidate = $supplier->getAttributes()[$col];
                    if (\Storage::disk('public')->exists($candidate)) {
                        return storage_path('app/public/' . $candidate);
                    } elseif (file_exists(public_path($candidate))) {
                        return public_path($candidate);
                    }
                }
            }
        }
        return public_path('assets/logo.png');
    }

    protected function drawCompanyInfo($y)
    {
        $receipt = $this->receipt;
        $supplier = $receipt->supplier ?? $receipt->invoice->po->supplier ?? null;
        $company = $receipt->invoice->company ?? null;

        $this->SetFont('Arial', 'B', 9);
        $this->Cell($this->printW, 5, $supplier?->supplier_name ?? $company?->nama ?? 'PT. Lunaray Cahya Abadi', 0, 1, 'C');

        $this->SetFont('Arial', '', 7);
        $address = $supplier?->address ?? $company?->address ?? 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kab. Bandung 40217';
        $this->MultiCell($this->printW, 3.5, $address, 0, 'C');

        $phone = $supplier?->phone ?? $company?->phone ?? '0822-8959-4567';
        $this->Cell($this->printW, 3.5, 'Telp: ' . $phone, 0, 1, 'C');

        $email = $company?->email_delivery_note ?? $company?->email ?? 'adm.lunaraycahyaabadi@gmail.com';
        $this->Cell($this->printW, 3.5, $email, 0, 1, 'C');

        return $this->GetY();
    }

    protected function drawDetails($y)
    {
        $receipt = $this->receipt;
        $invoice = $receipt->invoice;
        $po = $invoice->po ?? null;
        $customer = $po?->customer ?? null;

        $details = [
            ['No. Kuitansi', $receipt->receipt_no],
            ['Tanggal', \Carbon\Carbon::parse($receipt->issued_date)->format('d/m/Y')],
            ['No. Invoice', $invoice->invoice_no],
            ['No. PO', $po?->po_number ?? $po?->so_number ?? '-'],
            ['Diterima Dari', $receipt->received_from],
        ];

        $this->SetFont('Arial', '', 7);
        foreach ($details as $d) {
            $this->SetX($this->lm);
            $this->Cell(25, 4.5, $d[0], 0, 0, 'L');
            $this->Cell(3, 4.5, ':', 0, 0, 'C');
            $this->MultiCell($this->printW - 28, 4.5, $d[1], 0, 'L');
        }

        return $this->GetY();
    }

    protected function drawPaymentFor($y)
    {
        $receipt = $this->receipt;

        $this->SetX($this->lm);
        $this->SetFont('Arial', 'B', 7);
        $this->Cell($this->printW, 4.5, 'Untuk Pembayaran:', 0, 1, 'L');

        $this->SetFont('Arial', '', 7);
        $this->SetX($this->lm);
        $this->MultiCell($this->printW, 4.5, $receipt->for_payment ?: '-', 0, 'L');

        return $this->GetY();
    }

    protected function drawAmountInWords($y)
    {
        $receipt = $this->receipt;
        $amount = (float) $receipt->amount;

        $this->SetX($this->lm);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell($this->printW, 5, 'Jumlah: Rp ' . number_format($amount, 0, ',', '.'), 0, 1, 'R');

        $this->SetX($this->lm);
        $this->SetFont('Arial', 'I', 7);
        $this->MultiCell($this->printW, 4, 'Terbilang: ' . $receipt->terbilang, 0, 'L');

        return $this->GetY();
    }

    protected function drawSignature($y)
    {
        $receipt = $this->receipt;
        $supplier = $receipt->supplier ?? $receipt->invoice->po->supplier ?? null;

        $this->SetX($this->lm);
        $this->SetFont('Arial', '', 8);
        $this->Cell($this->printW / 2, 5, 'Yang Menerima,', 0, 0, 'C');
        $this->Cell($this->printW / 2, 5, 'Yang Menyerahkan,', 0, 1, 'C');

        $this->Ln(10);

        $this->SetFont('Arial', 'B', 8);
        $this->Cell($this->printW / 2, 5, '( ' . ($receipt->signed_by ?? '-') . ' )', 0, 0, 'C');
        $this->Cell($this->printW / 2, 5, '( ' . ($supplier?->contact_person ?? '-') . ' )', 0, 1, 'C');

        $this->SetFont('Arial', '', 7);
        $this->Cell($this->printW / 2, 5, \Carbon\Carbon::parse($receipt->signed_at)->format('d/m/Y H:i'), 0, 0, 'C');
        $this->Cell($this->printW / 2, 5, '', 0, 1, 'C');

        return $this->GetY();
    }

    protected function drawQrCode($y)
    {
        $receipt = $this->receipt;
        $verifyUrl = url('/verify/' . $receipt->verify_code);
        
        // Use QR code library if available, otherwise text
        $this->SetY($y);
        $this->SetFont('Arial', 'I', 6);
        $this->Cell($this->printW, 3, 'Verifikasi: ' . $verifyUrl, 0, 1, 'C');
        
        // Generate QR code using Google Charts API (temporary file)
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=30x30&data=' . urlencode($verifyUrl);
        $qrPath = sys_get_temp_dir() . '/receipt_qr_' . $receipt->id . '.png';
        
        if (function_exists('file_get_contents')) {
            $qrData = @file_get_contents($qrUrl);
            if ($qrData) {
                file_put_contents($qrPath, $qrData);
                if (file_exists($qrPath)) {
                    $this->Image($qrPath, ($this->pageWidth - 15) / 2, $this->GetY(), 15);
                    $this->SetY($this->GetY() + 15);
                    @unlink($qrPath);
                }
            }
        }

        $this->SetFont('Arial', '', 5);
        $this->Cell($this->printW, 3, 'Scan untuk verifikasi', 0, 1, 'C');
    }

    protected function drawLine($y)
    {
        $this->SetY($y);
        $this->SetLineWidth(0.2);
        $this->Line($this->lm, $this->GetY(), $this->pageWidth - $this->rm, $this->GetY());
    }
}