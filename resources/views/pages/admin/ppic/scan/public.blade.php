<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $box->id_dus }} - Informasi Box</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f7fa;
            color: #1a1a2e;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08), 0 1px 4px rgba(0,0,0,0.04);
            width: 100%;
            max-width: 420px;
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #2c3e50 0%, #1a2530 100%);
            color: #fff;
            padding: 24px;
            text-align: center;
            position: relative;
        }
        .header::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .header-icon {
            width: 64px;
            height: 64px;
            background: rgba(255,255,255,0.15);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 28px;
        }
        .header h1 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .header .id-dus {
            font-size: 13px;
            opacity: 0.8;
            font-family: 'SF Mono', 'Monaco', monospace;
            background: rgba(255,255,255,0.1);
            padding: 4px 12px;
            border-radius: 20px;
            display: inline-block;
        }
        .content { padding: 24px; }
        .info-grid {
            display: grid;
            grid-template-columns: 110px 1fr;
            gap: 14px 16px;
            margin-bottom: 20px;
        }
        .info-label {
            font-size: 12px;
            color: #6b7280;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .info-value {
            font-size: 14px;
            font-weight: 500;
            color: #1a1a2e;
        }
        .status-row { display: flex; gap: 10px; flex-wrap: wrap; }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .badge i { font-size: 10px; }
        .badge-qc-check { background: #fff3cd; color: #856404; }
        .badge-qc-pass { background: #d4edda; color: #155724; }
        .badge-qc-fail { background: #f8d7da; color: #721c24; }
        .badge-karantina { background: #d1ecf1; color: #0c5460; }
        .badge-draft { background: #e2e3e5; color: #383d41; }
        .badge-dikirim { background: #cce5ff; color: #004085; }
        .badge-diterima { background: #d4edda; color: #155724; }
        .badge-dikeluarkan { background: #f8d7da; color: #721c24; }
        .divider {
            height: 1px;
            background: #e9ecef;
            margin: 20px 0;
        }
        .keterangan {
            font-size: 13px;
            color: #495057;
            background: #f8f9fa;
            padding: 14px;
            border-radius: 8px;
            border-left: 3px solid #2c3e50;
            white-space: pre-wrap;
        }
        .login-prompt {
            text-align: center;
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
        }
        .footer-note {
            text-align: center;
            font-size: 11px;
            color: #9ca3af;
            margin-top: 16px;
        }
    </style>
</head>
<body>
@php
    $statusQcMap = [
        'check_qc'  => ['label' => 'Menunggu Verifikasi', 'class' => 'badge-qc-check', 'icon' => 'fa-clock'],
        'qc_pass'   => ['label' => 'Terverifikasi QC',    'class' => 'badge-qc-pass',  'icon' => 'fa-check-circle'],
        'qc_fail'   => ['label' => 'Ditolak',             'class' => 'badge-qc-fail',  'icon' => 'fa-times-circle'],
        'karantina' => ['label' => 'Ditahan / Karantina', 'class' => 'badge-karantina','icon' => 'fa-triangle-exclamation'],
    ];
    $statusGudangMap = [
        'draft'       => ['label' => 'Menunggu Pengiriman', 'class' => 'badge-draft',       'icon' => 'fa-file-circle'],
        'dikirim'     => ['label' => 'Dikirim',             'class' => 'badge-dikirim',     'icon' => 'fa-truck'],
        'diterima'    => ['label' => 'Diterima Gudang',     'class' => 'badge-diterima',    'icon' => 'fa-box-check'],
        'dikeluarkan' => ['label' => 'Dikeluarkan',         'class' => 'badge-dikeluarkan', 'icon' => 'fa-sign-out'],
    ];
    $sql = $statusQcMap[$box->status_qc] ?? ['label' => 'Menunggu Verifikasi', 'class' => 'badge-qc-check', 'icon' => 'fa-clock'];
    $sgl = $statusGudangMap[$box->status_gudang] ?? ['label' => '-', 'class' => 'badge-draft', 'icon' => 'fa-question'];
@endphp
<div class="card">
    <div class="header">
        <div class="header-icon"><i class="fa-solid fa-box-open"></i></div>
        <h1>Detail Produk</h1>
        <div class="id-dus">{{ $box->id_dus }}</div>
    </div>
    <div class="content">
        @php
            $pi = $box->productionItem;
            $prod = $pi?->production ?? null;
            $product = $prod?->product ?? null;
            $brand = $product?->brand ?? null;
            $uom = $prod?->uom ?? null;
            $netto = $prod?->netto ?? 0;
            $nettoFmt = $netto ? ((float)$netto == (int)$netto ? number_format((float)$netto, 0, ',', '.') : rtrim(rtrim(number_format((float)$netto, 3, ',', '.'), '0'), ',')) : null;
            $expDate = $pi?->expired_date ?? null;
            $expStr = $expDate ? date('my', strtotime($expDate)) : '-';
            $productLabel = trim(($brand->brand_name ?? '') . ' ' . ($product->name ?? $box->nama_produk));
        @endphp

        <div class="info-grid">
            <span class="info-label">No Dus</span>
            <span class="info-value">{{ $box->no_dus }}</span>

            <span class="info-label">Produk</span>
            <span class="info-value">{{ $productLabel }}</span>

            @if($nettoFmt)
            <span class="info-label">Berat Bersih</span>
            <span class="info-value">{{ $nettoFmt }} {{ $uom->symbol ?? 'gr' }}</span>
            @endif

            <span class="info-label">Qty / Dus</span>
            <span class="info-value">{{ number_format((float)$box->qty_dus, 0, ',', '.') }} pcs</span>

            <span class="info-label">No Batch</span>
            <span class="info-value">{{ $box->no_batch }}</span>

            <span class="info-label">Expired</span>
            <span class="info-value">{{ $expStr }}</span>

            <span class="info-label">ID Verifikasi</span>
            <span class="info-value" style="font-family:monospace;font-size:12px;">{{ $box->uuid }}</span>
        </div>

        <div class="divider"></div>

        <div class="status-row">
            <span class="badge {{ $sql['class'] }}"><i class="fa-solid {{ $sql['icon'] }}"></i> {{ $sql['label'] }}</span>
            <span class="badge {{ $sgl['class'] }}"><i class="fa-solid {{ $sgl['icon'] }}"></i> {{ $sgl['label'] }}</span>
        </div>

        <div class="divider"></div>

        {{-- Status live dari ERP (bukan salinan label). --}}
        <div style="font-size:12px;color:#6b7280;">
            <i class="fa-solid fa-rotate" style="margin-right:6px;"></i>
            Pembaruan terakhir: {{ $box->updated_at ? $box->updated_at->format('d/m/Y H:i') : '-' }}
        </div>

        {{-- Catatan internal (QC/gudang/petugas) sengaja tidak ditampilkan ke publik. --}}

        <div class="login-prompt">
            <a href="{{ route('login') }}" style="font-size:13px;color:#2c3e50;">Login ERP untuk tindakan gudang / QC</a>
        </div>

        <div class="footer-note">
            ERP Lunaray &copy; {{ date('Y') }}
        </div>
    </div>
</div>
</body>
</html>