<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Konfirmasi Driver - {{ $delivery->sj_no }}</title>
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
        .items-table { width: 100%; background: white; }
        .items-table th { background: #1a5276; color: white; padding: 10px; border: 1px solid #dee2e6; }
        .items-table td { padding: 10px; border: 1px solid #dee2e6; }
        #photo-preview { max-width: 100%; max-height: 220px; border-radius: 6px; border: 1px solid #ddd; display: none; margin-top: 10px; }
        .footer { text-align: center; color: #888; padding: 20px; font-size: 12px; }
    </style>
</head>
<body>

<div class="header-bar">
    <div class="container">
        <p class="header-title"><i class="fa fa-truck"></i> Konfirmasi Driver — {{ $delivery->sj_no }}</p>
        <p class="header-subtitle">Lunaray Beauty Factory — Barang akan dikirim</p>
    </div>
</div>

<div class="container main-content">
    <div class="card">
        <h4 style="margin-top:0;">Barang yang Akan Dikirim</h4>
        <table class="info-table">
            <tr><th>No. Surat Jalan</th><td><strong>{{ $delivery->sj_no }}</strong></td></tr>
            <tr><th>Tanggal</th><td>{{ $delivery->delivery_date ? $delivery->delivery_date->format('d F Y') : '-' }}</td></tr>
            <tr><th>Tujuan</th><td>{{ $delivery->customer ? $delivery->customer->full_name : '-' }}<br><small class="text-muted">{{ $delivery->delivery_address ?: '' }}</small></td></tr>
        </table>

        <h4 style="margin-top:20px;">Daftar Barang</h4>
        <div style="overflow-x:auto;">
        <table class="items-table">
            <thead>
                <tr><th>No</th><th>Nama Barang</th><th style="text-align:right;">Qty</th><th>Satuan</th><th>No. Batch</th></tr>
            </thead>
            <tbody>
                @forelse($delivery->items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item->nama_produk }}</td>
                    <td style="text-align:right;">{{ rtrim(rtrim(number_format((float) $item->qty, 3, ',', '.'), '0'), ',') }}</td>
                    <td>{{ $item->uom ? ($item->uom->symbol ?: $item->uom->name) : '-' }}</td>
                    <td>{{ $item->batch_no ?: '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted">Tidak ada item.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>

    {{-- Status approved langsung diarahkan ke /verify oleh controller --}}

    <div class="card">
        <h4 style="margin-top:0;">Konfirmasi Penerimaan Barang</h4>
        <p class="text-muted">Pastikan barang di atas sudah diterima lengkap, lalu isi nama dan kirim.</p>
        <form id="driver-form" enctype="multipart/form-data">
            <div class="form-group">
                <label>Nama Driver <span class="text-danger">*</span></label>
                <input type="text" class="form-control input-lg" id="driver_name" name="driver_name" placeholder="Nama jelas driver" required>
            </div>
            <div class="form-group">
                <label>Foto (opsional)</label>
                <input type="file" class="form-control" id="driver_photo" name="photo" accept="image/jpeg,image/jpg,image/png">
                <small class="text-muted">Foto barang / diri sebagai bukti (maks 2MB).</small>
                <img id="photo-preview" alt="Pratinjau foto">
            </div>
            <button type="submit" class="btn btn-success btn-lg btn-block" id="btn-submit">
                <i class="fa fa-check"></i> Saya Sudah Menerima Barang Untuk Dikirim
            </button>
        </form>
        <div id="sign-result" style="margin-top:15px;"></div>
    </div>
</div>

<div class="footer">Lunaray Beauty Factory &copy; {{ date('Y') }}</div>

<script>
(function () {
    var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var postUrl = @json(route('public.surat-jalan.driver-sign', $signoff->verification_code));

    var photoInput = document.getElementById('driver_photo');
    if (photoInput) {
        photoInput.addEventListener('change', function () {
            var f = this.files[0];
            var prev = document.getElementById('photo-preview');
            if (f) {
                prev.src = URL.createObjectURL(f);
                prev.style.display = 'block';
            } else {
                prev.style.display = 'none';
            }
        });
    }

    var form = document.getElementById('driver-form');
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var btn = document.getElementById('btn-submit');
            btn.disabled = true;
            var fd = new FormData(form);
            fetch(postUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: fd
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
