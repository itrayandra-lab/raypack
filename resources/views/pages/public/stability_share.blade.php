<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Upload File Stabtest - {{ $header->data_no ?: ($header->formula ? $header->formula->formula_no : '') }}</title>

    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">

    <style>
        * { box-sizing: border-box; }
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            min-height: 100vh;
        }
        .header-bar { background: #2c3e50; color: #fff; padding: 15px 0; }
        .header-content { display: flex; align-items: center; justify-content: space-between; }
        .header-logo { display: flex; align-items: center; gap: 15px; }
        .header-logo img { height: 50px; }
        .header-title { font-size: 18px; font-weight: 600; margin: 0; }
        .header-subtitle { font-size: 12px; opacity: .9; margin: 0; }
        .main-content { padding: 30px 0 60px; }
        .page-title { text-align: center; margin-bottom: 25px; }
        .page-title h1 { font-size: 26px; color: #2c3e50; margin: 0 0 6px; font-weight: 600; }
        .page-title p { color: #6c757d; margin: 0; }
        .card-box {
            background: #fff;
            border: 1px solid #e3e8ee;
            border-radius: 8px;
            padding: 22px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,.05);
        }
        .info-table { width: 100%; margin: 0; }
        .info-table th {
            width: 35%;
            background: #f8f9fa;
            padding: 12px 14px;
            font-weight: 600;
            color: #2c3e50;
            border: 1px solid #e3e8ee;
            vertical-align: middle;
        }
        .info-table td { padding: 12px 14px; border: 1px solid #e3e8ee; vertical-align: middle; }
        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
            margin: 0 0 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .file-list { list-style: none; margin: 0; padding: 0; }
        .file-list li {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 10px;
            border: 1px solid #e3e8ee;
            border-radius: 6px;
            margin-bottom: 8px;
            background: #fff;
        }
        .file-thumb {
            width: 42px;
            height: 42px;
            flex: 0 0 auto;
            border-radius: 6px;
            border: 1px solid #e3e8ee;
            background: #f5f7f9;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8a9aa8;
            overflow: hidden;
            position: relative;
        }
        .file-thumb img { width: 100%; height: 100%; object-fit: cover; opacity: 0; transition: opacity .25s ease; }
        .file-thumb.is-loaded img { opacity: 1; }
        .file-thumb.is-loaded .file-thumb-skeleton { display: none; }
        .file-thumb.is-error img { display: none; }
        .file-thumb-icon { flex-direction: column; gap: 2px; }
        .file-type-badge { font-size: 8px; font-weight: 700; letter-spacing: .3px; color: #7b8a97; }
        .file-thumb-skeleton {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9fb0bf;
            background: linear-gradient(90deg, #eef1f5 25%, #e2e7ee 37%, #eef1f5 63%);
            background-size: 400% 100%;
            animation: file-shimmer 1.4s ease infinite;
        }
        @keyframes file-shimmer {
            0% { background-position: 100% 50%; }
            100% { background-position: 0 50%; }
        }
        .file-meta { min-width: 0; flex: 1; }
        .file-name {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .file-name:hover { text-decoration: none; color: #0054a6; }
        .file-size { font-size: 12px; color: #8a9aa8; }

        /* Upload picker */
        .picker-row { display: flex; gap: 10px; flex-wrap: wrap; }
        .picker-btn {
            flex: 1 1 0;
            min-width: 140px;
            border: 2px dashed #c3d4e0;
            border-radius: 8px;
            padding: 16px;
            text-align: center;
            color: #6b7c8b;
            cursor: pointer;
            background: #fbfdff;
            transition: all .15s ease;
        }
        .picker-btn:hover, .picker-btn.dragover { border-color: #3c8dbc; background: #eef6fb; }
        .picker-btn .fa { font-size: 24px; color: #3c8dbc; }
        .picker-btn span { display: block; margin-top: 6px; font-size: 13px; }

        /* Selected items */
        .selected-list { list-style: none; margin: 14px 0 0; padding: 0; max-height: 320px; overflow: auto; }
        .stab-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px;
            border: 1px solid #e5e9ee;
            border-radius: 6px;
            margin-bottom: 8px;
            background: #fff;
        }
        .stab-side { display: flex; align-items: center; gap: 8px; flex: 1; min-width: 0; }
        .stab-thumb {
            width: 44px;
            height: 44px;
            flex: 0 0 auto;
            border-radius: 6px;
            border: 1px solid #e5e9ee;
            background: #f5f7f9;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            color: #8a9aa8;
        }
        .stab-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .stab-info { min-width: 0; }
        .stab-name {
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 180px;
        }
        .stab-size { font-size: 11px; color: #8a9aa8; }
        .stab-arrow { color: #b8c4cf; }
        .stab-trigger { cursor: pointer; }
        .stab-trigger:hover { opacity: .85; }

        .btn-upload {
            background: #0054a6;
            border: none;
            color: #fff;
            padding: 12px 26px;
            font-size: 15px;
            font-weight: 600;
            border-radius: 4px;
            transition: all .3s;
        }
        .btn-upload:hover { background: #003d7a; color: #fff; }
        .btn-upload:disabled { background: #aaa; cursor: not-allowed; }
        .footer { text-align: center; color: #8a9aa8; font-size: 12px; padding: 20px 0; }
        .btn-rotate-shared {
            background: #3c8dbc;
            border: none;
            color: #fff;
            width: 26px;
            height: 26px;
            border-radius: 4px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            margin-left: 8px;
            opacity: .85;
        }
        .btn-rotate-shared:hover { opacity: 1; background: #307197; }
        .btn-rotate-shared:disabled { opacity: .5; cursor: not-allowed; }
        .btn-rotate-shared i.fa-spin { animation: fa-spin 2s infinite linear; }
        @media (max-width: 768px) {
            .header-content { flex-direction: column; text-align: center; }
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
                        <p class="header-subtitle">File Stabtest R&amp;D</p>
                    </div>
                </div>
                <div><i class="fa fa-thermometer-half" style="font-size:30px;"></i></div>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="container">
            <div class="row">
                <div class="col-md-8 col-md-offset-2">
                    <div class="page-title">
                        <h1><i class="fa fa-file-image-o"></i> File Stabtest</h1>
                        <p>{{ $detail->point_type ?: '-' }}</p>
                    </div>

                    <div class="card-box">
                        <table class="info-table">
                            <tr>
                                <th><i class="fa fa-flask"></i> No. Formulasi</th>
                                <td><strong>{{ $header->formula ? $header->formula->formula_no : '-' }}</strong></td>
                            </tr>
                            <tr>
                                <th><i class="fa fa-hashtag"></i> Data No</th>
                                <td>{{ $header->data_no ?: '-' }}</td>
                            </tr>
                        </table>
                    </div>

                    <div class="card-box">
                        <h3 class="section-title"><i class="fa fa-folder-open-o"></i> File Terlampir</h3>
                        <ul class="file-list" id="fileList">
                            @forelse($files as $f)
                                @php
                                    $isImage = $f->mime_type && str_starts_with($f->mime_type, 'image/');
                                    $ext = strtoupper(pathinfo($f->file_name, PATHINFO_EXTENSION) ?: 'FILE');
                                @endphp
                                <li>
                                    <div class="file-thumb{{ $isImage ? '' : ' file-thumb-icon' }}">
                                        @if($isImage)
                                            <div class="file-thumb-skeleton"><i class="fa fa-spinner fa-spin"></i></div>
                                            <img loading="lazy" src="{{ $f->url }}" alt="">
                                        @else
                                            <i class="fa fa-file-o" style="font-size:18px;"></i>
                                            <span class="file-type-badge">{{ $ext }}</span>
                                        @endif
                                    </div>
                                    <div class="file-meta">
                                        <a class="file-name" href="{{ $f->url }}" target="_blank" rel="noopener">
                                            {{ $f->file_name }}
                                        </a>
                                        <span class="file-size">{{ $ext }} &middot; {{ $f->size_human ?? round(($f->size ?: 0) / 1024, 1) . ' KB' }}</span>
                                        @if($f->uploaded_display_name)
                                            <span class="file-size">Diunggah oleh <strong>{{ $f->uploaded_display_name }}</strong>{{ $f->created_at ? ' · ' . $f->created_at->format('d/m/Y H:i') : '' }}</span>
                                        @endif
                                        @if($isImage)
                                            <button type="button" class="btn-rotate-shared" data-id="{{ $f->id }}" data-url="{{ $f->url }}" title="Putar 90°"><i class="fa fa-rotate-right" style="font-size:12px;"></i></button>
                                        @endif
                                    </div>
                                </li>
                            @empty
                                <li class="text-muted" id="emptyFiles" style="border-style:dashed;justify-content:center;">Belum ada file.</li>
                            @endforelse
                        </ul>
                    </div>

                    @unless($hasFile)
                    <div class="card-box" id="uploadCard">
                        <h3 class="section-title"><i class="fa fa-upload"></i> Upload File / Foto</h3>

                        <div class="form-group">
                            <label style="font-size:14px;font-weight:600;">Nama Pengunggah <span class="text-muted">(opsional)</span></label>
                            <input type="text" id="uploaderName" class="form-control" maxlength="100" placeholder="Nama Anda">
                        </div>

                        <div class="picker-btn" id="pickFile">
                            <i class="fa fa-cloud-upload"></i>
                            <span>Pilih File / Ambil Foto</span>
                        </div>
                        <div style="margin-top:8px;">
                            <small class="text-muted">Format: PDF, JPG, PNG, WEBP, GIF, DOC, XLS, PPT. Maksimal 10 MB per file. Foto otomatis dikompres.</small>
                        </div>

                        <input type="file" id="fileInput" multiple style="display:none;"
                            accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.heic,.heif,.doc,.docx,.xls,.xlsx,.ppt,.pptx,image/*">

                        <ul class="selected-list" id="selectedList"></ul>

                        <div id="alertBox" style="display:none;margin-top:12px;"></div>

                        <div style="margin-top:16px;">
                            <button type="button" class="btn-upload" id="btnSubmit" disabled>
                                <i class="fa fa-upload"></i> Upload
                            </button>
                        </div>
                    </div>
                    @endunless

                    <div class="footer">
                        <i class="fa fa-lock"></i> Halaman ini hanya dapat dilihat &amp; diunggah melalui link yang dibagikan.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal preview --}}
    <div class="modal fade" id="previewModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"><i class="fa fa-eye"></i> <span id="previewName">Preview</span></h4>
                </div>
                <div class="modal-body text-center" id="previewBody" style="min-height:200px;"></div>
                <div class="modal-footer">
                    <a href="#" id="previewDownload" class="btn btn-default" download><i class="fa fa-download"></i> Download</a>
                    <button type="button" class="btn btn-primary" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js"></script>
    <script>
    (function() {
        const routes = {
            compress: "{{ route('public.stability.share.compress', $token) }}",
            upload:   "{{ route('public.stability.share.upload', $token) }}",
            rotate:   "{{ route('public.stability.share.rotate', $token) }}",
        };
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        const ALLOWED_EXT = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
        const VIDEO_EXT = ['mp4', 'mov', 'avi', 'mkv', 'webm', 'wmv', 'flv', 'm4v', '3gp', 'mpeg', 'mpg'];
        const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'heic', 'heif'];
        const MAX_SIZE = 10 * 1024 * 1024;

        let selected = [];
        let uploading = false;
        let compressingCount = 0;
        let seq = 0;

        const $input = $('#fileInput');
        const $list = $('#selectedList');
        const $btn = $('#btnSubmit');

        function ext(name) {
            return ((name || '').split('.').pop() || '').toLowerCase();
        }

        function fmtSize(bytes) {
            bytes = bytes || 0;
            if (!bytes) return '0 B';
            const units = ['B', 'KB', 'MB', 'GB'];
            let i = Math.floor(Math.log(bytes) / Math.log(1024));
            if (i > 3) i = 3;
            return (bytes / Math.pow(1024, i)).toFixed(i ? 1 : 0) + ' ' + units[i];
        }

        function escapeHtml(str) {
            return $('<div>').text(str == null ? '' : str).html();
        }

        function refreshButton() {
            const hasReady = selected.some(function(it) { return it.status === 'ready'; });
            if (uploading) {
                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengunggah...');
            } else if (compressingCount > 0) {
                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses (' + compressingCount + ')...');
            } else {
                $btn.prop('disabled', !hasReady).html('<i class="fa fa-upload"></i> Upload');
            }
        }

        function render() {
            $list.empty();
            selected.forEach(function(item) {
                const origThumb = item.isImage
                    ? '<div class="stab-thumb stab-trigger" data-seq="' + item.seq + '"><img src="' + item.originalUrl + '"></div>'
                    : '<div class="stab-thumb stab-trigger" data-seq="' + item.seq + '"><i class="fa fa-file-o"></i></div>';

                let left = '<div class="stab-side">' + origThumb +
                    '<div class="stab-info">' +
                        '<div class="stab-name stab-trigger" data-seq="' + item.seq + '">' + escapeHtml(item.file.name) + '</div>' +
                        '<div class="stab-size">' + fmtSize(item.file.size) + '</div>' +
                    '</div></div>';

                let middle = '';
                if (item.isImage) {
                    middle += '<div class="stab-arrow"><i class="fa fa-arrow-right"></i></div>';
                    if (item.status === 'ready') {
                        middle += '<div class="stab-side">' +
                            '<div class="stab-thumb stab-trigger" data-seq="' + item.seq + '"><img src="' + item.finalUrl + '"></div>' +
                            '<div class="stab-info">' +
                                '<div class="stab-name text-success"><i class="fa fa-check"></i> Hasil kompres</div>' +
                                '<div class="stab-size">' + fmtSize(item.final ? item.final.size : 0) + '</div>' +
                            '</div></div>';
                    } else if (item.status === 'error') {
                        middle += '<div class="stab-side"><div class="stab-info">' +
                            '<div class="stab-name text-warning">' + escapeHtml(item.errorText || 'Gagal kompres') + '</div>' +
                        '</div></div>';
                    } else {
                        middle += '<div class="stab-side"><div class="stab-info">' +
                            '<div class="stab-name text-muted"><i class="fa fa-spinner fa-spin"></i> ' + escapeHtml(item.errorText || 'Mengompres...') + '</div>' +
                        '</div></div>';
                    }
                } else if (item.status === 'error') {
                    left = '<div class="stab-side">' + origThumb +
                        '<div class="stab-info">' +
                            '<div class="stab-name">' + escapeHtml(item.file.name) + '</div>' +
                            '<div class="stab-size text-danger">' + escapeHtml(item.errorText || 'Gagal') + '</div>' +
                        '</div></div>';
                }

                let actions = '';
                if (item.retryable) {
                    actions += '<button type="button" class="btn btn-xs btn-warning js-retry" data-seq="' + item.seq + '" title="Coba lagi"><i class="fa fa-refresh"></i></button> ';
                    actions += '<button type="button" class="btn btn-xs btn-default js-original" data-seq="' + item.seq + '" title="Pakai file asli"><i class="fa fa-file-o"></i></button> ';
                }
                if (item.isImage && item.final) {
                    actions += '<button type="button" class="btn btn-xs btn-info js-rotate" data-seq="' + item.seq + '" title="Putar 90°"><i class="fa fa-rotate-right"></i></button> ';
                }
                actions += '<button type="button" class="btn btn-xs btn-danger js-remove" data-seq="' + item.seq + '" title="Hapus"><i class="fa fa-times"></i></button>';

                $list.append('<li class="stab-item">' + left + middle + '<div>' + actions + '</div></li>');
            });
            refreshButton();
        }

        function isHeicFile(file) {
            const e = ext(file ? file.name : '');
            return e === 'heic' || e === 'heif' || /^image\/hei[cf]$/i.test(file && file.type || '');
        }

        // Konversi foto HEIC/HEIF (iPhone) ke JPEG di browser.
        function convertHeicToJpeg(file) {
            if (typeof heic2any === 'undefined') {
                return Promise.reject(new Error('heic2any tidak tersedia'));
            }
            return heic2any({ blob: file, toType: 'image/jpeg', quality: 0.92 }).then(function(out) {
                const blob = Array.isArray(out) ? out[0] : out;
                const base = file.name.replace(/\.[^.]+$/, '');
                return new File([blob], base + '.jpg', { type: 'image/jpeg' });
            });
        }

        function makeItem(file) {
            const isImage = IMAGE_EXT.indexOf(ext(file.name)) !== -1 || (file.type || '').indexOf('image/') === 0;
            const item = {
                seq: ++seq,
                file: file,
                isImage: isImage,
                final: null,
                finalUrl: null,
                originalUrl: URL.createObjectURL(file),
                status: 'pending',
                errorText: '',
                retryable: false,
            };
            selected.push(item);
            return item;
        }

        function compressFile(file) {
            const fd = new FormData();
            fd.append('file', file);
            return fetch(routes.compress, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: fd
            }).then(function(r) {
                if (!r.ok) throw new Error('compress failed');
                return r.blob();
            }).then(function(blob) {
                const type = blob.type || 'image/webp';
                const e = type.indexOf('webp') >= 0 ? 'webp' : (type.indexOf('png') >= 0 ? 'png' : 'jpg');
                const base = file.name.replace(/\.[^.]+$/, '');
                return new File([blob], base + '.' + e, { type: type });
            });
        }

        function compressItem(item) {
            item.status = 'compressing';
            item.retryable = false;
            item.errorText = '';
            compressingCount++;
            render();

            compressFile(item.file).then(function(compressed) {
                item.final = compressed;
                item.finalUrl = URL.createObjectURL(compressed);
                item.status = 'ready';
            }).catch(function() {
                item.final = null;
                item.finalUrl = null;
                item.status = 'error';
                item.errorText = 'Gagal kompres';
                item.retryable = true;
            }).then(function() {
                compressingCount--;
                if (selected.indexOf(item) === -1 && item.finalUrl) {
                    URL.revokeObjectURL(item.finalUrl);
                    item.finalUrl = null;
                }
                render();
            });
        }

        // Putar hasil kompres 90° searah jarum jam di sisi klien sebelum diunggah
        function rotateSelected(item) {
            if (!item || !item.isImage || !item.finalUrl) return;
            item.status = 'compressing';
            item.errorText = '';
            render();

            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = function() {
                try {
                    const canvas = document.createElement('canvas');
                    canvas.width = img.naturalHeight;
                    canvas.height = img.naturalWidth;
                    const ctx = canvas.getContext('2d');
                    ctx.translate(canvas.width / 2, canvas.height / 2);
                    ctx.rotate(Math.PI / 2);
                    ctx.drawImage(img, -img.naturalWidth / 2, -img.naturalHeight / 2);

                    canvas.toBlob(function(blob) {
                        if (!blob) {
                            item.status = 'error';
                            item.errorText = 'Gagal putar';
                            render();
                            return;
                        }
                        if (item.finalUrl && item.finalUrl !== item.originalUrl) {
                            URL.revokeObjectURL(item.finalUrl);
                        }
                        const rotated = new File([blob], item.final.name.replace(/\.[^.]+$/, '') + '_rot.webp', { type: 'image/webp' });
                        item.final = rotated;
                        item.finalUrl = URL.createObjectURL(rotated);
                        item.status = 'ready';
                        item.errorText = '';
                        render();
                    }, 'image/webp', 0.85);
                } catch (e) {
                    item.status = 'error';
                    item.errorText = 'Gagal putar';
                    render();
                }
            };
            img.onerror = function() {
                item.status = 'error';
                item.errorText = 'Gagal baca gambar';
                render();
            };
            img.src = item.finalUrl;
        }

        function processReadyImage(item) {
            if (item.isImage && item.file.type !== 'image/webp') {
                compressItem(item);
            } else {
                item.final = item.file;
                if (item.isImage) item.finalUrl = item.originalUrl;
                item.status = 'ready';
            }
        }

        function addFiles(fileList) {
            Array.from(fileList || []).forEach(function(file) {
                const item = makeItem(file);
                const e = ext(file.name);

                if ((file.type && file.type.indexOf('video/') === 0) || VIDEO_EXT.indexOf(e) !== -1) {
                    item.status = 'error';
                    item.errorText = 'File video tidak diizinkan';
                    return;
                }
                if (ALLOWED_EXT.indexOf(e) === -1) {
                    item.status = 'error';
                    item.errorText = 'Tipe file tidak diizinkan';
                    return;
                }
                if (file.size > MAX_SIZE) {
                    item.status = 'error';
                    item.errorText = 'Melebihi 10 MB';
                    return;
                }

                if (isHeicFile(file)) {
                    item.status = 'compressing';
                    item.errorText = 'Mengonversi foto HEIC...';
                    compressingCount++;
                    render();
                    convertHeicToJpeg(file).then(function(jpeg) {
                        item.file = jpeg;
                        item.isImage = true;
                        if (item.originalUrl) URL.revokeObjectURL(item.originalUrl);
                        item.originalUrl = URL.createObjectURL(jpeg);
                        item.errorText = '';
                        compressingCount--;
                        processReadyImage(item);
                    }).catch(function() {
                        compressingCount--;
                        item.status = 'error';
                        item.errorText = 'Gagal membaca foto HEIC';
                        render();
                    });
                    return;
                }

                processReadyImage(item);
            });
            render();
        }

        function removeItem(s) {
            const idx = selected.findIndex(function(it) { return it.seq === s; });
            if (idx === -1) return;
            const it = selected[idx];
            if (it.originalUrl) URL.revokeObjectURL(it.originalUrl);
            if (it.finalUrl && it.finalUrl !== it.originalUrl) URL.revokeObjectURL(it.finalUrl);
            selected.splice(idx, 1);
            render();
        }

        $('#pickFile').on('click', function() { $input.trigger('click'); });
        $input.on('change', function() { addFiles(this.files); $(this).val(''); });

        // Drag & drop ke tombol file
        const $pick = $('#pickFile');
        $pick.on('dragover dragenter', function(ev) { ev.preventDefault(); ev.stopPropagation(); $pick.addClass('dragover'); });
        $pick.on('dragleave dragend drop', function(ev) { ev.preventDefault(); ev.stopPropagation(); $pick.removeClass('dragover'); });
        $pick.on('drop', function(ev) {
            const dt = ev.originalEvent.dataTransfer;
            if (dt && dt.files && dt.files.length) addFiles(dt.files);
        });

        $list.on('click', '.js-remove', function() { removeItem($(this).data('seq')); });
        $list.on('click', '.js-retry', function() {
            const s = $(this).data('seq');
            const it = selected.find(function(x) { return x.seq === s; });
            if (it && it.retryable) compressItem(it);
        });
        $list.on('click', '.js-original', function() {
            const s = $(this).data('seq');
            const it = selected.find(function(x) { return x.seq === s; });
            if (!it) return;
            it.final = it.file;
            it.finalUrl = it.originalUrl;
            it.status = 'ready';
            it.retryable = false;
            it.errorText = '';
            render();
        });

        $list.on('click', '.js-rotate', function() {
            const s = $(this).data('seq');
            const it = selected.find(function(x) { return x.seq === s; });
            if (it && it.isImage && it.final) rotateSelected(it);
        });

        // Preview
        function loaderHtml() {
            return '<div id="previewLoading" style="padding:40px 0;color:#6b7c8b;">' +
                '<i class="fa fa-spinner fa-spin" style="font-size:36px;"></i>' +
                '<p style="margin-top:12px;margin-bottom:0;">Memuat preview...</p></div>';
        }

        function openPreview(name, url) {
            $('#previewName').text(name);
            $('#previewDownload').attr('href', url);
            const $body = $('#previewBody');
            const e = ext(name);
            $body.html(loaderHtml());
            $('#previewModal').modal('show');

            if (IMAGE_EXT.indexOf(e) !== -1) {
                const img = new Image();
                img.onload = function() { $body.html('<img src="' + url + '" style="max-width:100%;max-height:70vh;">'); };
                img.onerror = function() { $body.html('<div class="text-muted" style="padding:30px 0;">Gagal memuat gambar.</div>'); };
                img.src = url;
            } else if (e === 'pdf') {
                $body.html('<iframe src="' + url + '" style="width:100%;height:70vh;border:0;"></iframe>');
            } else {
                $body.html('<div class="text-muted" style="padding:30px 0;"><i class="fa fa-file-o" style="font-size:48px;"></i>' +
                    '<p style="margin-top:12px;">Preview tidak tersedia. Silakan download file.</p></div>');
            }
        }

        $list.on('click', '.stab-trigger', function() {
            const s = $(this).data('seq');
            const it = selected.find(function(x) { return x.seq === s; });
            if (!it) return;
            const url = it.finalUrl || it.originalUrl;
            if (!url) return;
            openPreview((it.final || it.file).name, url);
        });

        // Submit
        $('#btnSubmit').on('click', function() {
            if (compressingCount > 0) return;
            const ready = selected.filter(function(it) { return it.status === 'ready' && it.final; });
            if (!ready.length) return;

            uploading = true;
            refreshButton();
            $('#alertBox').hide().empty();

            const fd = new FormData();
            fd.append('uploader_name', $('#uploaderName').val() || '');
            ready.forEach(function(it) { fd.append('files[]', it.final); });

            fetch(routes.upload, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: fd
            }).then(function(r) {
                return r.json().then(function(j) { return { ok: r.ok, body: j }; });
            }).then(function(res) {
                if (!res.ok || !res.body.success) {
                    throw new Error((res.body && res.body.message) || 'Gagal mengunggah file.');
                }
                (res.body.files || []).forEach(appendFile);
                selected.forEach(function(it) {
                    if (it.originalUrl) URL.revokeObjectURL(it.originalUrl);
                    if (it.finalUrl && it.finalUrl !== it.originalUrl) URL.revokeObjectURL(it.finalUrl);
                });
                selected = [];
                uploading = false;
                render();
                showAlert('success', '<i class="fa fa-check-circle"></i> ' + res.body.message);
                setTimeout(function() { $('#uploadCard').slideUp(); }, 1200);
            }).catch(function(err) {
                uploading = false;
                render();
                showAlert('danger', '<i class="fa fa-exclamation-circle"></i> ' + escapeHtml(err.message || 'Terjadi kesalahan.'));
            });
        });

        // Putar gambar tersimpan 90° searah jarum jam (tanpa alert, ikon berputar saat proses)
        $('#fileList').on('click', '.btn-rotate-shared', function() {
            const $btn = $(this);
            const $icon = $btn.find('i');
            const newUrl = $btn.data('url') + ( $btn.data('url').indexOf('?') === -1 ? '?' : '&' ) + 't=' + Date.now();

            $icon.addClass('fa-spin');
            $btn.prop('disabled', true);

            fetch(routes.rotate, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            }).then(function(resp) {
                return resp.json().then(function(j) { return { ok: resp.ok, body: j }; });
            }).then(function(res) {
                const $li = $btn.closest('li');
                if (res.ok && res.body && res.body.success) {
                    $li.find('img').attr('src', res.body.url + '?t=' + Date.now());
                    $li.find('.file-size').each(function() {
                        const $s = $(this);
                        const txt = $s.text().replace(/\b\d+(?:\.\d+)?\s*(KB|MB|GB|B)\b/i, res.body.size_human);
                        if (txt !== $s.text()) $s.text(txt);
                    });
                }
            }).catch(function() {
                // diam saja, tidak ada alert
            }).finally(function() {
                $icon.removeClass('fa-spin');
                $btn.prop('disabled', false);
            });
        });

        function showAlert(type, msg) {
            $('#alertBox').show().html('<div class="alert alert-' + type + '" style="margin:0;">' + msg + '</div>');
        }

        function initThumb(img) {
            const $thumb = $(img).closest('.file-thumb');
            const done = function() { $thumb.addClass('is-loaded'); };
            if (img.complete && img.naturalWidth > 0) {
                done();
            } else {
                img.addEventListener('load', done);
                img.addEventListener('error', function() { $thumb.addClass('is-error'); });
            }
        }

        function appendFile(f) {
            $('#emptyFiles').remove();
            const e = ext(f.file_name);
            const typeLabel = (e || 'file').toUpperCase();
            const isImage = IMAGE_EXT.indexOf(e) !== -1;

            const thumb = isImage
                ? '<div class="file-thumb"><div class="file-thumb-skeleton"><i class="fa fa-spinner fa-spin"></i></div><img loading="lazy" alt="" src="' + f.url + '"></div>'
                : '<div class="file-thumb file-thumb-icon"><i class="fa fa-file-o" style="font-size:18px;"></i><span class="file-type-badge">' + escapeHtml(typeLabel) + '</span></div>';

            const meta = f.uploaded_name
                ? '<span class="file-size">Diunggah oleh <strong>' + escapeHtml(f.uploaded_name) + '</strong>' + (f.uploaded_at ? ' · ' + escapeHtml(f.uploaded_at) : '') + '</span>'
                : '';

            $('#fileList').append(
                '<li>' +
                    thumb +
                    '<div class="file-meta">' +
                        '<a class="file-name" href="' + f.url + '" target="_blank" rel="noopener">' + escapeHtml(f.file_name) + '</a>' +
                        '<span class="file-size">' + escapeHtml(typeLabel) + ' &middot; ' + escapeHtml(f.size_human || fmtSize(f.size)) + '</span>' +
                        meta +
                    '</div>' +
                '</li>'
            );

            const img = $('#fileList li:last .file-thumb img')[0];
            if (img) initThumb(img);
        }

        $('#fileList img').each(function() { initThumb(this); });
        render();
    })();
    </script>
</body>
</html>
