<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Sudah Lunas - {{ $invoice->invoice_no }}</title>

    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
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
        .header-content { display: flex; align-items: center; justify-content: space-between; }
        .header-logo { display: flex; align-items: center; gap: 15px; }
        .header-logo img { height: 50px; }
        .header-title { font-size: 18px; font-weight: 600; margin: 0; }
        .header-subtitle { font-size: 12px; opacity: 0.9; margin: 0; }
        .main-content { padding: 80px 0; }
        .done-card {
            background: #f8f9fa;
            padding: 50px 40px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            text-align: center;
        }
        .done-card i { font-size: 72px; color: #28a745; }
        .done-card h2 { margin: 20px 0 10px; color: #2c3e50; font-size: 28px; }
        .done-card p { color: #6c757d; font-size: 15px; }
        .footer {
            background: #f8f9fa;
            padding: 30px 0;
            margin-top: 60px;
            border-top: 1px solid #dee2e6;
        }
        .footer-content { text-align: center; color: #6c757d; }
        .footer-content p { margin: 5px 0; }
        @media (max-width: 768px) {
            .header-content { flex-direction: column; text-align: center; }
            .header-logo { flex-direction: column; gap: 10px; }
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
                        <p class="header-subtitle">Sistem Upload Bukti Pembayaran Invoice</p>
                    </div>
                </div>
                <div>
                    <i class="fa fa-upload" style="font-size: 32px;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="container">
            <div class="row">
                <div class="col-md-6 col-md-offset-3">
                    <div class="done-card">
                        <i class="fa fa-check-circle"></i>
                        <h2>Invoice Sudah Lunas</h2>
                        <p>Invoice <strong>{{ $invoice->invoice_no }}</strong> sudah berstatus lunas.<br>Tidak ada pembayaran yang perlu dilakukan.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="footer">
        <div class="container">
            <div class="footer-content">
                <p><i class="fa fa-lock"></i> <strong>Sistem Upload Bukti Pembayaran</strong></p>
                <p>&copy; {{ date('Y') }} PT Lunaray Beauty Factory. All Rights Reserved.</p>
                <p style="font-size: 12px; margin-top: 10px;">
                    Sistem ini digunakan untuk pengiriman bukti pembayaran invoice secara digital
                </p>
            </div>
        </div>
    </div>

</body>
</html>
