<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sudah Ditandatangani</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
</head>
<body style="background:#f4f6f9;">
<div style="max-width:500px; margin:80px auto; background:#fff; border-radius:8px; padding:40px; text-align:center; box-shadow:0 2px 12px rgba(0,0,0,0.1);">
    <i class="fa fa-info-circle" style="font-size:60px; color:#3498db;"></i>
    <h3 style="margin-top:20px;">Dokumen Sudah Diproses</h3>
    <p class="text-muted">PO <strong>{{ $po->po_number }}</strong> sudah {{ $signoff->sign_status === 'approved' ? 'ditandatangani' : 'ditolak' }} sebelumnya.</p>
    @if($signoff->sign_status === 'approved')
        <p><strong>Kode Verifikasi:</strong><br><code>{{ $signoff->verification_code }}</code></p>
    @endif
</div>
</body>
</html>
