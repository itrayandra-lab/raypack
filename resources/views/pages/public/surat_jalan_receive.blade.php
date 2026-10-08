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
        .approval-card {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            margin-bottom: 30px;
        }
        .approval-card h3 {
            font-size: 20px;
            margin-bottom: 20px;
            color: #2c3e50;
        }
        .info-table {
            width: 100%;
            margin-bottom: 20px;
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
        .items-table {
            width: 100%;
            background: white;
            border-radius: 6px;
            overflow: hidden;
        }
        .items-table th {
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            padding: 12px;
            border: 1px solid #dee2e6;
        }
        .items-table td {
            padding: 12px;
            border: 1px solid #dee2e6;
        }
        .form-section {
            background: white;
            padding: 30px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            margin-top: 30px;
        }
        .form-section h3 {
            font-size: 20px;
            margin-bottom: 20px;
            color: #2c3e50;
        }
        .nav-tabs {
            margin-bottom: 20px;
            border-bottom: 1px solid #dee2e6;
        }
        .nav-tabs > li > a {
            color: #6c757d;
            font-weight: 600;
            font-size: 14px;
        }
        .nav-tabs > li.active > a,
        .nav-tabs > li.active > a:hover,
        .nav-tabs > li.active > a:focus {
            color: #2c3e50;
            border: 1px solid #dee2e6;
            border-bottom-color: transparent;
        }
        .btn-approve {
            background: #28a745;
            border: none;
            color: white;
            padding: 15px 30px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 4px;
            transition: all 0.3s;
        }
        .btn-approve:hover {
            background: #218838;
            color: white;
        }
        #sign-pad {
            border: 2px dashed #bbb;
            border-radius: 6px;
            width: 100%;
            height: 200px;
            touch-action: none;
            background: #fff;
            cursor: crosshair;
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
            .approval-card,
            .form-section {
                padding: 25px 18px;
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
                        <p class="header-subtitle">Sistem Tanda Tangan Surat Jalan</p>
                    </div>
                </div>
                <div>
                    <i class="fa fa-pencil-square-o" style="font-size: 32px;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="container">
            <div class="page-title">
                <h1><i class="fa fa-file-text"></i> Surat Jalan</h1>
                <p>Anda diminta untuk mengkonfirmasi penerimaan barang sesuai surat jalan ini</p>
            </div>

            <div class="row">
                <div class="col-md-8 col-md-offset-2">
                    <div class="approval-card">
                        <div class="alert alert-info" style="margin-bottom: 25px;">
                            <i class="fa fa-info-circle"></i> Silakan tinjau informasi dokumen di bawah ini sebelum menandatangani
                        </div>

                        <table class="info-table">
                            <tr>
                                <th><i class="fa fa-file-text"></i> No. Surat Jalan</th>
                                <td><strong>{{ $delivery->sj_no }}</strong></td>
                            </tr>
                            <tr>
                                <th><i class="fa fa-calendar"></i> Tanggal</th>
                                <td>{{ $delivery->delivery_date ? $delivery->delivery_date->format('d F Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th><i class="fa fa-user"></i> Customer</th>
                                <td>{{ $delivery->customer ? $delivery->customer->full_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th><i class="fa fa-map-marker"></i> Alamat Pengiriman</th>
                                <td>{{ $delivery->delivery_address ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th><i class="fa fa-truck"></i> Pengirim (Admin)</th>
                                <td>{{ $delivery->sender ? $delivery->sender->name : '-' }}</td>
                            </tr>
                        </table>

                        <h3><i class="fa fa-cubes"></i> Daftar Barang</h3>
                        <div style="overflow-x:auto;">
                            <table class="items-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Barang</th>
                                        <th style="text-align:right;">Qty</th>
                                        <th>Satuan</th>
                                        <th>No. Batch</th>
                                    </tr>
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

                    <div class="form-section">
                        <h3><i class="fa fa-pencil"></i> Tanda Tangan Penerimaan</h3>

                        <ul class="nav nav-tabs">
                            <li class="active"><a href="#tab-qr" data-toggle="tab"><i class="fa fa-check-circle"></i> Konfirmasi Terima</a></li>
                            <li><a href="#tab-wet" data-toggle="tab"><i class="fa fa-pencil"></i> Tanda Tangan Basah</a></li>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane active" id="tab-qr">
                                <p class="text-muted">Cek fisik barang di atas, lalu konfirmasi penerimaan.</p>
                                <div class="form-group">
                                    <label>Nama Penerima <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control input-lg" id="recv_name_qr" placeholder="Nama jelas penerima" value="{{ $delivery->receiver_name }}" style="height: 50px; font-size: 15px;">
                                </div>
                                <div class="text-center" style="margin-top: 30px;">
                                    <button type="button" class="btn btn-approve" id="btn-confirm-qr">
                                        <i class="fa fa-check-circle"></i> Saya Sudah Menerima Barang Sesuai Surat Jalan
                                    </button>
                                </div>
                            </div>
                            <div class="tab-pane" id="tab-wet">
                                <div class="form-group">
                                    <label>Nama Penerima <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control input-lg" id="recv_name_wet" placeholder="Nama jelas penerima" value="{{ $delivery->receiver_name }}" style="height: 50px; font-size: 15px;">
                                </div>
                                <div class="form-group">
                                    <label>Tanda tangan di bawah ini <span class="text-danger">*</span></label>
                                    <canvas id="sign-pad"></canvas>
                                    <button type="button" class="btn btn-default btn-sm" id="btn-clear-pad" style="margin-top:5px;">
                                        <i class="fa fa-eraser"></i> Hapus
                                    </button>
                                </div>
                                <div class="text-center" style="margin-top: 30px;">
                                    <button type="button" class="btn btn-approve" id="btn-confirm-wet">
                                        <i class="fa fa-pencil"></i> Simpan Tanda Tangan
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div id="sign-result" style="margin-top:15px;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="footer">
        <div class="container">
            <div class="footer-content">
                <p><i class="fa fa-lock"></i> <strong>Sistem Tanda Tangan Surat Jalan</strong></p>
                <p>&copy; {{ date('Y') }} PT Lunaray Beauty Factory. All Rights Reserved.</p>
                <p style="font-size: 12px; margin-top: 10px;">
                    Sistem ini digunakan untuk tanda tangan digital pada dokumen resmi perusahaan
                </p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    (function () {
        var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        var postUrl = @json(route('public.surat-jalan.sign', $signoff->verification_code));

        function showSuccess(msg, verifyUrl) {
            Swal.fire({
                icon: 'success',
                title: 'Terima kasih!',
                text: msg || 'Tanda tangan penerimaan berhasil dicatat.',
                confirmButtonText: '<i class="fa fa-check"></i> Lihat Halaman Verifikasi',
                confirmButtonColor: '#28a745',
                width: 600,
                allowOutsideClick: false,
                allowEscapeKey: false,
                timer: 2500,
                timerProgressBar: true
            }).then(function () {
                if (verifyUrl) {
                    window.location.href = verifyUrl;
                }
            });
        }

        function showError(msg) {
            document.getElementById('sign-result').innerHTML =
                '<div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> ' + msg + '</div>';
        }

        function post(payload, btn, onDone) {
            var btnHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';
            document.getElementById('sign-result').innerHTML = '';

            fetch(postUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            }).then(function (r) { return r.json(); })
              .then(function (res) {
                  if (res.success) {
                      onDone(res);
                      return;
                  }
                  showError(res.message || 'Terjadi kesalahan.');
                  btn.disabled = false;
                  btn.innerHTML = btnHtml;
              })
              .catch(function () {
                  showError('Gagal mengirim. Coba lagi.');
                  btn.disabled = false;
                  btn.innerHTML = btnHtml;
              });
        }

        var btnQr = document.getElementById('btn-confirm-qr');
        if (btnQr) {
            btnQr.addEventListener('click', function () {
                var name = document.getElementById('recv_name_qr').value.trim();
                if (!name) { alert('Isi nama penerima terlebih dahulu.'); return; }
                if (btnQr.disabled) return;

                post({ receiver_name: name, method: 'qr' }, btnQr, function (res) {
                    showSuccess(res.message, res.verify_url);
                });
            });
        }

        var canvas = document.getElementById('sign-pad');
        if (canvas) {
            var ctx = canvas.getContext('2d');
            var drawing = false, hasInk = false;
            function resizePad() {
                var w = canvas.offsetWidth;
                if (!w) return;
                if (canvas.width !== w || canvas.height !== 200) {
                    canvas.width = w;
                    canvas.height = 200;
                }
                ctx.lineWidth = 2.5;
                ctx.lineCap = 'round';
                ctx.strokeStyle = '#111';
            }
            resizePad();
            window.addEventListener('resize', resizePad);
            $(document).on('shown.bs.tab', 'a[href="#tab-wet"]', resizePad);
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

            var btnWet = document.getElementById('btn-confirm-wet');
            btnWet.addEventListener('click', function () {
                var name = document.getElementById('recv_name_wet').value.trim();
                if (!name) { alert('Isi nama penerima terlebih dahulu.'); return; }
                if (!hasInk) { alert('Tanda tangani dulu pada kanvas.'); return; }
                if (btnWet.disabled) return;

                post({ receiver_name: name, method: 'wet', signature: canvas.toDataURL('image/png') }, btnWet, function (res) {
                    showSuccess(res.message, res.verify_url);
                });
            });
        }
    })();
    </script>
</body>
</html>
