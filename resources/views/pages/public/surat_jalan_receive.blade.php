<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Terima Surat Jalan - {{ $delivery->sj_no }}</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', Tahoma, sans-serif; color: #333; min-height: 100vh; }
        .header-bar { background: #2c3e50; color: white; padding: 15px 0; }
        .header-title { font-size: 18px; font-weight: 600; margin: 0; }
        .header-subtitle { font-size: 12px; opacity: .9; margin: 0; }
        .main-content { padding: 30px 0; }
        .card { background: white; padding: 25px; border-radius: 8px; border: 1px solid #dee2e6; margin-bottom: 20px; }
        .info-table { width: 100%; background: white; }
        .info-table th { width: 35%; background: #f8f9fa; padding: 10px 15px; color: #2c3e50; border: 1px solid #dee2e6; }
        .info-table td { padding: 10px 15px; border: 1px solid #dee2e6; }
        .items-table { width: 100%; background: white; }
        .items-table th { background: #2c3e50; color: white; padding: 10px; border: 1px solid #dee2e6; }
        .items-table td { padding: 10px; border: 1px solid #dee2e6; }
        #sign-pad { border: 2px dashed #bbb; border-radius: 6px; width: 100%; height: 200px; touch-action: none; background: #fff; }
        .nav-tabs { margin-bottom: 15px; }
        .footer { text-align: center; color: #888; padding: 20px; font-size: 12px; }
    </style>
</head>
<body>

<div class="header-bar">
    <div class="container">
        <p class="header-title"><i class="fa fa-truck"></i> Surat Jalan {{ $delivery->sj_no }}</p>
        <p class="header-subtitle">Lunaray Beauty Factory — Konfirmasi Penerimaan Barang</p>
    </div>
</div>

<div class="container main-content">
    <div class="card">
        <h4 style="margin-top:0;">Informasi Pengiriman</h4>
        <table class="info-table">
            <tr><th>No. Surat Jalan</th><td><strong>{{ $delivery->sj_no }}</strong></td></tr>
            <tr><th>Tanggal</th><td>{{ $delivery->delivery_date ? $delivery->delivery_date->format('d F Y') : '-' }}</td></tr>
            <tr><th>Customer</th><td>{{ $delivery->customer ? $delivery->customer->full_name : '-' }}</td></tr>
            <tr><th>Alamat Pengiriman</th><td>{{ $delivery->delivery_address ?: '-' }}</td></tr>
            <tr><th>Pengirim (Admin)</th><td>{{ $delivery->sender ? $delivery->sender->name : '-' }}</td></tr>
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
        <h4 style="margin-top:0;">Tanda Tangan Penerimaan</h4>
        <ul class="nav nav-tabs">
            <li class="active"><a href="#tab-qr" data-toggle="tab"><i class="fa fa-qrcode"></i> Konfirmasi QR</a></li>
            <li><a href="#tab-wet" data-toggle="tab"><i class="fa fa-pencil"></i> Tanda Tangan Basah</a></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane active" id="tab-qr">
                <p class="text-muted">Cek fisik barang di atas, lalu konfirmasi penerimaan.</p>
                <div class="form-group">
                    <label>Nama Penerima <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="recv_name_qr" placeholder="Nama jelas penerima" value="{{ $delivery->receiver_name }}">
                </div>
                <button type="button" class="btn btn-success btn-lg btn-block" id="btn-confirm-qr">
                    <i class="fa fa-check"></i> Saya Sudah Menerima Barang Sesuai Surat Jalan
                </button>
            </div>
            <div class="tab-pane" id="tab-wet">
                <div class="form-group">
                    <label>Nama Penerima <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="recv_name_wet" placeholder="Nama jelas penerima" value="{{ $delivery->receiver_name }}">
                </div>
                <div class="form-group">
                    <label>Tanda tangan di bawah ini <span class="text-danger">*</span></label>
                    <canvas id="sign-pad"></canvas>
                    <button type="button" class="btn btn-default btn-sm" id="btn-clear-pad" style="margin-top:5px;">
                        <i class="fa fa-eraser"></i> Hapus
                    </button>
                </div>
                <button type="button" class="btn btn-success btn-lg btn-block" id="btn-confirm-wet">
                    <i class="fa fa-pencil"></i> Simpan Tanda Tangan
                </button>
            </div>
        </div>
        <div id="sign-result" style="margin-top:15px;"></div>
    </div>
</div>

<div class="footer">Lunaray Beauty Factory &copy; {{ date('Y') }}</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
<script>
(function () {
    var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var postUrl = @json(route('public.surat-jalan.sign', $signoff->verification_code));

    function doneBox(ok, msg, verifyUrl) {
        if (ok && verifyUrl) {
            window.location.href = verifyUrl;
            return;
        }
        document.getElementById('sign-result').innerHTML =
            '<div class="alert alert-' + (ok ? 'success' : 'danger') + '">' + msg + '</div>';
    }

    var btnQr = document.getElementById('btn-confirm-qr');
    if (btnQr) {
        btnQr.addEventListener('click', function () {
            var name = document.getElementById('recv_name_qr').value.trim();
            if (!name) { alert('Isi nama penerima terlebih dahulu.'); return; }
            btnQr.disabled = true;
            fetch(postUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({ receiver_name: name, method: 'qr' })
            }).then(function (r) { return r.json(); })
              .then(function (res) { doneBox(res.success, res.message, res.verify_url); btnQr.disabled = false; })
              .catch(function () { doneBox(false, 'Gagal mengirim. Coba lagi.'); btnQr.disabled = false; });
        });
    }

    // Canvas tanda tangan
    var canvas = document.getElementById('sign-pad');
    if (canvas) {
        var ctx = canvas.getContext('2d');
        var drawing = false, hasInk = false;
        function resizePad() {
            canvas.width = canvas.offsetWidth;
            canvas.height = 200;
            ctx.lineWidth = 2.5;
            ctx.lineCap = 'round';
            ctx.strokeStyle = '#111';
        }
        resizePad();
        window.addEventListener('resize', resizePad);
        function pos(e) {
            var r = canvas.getBoundingClientRect();
            var t = e.touches ? e.touches[0] : e;
            return { x: t.clientX - r.left, y: t.clientY - r.top };
        }
        function start(e) { e.preventDefault(); drawing = true; var p = pos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); }
        function move(e) { if (!drawing) return; e.preventDefault(); var p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); hasInk = true; }
        function end() { drawing = false; }
        canvas.addEventListener('mousedown', start);
        canvas.addEventListener('mousemove', move);
        canvas.addEventListener('mouseup', end);
        canvas.addEventListener('touchstart', start, { passive: false });
        canvas.addEventListener('touchmove', move, { passive: false });
        canvas.addEventListener('touchend', end);
        document.getElementById('btn-clear-pad').addEventListener('click', function () {
            ctx.clearRect(0, 0, canvas.width, canvas.height); hasInk = false;
        });
        document.getElementById('btn-confirm-wet').addEventListener('click', function () {
            var name = document.getElementById('recv_name_wet').value.trim();
            if (!name) { alert('Isi nama penerima terlebih dahulu.'); return; }
            if (!hasInk) { alert('Tanda tangani dulu pada kanvas.'); return; }
            var btn = this;
            btn.disabled = true;
            fetch(postUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({ receiver_name: name, method: 'wet', signature: canvas.toDataURL('image/png') })
            }).then(function (r) { return r.json(); })
              .then(function (res) { doneBox(res.success, res.message, res.verify_url); btn.disabled = false; })
              .catch(function () { doneBox(false, 'Gagal mengirim. Coba lagi.'); btn.disabled = false; });
        });
    }
})();
</script>
</body>
</html>
