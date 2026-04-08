<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Tanda Tangan Digital - PT Lunaray Beauty Factory</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: #ffffff;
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
        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header-logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .header-logo img {
            height: 50px;
        }
        .header-title {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
        }
        .header-subtitle {
            font-size: 12px;
            opacity: 0.9;
            margin: 0;
        }
        .main-content {
            padding: 40px 0;
        }
        .page-title {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e9ecef;
        }
        .page-title h1 {
            font-size: 32px;
            color: #2c3e50;
            margin-bottom: 10px;
            font-weight: 600;
        }
        .page-title p {
            font-size: 16px;
            color: #6c757d;
        }
        .search-section {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 40px;
            border: 1px solid #dee2e6;
        }
        .search-section h3 {
            font-size: 20px;
            margin-bottom: 20px;
            color: #2c3e50;
        }
        .search-box input {
            height: 50px;
            font-size: 15px;
            border: 2px solid #ced4da;
            border-radius: 4px;
        }
        .search-box input:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }
        .search-box button {
            height: 50px;
            font-size: 15px;
            font-weight: 600;
            border-radius: 4px;
            background: #3498db;
            border-color: #3498db;
        }
        .search-box button:hover {
            background: #2980b9;
            border-color: #2980b9;
        }
        .result-section {
            margin-top: 40px;
        }
        .result-card {
            border-radius: 8px;
            padding: 40px;
            border: 2px solid;
            margin-bottom: 30px;
        }
        .result-valid {
            background: #f8fff9;
            border-color: #28a745;
        }
        .result-invalid {
            background: #fff8f8;
            border-color: #dc3545;
        }
        .result-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }
        .result-icon {
            font-size: 72px;
            margin-bottom: 15px;
        }
        .result-valid .result-icon {
            color: #28a745;
        }
        .result-invalid .result-icon {
            color: #dc3545;
        }
        .result-title {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .result-valid .result-title {
            color: #28a745;
        }
        .result-invalid .result-title {
            color: #dc3545;
        }
        .result-subtitle {
            font-size: 16px;
            color: #6c757d;
        }
        .info-table {
            width: 100%;
            margin-bottom: 0;
            background: white;
            border-radius: 6px;
            overflow: hidden;
        }
        .info-table th {
            width: 35%;
            background: #f8f9fa;
            padding: 15px;
            font-weight: 600;
            color: #2c3e50;
            border: 1px solid #dee2e6;
            vertical-align: middle;
        }
        .info-table td {
            padding: 15px;
            border: 1px solid #dee2e6;
            vertical-align: middle;
        }
        .badge-custom {
            font-size: 13px;
            padding: 6px 12px;
            font-weight: 600;
            border-radius: 4px;
        }
        .alert-box {
            margin-top: 25px;
            padding: 20px;
            border-radius: 6px;
            border: 1px solid;
        }
        .alert-valid {
            background: white;
            border-color: #c3e6cb;
            color: #155724;
        }
        .alert-invalid {
            background: white;
            border-color: #f5c6cb;
            color: #721c24;
        }
        .footer {
            background: #f8f9fa;
            padding: 30px 0;
            margin-top: 60px;
            border-top: 1px solid #dee2e6;
        }
        .footer-content {
            text-align: center;
            color: #6c757d;
        }
        .footer-content p {
            margin: 5px 0;
        }
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }
            .header-logo {
                flex-direction: column;
                gap: 10px;
            }
            .page-title h1 {
                font-size: 24px;
            }
            .result-card {
                padding: 25px;
            }
            .result-icon {
                font-size: 56px;
            }
            .result-title {
                font-size: 22px;
            }
            .info-table th,
            .info-table td {
                padding: 12px;
                font-size: 14px;
            }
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
                                <div class="result-card result-valid">
                                    <div class="result-header">
                                        <div class="result-icon"><i class="fa fa-check-circle"></i></div>
                                        <h2 class="result-title">Tanda Tangan Valid & Terverifikasi</h2>
                                        <p class="result-subtitle">Kode verifikasi ini sah dan terdaftar dalam sistem kami</p>
                                    </div>
                                    <table class="table info-table">
                                        <tr><th><i class="fa fa-key"></i> Kode Verifikasi</th><td><code style="font-size:15px;font-weight:600;">{{ $signoff->verification_code }}</code></td></tr>
                                        <tr><th><i class="fa fa-file-text"></i> No. Dokumen</th><td><strong>{{ $signoff->productApproval->approval_no ?? '-' }}</strong></td></tr>
                                        <tr><th><i class="fa fa-folder"></i> Jenis Dokumen</th><td>Product Approval</td></tr>
                                        <tr><th><i class="fa fa-flask"></i> No. Formulasi</th><td>{{ $signoff->productApproval->formula->formula_no ?? '-' }}</td></tr>
                                        <tr><th><i class="fa fa-cube"></i> Nama Produk</th><td><strong>{{ $signoff->productApproval->formula->product_name ?? '-' }}</strong></td></tr>
                                        <tr>
                                            <th><i class="fa fa-user-circle"></i> Role</th>
                                            <td><span class="label label-info badge-custom">{{ ['rnd'=>'RnD','marketing'=>'Marketing','customer'=>'Customer'][$signoff->role] ?? $signoff->role }}</span></td>
                                        </tr>
                                        <tr>
                                            <th><i class="fa fa-user"></i> Ditandatangani Oleh</th>
                                            <td><strong style="font-size:16px;">{{ $signoff->role === 'customer' ? ($signoff->signed_name ?? '-') : ($signoff->signedBy->name ?? '-') }}</strong></td>
                                        </tr>
                                        <tr><th><i class="fa fa-clock-o"></i> Tanggal & Waktu</th><td>{{ $signoff->signed_at ? $signoff->signed_at->format('d F Y, H:i:s') : '-' }} WIB</td></tr>
                                        <tr><th><i class="fa fa-check-square"></i> Status</th><td><span class="label label-success badge-custom"><i class="fa fa-check"></i> Approved</span></td></tr>
                                        @if($signoff->note)<tr><th><i class="fa fa-comment"></i> Catatan</th><td>{{ $signoff->note }}</td></tr>@endif
                                    </table>
                                    <div class="alert-box alert-valid">
                                        <i class="fa fa-info-circle"></i> Tanda tangan digital ini tercatat dalam sistem pada <strong>{{ $signoff->created_at->format('d F Y, H:i:s') }} WIB</strong>
                                    </div>
                                </div>

                            @elseif($isValid && $type === 'purchase_order' && $poSignoff)
                                <div class="result-card result-valid">
                                    <div class="result-header">
                                        <div class="result-icon"><i class="fa fa-check-circle"></i></div>
                                        <h2 class="result-title">Tanda Tangan Valid & Terverifikasi</h2>
                                        <p class="result-subtitle">Kode verifikasi ini sah dan terdaftar dalam sistem kami</p>
                                    </div>
                                    <table class="table info-table">
                                        <tr><th><i class="fa fa-key"></i> Kode Verifikasi</th><td><code style="font-size:15px;font-weight:600;">{{ $poSignoff->verification_code }}</code></td></tr>
                                        <tr><th><i class="fa fa-file-text"></i> No. PO</th><td><strong>{{ $poSignoff->purchaseOrder->po_number ?? '-' }}</strong></td></tr>
                                        <tr><th><i class="fa fa-folder"></i> Jenis Dokumen</th><td>Purchase Order</td></tr>
                                        <tr><th><i class="fa fa-calendar"></i> Tanggal PO</th><td>{{ $poSignoff->purchaseOrder->po_date?->format('d F Y') ?? '-' }}</td></tr>
                                        <tr><th><i class="fa fa-building"></i> Customer</th><td>{{ trim(($poSignoff->purchaseOrder->customer?->greeting ? $poSignoff->purchaseOrder->customer->greeting . ' ' : '') . ($poSignoff->purchaseOrder->customer?->nama_customer ?? '-')) }}</td></tr>
                                        <tr><th><i class="fa fa-money"></i> Grand Total</th><td><strong>Rp. {{ number_format($poSignoff->purchaseOrder->grand_total, 0, ',', '.') }}</strong></td></tr>
                                        <tr>
                                            <th><i class="fa fa-user-circle"></i> Role</th>
                                            <td><span class="label label-info badge-custom">{{ ucfirst($poSignoff->role) }}</span></td>
                                        </tr>
                                        <tr>
                                            <th><i class="fa fa-user"></i> Ditandatangani Oleh</th>
                                            <td><strong style="font-size:16px;">{{ $poSignoff->role === 'customer' ? ($poSignoff->signed_name ?? '-') : ($poSignoff->signedBy->name ?? '-') }}</strong></td>
                                        </tr>
                                        <tr><th><i class="fa fa-clock-o"></i> Tanggal & Waktu</th><td>{{ $poSignoff->signed_at?->format('d F Y, H:i:s') }} WIB</td></tr>
                                        <tr><th><i class="fa fa-check-square"></i> Status</th><td><span class="label label-success badge-custom"><i class="fa fa-check"></i> Approved</span></td></tr>
                                        @if($poSignoff->note)<tr><th><i class="fa fa-comment"></i> Catatan</th><td>{{ $poSignoff->note }}</td></tr>@endif
                                    </table>
                                    <div class="alert-box alert-valid">
                                        <i class="fa fa-info-circle"></i> Tanda tangan digital ini tercatat dalam sistem pada <strong>{{ $poSignoff->created_at->format('d F Y, H:i:s') }} WIB</strong>
                                    </div>
                                </div>

                            @elseif($isValid && $type === 'invoice' && $invoice)
                                <div class="result-card result-valid">
                                    <div class="result-header">
                                        <div class="result-icon"><i class="fa fa-check-circle"></i></div>
                                        <h2 class="result-title">Tanda Tangan Invoice Valid</h2>
                                        <p class="result-subtitle">Invoice ini telah ditandatangani secara digital dan tercatat dalam sistem</p>
                                    </div>
                                    <table class="table info-table">
                                        <tr><th><i class="fa fa-key"></i> Kode Verifikasi</th><td><code style="font-size:15px;font-weight:600;">{{ $invoice->sign_token }}</code></td></tr>
                                        <tr><th><i class="fa fa-file-text"></i> No. Invoice</th><td><strong>{{ $invoice->invoice_no }}</strong></td></tr>
                                        <tr><th><i class="fa fa-folder"></i> Jenis Dokumen</th><td>Invoice {{ $invoice->type }}</td></tr>
                                        <tr><th><i class="fa fa-truck"></i> Supplier</th><td>{{ $invoice->po->supplier->supplier_name ?? '-' }}</td></tr>
                                        <tr><th><i class="fa fa-money"></i> Grand Total</th><td><strong class="text-primary">Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</strong></td></tr>
                                        <tr><th><i class="fa fa-user"></i> Ditandatangani Oleh</th><td><strong style="font-size:16px;">{{ $invoice->signed_by }}</strong></td></tr>
                                        <tr><th><i class="fa fa-clock-o"></i> Tanggal & Waktu</th><td>{{ $invoice->signed_at->format('d F Y, H:i:s') }} WIB</td></tr>
                                        <tr><th><i class="fa fa-check-square"></i> Status</th><td><span class="label label-success badge-custom"><i class="fa fa-check"></i> Ditandatangani</span></td></tr>
                                    </table>
                                    <div class="alert-box alert-valid">
                                        <i class="fa fa-info-circle"></i> Tanda tangan digital invoice ini tercatat dalam sistem pada <strong>{{ $invoice->signed_at->format('d F Y, H:i:s') }} WIB</strong>
                                    </div>
                                </div>

                            @else
                                <div class="result-card result-invalid">
                                    <div class="result-header">
                                        <div class="result-icon"><i class="fa fa-times-circle"></i></div>
                                        <h2 class="result-title">Tanda Tangan Tidak Valid</h2>
                                        <p class="result-subtitle">Kode verifikasi tidak ditemukan dalam sistem kami</p>
                                    </div>
                                    <div class="alert-box alert-invalid">
                                        <p style="margin-bottom:15px;"><i class="fa fa-exclamation-triangle"></i> <strong>Kode:</strong> <code>{{ $verificationCode }}</code> tidak terdaftar.</p>
                                        <hr style="border-color:#f5c6cb;margin:15px 0;">
                                        <p><strong>Kemungkinan penyebab:</strong></p>
                                        <ul style="margin-left:20px;margin-bottom:0;">
                                            <li>Kode verifikasi salah atau tidak lengkap</li>
                                            <li>Tanda tangan telah dibatalkan atau dihapus</li>
                                            <li>Dokumen tidak valid atau belum terdaftar</li>
                                            <li>Kesalahan dalam proses scanning QR Code</li>
                                        </ul>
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
