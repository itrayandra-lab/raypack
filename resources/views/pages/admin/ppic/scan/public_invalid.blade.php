<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Tidak Dapat Diverifikasi</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fa; color: #1a1a2e; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .card { background: #fff; border-radius: 16px; box-shadow: 0 4px 24px rgba(0,0,0,0.08); width: 100%; max-width: 420px; padding: 32px 24px; text-align: center; }
        .icon { width: 64px; height: 64px; background: #f8d7da; color: #721c24; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; font-size: 28px; }
        h1 { font-size: 17px; margin-bottom: 8px; }
        p { font-size: 13px; color: #6b7280; }
        code { display: inline-block; margin-top: 12px; font-size: 11px; background: #f3f4f6; padding: 4px 10px; border-radius: 12px; color: #374151; }
    </style>
</head>
<body>
<div class="card">
    <div class="icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
    <h1>Identitas QR tidak dapat diverifikasi</h1>
    <p>QR Code ini tidak terdaftar di ERP. Pastikan label asli dan coba pindai ulang dengan pencahayaan cukup.</p>
    <code>{{ $uuid }}</code>
</div>
</body>
</html>
