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
        #recv-photo-preview {
            max-width: 100%;
            max-height: 220px;
            border-radius: 6px;
            border: 1px solid #ddd;
            display: none;
            margin-top: 10px;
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
            .btn-approve {
                display: block;
                width: 100%;
                padding: 12px 15px;
                font-size: 14px;
                line-height: 1.4;
                white-space: normal;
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

                        <p class="text-muted">Cek fisik barang di atas, lalu isi nama penerima dan unggah foto sebagai bukti, kemudian konfirmasi penerimaan.</p>

                        <div class="form-group">
                            <label>Nama Penerima <span class="text-danger">*</span></label>
                            <input type="text" class="form-control input-lg" id="recv_name" placeholder="Nama jelas penerima" value="{{ $delivery->receiver_name }}" style="height: 50px; font-size: 15px;">
                        </div>

                        <div class="form-group">
                            <label>Foto (Opsional)</label>
                            <input type="file" class="form-control" id="recv_photo" accept="image/*" style="font-size: 15px;">
                            <small class="text-muted">
                                <i class="fa fa-info-circle"></i> Foto barang / diri sebagai bukti (maks 2MB)
                            </small>
                            <img id="recv-photo-preview" alt="Pratinjau foto">
                            <div id="recv-photo-info" style="font-size:12px;margin-top:6px;"></div>
                        </div>

                        <div class="form-group">
                            <div class="checkbox">
                                <label style="font-size:14px;">
                                    <input type="checkbox" id="recv_agree">
                                    Saya sudah memeriksa barang dan menyatakan data penerimaan di atas benar
                                </label>
                            </div>
                        </div>

                        <div class="text-center" style="margin-top: 20px;">
                            <button type="button" class="btn btn-approve" id="btn-confirm" disabled>
                                <i class="fa fa-check-circle"></i> Saya Sudah Menerima Barang Sesuai Surat Jalan
                            </button>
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
        var compressUrl = @json(route('public.surat-jalan.receive-compress-photo', $signoff->verification_code));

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

        function post(formData, btn, onDone) {
            var btnHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';
            document.getElementById('sign-result').innerHTML = '';

            fetch(postUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: formData
            }).then(function (r) { return r.json(); })
              .then(function (res) {
                  if (res.success) {
                      onDone(res);
                      return;
                  }
                  showError(res.message || 'Terjadi kesalahan.');
                  btn.innerHTML = btnHtml;
                  syncConfirmState();
              })
              .catch(function () {
                  showError('Gagal mengirim. Coba lagi.');
                  btn.innerHTML = btnHtml;
                  syncConfirmState();
              });
        }

        var btnConfirm = document.getElementById('btn-confirm');
        var btnDefaultHtml = btnConfirm ? btnConfirm.innerHTML : '';
        var agreeCheckbox = document.getElementById('recv_agree');
        var compressedFile = null;
        var compressing = false;

        function syncConfirmState() {
            if (!btnConfirm) return;
            var agreed = !!(agreeCheckbox && agreeCheckbox.checked);
            btnConfirm.disabled = compressing || !agreed;
        }

        function fmtSize(bytes) {
            if (!bytes) return '0 B';
            var units = ['B', 'KB', 'MB'];
            var i = Math.floor(Math.log(bytes) / Math.log(1024));
            if (i > 2) i = 2;
            return (bytes / Math.pow(1024, i)).toFixed(i ? 1 : 0) + ' ' + units[i];
        }

        function setCompressing(busy) {
            compressing = busy;
            if (!btnConfirm) return;
            btnConfirm.innerHTML = busy
                ? '<i class="fa fa-spinner fa-spin"></i> Memproses foto...'
                : btnDefaultHtml;
            syncConfirmState();
        }

        if (agreeCheckbox) {
            agreeCheckbox.addEventListener('change', syncConfirmState);
        }
        syncConfirmState();

        var photoInput = document.getElementById('recv_photo');
        if (photoInput) {
            photoInput.addEventListener('change', function () {
                var f = this.files[0];
                var prev = document.getElementById('recv-photo-preview');
                var info = document.getElementById('recv-photo-info');

                compressedFile = null;
                info.innerHTML = '';

                if (!f) {
                    prev.style.display = 'none';
                    return;
                }

                prev.src = URL.createObjectURL(f);
                prev.style.display = 'block';

                if (f.size > 10 * 1024 * 1024) {
                    info.innerHTML = '<span class="text-danger"><i class="fa fa-exclamation-circle"></i> Ukuran foto terlalu besar.</span>';
                    return;
                }

                setCompressing(true);
                info.innerHTML = '<span class="text-muted"><i class="fa fa-spinner fa-spin"></i> Memproses foto...</span>';

                var fd = new FormData();
                fd.append('photo', f);

                fetch(compressUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    body: fd
                }).then(function (r) {
                    if (!r.ok) throw new Error('compress failed');
                    return r.blob();
                }).then(function (blob) {
                    var type = blob.type || 'image/jpeg';
                    var ext = type.indexOf('webp') >= 0 ? 'webp' : (type.indexOf('png') >= 0 ? 'png' : 'jpg');
                    var file = new File([blob], 'receiver-photo.' + ext, { type: type });
                    prev.src = URL.createObjectURL(file);

                    if (file.size > 2 * 1024 * 1024) {
                        compressedFile = null;
                        info.innerHTML = '<span class="text-danger"><i class="fa fa-exclamation-circle"></i> Ukuran foto setelah kompresi melebihi 2MB.</span>';
                        return;
                    }

                    compressedFile = file;
                    info.innerHTML = '<span class="text-success"><i class="fa fa-check"></i> Foto dikompres: ' + fmtSize(f.size) + ' &rarr; ' + fmtSize(compressedFile.size) + '</span>';
                }).catch(function () {
                    compressedFile = null;
                    info.innerHTML = '<span class="text-warning"><i class="fa fa-exclamation-triangle"></i> Gagal memproses foto, foto asli akan dipakai.</span>';
                }).then(function () {
                    setCompressing(false);
                });
            });
        }

        if (btnConfirm) {
            btnConfirm.addEventListener('click', function () {
                var result = document.getElementById('sign-result');
                var name = (document.getElementById('recv_name').value || '').trim();

                if (!name) {
                    result.innerHTML = '<div class="alert alert-warning"><i class="fa fa-exclamation-circle"></i> Isi nama penerima terlebih dahulu.</div>';
                    return;
                }

                if (!agreeCheckbox || !agreeCheckbox.checked) {
                    result.innerHTML = '<div class="alert alert-warning"><i class="fa fa-exclamation-circle"></i> Centang pernyataan persetujuan terlebih dahulu.</div>';
                    return;
                }

                if (compressing) {
                    result.innerHTML = '<div class="alert alert-warning"><i class="fa fa-exclamation-circle"></i> Tunggu proses foto selesai.</div>';
                    return;
                }

                if (btnConfirm.disabled) return;

                var fd = new FormData();
                fd.append('receiver_name', name);
                fd.append('method', 'qr');
                fd.append('agree', '1');
                if (compressedFile) {
                    fd.append('photo', compressedFile);
                } else if (photoInput && photoInput.files[0]) {
                    fd.append('photo', photoInput.files[0]);
                }

                post(fd, btnConfirm, function (res) {
                    showSuccess(res.message, res.verify_url);
                });
            });
        }
    })();
    </script>
</body>
</html>
