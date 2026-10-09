<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tanda Tangan {{ strtoupper($role) }} - {{ $delivery->sj_no }}</title>

    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">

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
        .select2-container .select2-selection--single {
            height: 50px;
            padding: 4px 6px;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 40px;
            font-size: 15px;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 48px;
        }
        .select2-container--default .select2-selection--single .select2-selection__clear {
            line-height: 40px;
            font-size: 18px;
            margin-right: 14px;
        }
        .select2-container--default .select2-search--dropdown,
        .select2-container--default .select2-search--dropdown.select2-search--hide {
            display: block !important;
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
        #role-photo-preview {
            max-width: 100%;
            max-height: 220px;
            border-radius: 6px;
            border: 1px solid #ddd;
            display: none;
            margin-top: 10px;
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
                <p>Anda diminta untuk menandatangani dokumen ini sebagai {{ strtoupper($role) }}</p>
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
                                <th><i class="fa fa-cubes"></i> Jumlah Item</th>
                                <td>{{ $delivery->items->count() }} item</td>
                            </tr>
                        </table>
                    </div>

                    <div class="form-section">
                        <h3><i class="fa fa-pencil"></i> Form Tanda Tangan {{ strtoupper($role) }}</h3>

                        <form id="role-form">
                            <div class="form-group">
                                <label>Nama Lengkap <span class="text-danger">*</span></label>
                                <select class="form-control input-lg" id="emp_name" required style="width: 100%;">
                                    <option value=""></option>
                                </select>
                                <small class="text-muted">
                                    <i class="fa fa-info-circle"></i> Pilih nama dari data karyawan (ketik untuk mencari)
                                </small>
                            </div>

                            <div class="form-group">
                                <label>NIK/ID Karyawan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control input-lg" id="emp_no" placeholder="NIK karyawan" required style="height: 50px; font-size: 15px;">
                                <small class="text-muted">
                                    <i class="fa fa-info-circle"></i> Boleh siapa saja yang ditunjuk (tidak harus ber-jabatan {{ strtoupper($role) }})
                                </small>
                            </div>

                            <div class="form-group">
                                <label>Foto (Opsional)</label>
                                <input type="file" class="form-control" id="role_photo" accept="image/*" style="font-size: 15px;">
                                <small class="text-muted">
                                    <i class="fa fa-info-circle"></i> Foto barang / diri sebagai bukti (maks 2MB)
                                </small>
                                <img id="role-photo-preview" alt="Pratinjau foto">
                                <div id="role-photo-info" style="font-size:12px;margin-top:6px;"></div>
                            </div>

                            <div class="form-group">
                                <div class="checkbox">
                                    <label style="font-size:14px;">
                                        <input type="checkbox" id="role_agree">
                                        Saya menyatakan nama, NIK, dan data tanda tangan di atas sudah benar
                                    </label>
                                </div>
                            </div>

                            <div class="text-center" style="margin-top: 20px;">
                                <button type="submit" class="btn btn-approve" id="btn-submit" disabled>
                                    <i class="fa fa-check-circle"></i> Tanda Tangani Sebagai {{ strtoupper($role) }}
                                </button>
                            </div>
                        </form>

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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
    (function () {
        var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        var postUrl = @json(route('public.surat-jalan.role-sign-submit', ['role' => $role, 'code' => $signoff->verification_code]));
        var namesUrl = @json(route('public.surat-jalan.employee-names', ['role' => $role, 'code' => $signoff->verification_code]));
        var compressUrl = @json(route('public.surat-jalan.role-compress-photo', ['role' => $role, 'code' => $signoff->verification_code]));

        $(function () {
            $('#emp_name').select2({
                placeholder: 'Cari / pilih nama karyawan...',
                allowClear: false,
                minimumInputLength: 0,
                width: '100%',
                ajax: {
                    url: namesUrl,
                    dataType: 'json',
                    delay: 300,
                    data: function (params) {
                        return { q: params.term || '', page: params.page || 1 };
                    },
                    processResults: function (data, params) {
                        params.page = params.page || 1;
                        var results = (data.results || []).map(function (name) {
                            return { id: name, text: name };
                        });
                        return {
                            results: results,
                            pagination: { more: !!data.has_more }
                        };
                    },
                    cache: true
                },
                language: {
                    noResults: function () { return 'Nama tidak ditemukan'; },
                    searching: function () { return 'Mencari...'; },
                    inputTooShort: function () { return 'Ketik untuk mencari nama...'; }
                }
            }).on('select2:open', function () {
                setTimeout(function () {
                    var field = document.querySelector('.select2-container--open .select2-search__field');
                    if (field) {
                        field.focus();
                    }
                }, 50);
            });
        });

        var btnSubmit = document.getElementById('btn-submit');
        var btnDefaultHtml = btnSubmit.innerHTML;
        var agreeCheckbox = document.getElementById('role_agree');
        var compressedFile = null;
        var compressing = false;

        function syncSubmitState() {
            var agreed = !!(agreeCheckbox && agreeCheckbox.checked);
            btnSubmit.disabled = compressing || !agreed;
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
            btnSubmit.innerHTML = busy
                ? '<i class="fa fa-spinner fa-spin"></i> Memproses foto...'
                : btnDefaultHtml;
            syncSubmitState();
        }

        if (agreeCheckbox) {
            agreeCheckbox.addEventListener('change', syncSubmitState);
        }
        syncSubmitState();

        var photoInput = document.getElementById('role_photo');
        if (photoInput) {
            photoInput.addEventListener('change', function () {
                var f = this.files[0];
                var prev = document.getElementById('role-photo-preview');
                var info = document.getElementById('role-photo-info');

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
                    var file = new File([blob], 'signoff-photo.' + ext, { type: type });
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

        var form = document.getElementById('role-form');
        if (form) {
            var submitting = false;

            form.addEventListener('submit', function (e) {
                e.preventDefault();

                var result = document.getElementById('sign-result');
                var name = (document.getElementById('emp_name').value || '').trim();

                if (!name) {
                    result.innerHTML = '<div class="alert alert-warning"><i class="fa fa-exclamation-circle"></i> Pilih nama lengkap terlebih dahulu.</div>';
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

                if (submitting) return;
                submitting = true;

                var btn = document.getElementById('btn-submit');
                var btnHtml = btn.innerHTML;

                btn.disabled = true;
                btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';
                result.innerHTML = '';

                var fd = new FormData();
                fd.append('name', name);
                fd.append('employee_no', document.getElementById('emp_no').value);
                fd.append('agree', '1');
                if (compressedFile) {
                    fd.append('photo', compressedFile);
                } else if (photoInput && photoInput.files[0]) {
                    fd.append('photo', photoInput.files[0]);
                }

                fetch(postUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    body: fd
                }).then(function (r) { return r.json(); })
                  .then(function (res) {
                      if (res.success && res.verify_url) {
                          result.innerHTML = '<div class="alert alert-success"><i class="fa fa-check"></i> ' + (res.message || 'Berhasil ditandatangani.') + '</div>';
                          window.location.href = res.verify_url;
                          return;
                      }
                      result.innerHTML = '<div class="alert alert-' + (res.success ? 'success' : 'danger') + '">' + (res.message || 'Terjadi kesalahan.') + '</div>';
                      submitting = false;
                      btn.innerHTML = btnHtml;
                      syncSubmitState();
                  })
                  .catch(function () {
                      result.innerHTML = '<div class="alert alert-danger">Gagal mengirim. Coba lagi.</div>';
                      submitting = false;
                      btn.innerHTML = btnHtml;
                      syncSubmitState();
                  });
            });
        }
    })();
    </script>
</body>
</html>
