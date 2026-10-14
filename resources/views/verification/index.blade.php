<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Tanda Tangan Digital - PT Lunaray Beauty Factory</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #f0f2f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            min-height: 100vh;
        }
        .header-bar {
            background: #2c3e50;
            color: white;
            padding: 15px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header-content { display: flex; align-items: center; justify-content: space-between; }
        .header-logo { display: flex; align-items: center; gap: 15px; }
        .header-logo img { height: 50px; }
        .header-title { font-size: 18px; font-weight: 600; margin: 0; }
        .header-subtitle { font-size: 12px; opacity: 0.9; margin: 0; }
        .main-content { padding: 40px 0; }
        .page-title { text-align: center; margin-bottom: 40px; padding-bottom: 20px; border-bottom: 2px solid #e9ecef; }
        .page-title h1 { font-size: 32px; color: #2c3e50; margin-bottom: 10px; font-weight: 600; }
        .page-title p { font-size: 16px; color: #6c757d; }
        .search-section { background: #f8f9fa; padding: 30px; border-radius: 8px; margin-bottom: 40px; border: 1px solid #dee2e6; }
        .search-section h3 { font-size: 20px; margin-bottom: 20px; color: #2c3e50; }
        .search-box input { height: 50px; font-size: 15px; border: 2px solid #ced4da; border-radius: 4px; }
        .search-box input:focus { border-color: #3498db; box-shadow: 0 0 0 0.2rem rgba(52,152,219,0.25); }
        .search-box button { height: 50px; font-size: 15px; font-weight: 600; border-radius: 4px; background: #3498db; border-color: #3498db; }
        .search-box button:hover { background: #2980b9; border-color: #2980b9; }
        .result-section { margin-top: 40px; }

        /* ===== DOKUMEN STYLE ===== */
        .document-wrap {
            background: white;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            padding: 50px 45px 55px;
            margin-bottom: 35px;
            position: relative;
        }
        /* Watermark di belakang tabel */
        .document-wrap::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 400px;
            height: 250px;
            transform: translate(-50%, -50%);
            background: url('/assets/watermak.png') no-repeat center;
            background-size: contain;
            opacity: 0.35;
            pointer-events: none;
            z-index: 0;
        }
        .document-wrap > * { position: relative; z-index: 1; }

        /* Kop surat persis seperti FPDF */
        .doc-header {
            display: flex;
            align-items: flex-start;
            padding-bottom: 0;
            margin-bottom: 0;
        }
        .doc-header .doc-logo {
            flex-shrink: 0;
            width: 105px;
            margin-right: 12px;
        }
        .doc-header .doc-logo img {
            width: 100%;
            height: auto;
        }
        .doc-header .doc-left {
            flex: 1;
        }
        .doc-header .doc-left .company-name {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            font-weight: 700;
            color: #2c3e50;
            margin: 0 0 1px;
        }
        .doc-header .doc-left .company-addr {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8px;
            color: #555;
            line-height: 1.4;
            margin: 0;
            max-width: 230px;
        }
        .doc-header .doc-left .company-telp {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8px;
            color: #555;
            margin: 1px 0 0;
        }
        .doc-header .doc-left .company-url {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8px;
            color: #555;
            margin: 1px 0 0;
        }
        .doc-header .doc-right {
            flex-shrink: 0;
            text-align: right;
            padding-top: 0;
        }
        .doc-header .doc-right .doc-title-main {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 15px;
            font-weight: 700;
            color: #2c3e50;
            margin: 0;
        }
        .doc-header .doc-right .doc-sub {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9px;
            color: #6c757d;
            margin: 0;
        }

        /* Garis pemisah kop surat */
        .doc-divider {
            border: none;
            border-top: 1.5px solid #2c3e50;
            margin: 8px 0 28px;
        }

        .doc-ref-code {
            text-align: right;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #555;
            margin-bottom: 24px;
        }

        /* Tabel borderless dengan titik dua sejajar (cocok dengan FPDF) */
        .doc-table {
            width: 100%;
            border-collapse: collapse;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
        }
        .doc-table tr:nth-child(even) { background: #f5f7fc; }
        .doc-table tr:nth-child(odd) { background: #ffffff; }
        .doc-table td {
            padding: 8px 5px;
            vertical-align: middle;
        }
        .doc-table td.label-cell {
            font-weight: 600;
            color: #2c3e50;
            width: 140px;
            text-align: left;
        }
        .doc-table td.colon-cell {
            width: 14px;
            text-align: center;
            font-weight: 600;
        }
        .doc-table td.value-cell {
            text-align: left;
        }
        .badge-custom { font-size: 10px; padding: 2px 8px; font-weight: 600; border-radius: 2px; }

        .doc-signature {
            margin-top: 48px;
            padding-top: 14px;
            border-top: 1px solid #d5d8dc;
            display: flex;
            justify-content: flex-end;
            text-align: center;
        }
        .doc-signature .sign-box { min-width: 160px; }
        .doc-signature .sign-box .sign-label {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #6c757d;
            margin-bottom: 4px;
        }
        .doc-signature .sign-box img {
            max-height: 50px;
            margin-bottom: 3px;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }
        .doc-signature .sign-box .sign-line {
            border-top: 1px solid #333;
            width: 140px;
            margin: 3px auto;
        }
        .doc-signature .sign-box .sign-name {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            font-weight: 600;
            color: #2c3e50;
        }
        .doc-signature .sign-box .sign-role {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #6c757d;
        }
        .doc-footer-note {
            position: absolute;
            left: 0;
            bottom: 18px;
            width: 100%;
            padding: 0 45px;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9px;
            color: #888;
            text-align: left;
        }
        .doc-photo-img {
            max-width: 100%;
            max-height: 320px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 4px;
            background: #fff;
        }

        .doc-invalid { text-align: center; padding: 30px 0; }
        .doc-invalid .invalid-icon { font-size: 56px; color: #dc3545; margin-bottom: 10px; }
        .doc-invalid h3 { font-family: Arial, Helvetica, sans-serif; font-size: 20px; color: #dc3545; font-weight: 600; margin-bottom: 6px; }
        .doc-invalid p { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #6c757d; }
        .doc-invalid .invalid-detail {
            margin-top: 16px;
            padding: 14px;
            background: #fff8f8;
            border: 1px solid #f5c6cb;
            border-radius: 3px;
            text-align: left;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
        }
        .doc-invalid .invalid-detail code { font-size: 12px; font-weight: 600; }
        .doc-invalid .invalid-detail hr { border-color: #f5c6cb; margin: 10px 0; }
        .footer { background: #f8f9fa; padding: 30px 0; margin-top: 60px; border-top: 1px solid #dee2e6; }
        .footer-content { text-align: center; color: #6c757d; }
        .footer-content p { margin: 5px 0; }
        @media print {
            .header-bar, .search-section, .footer { display: none; }
            .document-wrap { box-shadow: none; padding: 30px; }
        }
        @media (max-width: 768px) {
            .header-content { flex-direction: column; text-align: center; }
            .header-logo { flex-direction: column; gap: 10px; }
            .page-title h1 { font-size: 24px; }
            .document-wrap { width: 100%; min-height: auto; padding: 25px 18px; }
            .doc-header { flex-wrap: wrap; }
            .doc-header .doc-right { width: 100%; text-align: left; margin-top: 8px; }
            .doc-signature { flex-direction: column; align-items: flex-end; gap: 12px; }
            .info-table th, .info-table td { padding: 6px 8px; font-size: 10px; }
        }
    </style>
</head>
<body>
    <div class="header-bar">
        <div class="container">
            <div class="header-content">
                <div class="header-logo">
                    <img src="/assets/logo.png" alt="PT Lunaray Beauty Factory">
                    <div>
                        <p class="header-title">PT Lunaray Beauty Factory</p>
                        <p class="header-subtitle">Sistem Verifikasi Tanda Tangan Digital</p>
                    </div>
                </div>
                <div>
                    <i class="fa fa-shield" style="font-size: 32px;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="container">
            <div class="page-title">
                <h1><i class="fa fa-certificate"></i> Verifikasi Tanda Tangan Digital</h1>
                <p>Sistem verifikasi resmi untuk memvalidasi keaslian tanda tangan digital pada dokumen</p>
            </div>

            <div class="row">
                <div class="col-md-8 col-md-offset-2">
                    <div class="search-section">
                        <h3><i class="fa fa-search"></i> Masukkan Kode Verifikasi</h3>
                        <form action="{{ route('verification.verify') }}" method="GET">
                            <div class="search-box">
                                <div class="input-group">
                                    <input type="text" 
                                           name="code" 
                                           class="form-control" 
                                           placeholder="Contoh: ABCD1234-260214-123456"
                                           value="{{ $verificationCode ?? '' }}"
                                           required>
                                    <span class="input-group-btn">
                                        <button class="btn btn-primary" type="submit">
                                            <i class="fa fa-search"></i> Cek Verifikasi
                                        </button>
                                    </span>
                                </div>
                            </div>
                            <small class="text-muted">
                                <i class="fa fa-info-circle"></i> Masukkan kode verifikasi yang tertera pada dokumen atau hasil scan QR Code
                            </small>
                        </form>
                    </div>

                    @if($verificationCode)
                        <div class="result-section">
                            @if($isValid && $type === 'product_approval' && $signoff)
                                <div class="document-wrap">
                                    <div class="doc-header">
                                        <div class="doc-logo">
                                            <img src="/assets/logo.png" alt="Logo">
                                        </div>
                                        <div class="doc-left">
                                            <p class="company-name">Lunaray Beauty Factory</p>
                                            <p class="company-addr">Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217</p>
                                            <p class="company-telp">Telp. 0822-8959-4567 / (022) 86691991</p>
                                            <p class="company-url">www.lunaray.id</p>
                                        </div>
                                        <div class="doc-right">
                                            <p class="doc-title-main">VERIFIKASI PRODUCT APPROVAL</p>
                                        </div>
                                    </div>
                                    <hr class="doc-divider">

                                    <div class="doc-ref-code">Kode: <strong>{{ $signoff->verification_code }}</strong></div>

                                    <table class="doc-table">
                                        <tr><td class="label-cell">No. Dokumen</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $signoff->productApproval->approval_no ?? '-' }}</strong></td></tr>
                                        <tr><td class="label-cell">No. Formulasi</td><td class="colon-cell">:</td><td class="value-cell">{{ $signoff->productApproval->formula->formula_no ?? '-' }}</td></tr>
                                        <tr><td class="label-cell">Nama Produk</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $signoff->productApproval->formula->product_name ?? '-' }}</strong></td></tr>
                                        <tr><td class="label-cell">Role</td><td class="colon-cell">:</td><td class="value-cell"><span class="label label-info badge-custom">{{ ['rnd'=>'RnD','marketing'=>'Marketing','customer'=>'Customer'][$signoff->role] ?? $signoff->role }}</span></td></tr>
                                        <tr><td class="label-cell">Ditandatangani Oleh</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $signoff->role === 'customer' ? ($signoff->signed_name ?? '-') : ($signoff->signedBy->name ?? '-') }}</strong></td></tr>
                                        <tr><td class="label-cell">Tanggal &amp; Waktu</td><td class="colon-cell">:</td><td class="value-cell">{{ $signoff->signed_at ? $signoff->signed_at->format('d F Y, H:i:s') : '-' }} WIB</td></tr>
                                        <tr><td class="label-cell">Status</td><td class="colon-cell">:</td><td class="value-cell"><span class="label label-success badge-custom"><i class="fa fa-check"></i> Approved</span></td></tr>
                                        @if($signoff->note)<tr><td class="label-cell">Catatan</td><td class="colon-cell">:</td><td class="value-cell">{{ $signoff->note }}</td></tr>@endif
                                    </table>

                                    @if($signoff->role !== 'customer' && $signoff->signedBy && $signoff->signedBy->employee && $signoff->signedBy->employee->signature)
                                    <div class="doc-signature">
                                        <div class="sign-box">
                                            <div class="sign-label">Bandung, {{ $signoff->signed_at ? $signoff->signed_at->format('d F Y') : '' }}</div>
                                            <img src="{{ getFile($signoff->signedBy->employee->signature) }}" alt="Tanda Tangan">
                                            <div class="sign-line"></div>
                                            <div class="sign-name">{{ $signoff->signedBy->name ?? '-' }}</div>
                                            <div class="sign-role">{{ $signoff->role ? ucfirst($signoff->role) : '' }}</div>
                                        </div>
                                    </div>
                                    @endif

                                    <div class="doc-footer-note">
                                        Tanda tangan digital ini tercatat dalam sistem pada {{ $signoff->created_at->format('d F Y, H:i:s') }} WIB
                                    </div>
                                    <div style="text-align:right;margin-top:10px;">
                                        <a href="{{ route('verification.print', $signoff->verification_code) }}" target="_blank" class="btn btn-default btn-sm">
                                            <i class="fa fa-print"></i> Print PDF
                                        </a>
                                    </div>
                                </div>

                            @elseif($isValid && $type === 'purchase_order' && $poSignoff)
                                <div class="document-wrap">
                                    <div class="doc-header">
                                        <div class="doc-logo">
                                            <img src="/assets/logo.png" alt="Logo">
                                        </div>
                                        <div class="doc-left">
                                            <p class="company-name">Lunaray Beauty Factory</p>
                                            <p class="company-addr">Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217</p>
                                            <p class="company-telp">Telp. 0822-8959-4567 / (022) 86691991</p>
                                            <p class="company-url">www.lunaray.id</p>
                                        </div>
                                        <div class="doc-right">
                                            <p class="doc-title-main">VERIFIKASI PURCHASE ORDER</p>
                                        </div>
                                    </div>
                                    <hr class="doc-divider">

                                    <div class="doc-ref-code">Kode: <strong>{{ $poSignoff->verification_code }}</strong></div>

                                    <table class="doc-table">
                                        <tr><td class="label-cell">No. PO</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $poSignoff->purchaseOrder->po_number ?? '-' }}</strong></td></tr>
                                        <tr><td class="label-cell">Tanggal PO</td><td class="colon-cell">:</td><td class="value-cell">{{ $poSignoff->purchaseOrder->po_date?->format('d F Y') ?? '-' }}</td></tr>
                                        <tr><td class="label-cell">Customer</td><td class="colon-cell">:</td><td class="value-cell">{{ trim(($poSignoff->purchaseOrder->customer?->greeting ? $poSignoff->purchaseOrder->customer->greeting . ' ' : '') . ($poSignoff->purchaseOrder->customer?->nama_customer ?? '-')) }}</td></tr>
                                        <tr><td class="label-cell">Grand Total</td><td class="colon-cell">:</td><td class="value-cell"><strong>Rp. {{ number_format($poSignoff->purchaseOrder->grand_total, 0, ',', '.') }}</strong></td></tr>
                                        <tr><td class="label-cell">Role</td><td class="colon-cell">:</td><td class="value-cell"><span class="label label-info badge-custom">{{ ucfirst($poSignoff->role) }}</span></td></tr>
                                        <tr><td class="label-cell">Ditandatangani Oleh</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $poSignoff->role === 'customer' ? ($poSignoff->signed_name ?? '-') : ($poSignoff->signedBy->name ?? '-') }}</strong></td></tr>
                                        <tr><td class="label-cell">Tanggal &amp; Waktu</td><td class="colon-cell">:</td><td class="value-cell">{{ $poSignoff->signed_at?->format('d F Y, H:i:s') }} WIB</td></tr>
                                        <tr><td class="label-cell">Status</td><td class="colon-cell">:</td><td class="value-cell"><span class="label label-success badge-custom"><i class="fa fa-check"></i> Approved</span></td></tr>
                                        @if($poSignoff->note)<tr><td class="label-cell">Catatan</td><td class="colon-cell">:</td><td class="value-cell">{{ $poSignoff->note }}</td></tr>@endif
                                    </table>

                                    @if($poSignoff->role !== 'customer' && $poSignoff->signedBy && $poSignoff->signedBy->employee && $poSignoff->signedBy->employee->signature)
                                    <div class="doc-signature">
                                        <div class="sign-box">
                                            <div class="sign-label">Bandung, {{ $poSignoff->signed_at ? $poSignoff->signed_at->format('d F Y') : '' }}</div>
                                            <img src="{{ getFile($poSignoff->signedBy->employee->signature) }}" alt="Tanda Tangan">
                                            <div class="sign-line"></div>
                                            <div class="sign-name">{{ $poSignoff->signedBy->name ?? '-' }}</div>
                                            <div class="sign-role">{{ $poSignoff->role ? ucfirst($poSignoff->role) : '' }}</div>
                                        </div>
                                    </div>
                                    @endif

                                    <div class="doc-footer-note">
                                        Tanda tangan digital ini tercatat dalam sistem pada {{ $poSignoff->created_at->format('d F Y, H:i:s') }} WIB
                                    </div>
                                    <div style="text-align:right;margin-top:10px;">
                                        <a href="{{ route('verification.print', $poSignoff->verification_code) }}" target="_blank" class="btn btn-default btn-sm">
                                            <i class="fa fa-print"></i> Print PDF
                                        </a>
                                    </div>
                                </div>

                            @elseif($isValid && $type === 'invoice' && $invoice)
                                <div class="document-wrap">
                                    <div class="doc-header">
                                        <div class="doc-logo">
                                            <img src="/assets/logo.png" alt="Logo">
                                        </div>
                                        <div class="doc-left">
                                            <p class="company-name">Lunaray Beauty Factory</p>
                                            <p class="company-addr">Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217</p>
                                            <p class="company-telp">Telp. 0822-8959-4567 / (022) 86691991</p>
                                            <p class="company-url">www.lunaray.id</p>
                                        </div>
                                        <div class="doc-right">
                                            <p class="doc-title-main">VERIFIKASI INVOICE</p>
                                        </div>
                                    </div>
                                    <hr class="doc-divider">

                                    <div class="doc-ref-code">Kode: <strong>{{ $invoice->sign_token }}</strong></div>

                                    <table class="doc-table">
                                        <tr><td class="label-cell">No. Invoice</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $invoice->invoice_no }}</strong></td></tr>
                                        <tr><td class="label-cell">Supplier</td><td class="colon-cell">:</td><td class="value-cell">{{ $invoice->po->supplier->supplier_name ?? '-' }}</td></tr>
                                        <tr><td class="label-cell">Grand Total</td><td class="colon-cell">:</td><td class="value-cell"><strong>Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</strong></td></tr>
                                        <tr><td class="label-cell">Ditandatangani Oleh</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $invoice->signed_by }}</strong></td></tr>
                                        <tr><td class="label-cell">Tanggal &amp; Waktu</td><td class="colon-cell">:</td><td class="value-cell">{{ $invoice->signed_at->format('d F Y, H:i:s') }} WIB</td></tr>
                                        <tr><td class="label-cell">Status</td><td class="colon-cell">:</td><td class="value-cell"><span class="label label-success badge-custom"><i class="fa fa-check"></i> Ditandatangani</span></td></tr>
                                    </table>

                                    <div class="doc-footer-note">
                                        Tanda tangan digital ini tercatat dalam sistem pada {{ $invoice->signed_at->format('d F Y, H:i:s') }} WIB
                                    </div>
                                    <div style="text-align:right;margin-top:10px;">
                                        <a href="{{ route('verification.print', $invoice->sign_token) }}" target="_blank" class="btn btn-default btn-sm">
                                            <i class="fa fa-print"></i> Print PDF
                                        </a>
                                    </div>
                                </div>

                            @elseif($isValid && $type === 'receipt' && isset($receipt) && $receipt)
                                <div class="document-wrap">
                                    <div class="doc-header">
                                        <div class="doc-logo">
                                            <img src="/assets/logo.png" alt="Logo">
                                        </div>
                                        <div class="doc-left">
                                            <p class="company-name">Lunaray Beauty Factory</p>
                                            <p class="company-addr">Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217</p>
                                            <p class="company-telp">Telp. 0822-8959-4567 / (022) 86691991</p>
                                            <p class="company-url">www.lunaray.id</p>
                                        </div>
                                        <div class="doc-right">
                                            <p class="doc-title-main">VERIFIKASI KWITANSI</p>
                                        </div>
                                    </div>
                                    <hr class="doc-divider">

                                    <div class="doc-ref-code">Kode: <strong>{{ $receipt->verify_code }}</strong></div>

                                    <table class="doc-table">
                                        <tr><td class="label-cell">No Kuitansi</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $receipt->receipt_no }}</strong></td></tr>
                                        <tr><td class="label-cell">No. Invoice</td><td class="colon-cell">:</td><td class="value-cell">{{ $receipt->invoice->invoice_no ?? '-' }}</td></tr>
                                        <tr><td class="label-cell">No. PO</td><td class="colon-cell">:</td><td class="value-cell">{{ $receipt->invoice->po->po_number ?? '-' }}</td></tr>
                                        <tr><td class="label-cell">Supplier</td><td class="colon-cell">:</td><td class="value-cell">{{ $receipt->supplier->full_name ?? $receipt->invoice->po->supplier->full_name ?? '-' }}</td></tr>
                                        <tr><td class="label-cell">Diterima Dari</td><td class="colon-cell">:</td><td class="value-cell">{{ $receipt->received_from }}</td></tr>
                                        <tr><td class="label-cell">Tanggal Terbit</td><td class="colon-cell">:</td><td class="value-cell">{{ $receipt->issued_date->format('d F Y') }}</td></tr>
                                        <tr><td class="label-cell">Ditandatangani Oleh</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $receipt->signed_by ?? '-' }}</strong></td></tr>
                                        <tr><td class="label-cell">Status</td><td class="colon-cell">:</td><td class="value-cell"><span class="label label-success badge-custom"><i class="fa fa-check"></i> Valid</span></td></tr>
                                    </table>

                                    <div class="doc-footer-note">
                                        Kuitansi ini tercatat dalam sistem pada {{ $receipt->created_at->format('d F Y, H:i:s') }} WIB
                                    </div>
                                    <div style="text-align:right;margin-top:10px;">
                                        <a href="{{ route('verification.print', $receipt->verify_code) }}" target="_blank" class="btn btn-default btn-sm">
                                            <i class="fa fa-print"></i> Print PDF
                                        </a>
                                    </div>
                                </div>

                            @elseif($isValid && $type === 'surat_jalan' && $sjSignoff)
                                @php
                                    $sjRoleLabel = ['pengirim' => 'Pengirim', 'gudang' => 'Gudang', 'qc' => 'QC', 'driver' => 'Driver', 'penerima' => 'Penerima'][$sjSignoff->role] ?? $sjSignoff->role;
                                    $sjDn = $sjSignoff->deliveryNote;
                                @endphp
                                <div class="document-wrap">
                                    <div class="doc-header">
                                        <div class="doc-logo">
                                            <img src="/assets/logo.png" alt="Logo">
                                        </div>
                                        <div class="doc-left">
                                            <p class="company-name">Lunaray Beauty Factory</p>
                                            <p class="company-addr">Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217</p>
                                            <p class="company-telp">Telp. 0822-8959-4567 / (022) 86691991</p>
                                            <p class="company-url">www.lunaray.id</p>
                                        </div>
                                        <div class="doc-right">
                                            <p class="doc-title-main">VERIFIKASI SURAT JALAN</p>
                                        </div>
                                    </div>
                                    <hr class="doc-divider">

                                    <div class="doc-ref-code">Kode: <strong>{{ $sjSignoff->verification_code }}</strong></div>

                                    <table class="doc-table">
                                        <tr><td class="label-cell">No. Surat Jalan</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $sjDn->sj_no ?? '-' }}</strong></td></tr>
                                        <tr><td class="label-cell">Tanggal SJ</td><td class="colon-cell">:</td><td class="value-cell">{{ $sjDn->delivery_date ? $sjDn->delivery_date->format('d F Y') : '-' }}</td></tr>
                                        <tr><td class="label-cell">Customer</td><td class="colon-cell">:</td><td class="value-cell">{{ $sjDn->customer->full_name ?? '-' }}</td></tr>
                                        <tr><td class="label-cell">Role</td><td class="colon-cell">:</td><td class="value-cell"><span class="label label-info badge-custom">{{ $sjRoleLabel }}</span></td></tr>
                                        <tr><td class="label-cell">Ditandatangani Oleh</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $sjSignoff->displayName() }}</strong></td></tr>
                                        @if($sjSignoff->employee_no)<tr><td class="label-cell">No. Karyawan</td><td class="colon-cell">:</td><td class="value-cell">{{ $sjSignoff->employee_no }}</td></tr>@endif
                                        <tr><td class="label-cell">Tanggal &amp; Waktu</td><td class="colon-cell">:</td><td class="value-cell">{{ $sjSignoff->signed_at ? $sjSignoff->signed_at->format('d F Y, H:i:s') : '-' }} WIB</td></tr>
                                        <tr><td class="label-cell">Status</td><td class="colon-cell">:</td><td class="value-cell"><span class="label label-success badge-custom"><i class="fa fa-check"></i> Approved</span></td></tr>
                                        @if($sjSignoff->note)<tr><td class="label-cell">Catatan</td><td class="colon-cell">:</td><td class="value-cell">{{ $sjSignoff->note }}</td></tr>@endif
                                        @if($sjSignoff->photo)
                                        <tr>
                                            <td class="label-cell">Foto {{ $sjRoleLabel }}</td>
                                            <td class="colon-cell">:</td>
                                            <td class="value-cell">
                                                <img src="{{ asset('storage/' . $sjSignoff->photo) }}" alt="Foto {{ $sjRoleLabel }}" class="doc-photo-img">
                                            </td>
                                        </tr>
                                        @endif
                                    </table>

                                    <div class="doc-footer-note">
                                        Tanda tangan digital ini tercatat dalam sistem pada {{ $sjSignoff->updated_at->format('d F Y, H:i:s') }} WIB
                                    </div>
                                    <div style="text-align:right;margin-top:10px;">
                                        <a href="{{ route('verification.print', $sjSignoff->verification_code) }}" target="_blank" class="btn btn-default btn-sm">
                                            <i class="fa fa-print"></i> Print PDF
                                        </a>
                                    </div>
                                </div>

                            @elseif($isValid && $type === 'stability' && $stabilitySignoff)
                                @php
                                    $stRoleLabel = ['prepared' => 'Disusun Oleh', 'reviewed' => 'Diperiksa Oleh', 'acknowledged' => 'Diketahui Oleh'][$stabilitySignoff->role] ?? $stabilitySignoff->role;
                                    $stHeader = $stabilitySignoff->header;
                                @endphp
                                <div class="document-wrap">
                                    <div class="doc-header">
                                        <div class="doc-logo">
                                            <img src="/assets/logo.png" alt="Logo">
                                        </div>
                                        <div class="doc-left">
                                            <p class="company-name">Lunaray Beauty Factory</p>
                                            <p class="company-addr">Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217</p>
                                            <p class="company-telp">Telp. 0822-8959-4567 / (022) 86691991</p>
                                            <p class="company-url">www.lunaray.id</p>
                                        </div>
                                        <div class="doc-right">
                                            <p class="doc-title-main">VERIFIKASI DATA UJI STABILITAS</p>
                                        </div>
                                    </div>
                                    <hr class="doc-divider">

                                    <div class="doc-ref-code">Kode: <strong>{{ $stabilitySignoff->verification_code }}</strong></div>

                                    <table class="doc-table">
                                        <tr><td class="label-cell">No. Data</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $stHeader->data_no ?? '-' }}</strong></td></tr>
                                        <tr><td class="label-cell">No. Formulasi</td><td class="colon-cell">:</td><td class="value-cell">{{ $stHeader->formula->formula_no ?? '-' }}</td></tr>
                                        <tr><td class="label-cell">Nama Produk</td><td class="colon-cell">:</td><td class="value-cell">{{ $stHeader->formula->product_name ?? '-' }}</td></tr>
                                        <tr><td class="label-cell">Role</td><td class="colon-cell">:</td><td class="value-cell"><span class="label label-info badge-custom">{{ $stRoleLabel }}</span></td></tr>
                                        <tr><td class="label-cell">Ditandatangani Oleh</td><td class="colon-cell">:</td><td class="value-cell"><strong>{{ $stabilitySignoff->displayName() }}</strong></td></tr>
                                        @if($stabilitySignoff->title)<tr><td class="label-cell">Jabatan</td><td class="colon-cell">:</td><td class="value-cell">{{ $stabilitySignoff->title }}</td></tr>@endif
                                        <tr><td class="label-cell">Tanggal &amp; Waktu</td><td class="colon-cell">:</td><td class="value-cell">{{ $stabilitySignoff->signed_at ? $stabilitySignoff->signed_at->format('d F Y, H:i:s') : '-' }} WIB</td></tr>
                                        <tr><td class="label-cell">Status</td><td class="colon-cell">:</td><td class="value-cell"><span class="label label-success badge-custom"><i class="fa fa-check"></i> Approved</span></td></tr>
                                        @if($stabilitySignoff->note)<tr><td class="label-cell">Catatan</td><td class="colon-cell">:</td><td class="value-cell">{{ $stabilitySignoff->note }}</td></tr>@endif
                                    </table>

                                    <div class="doc-footer-note">
                                        Tanda tangan digital ini tercatat dalam sistem pada {{ $stabilitySignoff->updated_at->format('d F Y, H:i:s') }} WIB
                                    </div>
                                    <div style="text-align:right;margin-top:10px;">
                                        <a href="{{ route('verification.print', $stabilitySignoff->verification_code) }}" target="_blank" class="btn btn-default btn-sm">
                                            <i class="fa fa-print"></i> Print PDF
                                        </a>
                                    </div>
                                </div>

                            @else
                                <div class="document-wrap">
                                    <div class="doc-invalid">
                                        <div class="invalid-icon"><i class="fa fa-times-circle"></i></div>
                                        <h3>Tanda Tangan Tidak Valid</h3>
                                        <p>Kode verifikasi tidak ditemukan dalam sistem kami</p>
                                        <div class="invalid-detail">
                                            <p><i class="fa fa-exclamation-triangle"></i> <strong>Kode:</strong> <code>{{ $verificationCode }}</code> tidak terdaftar.</p>
                                            <hr>
                                            <p><strong>Kemungkinan penyebab:</strong></p>
                                            <ul style="margin-left:20px;margin-bottom:0;">
                                                <li>Kode verifikasi salah atau tidak lengkap</li>
                                                <li>Tanda tangan telah dibatalkan atau dihapus</li>
                                                <li>Dokumen tidak valid atau belum terdaftar</li>
                                                <li>Kesalahan dalam proses scanning QR Code</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="footer">
        <div class="container">
            <div class="footer-content">
                <p><i class="fa fa-lock"></i> <strong>Sistem Verifikasi Tanda Tangan Digital</strong></p>
                <p>&copy; {{ date('Y') }} PT Lunaray Beauty Factory. All Rights Reserved.</p>
                <p style="font-size: 12px; margin-top: 10px;">
                    Sistem ini digunakan untuk memverifikasi keaslian tanda tangan digital pada dokumen resmi perusahaan
                </p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
</body>
</html>
