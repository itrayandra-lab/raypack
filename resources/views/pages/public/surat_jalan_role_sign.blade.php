<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tanda Tangan {{ strtoupper($role) }} - {{ $delivery->sj_no }}</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', Tahoma, sans-serif; color: #333; min-height: 100vh; }
        .header-bar { background: #1a5276; color: white; padding: 15px 0; }
        .header-title { font-size: 18px; font-weight: 600; margin: 0; }
        .header-subtitle { font-size: 12px; opacity: .9; margin: 0; }
        .main-content { padding: 30px 0; }
        .card { background: white; padding: 25px; border-radius: 8px; border: 1px solid #dee2e6; margin-bottom: 20px; }
        .info-table { width: 100%; background: white; }
        .info-table th { width: 35%; background: #f8f9fa; padding: 10px 15px; color: #1a5276; border: 1px solid #dee2e6; }
        .info-table td { padding: 10px 15px; border: 1px solid #dee2e6; }
        .footer { text-align: center; color: #888; padding: 20px; font-size: 12px; }
    </style>
</head>
<body>

<div class="header-bar">
    <div class="container">
        <p class="header-title"><i class="fa fa-check-square-o"></i> Tanda Tangan {{ strtoupper($role) }} — {{ $delivery->sj_no }}</p>
        <p class="header-subtitle">Lunaray Beauty Factory — Verifikasi Surat Jalan</p>
    </div>
</div>

<div class="container main-content">
    <div class="card">
        <h4 style="margin-top:0;">Surat Jalan</h4>
        <table class="info-table">
            <tr><th>No. Surat Jalan</th><td><strong>{{ $delivery->sj_no }}</strong></td></tr>
            <tr><th>Tanggal</th><td>{{ $delivery->delivery_date ? $delivery->delivery_date->format('d F Y') : '-' }}</td></tr>
            <tr><th>Customer</th><td>{{ $delivery->customer ? $delivery->customer->full_name : '-' }}</td></tr>
            <tr><th>Alamat Pengiriman</th><td>{{ $delivery->delivery_address ?: '-' }}</td></tr>
            <tr><th>Jumlah Item</th><td>{{ $delivery->items->count() }} item</td></tr>
        </table>
    </div>

    {{-- Status approved langsung diarahkan ke /verify oleh controller --}}

    <div class="card">
        <h4 style="margin-top:0;">Tanda Tangan Sebagai {{ strtoupper($role) }}</h4>
        <p class="text-muted">
            Nama dan No. Karyawan harus cocok dengan database karyawan.
            Boleh siapa saja yang ditunjuk (tidak harus ber-jabatan {{ strtoupper($role) }}).
        </p>
        <form id="role-form">
            <div class="form-group">
                <label>Nama Lengkap (sesuai database karyawan) <span class="text-danger">*</span></label>
                <input type="text" class="form-control input-lg" id="emp_name" placeholder="Contoh: Budi Santoso" required>
            </div>
            <div class="form-group">
                <label>NIK Karyawan (lihat di menu Employees) <span class="text-danger">*</span></label>
                <input type="text" class="form-control input-lg" id="emp_no" placeholder="NIK karyawan" required>
            </div>
            <button type="submit" class="btn btn-success btn-lg btn-block" id="btn-submit">
                <i class="fa fa-check"></i> Tanda Tangani Sebagai {{ strtoupper($role) }}
            </button>
        </form>
        <div id="sign-result" style="margin-top:15px;"></div>
    </div>
</div>

<div class="footer">Lunaray Beauty Factory &copy; {{ date('Y') }}</div>

<script>
(function () {
    var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var postUrl = @json(route('public.surat-jalan.role-sign-submit', ['role' => $role, 'code' => $signoff->verification_code]));

    var form = document.getElementById('role-form');
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var btn = document.getElementById('btn-submit');
            btn.disabled = true;
            fetch(postUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({
                    name: document.getElementById('emp_name').value,
                    employee_no: document.getElementById('emp_no').value
                })
            }).then(function (r) { return r.json(); })
              .then(function (res) {
                  if (res.success && res.verify_url) {
                      window.location.href = res.verify_url;
                      return;
                  }
                  document.getElementById('sign-result').innerHTML =
                      '<div class="alert alert-' + (res.success ? 'success' : 'danger') + '">' + res.message + '</div>';
                  btn.disabled = false;
              })
              .catch(function () {
                  document.getElementById('sign-result').innerHTML = '<div class="alert alert-danger">Gagal mengirim. Coba lagi.</div>';
                  btn.disabled = false;
              });
        });
    }
})();
</script>
</body>
</html>
