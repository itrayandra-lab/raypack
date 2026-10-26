<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $box->box_code }} - Verifikasi Dus Produk Jadi</title>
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

        .footer { background: #f8f9fa; padding: 30px 0; margin-top: 60px; border-top: 1px solid #dee2e6; }
        .footer-content { text-align: center; color: #6c757d; }
        .footer-content p { margin: 5px 0; }

        @media print {
            .header-bar, .footer { display: none; }
            .document-wrap { box-shadow: none; padding: 30px; }
        }
        @media (max-width: 768px) {
            .header-content { flex-direction: column; text-align: center; }
            .header-logo { flex-direction: column; gap: 10px; }
            .page-title h1 { font-size: 24px; }
            .document-wrap { width: 100%; min-height: auto; padding: 25px 18px; }
            .doc-header { flex-wrap: wrap; }
            .doc-header .doc-right { width: 100%; text-align: left; margin-top: 8px; }
            .doc-table td.label-cell { width: 110px; }
        }
    </style>
</head>
<body>
@php
    $statusQcMap = [
        'check_qc'  => ['label' => 'Menunggu Verifikasi',  'class' => 'label-warning', 'icon' => 'fa-clock-o'],
        'qc_pass'   => ['label' => 'Terverifikasi QC',     'class' => 'label-success', 'icon' => 'fa-check-circle'],
        'qc_fail'   => ['label' => 'Ditolak',              'class' => 'label-danger',  'icon' => 'fa-times-circle'],
        'karantina' => ['label' => 'Ditahan / Karantina',  'class' => 'label-info',    'icon' => 'fa-exclamation-triangle'],
    ];
    $statusGudangMap = [
        'draft'       => ['label' => 'Menunggu Pengiriman', 'class' => 'label-default', 'icon' => 'fa-file-o'],
        'dikirim'     => ['label' => 'Dikirim',             'class' => 'label-primary', 'icon' => 'fa-truck'],
        'diterima'    => ['label' => 'Diterima Gudang',     'class' => 'label-success', 'icon' => 'fa-check-square-o'],
        'dikeluarkan' => ['label' => 'Dikeluarkan',         'class' => 'label-danger',  'icon' => 'fa-sign-out'],
    ];
    $sql = $statusQcMap[$box->qc_status] ?? ['label' => 'Menunggu Verifikasi', 'class' => 'label-warning', 'icon' => 'fa-clock-o'];
    $sgl = $statusGudangMap[$box->warehouse_status] ?? ['label' => '-', 'class' => 'label-default', 'icon' => 'fa-question'];

    $pi = $box->productionItem;
    $prod = $pi?->production ?? null;
    $product = $prod?->product ?? null;
    $brand = $product?->brand ?? null;
    $uom = $prod?->uom ?? null;
    $netto = $prod?->netto ?? 0;
    $nettoFmt = $netto ? ((float)$netto == (int)$netto ? number_format((float)$netto, 0, ',', '.') : rtrim(rtrim(number_format((float)$netto, 3, ',', '.'), '0'), ',')) : null;
    $expDate = $pi?->expired_date ?? null;
    $expStr = $expDate ? date('my', strtotime($expDate)) : '-';
    $productLabel = trim(($brand->brand_name ?? '') . ' ' . ($product->name ?? $box->product_name));
@endphp

<div class="header-bar">
    <div class="container">
        <div class="header-content">
            <div class="header-logo">
                <img src="/assets/logo.png" alt="PT Lunaray Beauty Factory">
                <div>
                    <p class="header-title">PT Lunaray Beauty Factory</p>
                    <p class="header-subtitle">Sistem Verifikasi QR Code Produk Jadi</p>
                </div>
            </div>
            <div>
                <i class="fa fa-cube" style="font-size: 32px;"></i>
            </div>
        </div>
    </div>
</div>

<div class="main-content">
    <div class="container">
        <div class="page-title">
            <h1><i class="fa fa-certificate"></i> Verifikasi Dus Produk Jadi</h1>
            <p>Sistem verifikasi resmi untuk memvalidasi keaslian QR Code pada label dus produk jadi</p>
        </div>

        <div class="row">
            <div class="col-md-8 col-md-offset-2">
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
                            <p class="doc-title-main">DETAIL PRODUK</p>
                            <p class="doc-sub">Informasi Dus Produk Jadi</p>
                        </div>
                    </div>
                    <hr class="doc-divider">

                    <div class="doc-ref-code">Kode: <strong>{{ $box->uuid }}</strong></div>

                    <table class="doc-table">
                        <tr>
                            <td class="label-cell">ID Dus</td>
                            <td class="colon-cell">:</td>
                            <td class="value-cell"><strong>{{ $box->box_code }}</strong></td>
                        </tr>
                        <tr>
                            <td class="label-cell">No. Dus</td>
                            <td class="colon-cell">:</td>
                            <td class="value-cell"><strong>{{ $box->box_number }}</strong></td>
                        </tr>
                        <tr>
                            <td class="label-cell">Produk</td>
                            <td class="colon-cell">:</td>
                            <td class="value-cell"><strong>{{ $productLabel }}</strong></td>
                        </tr>
                        @if($nettoFmt)
                        <tr>
                            <td class="label-cell">Berat Bersih</td>
                            <td class="colon-cell">:</td>
                            <td class="value-cell">{{ $nettoFmt }} {{ $uom->symbol ?? 'gr' }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td class="label-cell">Qty / Dus</td>
                            <td class="colon-cell">:</td>
                            <td class="value-cell">{{ number_format((float)$box->total_units, 0, ',', '.') }} pcs</td>
                        </tr>
                        <tr>
                            <td class="label-cell">Packaging</td>
                            <td class="colon-cell">:</td>
                            <td class="value-cell">
                                @if($box->packaging_type === 'inner_box')
                                <span class="label label-info badge-custom">Inner Box</span>
                                @else
                                <span class="label label-default badge-custom">Direct</span>
                                @endif
                                <span class="text-muted" style="font-size:10px;margin-left:6px;">{{ $box->packaging_summary }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="label-cell">No. Batch</td>
                            <td class="colon-cell">:</td>
                            <td class="value-cell">{{ $box->batch_number }}</td>
                        </tr>
                        <tr>
                            <td class="label-cell">Expired</td>
                            <td class="colon-cell">:</td>
                            <td class="value-cell">{{ $expStr }}</td>
                        </tr>
                        <tr>
                            <td class="label-cell">Status Verifikasi</td>
                            <td class="colon-cell">:</td>
                            <td class="value-cell"><span class="label {{ $sql['class'] }} badge-custom"><i class="fa {{ $sql['icon'] }}"></i> {{ $sql['label'] }}</span></td>
                        </tr>
                        <tr>
                            <td class="label-cell">Status Pengiriman</td>
                            <td class="colon-cell">:</td>
                            <td class="value-cell"><span class="label {{ $sgl['class'] }} badge-custom"><i class="fa {{ $sgl['icon'] }}"></i> {{ $sgl['label'] }}</span></td>
                        </tr>
                        <tr>
                            <td class="label-cell">Pembaruan Terakhir</td>
                            <td class="colon-cell">:</td>
                            <td class="value-cell">{{ $box->updated_at ? $box->updated_at->format('d F Y, H:i') : '-' }} WIB</td>
                        </tr>
                    </table>

                    {{-- Catatan internal (QC/gudang/petugas) sengaja tidak ditampilkan ke publik. --}}

                    <div class="doc-footer-note">
                        Halaman ini dihasilkan otomatis dari scan QR Code pada label dus &mdash; data terakhir diperbarui {{ $box->updated_at ? $box->updated_at->format('d F Y, H:i:s') : '-' }} WIB
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="footer">
    <div class="container">
        <div class="footer-content">
            <p><i class="fa fa-shield"></i> <strong>Sistem Verifikasi QR Code Produk Jadi</strong></p>
            <p>&copy; {{ date('Y') }} PT Lunaray Beauty Factory. All Rights Reserved.</p>
            <p style="font-size: 12px; margin-top: 10px;">
                Halaman ini digunakan untuk memverifikasi keaslian QR Code pada label dus produk jadi
            </p>
        </div>
    </div>
</div>
</body>
</html>
