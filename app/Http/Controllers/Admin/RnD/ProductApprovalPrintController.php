<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\ProductApproval;
use Codedge\Fpdf\Facades\Fpdf;

class ProductApprovalPrintController extends Controller
{
    public function print($id)
    {
        $approval = ProductApproval::with([
            'formula.sampleRequest.customer.contacts',
            'formula.specification',
            'manufacture',
            'signoffs.signedBy',
            'attachments'
        ])->findOrFail($id);

        Fpdf::AddPage('P', 'A4');
        Fpdf::SetMargins(10, 8, 10);
        Fpdf::SetAutoPageBreak(false);
        
        $pageWidth = 190;
        
        $logoPath = public_path('assets/logo.png');
        if (file_exists($logoPath)) {
            Fpdf::Image($logoPath, 15, 14, 35, 18);
        }
        
        Fpdf::SetFont('Arial', 'B', 16);
        Fpdf::SetXY(30, 15);
        Fpdf::Cell(0, 7, 'PRODUCT APPROVAL', 0, 1, 'C');
        
        Fpdf::SetFont('Arial', '', 9);
        Fpdf::SetX(30);
        Fpdf::Cell(0, 5, 'PT Lunaray Cahya Abadi', 0, 1, 'C');
        
        Fpdf::SetX(30);
        Fpdf::Cell(0, 4, 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus', 0, 1, 'C');
        
        Fpdf::SetX(30);
        Fpdf::Cell(0, 4, 'Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217', 0, 1, 'C');
        
        Fpdf::Ln(2);
        Fpdf::SetLineWidth(0.5);
        Fpdf::Line(10, Fpdf::GetY(), 200, Fpdf::GetY());
        Fpdf::SetLineWidth(0.2);
        Fpdf::Line(10, Fpdf::GetY() + 1, 200, Fpdf::GetY() + 1);
        
        Fpdf::Ln(3);
        
        Fpdf::SetFont('Arial', 'B', 9);
        Fpdf::Cell(40, 5, 'No. Dokumen', 0, 0, 'L');
        Fpdf::SetFont('Arial', '', 9);
        Fpdf::Cell(70, 5, ': ' . $approval->approval_no, 0, 0, 'L');
        
        Fpdf::SetFont('Arial', 'B', 9);
        Fpdf::Cell(30, 5, 'Tanggal', 0, 0, 'L');
        Fpdf::SetFont('Arial', '', 9);
        Fpdf::Cell(0, 5, ': ' . ($approval->approval_date ? $approval->approval_date->format('d/m/Y') : '-'), 0, 1, 'L');
        
        Fpdf::Ln(2);
        
        $currentY = Fpdf::GetY();
        
        Fpdf::SetFillColor(220, 220, 220);
        Fpdf::SetFont('Arial', 'B', 11);
        Fpdf::SetXY(10, $currentY);
        Fpdf::Cell($pageWidth, 6, 'Produk Informasi', 1, 1, 'C', true);
        $currentY += 6;
        
        Fpdf::SetFont('Arial', '', 10);
        $leftColWidth = 60;
        
        $productData = [
            ['Customer', $approval->formula->sampleRequest->customer->nama_customer ?? '-'],
            ['Brand', $approval->formula->sampleRequest->brand->brand_name ?? '-'],
            ['No. Permintaan Sampel', $approval->formula->sampleRequest->no_request ?? '-'],
            ['No. Formulasi', $approval->formula->formula_no ?? '-'],
            ['Nama Produk', $approval->formula->product_name ?? '-']
        ];
        
        foreach ($productData as $row) {
            Fpdf::SetXY(10, $currentY);
            Fpdf::Cell($leftColWidth, 5, $row[0], 1, 0, 'L');
            Fpdf::Cell($pageWidth - $leftColWidth, 5, ': ' . $row[1], 1, 1, 'L');
            $currentY += 5;
        }
        
        $bpomProduct = \App\Models\BpomProduct::where('formula_id', $approval->formula_id)->with('bpom.brand')->first();
        $productNotifName = '-';
        if ($bpomProduct && $bpomProduct->bpom && $bpomProduct->bpom->brand) {
            $productNotifName = $bpomProduct->bpom->brand->brand_name . ' ' . $bpomProduct->product_name;
        }
        
        Fpdf::SetXY(10, $currentY);
        Fpdf::Cell($leftColWidth, 5, 'Nama Produk Notifikasi', 1, 0, 'L');
        Fpdf::Cell($pageWidth - $leftColWidth, 5, ': ' . $productNotifName, 1, 1, 'L');
        $currentY += 5;
        
        Fpdf::SetXY(10, $currentY);
        Fpdf::Cell($leftColWidth, 5, 'Pabrik Manufacture', 1, 0, 'L');
        Fpdf::Cell($pageWidth - $leftColWidth, 5, ': ' . ($approval->manufacture->nama ?? '-'), 1, 1, 'L');
        $currentY += 5;
        
        Fpdf::SetFillColor(220, 220, 220);
        Fpdf::SetFont('Arial', 'B', 11);
        Fpdf::SetXY(10, $currentY);
        Fpdf::Cell($pageWidth, 6, 'Spesifikasi Analisis Produk', 1, 1, 'C', true);
        $currentY += 6;
        
        $spec = $approval->formula->specification;
        
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::SetXY(10, $currentY);
        Fpdf::Cell($pageWidth, 5, 'Paramenter:', 1, 1, 'L');
        $currentY += 5;
        
        Fpdf::SetFont('Arial', '', 10);
        $specData = [
            ['Bentuk', $spec->form_types ?? $spec->form ?? '-'],
            ['Warna', $spec->color ?? '-'],
            ['Aroma', $spec->odor ?? '-'],
            ['pH', $spec->ph_result ?? '-'],
            ['Viskositas', $spec->viscosity ?? '-'],
            ['Aplikasi', $approval->application ?? '-'],
            ['Lainnya', $approval->other_notes ?? '-']
        ];
        
        foreach ($specData as $row) {
            Fpdf::SetXY(10, $currentY);
            Fpdf::Cell(30, 5, $row[0], 1, 0, 'L');
            Fpdf::Cell($pageWidth - 30, 5, ': ' . $row[1], 1, 1, 'L');
            $currentY += 5;
        }
        
        Fpdf::Ln(1);
        $currentY = Fpdf::GetY();
        
        Fpdf::Ln(1);
        $currentY = Fpdf::GetY();
        
        Fpdf::SetFillColor(220, 220, 220);
        Fpdf::SetFont('Arial', 'B', 11);
        Fpdf::SetXY(10, $currentY);
        Fpdf::Cell($pageWidth, 6, 'Informasi Kemasan Produk', 1, 1, 'C', true);
        $currentY += 6;
        
        $col4Width = $pageWidth / 4;
        
        Fpdf::SetFont('Arial', 'B', 8);
        Fpdf::SetXY(10, $currentY);
        Fpdf::Cell($col4Width, 5, 'Foto Sediaan', 1, 0, 'C');
        Fpdf::Cell($col4Width, 5, 'Kemasan Primer', 1, 0, 'C');
        Fpdf::Cell($col4Width, 5, 'Kemasan Sekunder', 1, 0, 'C');
        Fpdf::Cell($col4Width, 5, 'Produk Jadi', 1, 1, 'C');
        $currentY += 5;
        
        $productBulkAttachment = $approval->attachments->where('type', 'product_bulk')->first();
        $primaryAttachment = $approval->attachments->where('type', 'primary_packaging')->first();
        $secondaryAttachment = $approval->attachments->where('type', 'secondary_packaging')->first();
        $mockupAttachment = $approval->attachments->where('type', 'mockup')->first();
        
        $imgBoxWidth = $col4Width - 4;
        $maxBoxHeight = 55;
        $maxImgHeight = 53;
        
        if ($productBulkAttachment && in_array($productBulkAttachment->mime_type, ['image/jpeg', 'image/png', 'image/webp'])) {
            $imagePath = storage_path('app/public/' . $productBulkAttachment->file_path);
            if (file_exists($imagePath)) {
                list($origWidth, $origHeight) = getimagesize($imagePath);
                $aspectRatio = $origHeight / $origWidth;
                $calcHeight = $imgBoxWidth * $aspectRatio;
                $finalHeight = min($calcHeight, $maxImgHeight);
                Fpdf::Image($imagePath, 12, $currentY + 1, $imgBoxWidth, $finalHeight);
            }
        }
        
        if ($primaryAttachment && in_array($primaryAttachment->mime_type, ['image/jpeg', 'image/png', 'image/webp'])) {
            $imagePath = storage_path('app/public/' . $primaryAttachment->file_path);
            if (file_exists($imagePath)) {
                list($origWidth, $origHeight) = getimagesize($imagePath);
                $aspectRatio = $origHeight / $origWidth;
                $calcHeight = $imgBoxWidth * $aspectRatio;
                $finalHeight = min($calcHeight, $maxImgHeight);
                Fpdf::Image($imagePath, 12 + $col4Width, $currentY + 1, $imgBoxWidth, $finalHeight);
            }
        }
        
        if ($secondaryAttachment && in_array($secondaryAttachment->mime_type, ['image/jpeg', 'image/png', 'image/webp'])) {
            $imagePath = storage_path('app/public/' . $secondaryAttachment->file_path);
            if (file_exists($imagePath)) {
                list($origWidth, $origHeight) = getimagesize($imagePath);
                $aspectRatio = $origHeight / $origWidth;
                $calcHeight = $imgBoxWidth * $aspectRatio;
                $finalHeight = min($calcHeight, $maxImgHeight);
                Fpdf::Image($imagePath, 12 + ($col4Width * 2), $currentY + 1, $imgBoxWidth, $finalHeight);
            }
        }
        
        if ($mockupAttachment && in_array($mockupAttachment->mime_type, ['image/jpeg', 'image/png', 'image/webp'])) {
            $imagePath = storage_path('app/public/' . $mockupAttachment->file_path);
            if (file_exists($imagePath)) {
                list($origWidth, $origHeight) = getimagesize($imagePath);
                $aspectRatio = $origHeight / $origWidth;
                $calcHeight = $imgBoxWidth * $aspectRatio;
                $finalHeight = min($calcHeight, $maxImgHeight);
                Fpdf::Image($imagePath, 12 + ($col4Width * 3), $currentY + 1, $imgBoxWidth, $finalHeight);
            }
        }
        
        Fpdf::SetXY(10, $currentY);
        Fpdf::Cell($col4Width, $maxBoxHeight, '', 1, 0, 'C');
        Fpdf::Cell($col4Width, $maxBoxHeight, '', 1, 0, 'C');
        Fpdf::Cell($col4Width, $maxBoxHeight, '', 1, 0, 'C');
        Fpdf::Cell($col4Width, $maxBoxHeight, '', 1, 1, 'C');
        $currentY += $maxBoxHeight;
        
        $currentY += 2;
        
        Fpdf::SetFont('Arial', 'B', 11);
        Fpdf::SetXY(10, $currentY);
        Fpdf::Cell($pageWidth, 7, 'Tanda Tangan', 1, 1, 'C', true);
        $currentY += 7;
        
        Fpdf::SetLineWidth(0.3);
        
        $col1Width = 60;
        $col2Width = ($pageWidth - $col1Width) / 3;
        
        Fpdf::SetXY(10, $currentY);
        Fpdf::SetFont('Arial', 'B', 11);
        Fpdf::Cell($col1Width, 8, 'Paraf Petugas', 1, 0, 'C');
        Fpdf::Cell($col2Width * 3, 8, 'Disetujui oleh:', 1, 1, 'C');
        $currentY += 8;
        
        $signoffs = $approval->signoffs->where('sign_status', 'approved')->sortBy('order')->values();
        
        $qrStartY = $currentY;
        $qrHeight = 40;
        
        Fpdf::SetXY(10, $qrStartY);
        Fpdf::Cell($col1Width, $qrHeight, '', 1, 0, 'C');
        
        $creatorName = $approval->creator->name ?? '-';
        $createdDate = $approval->created_at->format('d/m/Y');
        
        Fpdf::SetXY(10, $qrStartY + 10);
        Fpdf::SetFont('Arial', '', 9);
        Fpdf::Cell($col1Width, 5, 'Dibuat oleh:', 0, 1, 'C');
        Fpdf::SetX(10);
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::Cell($col1Width, 5, $creatorName, 0, 1, 'C');
        Fpdf::SetX(10);
        Fpdf::SetFont('Arial', '', 8);
        Fpdf::Cell($col1Width, 4, $createdDate, 0, 1, 'C');
        
        $currentX = 10 + $col1Width;
        
        Fpdf::SetXY($currentX, $qrStartY);
        Fpdf::Cell($col2Width, $qrHeight, '', 1, 0, 'C');
        Fpdf::Cell($col2Width, $qrHeight, '', 1, 0, 'C');
        Fpdf::Cell($col2Width, $qrHeight, '', 1, 1, 'C');
        
        foreach (['rnd', 'marketing', 'customer'] as $index => $roleKey) {
            $signoff = $signoffs->where('role', $roleKey)->first();
            
            $colX = 10 + $col1Width + ($col2Width * $index);
            
            $roleLabels = [
                'rnd' => 'RnD Lunaray',
                'marketing' => 'Marketing',
                'customer' => 'Customer'
            ];
            
            if ($signoff && $signoff->verification_code) {
                $verifyUrl = url('/verify/' . $signoff->verification_code);
                $qrPath = public_path('storage/temp_qr_' . $signoff->id . '.png');
                $logoPath = public_path('assets/logo.png');
                
                $qrSize = 20; 
                $qrX = $colX + ($col2Width - $qrSize) / 2;
                $qrY = $qrStartY + 4;

                if (file_exists($logoPath)) {
                    $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=' . urlencode($verifyUrl);
                    $qrContent = @file_get_contents($qrUrl);
                    
                    if ($qrContent) {
                        $qrImage = imagecreatefromstring($qrContent);
                        $logo = imagecreatefrompng($logoPath);
                        
                        $qrW = imagesx($qrImage);
                        $qrH = imagesy($qrImage);
                        $logoW = imagesx($logo);
                        $logoH = imagesy($logo);
                        
                        $logoQrW = $qrW / 5;
                        $scale = $logoQrW / $logoW;
                        $logoQrH = $logoH * $scale;
                        
                        $fromW = ($qrW - $logoQrW) / 2;
                        $fromH = ($qrH - $logoQrH) / 2;
                        
                        $white = imagecolorallocate($qrImage, 255, 255, 255);
                        imagefilledrectangle($qrImage, $fromW - 5, $fromH - 5, $fromW + $logoQrW + 5, $fromH + $logoQrH + 5, $white);
                        imagecopyresampled($qrImage, $logo, $fromW, $fromH, 0, 0, $logoQrW, $logoQrH, $logoW, $logoH);
                        
                        imagepng($qrImage, $qrPath);
                        imagedestroy($qrImage);
                        imagedestroy($logo);
                    }
                } else {
                    $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($verifyUrl);
                    $qrContent = @file_get_contents($qrUrl);
                    if ($qrContent) {
                        file_put_contents($qrPath, $qrContent);
                    }
                }

                if (file_exists($qrPath)) {
                    Fpdf::Image($qrPath, $qrX, $qrY, $qrSize, $qrSize);
                    @unlink($qrPath);
                }

                Fpdf::SetXY($colX, $qrY + $qrSize + 1); 
                Fpdf::SetFont('Arial', 'B', 7);
                Fpdf::Cell($col2Width, 3, $signoff->verification_code, 0, 1, 'C');

                Fpdf::SetX($colX);
                Fpdf::SetFont('Arial', '', 7);
                Fpdf::Cell($col2Width, 3, $signoff->signed_at->format('d/m/Y'), 0, 1, 'C');

                Fpdf::SetX($colX);
                Fpdf::SetFont('Arial', '', 7);
                Fpdf::Cell($col2Width, 3, '( '. $roleLabels[$roleKey] .')', 0, 1, 'C');

            }
        }
        
        Fpdf::Output('I', 'Product_Approval_' . $approval->approval_no . '.pdf');
    }
}
