<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Link Tidak Valid - PT Lunaray Beauty Factory</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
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
            gap: 15px;
            padding: 0 24px;
        }
        .header-logo img { height: 46px; }
        .header-title { font-size: 17px; font-weight: 600; margin: 0; }
        .header-subtitle { font-size: 12px; opacity: 0.85; margin: 0; }

        .main-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 16px;
        }
        .card-box {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
            max-width: 520px;
            width: 100%;
            padding: 48px 40px;
            text-align: center;
        }
        .icon-wrap {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #fff3cd;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }
        .icon-wrap i { font-size: 36px; color: #e67e22; }
        h2 {
            font-size: 22px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 12px;
        }
        .desc {
            font-size: 15px;
            color: #555;
            line-height: 1.7;
            margin-bottom: 28px;
        }
        .approval-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 28px;
            text-align: left;
            font-size: 14px;
        }
        .approval-info .label-text { color: #888; font-size: 12px; margin-bottom: 2px; }
        .approval-info .value-text { font-weight: 600; color: #2c3e50; }
        .contact-box {
            background: #eaf4fb;
            border-left: 4px solid #3498db;
            border-radius: 6px;
            padding: 14px 18px;
            text-align: left;
            font-size: 14px;
            color: #2c3e50;
        }
        .contact-box i { color: #3498db; margin-right: 6px; }
        .footer-bar {
            background: #2c3e50;
            color: rgba(255,255,255,0.6);
            text-align: center;
            padding: 14px;
            font-size: 12px;
        }
    </style>
</head>
<body>

<div class="header-bar">
    <div class="header-content">
        <div class="header-logo">
            <img src="{{ asset('assets/logo.png') }}" alt="Logo" onerror="this.style.display='none'">
        </div>
        <div>
            <p class="header-title">PT Lunaray Beauty Factory</p>
            <p class="header-subtitle">Product Approval System</p>
        </div>
    </div>
</div>

<div class="main-content">
    <div class="card-box">
        <div class="icon-wrap">
            <i class="fa fa-exclamation-triangle"></i>
        </div>

        <h2>Link Tidak Dapat Digunakan</h2>

        <p class="desc">
            Maaf, link persetujuan ini sudah <strong>tidak valid</strong> atau <strong>telah kedaluwarsa</strong>.<br>
            Kemungkinan dokumen ini sudah ditandatangani sebelumnya, atau link yang Anda gunakan sudah tidak aktif.
        </p>

        @if(isset($approval))
        <div class="approval-info">
            <div class="label-text">Nomor Approval</div>
            <div class="value-text">{{ $approval->approval_no }}</div>
            @if($approval->formula)
            <div class="label-text" style="margin-top:10px;">Produk</div>
            <div class="value-text">{{ $approval->formula->product_name ?? '-' }}</div>
            @endif
        </div>
        @endif

        <div class="contact-box">
            <i class="fa fa-headphones"></i>
            <strong>Butuh bantuan?</strong><br>
            Silakan hubungi tim <em>Customer Service</em> kami untuk mendapatkan link baru atau informasi lebih lanjut mengenai status persetujuan Anda.
        </div>
    </div>
</div>

<div class="footer-bar">
    &copy; {{ date('Y') }} PT Lunaray Beauty Factory &mdash; Product Approval System
</div>

</body>
</html>
