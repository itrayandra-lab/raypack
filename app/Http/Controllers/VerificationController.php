<?php

namespace App\Http\Controllers;

use App\Models\DeliveryNoteSignoff;
use App\Models\Invoice;
use App\Models\PoSignoff;
use App\Models\ProductApprovalSignoff;
use App\Models\Receipt;
use App\Models\StabilitySignoff;
use Codedge\Fpdf\Facades\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VerificationController extends Controller
{
    public function verify(Request $request, $code = null)
    {
        $verificationCode = $code ?? $request->input('code');
        $signoff     = null;
        $poSignoff   = null;
        $invoice     = null;
        $sjSignoff   = null;
        $receipt     = null;
        $stabilitySignoff = null;
        $isValid     = false;
        $type        = null;

        if ($verificationCode) {
            $signoff = ProductApprovalSignoff::where('verification_code', $verificationCode)
                ->where('sign_status', 'approved')
                ->with(['productApproval.formula', 'signedBy.employee'])
                ->first();

            if ($signoff) {
                $isValid = true;
                $type    = 'product_approval';
            } else {
                $poSignoff = PoSignoff::where('verification_code', $verificationCode)
                    ->where('sign_status', 'approved')
                    ->with(['purchaseOrder.customer', 'purchaseOrder.items.product', 'signedBy.employee'])
                    ->first();

                if ($poSignoff) {
                    $isValid = true;
                    $type    = 'purchase_order';
                } else {
                    $invoice = Invoice::where('sign_token', $verificationCode)
                        ->with(['po.supplier', 'company'])
                        ->first();

                    if ($invoice && $invoice->signed_at) {
                        $isValid = true;
                        $type    = 'invoice';
                    } else {
                        $sjSignoff = DeliveryNoteSignoff::where('verification_code', $verificationCode)
                            ->where('sign_status', 'approved')
                            ->with(['deliveryNote.customer', 'signedBy'])
                            ->first();

                        if ($sjSignoff) {
                            $isValid = true;
                            $type    = 'surat_jalan';
                        } else {
                            $receipt = Receipt::where('verify_code', $verificationCode)
                                ->with(['invoice.po.supplier', 'invoice.company', 'paymentLog'])
                                ->first();

                            if ($receipt && $receipt->signed_at) {
                                $isValid = true;
                                $type    = 'receipt';
                            } else {
                                $stabilitySignoff = StabilitySignoff::where('verification_code', $verificationCode)
                                    ->where('sign_status', 'approved')
                                    ->with(['header.formula', 'employee'])
                                    ->first();

                                if ($stabilitySignoff) {
                                    $isValid = true;
                                    $type    = 'stability';
                                }
                            }
                        }
                    }
                }
            }
        }

        return view('verification.index', compact('verificationCode', 'signoff', 'poSignoff', 'invoice', 'sjSignoff', 'receipt', 'stabilitySignoff', 'isValid', 'type'));
    }

    public function printPdf(Request $request, $code = null)
    {
        $verificationCode = $code ?? $request->input('code');
        $signoff   = null;
        $poSignoff = null;
        $invoice   = null;
        $sjSignoff = null;
        $receipt   = null;
        $stabilitySignoff = null;
        $isValid   = false;
        $type      = null;

        if ($verificationCode) {
            $signoff = ProductApprovalSignoff::where('verification_code', $verificationCode)
                ->where('sign_status', 'approved')
                ->with(['productApproval.formula', 'signedBy.employee'])
                ->first();

            if ($signoff) {
                $isValid = true;
                $type    = 'product_approval';
            } else {
                $poSignoff = PoSignoff::where('verification_code', $verificationCode)
                    ->where('sign_status', 'approved')
                    ->with(['purchaseOrder.customer', 'purchaseOrder.items.product', 'signedBy.employee'])
                    ->first();

                if ($poSignoff) {
                    $isValid = true;
                    $type    = 'purchase_order';
                } else {
                    $invoice = Invoice::where('sign_token', $verificationCode)
                        ->with(['po.supplier', 'company'])
                        ->first();

                    if ($invoice && $invoice->signed_at) {
                        $isValid = true;
                        $type    = 'invoice';
                    } else {
                        $sjSignoff = DeliveryNoteSignoff::where('verification_code', $verificationCode)
                            ->where('sign_status', 'approved')
                            ->with(['deliveryNote.customer', 'signedBy'])
                            ->first();

                        if ($sjSignoff) {
                            $isValid = true;
                            $type    = 'surat_jalan';
                        } else {
                            $receipt = Receipt::where('verify_code', $verificationCode)
                                ->with(['invoice.po.supplier', 'invoice.company', 'paymentLog'])
                                ->first();

                            if ($receipt && $receipt->signed_at) {
                                $isValid = true;
                                $type    = 'receipt';
                            } else {
                                $stabilitySignoff = StabilitySignoff::where('verification_code', $verificationCode)
                                    ->where('sign_status', 'approved')
                                    ->with(['header.formula', 'employee'])
                                    ->first();

                                if ($stabilitySignoff) {
                                    $isValid = true;
                                    $type    = 'stability';
                                }
                            }
                        }
                    }
                }
            }
        }

        if (!$isValid) {
            abort(404, 'Kode verifikasi tidak ditemukan');
        }

        $margin = 8;
        $pageW = 210;
        $pageH = 297;

        Fpdf::AddPage('P', 'A4');
        Fpdf::SetMargins($margin, $margin, $margin);
        Fpdf::SetAutoPageBreak(true, 15);
        Fpdf::AliasNbPages();

        // Watermark (same as batch print)
        $wmPath = public_path('assets/watermak.png');
        if (file_exists($wmPath)) {
            Fpdf::Image($wmPath, ($pageW - 80) / 2, ($pageH - 50) / 2, 80, 50);
        }

        // === HEADER: Logo + Company Info + Title ===
        $startY = Fpdf::GetY();
        $logoPath = public_path('assets/logo.png');
        if (file_exists($logoPath)) {
            Fpdf::Image($logoPath, $margin, $startY, 30);
        }
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::SetXY(42, $startY + 1);
        Fpdf::Cell(80, 5, 'Lunaray Beauty Factory', 0, 1, 'L');
        Fpdf::SetFont('Arial', '', 6);
        Fpdf::SetX(42);
        Fpdf::MultiCell(80, 2.5, 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217', 0, 'L');
        Fpdf::SetX(42);
        Fpdf::Cell(80, 2.5, 'Telp. 0822-8959-4567 / (022) 86691991', 0, 1, 'L');
        Fpdf::SetX(42);
        Fpdf::SetFont('Arial', '', 6);
        Fpdf::Cell(80, 2.5, 'www.lunaray.id', 0, 1, 'L');
        $yKiri = Fpdf::GetY();

        $title = match($type) {
            'product_approval' => 'VERIFIKASI PRODUCT APPROVAL',
            'purchase_order'   => 'VERIFIKASI PURCHASE ORDER',
            'invoice'          => 'VERIFIKASI INVOICE',
            'surat_jalan'      => 'VERIFIKASI SURAT JALAN',
            'receipt'          => 'VERIFIKASI KWITANSI',
            'stability'        => 'VERIFIKASI DATA UJI STABILITAS',
            default            => 'VERIFIKASI'
        };

        Fpdf::SetY($startY);
        Fpdf::SetX(105);
        Fpdf::SetFont('Arial', 'B', 12);
        Fpdf::Cell(0, 7, $title, 0, 1, 'R');
        $yKanan = Fpdf::GetY();
        Fpdf::SetY(max($yKiri, $yKanan));
        Fpdf::Ln(2);

        // Line separator
        Fpdf::SetLineWidth(0.5);
        Fpdf::Line($margin, Fpdf::GetY(), $pageW - $margin, Fpdf::GetY());
        Fpdf::Ln(4);

        // Kode
        $code = $type === 'invoice' ? $invoice->sign_token : ($signoff?->verification_code ?? $poSignoff?->verification_code ?? $sjSignoff?->verification_code ?? $receipt?->verify_code ?? $stabilitySignoff?->verification_code);
        Fpdf::SetFont('Arial', '', 8);
        Fpdf::Cell(0, 4, 'Kode: ' . $code, 0, 1, 'R');
        Fpdf::Ln(10);

        // === DATA TABLE ===
        $rows = [];
        if ($type === 'product_approval' && $signoff) {
            $rows[] = ['No. Dokumen', $signoff->productApproval->approval_no ?? '-'];
            $rows[] = ['No. Formulasi', $signoff->productApproval->formula->formula_no ?? '-'];
            $rows[] = ['Nama Produk', $signoff->productApproval->formula->product_name ?? '-'];
            $roleLabel = match($signoff->role) { 'rnd' => 'RnD', 'marketing' => 'Marketing', 'customer' => 'Customer', default => $signoff->role };
            $rows[] = ['Role', $roleLabel];
            $signer = $signoff->role === 'customer' ? ($signoff->signed_name ?? '-') : ($signoff->signedBy->name ?? '-');
            $rows[] = ['Ditandatangani Oleh', $signer];
            $rows[] = ['Tanggal & Waktu', ($signoff->signed_at ? $signoff->signed_at->format('d F Y, H:i:s') : '-') . ' WIB'];
            $rows[] = ['Status', 'Approved'];
            if ($signoff->note) $rows[] = ['Catatan', $signoff->note];
        } elseif ($type === 'purchase_order' && $poSignoff) {
            $customer = trim(($poSignoff->purchaseOrder->customer?->greeting ?? '') . ' ' . ($poSignoff->purchaseOrder->customer?->nama_customer ?? '-'));
            $rows[] = ['No. PO', $poSignoff->purchaseOrder->po_number ?? '-'];
            $rows[] = ['Tanggal PO', $poSignoff->purchaseOrder->po_date?->format('d F Y') ?? '-'];
            $rows[] = ['Customer', $customer];
            $rows[] = ['Grand Total', 'Rp. ' . number_format($poSignoff->purchaseOrder->grand_total, 0, ',', '.')];
            $rows[] = ['Role', ucfirst($poSignoff->role)];
            $signer = $poSignoff->role === 'customer' ? ($poSignoff->signed_name ?? '-') : ($poSignoff->signedBy->name ?? '-');
            $rows[] = ['Ditandatangani Oleh', $signer];
            $rows[] = ['Tanggal & Waktu', ($poSignoff->signed_at?->format('d F Y, H:i:s') ?? '-') . ' WIB'];
            $rows[] = ['Status', 'Approved'];
            if ($poSignoff->note) $rows[] = ['Catatan', $poSignoff->note];
        } elseif ($type === 'invoice' && $invoice) {
            $rows[] = ['No. Invoice', $invoice->invoice_no];
            $rows[] = ['Supplier', $invoice->po->supplier->supplier_name ?? '-'];
            $rows[] = ['Grand Total', 'Rp ' . number_format($invoice->grand_total, 0, ',', '.')];
            $rows[] = ['Ditandatangani Oleh', $invoice->signed_by];
            $rows[] = ['Tanggal & Waktu', $invoice->signed_at->format('d F Y, H:i:s') . ' WIB'];
            $rows[] = ['Status', 'Ditandatangani'];
        } elseif ($type === 'surat_jalan' && $sjSignoff) {
            $dn = $sjSignoff->deliveryNote;
            $roleLabel = match($sjSignoff->role) {
                'pengirim' => 'Pengirim', 'gudang' => 'Gudang', 'qc' => 'QC',
                'driver' => 'Driver', 'penerima' => 'Penerima', default => $sjSignoff->role,
            };
            $rows[] = ['No. Surat Jalan', $dn->sj_no ?? '-'];
            $rows[] = ['Tanggal SJ', $dn->delivery_date?->format('d F Y') ?? '-'];
            $rows[] = ['Customer', $dn->customer?->full_name ?? '-'];
            $rows[] = ['Role', $roleLabel];
            $rows[] = ['Ditandatangani Oleh', $sjSignoff->displayName()];
            $rows[] = ['Tanggal & Waktu', ($sjSignoff->signed_at?->format('d F Y, H:i:s') ?? '-') . ' WIB'];
            $rows[] = ['Status', 'Approved'];
            if ($sjSignoff->note) $rows[] = ['Catatan', $sjSignoff->note];
        } elseif ($type === 'receipt' && $receipt) {
            $rows[] = ['No. Kwitansi', $receipt->receipt_no];
            $rows[] = ['Tanggal Terbit', $receipt->issued_date?->format('d F Y') ?? '-'];
            $rows[] = ['Diterima Dari', $receipt->received_from];
            $rows[] = ['Untuk Pembayaran', $receipt->for_payment ?? '-'];
            $rows[] = ['Jumlah', 'Rp ' . number_format($receipt->amount, 0, ',', '.')];
            $rows[] = ['Terbilang', $receipt->terbilang];
            $rows[] = ['Ditandatangani Oleh', $receipt->signed_by ?? '-'];
            $rows[] = ['Tanggal & Waktu', $receipt->signed_at?->format('d F Y, H:i:s') . ' WIB' ?? '-'];
            $rows[] = ['Status', 'Ditandatangani'];
        } elseif ($type === 'stability' && $stabilitySignoff) {
            $stHeader = $stabilitySignoff->header;
            $roleLabel = match($stabilitySignoff->role) {
                'prepared' => 'Disusun Oleh', 'reviewed' => 'Diperiksa Oleh',
                'acknowledged' => 'Diketahui Oleh', default => $stabilitySignoff->role,
            };
            $rows[] = ['No. Data', $stHeader->data_no ?? '-'];
            $rows[] = ['No. Formulasi', $stHeader->formula->formula_no ?? '-'];
            $rows[] = ['Nama Produk', $stHeader->formula->product_name ?? '-'];
            $rows[] = ['Role', $roleLabel];
            $rows[] = ['Ditandatangani Oleh', $stabilitySignoff->displayName()];
            if ($stabilitySignoff->title) $rows[] = ['Jabatan', $stabilitySignoff->title];
            $rows[] = ['Tanggal & Waktu', ($stabilitySignoff->signed_at?->format('d F Y, H:i:s') ?? '-') . ' WIB'];
            $rows[] = ['Status', 'Approved'];
            if ($stabilitySignoff->note) $rows[] = ['Catatan', $stabilitySignoff->note];
        }

        // Draw table without borders, colons aligned
        $labelW = 42;
        $valueW = $pageW - $margin * 2 - $labelW;
        $lineH = 8;

        Fpdf::SetFont('Arial', '', 9);
        foreach ($rows as $ri => $row) {
            $label = $row[0];
            $value = $row[1];

            if (Fpdf::GetY() > $pageH - 40) {
                Fpdf::AddPage('P', 'A4');
                if (file_exists($wmPath)) {
                    Fpdf::Image($wmPath, ($pageW - 80) / 2, ($pageH - 50) / 2, 80, 50);
                }
            }

            if ($ri % 2 === 0) {
                Fpdf::SetFillColor(245, 247, 252);
            } else {
                Fpdf::SetFillColor(255, 255, 255);
            }
            Fpdf::Rect($margin, Fpdf::GetY(), $labelW + $valueW, $lineH, 'F');

            Fpdf::SetFont('Arial', 'B', 9);
            Fpdf::Cell($labelW, $lineH, $label . '  ', 0, 0, 'L');
            Fpdf::SetFont('Arial', '', 9);
            Fpdf::Cell(3, $lineH, ':', 0, 0, 'C');
            Fpdf::Cell($valueW - 3, $lineH, ' ' . $value, 0, 1, 'L');
        }
        Fpdf::Ln(18);

        if ($type === 'surat_jalan' && $sjSignoff && $sjSignoff->photo) {
            $photoPath = Storage::disk('public')->path($sjSignoff->photo);

            if (file_exists($photoPath)) {
                $photoInfo = @getimagesize($photoPath);

                if ($photoInfo) {
                    if (Fpdf::GetY() > $pageH - 110) {
                        Fpdf::AddPage('P', 'A4');
                        if (file_exists($wmPath)) {
                            Fpdf::Image($wmPath, ($pageW - 80) / 2, ($pageH - 50) / 2, 80, 50);
                        }
                    }

                    Fpdf::SetFont('Arial', 'B', 9);
                    Fpdf::Cell(0, 6, 'Foto ' . ($roleLabel ?? ucfirst($sjSignoff->role)), 0, 1, 'L');

                    $maxW = 80;
                    $maxH = 80;
                    $ratio = $photoInfo[0] / max(1, $photoInfo[1]);
                    $dispW = $maxW;
                    $dispH = $dispW / $ratio;

                    if ($dispH > $maxH) {
                        $dispH = $maxH;
                        $dispW = $dispH * $ratio;
                    }

                    Fpdf::Image($photoPath, $margin, Fpdf::GetY(), $dispW, $dispH);
                    Fpdf::Ln($dispH + 4);
                }
            }
        }

        // === SIGNATURE (right aligned, like batch print) ===
        $signatureUrl = null;
        $signerName = null;
        $signerRole = null;
        $signatureDate = null;

        if ($type === 'product_approval' && $signoff && $signoff->role !== 'customer' && $signoff->signedBy && $signoff->signedBy->employee && $signoff->signedBy->employee->signature) {
            $signatureUrl = Storage::disk('public')->path(str_replace('storage/', '', $signoff->signedBy->employee->signature));
            $signerName = $signoff->signedBy->name;
            $signerRole = match($signoff->role) { 'rnd' => 'RnD', 'marketing' => 'Marketing', default => ucfirst($signoff->role) };
            $signatureDate = $signoff->signed_at;
        } elseif ($type === 'purchase_order' && $poSignoff && $poSignoff->role !== 'customer' && $poSignoff->signedBy && $poSignoff->signedBy->employee && $poSignoff->signedBy->employee->signature) {
            $signatureUrl = Storage::disk('public')->path(str_replace('storage/', '', $poSignoff->signedBy->employee->signature));
            $signerName = $poSignoff->signedBy->name;
            $signerRole = ucfirst($poSignoff->role);
            $signatureDate = $poSignoff->signed_at;
        } elseif ($type === 'stability' && $stabilitySignoff && $stabilitySignoff->employee && $stabilitySignoff->employee->signature) {
            $signatureUrl = Storage::disk('public')->path(str_replace('storage/', '', $stabilitySignoff->employee->signature));
            $signerName = $stabilitySignoff->employee->name;
            $signerRole = $stabilitySignoff->title;
            $signatureDate = $stabilitySignoff->signed_at;
        }

        if ($signatureUrl && file_exists($signatureUrl)) {
            if (Fpdf::GetY() > $pageH - 50) {
                Fpdf::AddPage('P', 'A4');
                if (file_exists($wmPath)) {
                    Fpdf::Image($wmPath, ($pageW - 80) / 2, ($pageH - 50) / 2, 80, 50);
                }
            }

            $signW = 70;
            $signX = $pageW - $margin - $signW;
            Fpdf::SetX($signX);
            Fpdf::SetFont('Arial', '', 8);
            Fpdf::Cell($signW, 4, 'Bandung, ' . ($signatureDate ? $signatureDate->format('d F Y') : ''), 0, 1, 'C');
            Fpdf::SetX($signX);
            list($imgW, $imgH) = @getimagesize($signatureUrl);
            if ($imgW && $imgH) {
                $maxH = 20;
                $ratio = $imgW / $imgH;
                $dispW = $maxH * $ratio;
                $dispH = $maxH;
                if ($dispW > $signW - 10) {
                    $dispW = $signW - 10;
                    $dispH = $dispW / $ratio;
                }
                Fpdf::Image($signatureUrl, $signX + ($signW - $dispW) / 2, Fpdf::GetY(), $dispW, $dispH);
                Fpdf::Ln($dispH + 1);
            } else {
                Fpdf::Ln(10);
            }
            Fpdf::SetX($signX);
            Fpdf::SetLineWidth(0.5);
            Fpdf::Line($signX, Fpdf::GetY(), $signX + $signW, Fpdf::GetY());
            Fpdf::Ln(2);
            Fpdf::SetX($signX);
            Fpdf::SetFont('Arial', 'B', 9);
            Fpdf::Cell($signW, 4, $signerName, 0, 1, 'C');
            Fpdf::SetX($signX);
            Fpdf::SetFont('Arial', '', 8);
            Fpdf::Cell($signW, 4, $signerRole, 0, 1, 'C');
        }

        Fpdf::Ln(4);
        Fpdf::SetFont('Arial', '', 7);
        Fpdf::SetTextColor(136, 136, 136);
        Fpdf::Cell(0, 4, 'Di cetak pada tanggal ' . now()->format('d M Y H:i:s') . ' WIB', 0, 1, 'L');
        Fpdf::SetTextColor(0, 0, 0);

        Fpdf::Output('I', 'Verifikasi_' . $code . '.pdf');
        exit;
    }
}
