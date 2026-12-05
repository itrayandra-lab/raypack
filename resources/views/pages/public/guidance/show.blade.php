<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $page }}</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        body { background: #f5f5f5; padding: 20px; }
        .panel { margin-bottom: 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); }
        .header-kop { text-align: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 3px double #333; }
        .header-kop h2 { margin: 5px 0; font-weight: bold; }
        .form-section-title { font-size: 16px; font-weight: bold; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e0e0e0; color: #333; }
        .btn-help { padding: 0 4px; margin-left: 6px; color: #337ab7; font-size: 15px; }
        .btn-help:hover, .btn-help:focus { color: #23527c; text-decoration: none; }
        #helpModal .help-desc { margin: 0; padding-left: 18px; }
        #helpModal .help-desc li { margin-bottom: 6px; }
        #helpModal img { max-width: 100%; border: 1px solid #ddd; border-radius: 4px; margin-top: 15px; }
        .packaging-block { border: 2px solid #333; margin-bottom: 10px; }
        .packaging-block td { padding: 15px; vertical-align: top; }
        .img-preview-area { min-height: 200px; border: 2px dashed #ccc; display: flex; align-items: center; justify-content: center; background: #fafafa; margin-bottom: 10px; overflow: hidden; position: relative; }
        .img-preview-area img { max-width: 100%; max-height: 280px; object-fit: contain; }
        .img-preview-area .upload-progress { position: absolute; inset: 0; background: rgba(255,255,255,.9); display: flex; flex-direction: column; align-items: center; justify-content: center; z-index: 5; }
        .img-preview-area .upload-progress .progress { width: 80%; height: 8px; margin: 12px 0 6px; background: #e9ecef; border-radius: 4px; overflow: hidden; }
        .img-preview-area .upload-progress .progress-bar { height: 100%; background: #3498db; border-radius: 4px; transition: width .3s; width: 0%; }
        .img-preview-area .upload-progress .status-text { font-size: 12px; color: #555; }
        .marking-image-item .thumb .upload-progress { position: absolute; inset: 0; background: rgba(255,255,255,.9); display: flex; flex-direction: column; align-items: center; justify-content: center; z-index: 5; border-radius: 2px; }
        .marking-image-item .thumb .upload-progress .progress { width: 80%; height: 6px; margin: 8px 0 4px; background: #e9ecef; border-radius: 3px; overflow: hidden; }
        .marking-image-item .thumb .upload-progress .progress-bar { height: 100%; background: #3498db; border-radius: 3px; transition: width .3s; width: 0%; }
        .marking-image-item .thumb .upload-progress .status-text { font-size: 10px; color: #555; }
        .marking-image-item .thumb { position: relative; }
        .sig-img-area { width:80px; height:40px; border:1px dashed #ccc; display:flex; align-items:center; justify-content:center; cursor:pointer; background:#fafafa; border-radius:3px; margin:0 auto 6px; overflow:hidden; }
        .sig-img-area:hover { border-color:#337ab7; background:#f0f7ff; }
        .sig-img-area.sig-maker { cursor: default !important; }
        .sig-img-area.sig-maker:hover { border-color:#ccc; background:#fafafa; }
        .sig-img-area img { max-width:100%; max-height:100%; object-fit:contain; }
        .sig-img-area .upload-progress { position:absolute; inset:0; background:rgba(255,255,255,.9); display:flex; flex-direction:column; align-items:center; justify-content:center; z-index:5; border-radius:2px; }
        .sig-img-area .upload-progress .progress { width:80%; height:4px; margin:4px 0 2px; background:#e9ecef; border-radius:2px; overflow:hidden; }
        .sig-img-area .upload-progress .progress-bar { height:100%; background:#3498db; border-radius:2px; transition:width .3s; width:0%; }
        .sig-img-area .upload-progress .status-text { font-size:9px; color:#555; }
        .marking-section { border: 2px solid #ddd; margin-bottom: 20px; background: #fff; }
        .marking-section-header { background: #f5f5f5; padding: 12px 15px; border-bottom: 2px solid #ddd; }
        .marking-section-body { padding: 20px; }
        .marking-image-item { position: relative; border: 2px dashed #ccc; padding: 10px; background: #fafafa; width: 200px; display: inline-block; margin-right: 15px; margin-bottom: 15px; }
        .marking-image-item .thumb { width: 180px; height: 180px; display: flex; align-items: center; justify-content: center; margin-bottom: 8px; overflow: hidden; }
        .marking-image-item .thumb img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .packaging-detail-row { margin-bottom: 10px; padding: 8px; border-bottom: 1px solid #eee; }
        .note-section { margin-bottom: 10px; }
        #toast-container { position: fixed; top: 20px; right: 20px; z-index: 99999; width: 320px; }
        #toast-container .toast { padding: 14px 18px; margin-bottom: 10px; border-radius: 6px; box-shadow: 0 4px 14px rgba(0,0,0,0.15); font-size: 13px; display: flex; align-items: center; justify-content: space-between; animation: toast-in .3s ease; }
        #toast-container .toast.toast-out { animation: toast-out .3s ease forwards; }
        #toast-container .toast-success { background: #d4edda; border-left: 4px solid #28a745; color: #155724; }
        #toast-container .toast-error { background: #f8d7da; border-left: 4px solid #dc3545; color: #721c24; }
        #toast-container .toast-info { background: #d1ecf1; border-left: 4px solid #17a2b8; color: #0c5460; }
        #toast-container .toast i { margin-right: 8px; }
        #toast-container .toast .toast-close { cursor: pointer; font-size: 16px; opacity: .6; margin-left: 10px; flex-shrink: 0; }
        #toast-container .toast .toast-close:hover { opacity: 1; }
        @keyframes toast-in { from { transform: translateX(120%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes toast-out { from { transform: translateX(0); opacity: 1; } to { transform: translateX(120%); opacity: 0; } }

        /* ====== RESPONSIVE ====== */
        .packaging-block { overflow-x: auto; }
        .table-responsive-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        @media (max-width: 767px) {
            body { padding: 8px; }
            .header-kop h2 { font-size: 20px; }
            .header-kop small { display: block; white-space: normal; }
            .form-section-title { font-size: 14px; }
            .panel-body { padding: 12px; }
            .packaging-block td { padding: 10px; }
            .packaging-block table, .packaging-block tbody, .packaging-block tr { display: block; width: 100%; }
            .packaging-block td { display: block; width: 100% !important; border-right: none !important; box-sizing: border-box; }
            .packaging-block td:first-child { border-bottom: 2px solid #333; }
            .img-preview-area { min-height: 150px; }
            .marking-image-item { width: 100% !important; margin-right: 0; margin-left: 0; }
            .marking-image-item .thumb { width: 100% !important; height: 180px; }
            .marking-section-header .row > div { margin-bottom: 8px; }
            .btn-lg { font-size: 14px; }

            .info-table { display: block; }
            .info-table tbody { display: block; }
            .info-table tr { display: block; }
            .info-table th { display: block; width: 100% !important; border-right: none; border-bottom: 1px dashed #ddd; padding: 8px 8px 2px 8px; }
            .info-table td { display: block; width: 100%; border-top: none; padding: 0 8px 8px 8px; }

            .packaging-detail-row .col-md-4, .packaging-detail-row .col-md-6,
            .marking-detail-row .col-md-4, .marking-detail-row .col-md-6 {
                float: none;
                width: 100%;
                padding-left: 0;
                padding-right: 0;
            }
            .packaging-detail-row .detail-colon, .marking-detail-row .marking-colon { display: none !important; }
            .packaging-detail-row .col-md-1:not(.detail-colon),
            .marking-detail-row .col-md-1:not(.marking-colon) {
                float: right;
                width: auto;
                padding-top: 4px;
                padding-left: 0;
                padding-right: 0;
            }
        }
        @media (max-width: 991px) {
            .marking-image-item { width: 160px; margin-right: 10px; margin-bottom: 10px; }
        }
    </style>
</head>
<body>
    <div id="toast-container"></div>
    <div class="container">
        <div class="row">
            <div class="col-md-10 col-md-offset-1">
                <div class="panel panel-default">
                    <div class="panel-body" style="position:relative;">
                        <div class="header-kop">
                            <h2>GUIDANCE KEMASAN</h2>
                            <small>Doc No: {{ $guidance->doc_number }} | Tgl Berlaku: {{ $guidance->effective_date?->translatedFormat('j F Y') ?? '-' }}</small>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <table class="table table-bordered info-table">
                                    <tr><th style="width:150px;">Nama Merk</th><td><strong>{{ $guidance->brand->brand_name ?? '-' }}</strong></td></tr>
                                    <tr><th>Customer</th><td><strong>{{ $guidance->customer?->full_name ?? '-' }}</strong></td></tr>
                                    <tr><th>Nama Produk</th><td><strong>{{ $guidance->product->name ?? '-' }}</strong></td></tr>
                                    @if($guidance->product_variant)
                                    <tr>
                                        <th>Varian Produk</th>
                                        <td>
                                            <strong>
                                                @php
                                                    $variantIds = is_array($guidance->product_variant) ? $guidance->product_variant : json_decode($guidance->product_variant, true);
                                                    if (!empty($variantIds)) {
                                                        $variants = \App\Models\ProductVariant::whereIn('id', $variantIds)
                                                            ->with('uom:id,name,symbol')
                                                            ->orderBy('netto')
                                                            ->get();
                                                        $variantNames = $variants->map(function($v) {
                                                            $formatted = rtrim(rtrim(number_format($v->netto, 3, '.', ''), '0'), '.');
                                                            $uomSymbol = $v->uom?->symbol ?? $v->uom?->name ?? 'UOM';
                                                            return $formatted . ' ' . $uomSymbol;
                                                        })->toArray();
                                                        echo !empty($variantNames) ? implode(', ', $variantNames) : '-';
                                                    } else {
                                                        echo '-';
                                                    }
                                                @endphp
                                            </strong>
                                        </td>
                                    </tr>
                                    @endif
                                    <tr><th>No BPOM</th><td><strong>{{ $guidance->no_bpom ?? '-' }}</strong></td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                @if(!$guidance->is_template && $guidance->file_path)
                    <!-- UPLOADED FILE PREVIEW -->
                    <div class="panel panel-default">
                        <div class="panel-body">
                            <div class="form-section-title">
                                <i class="fa fa-file"></i> File Guidance
                            </div>
                            
                            @php
                                $extension = strtolower(pathinfo($guidance->file_path, PATHINFO_EXTENSION));
                                $isPdf = $extension === 'pdf';
                                $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif']);
                            @endphp

                            @if($isPdf || $isImage)
                                <div style="margin-bottom: 20px; border: 2px solid #ddd; padding: 15px; background: #f9f9f9;">
                                    @if($isPdf)
                                        <iframe src="{{ asset('storage/' . $guidance->file_path) }}" style="width: 100%; height: 800px; border: 1px solid #ccc;"></iframe>
                                    @elseif($isImage)
                                        <div style="text-align: center;">
                                            <img src="{{ asset('storage/' . $guidance->file_path) }}" style="max-width: 100%; height: auto; border: 1px solid #ccc;">
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div style="text-align: center; padding: 20px; background: #fff; border: 2px dashed #007bff; border-radius: 8px;">
                                <i class="fa fa-file" style="font-size: 48px; color: #007bff; margin-bottom: 15px;"></i>
                                <h4 style="margin: 0 0 10px 0; font-weight: bold;">{{ basename($guidance->file_path) }}</h4>
                                <a href="{{ asset('storage/' . $guidance->file_path) }}" class="btn btn-primary btn-lg" target="_blank" download>
                                    <i class="fa fa-download"></i> Download File
                                </a>
                                @if($isPdf)
                                <a href="{{ asset('storage/' . $guidance->file_path) }}" class="btn btn-info btn-lg" target="_blank">
                                    <i class="fa fa-external-link"></i> Buka di Tab Baru
                                </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <!-- TEMPLATE FORM (EXISTING) -->

                <form id="guidance-form">
                    @csrf

                    <!-- Primary Packaging -->
                    <div class="form-section-title"><i class="fa fa-cube"></i> 1. PRIMARY PACKAGING / KEMASAN PRIMER <button type="button" class="btn-help" onclick="openHelp('primary')" title="Cara pengisian"><i class="fa fa-question-circle"></i></button></div>
                    <div id="primary-packaging-rows"></div>
                    <button type="button" class="btn btn-success btn-sm" onclick="addPackagingBlock('primary')">
                        <i class="fa fa-plus"></i> Tambah Baris Primary Packaging
                    </button>

                    <div class="form-section-title" style="margin-top:30px;"><i class="fa fa-cubes"></i> 2. SECONDARY PACKAGING / KEMASAN LUAR <button type="button" class="btn-help" onclick="openHelp('secondary')" title="Cara pengisian"><i class="fa fa-question-circle"></i></button></div>
                    <div id="secondary-packaging-rows"></div>
                    <button type="button" class="btn btn-success btn-sm" onclick="addPackagingBlock('secondary')">
                        <i class="fa fa-plus"></i> Tambah Baris Secondary Packaging
                    </button>

                    <div class="form-section-title" style="margin-top:30px;"><i class="fa fa-paint-brush"></i> 3. MARKING DESIGN / DESAIN PENANDAAN KEMASAN <button type="button" class="btn-help" onclick="openHelp('marking')" title="Cara pengisian"><i class="fa fa-question-circle"></i></button></div>
                    <div id="marking-design-container" style="margin-bottom:20px;"></div>
                    <button type="button" class="btn btn-success btn-sm" onclick="addMarkingSection()">
                        <i class="fa fa-plus"></i> Tambah Bagian Marking Design
                    </button>

                    <div class="form-section-title" style="margin-top:30px;"><i class="fa fa-sticky-note-o"></i> 4. ADDITIONAL NOTES / KETERANGAN <button type="button" class="btn-help" onclick="openHelp('notes')" title="Cara pengisian"><i class="fa fa-question-circle"></i></button></div>
                    <div id="additional-notes-container"></div>
                    <button type="button" class="btn btn-success btn-sm" onclick="addNoteSection()"><i class="fa fa-plus"></i> Tambah Catatan</button>

                    <div class="form-section-title" style="margin-top:30px;"><i class="fa fa-pencil-square-o"></i> 5. SIGNATURES / TANDA TANGAN <button type="button" class="btn-help" onclick="openHelp('signatures')" title="Cara pengisian"><i class="fa fa-question-circle"></i></button></div>
                    <div id="signatures-container" class="row"></div>
                    <button type="button" class="btn btn-success btn-sm" onclick="addSignature()"><i class="fa fa-plus"></i> Tambah Tanda Tangan</button>

                    <div style="margin-top:40px; padding-top:30px; border-top:2px solid #ddd;">
                        <div class="row">
                            <div class="col-md-12 text-center">
                                <button type="submit" id="btn-save" class="btn btn-primary btn-lg" style="min-width:150px;"><i class="fa fa-save"></i> Simpan Data</button>
                                <a href="{{ route('public.guidance.pdf', $guidance->token) }}" target="_blank" class="btn btn-danger btn-lg" style="min-width:150px;"><i class="fa fa-file-pdf-o"></i> Cetak PDF</a>
                            </div>
                        </div>
                    </div>
                </form>
                @endif
            </div>
        </div>
    </div>

    <!-- Help Modal -->
    <div class="modal fade" id="helpModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title" id="helpModalTitle">Cara Pengisian</h4>
                </div>
                <div class="modal-body">
                    <ol class="help-desc" id="helpModalDesc"></ol>
                    <div id="helpModalImage"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    
    @if($guidance->is_template)
    <script>
    const uploadUrl = '{{ route("public.guidance.upload-image", $guidance->token) }}';
    const updateUrl = '{{ route("public.guidance.update", $guidance->token) }}';

    // ====== HELP / CARA PENGISIAN ======
    const helpContent = {
        primary: {
            title: 'Cara Pengisian: Primary Packaging / Kemasan Primer',
            image: '{{ asset("assets/gd-1.png") }}',
            steps: [
                'Klik tombol <strong>Tambah Baris Primary Packaging</strong> untuk menambah baris kemasan primer.',
                'Upload gambar kemasan melalui tombol <strong>Upload Gambar</strong>.',
                'Isi kolom keterangan (Jenis Kemasan, Bahan, Ukuran, Bagian Kemasan) pada bagian kanan. Bisa ditambah dengan tombol <strong>Tambah Keterangan</strong>.',
                'Klik tombol <i class="fa fa-trash"></i> pada pojok kiri atas gambar untuk menghapus baris ini.'
            ]
        },
        secondary: {
            title: 'Cara Pengisian: Secondary Packaging / Kemasan Luar',
            image: '{{ asset("assets/gd-2.png") }}',
            steps: [
                'Klik tombol <strong>Tambah Baris Secondary Packaging</strong> untuk menambah baris kemasan luar.',
                'Upload gambar kemasan luar melalui tombol <strong>Upload Gambar</strong>.',
                'Isi kolom keterangan (Tipe, Bahan, Ukuran p\u00d7l, Warna, Posisi) pada bagian kanan.',
                'Gunakan tombol <strong>Tambah Keterangan</strong> bila perlu menambah baris keterangan.'
            ]
        },
        marking: {
            title: 'Cara Pengisian: Marking Design / Desain Penandaan Kemasan',
            image: '{{ asset("assets/gd-3.png") }}',
            steps: [
                'Klik tombol <strong>Tambah Bagian Marking Design</strong> untuk menambah bagian (contoh: Untuk Depan, Untuk Belakang).',
                'Isi <strong>Nama Bagian</strong> pada kolom paling atas, lalu klik <strong>Tambah Gambar</strong> untuk upload desain penandaan.',
                'Pada bagian Keterangan, tambahkan baris label dan isian (contoh: Tipe, Finishing) dengan tombol <strong>Tambah Keterangan</strong>.',
                'Hapus satu bagian menggunakan tombol <strong>Hapus Section</strong>.'
            ]
        },
        notes: {
            title: 'Cara Pengisian: Additional Notes / Keterangan',
            image: '{{ asset("assets/gd-4.png") }}',
            steps: [
                'Klik tombol <strong>Tambah Catatan</strong> untuk menambah kartu keterangan.',
                'Isi <strong>Judul Catatan</strong>, lalu tambahkan poin-poin dengan tombol <strong>Poin</strong>.',
                'Hapus kartu catatan menggunakan tombol <i class="fa fa-trash"></i> di pojok kanan atas.'
            ]
        },
        signatures: {
            title: 'Cara Pengisian: Signatures / Tanda Tangan',
            image: '{{ asset("assets/gd-5.png") }}',
            steps: [
                'Klik tombol <strong>Tambah Tanda Tangan</strong> untuk menambah blok penandatangan.',
                'Isi kolom Peran/Jabatan, upload tanda tangan, nama lengkap, jabatan, dan tanggal.',
                'Satu blok tanda tangan dapat dihapus dengan tombol <i class="fa fa-times"></i>.'
            ]
        }
    };

    function openHelp(key) {
        var content = helpContent[key];
        if (!content) return;
        $('#helpModalTitle').text(content.title);
        var list = '';
        content.steps.forEach(function(step, index) {
            list += '<li>' + step + '</li>';
        });
        $('#helpModalDesc').html(list);
        $('#helpModalImage').html('<img src="' + content.image + '" alt="Contoh pengisian">');
        $('#helpModal').modal('show');
    }

    let primaryBlockCounter = 0;
    let secondaryBlockCounter = 0;
    let sigBlockCounter = 0;
    let initialLoadComplete = false;
    let autoSaveTimer = null;

    // ====== TOAST ======
    function showToast(message, type, duration) {
        var container = $('#toast-container');
        var icon = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
        var $toast = $('<div class="toast toast-' + type + '"><i class="fa ' + icon + '"></i><span style="flex:1;">' + message + '</span><span class="toast-close">&times;</span></div>');
        container.append($toast);
        $toast.find('.toast-close').on('click', function() { removeToast($toast); });
        if (duration) {
            setTimeout(function() { removeToast($toast); }, duration);
        }
        return $toast;
    }

    function removeToast($toast) {
        if ($toast.hasClass('toast-out')) return;
        $toast.addClass('toast-out');
        setTimeout(function() { $toast.remove(); }, 300);
    }

    function clearToasts() {
        $('#toast-container .toast').each(function() { removeToast($(this)); });
    }

    // ====== AUTO-SAVE ======
    function triggerAutoSave() {
        if (!initialLoadComplete) return;
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(doAutoSave, 1500);
    }

    function doAutoSave() {
        var $toast = showToast('<i class="fa fa-spinner fa-spin"></i> Menyimpan...', 'info');

        var data = {};
        data.primary_packaging = buildPackagingData('primary');
        data.secondary_packaging = buildPackagingData('secondary');
        data.marking_design = buildMarkingData();
        data.additional_notes = buildNotesData();
        data.signatures = buildSignaturesData();

        $.ajax({
            url: updateUrl,
            type: 'POST',
            data: JSON.stringify(data),
            contentType: 'application/json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function(res) {
                if (res.success) {
                    removeToast($toast);
                    showToast('Data tersimpan', 'success', 2000);
                } else {
                    removeToast($toast);
                    var $err = showToast('<i class="fa fa-warning"></i> Gagal menyimpan. <a href="javascript:location.reload()" style="text-decoration:underline;font-weight:600;">Refresh</a>', 'error');
                }
            },
            error: function() {
                removeToast($toast);
                var $err = showToast('<i class="fa fa-warning"></i> Gagal menyimpan. <a href="javascript:location.reload()" style="text-decoration:underline;font-weight:600;">Refresh</a>', 'error');
            }
        });
    }

    const primaryTemplate = [
        { label: 'Jenis Kemasan', value: '' },
        { label: 'Bahan', value: '' },
        { label: 'Ukuran', value: '' },
        { label: 'Bagian Kemasan', value: '' }
    ];

    const secondaryTemplate = [
        { label: 'Tipe', value: '' },
        { label: 'Bahan', value: '' },
        { label: 'Ukuran (p x l)', value: '' },
        { label: 'Warna', value: '' },
        { label: 'Posisi', value: '' }
    ];

    // ====== PACKAGING ======
    function addPackagingBlock(type) {
        const counter = type === 'primary' ? ++primaryBlockCounter : ++secondaryBlockCounter;
        const containerId = type + '-packaging-rows';
        const previewId = type + '-img-' + counter;
        const detailsId = type + '-details-' + counter;
        const imgInputId = type + '-img-input-' + counter;

        const html = `
            <div class="packaging-block">
                <table style="width:100%; border-collapse:collapse;">
                    <tr>
                        <td style="width:30%; border-right:2px solid #333; position:relative;">
                            <button type="button" class="btn btn-danger btn-xs" onclick="removePackagingBlock(this)" style="position:absolute; top:5px; right:5px; z-index:10;" title="Hapus Baris Ini">
                                <i class="fa fa-trash"></i>
                            </button>
                            <div style="text-align:center;">
                                <div id="${previewId}" class="img-preview-area">
                                    <span style="color:#999;">Belum ada gambar</span>
                                </div>
                                <input type="file" id="${imgInputId}" accept="image/*" style="display:none;">
                                <button type="button" class="btn btn-info btn-sm" onclick="document.getElementById('${imgInputId}').click()">
                                    <i class="fa fa-upload"></i> Upload Gambar
                                </button>
                                <input type="hidden" id="${previewId}-path" class="packaging-image-path" data-type="${type}" data-block="${counter}" value="">
                            </div>
                        </td>
                        <td style="width:70%;">
                            <div id="${detailsId}" class="packaging-details-container"></div>
                            <button type="button" class="btn btn-success btn-xs" onclick="addPackagingDetail('${detailsId}', '${type}', ${counter})">
                                <i class="fa fa-plus"></i> Tambah Keterangan
                            </button>
                        </td>
                    </tr>
                </table>
            </div>
        `;

        $('#' + containerId).append(html);

        // Image upload handler for this block
        $('#' + imgInputId).on('change', function() {
            const file = this.files[0];
            if (!file) return;
            uploadImageFile(file, $('#' + previewId), $('#' + previewId + '-path'), type + '_packaging', counter);
        });

        // Add default template details
        const template = type === 'primary' ? primaryTemplate : secondaryTemplate;
        template.forEach(function(item) {
            addPackagingDetail(detailsId, type, counter);
            const container = $('#' + detailsId);
            const lastRow = container.find('.packaging-detail-row').last();
            lastRow.find('input.pkg-label').val(item.label);
            lastRow.find('textarea.pkg-value').val(item.value);
        });
    }

    function uploadImageFile(file, $preview, $pathInput, section, index) {
        var formData = new FormData();
        formData.append('file', file);
        formData.append('section', section);
        formData.append('index', index);
        formData.append('_token', $('meta[name="csrf-token"]').attr('content'));

        var overlayId = 'upl-' + Date.now();
        $preview.html('<div id="' + overlayId + '" class="upload-progress"><i class="fa fa-file-image-o fa-2x" style="color:#999;"></i><div class="progress"><div class="progress-bar"></div></div><span class="status-text">Memproses gambar...</span></div>');

        var xhr = new XMLHttpRequest();
        xhr.open('POST', uploadUrl, true);
        xhr.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').attr('content'));

        xhr.upload.onprogress = function(e) {
            if (e.lengthComputable) {
                var pct = Math.round((e.loaded / e.total) * 100);
                $('#' + overlayId + ' .progress-bar').css('width', pct + '%');
                $('#' + overlayId + ' .status-text').text(pct < 100 ? 'Mengunggah ' + pct + '%' : 'Memproses...');
            }
        };

        xhr.onload = function() {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    var res = JSON.parse(xhr.responseText);
                    if (res.success) {
                        $preview.html('<img src="' + res.url + '">');
                        $pathInput.val(res.path);
                        triggerAutoSave();
                        return;
                    }
                } catch(e) {}
            }
            $preview.html('<span style="color:#c00;font-size:12px;">Upload gagal. <a href="javascript:location.reload()" style="text-decoration:underline;">Coba lagi</a></span>');
        };

        xhr.onerror = function() {
            $preview.html('<span style="color:#c00;font-size:12px;">Upload gagal. <a href="javascript:location.reload()" style="text-decoration:underline;">Coba lagi</a></span>');
        };

        xhr.send(formData);
    }

    function removePackagingBlock(btn) {
        $(btn).closest('.packaging-block').remove();
    }

    function addPackagingDetail(containerId, type, blockId) {
        const container = $('#' + containerId);
        const html = `
            <div class="packaging-detail-row">
                <div class="row">
                    <div class="col-md-4">
                        <input type="text" class="form-control input-sm pkg-label" placeholder="Label" style="font-weight:600;">
                    </div>
                    <div class="col-md-1 detail-colon" style="text-align:center; padding-top:6px;">
                        <strong>:</strong>
                    </div>
                    <div class="col-md-6">
                        <textarea class="form-control input-sm pkg-value" placeholder="Diisi disini..." rows="2"></textarea>
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.packaging-detail-row').remove()" title="Hapus">
                            <i class="fa fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
        container.append(html);
    }

    function addPackagingBlockWithData(type, blockData) {
        const counter = type === 'primary' ? ++primaryBlockCounter : ++secondaryBlockCounter;
        const containerId = type + '-packaging-rows';
        const previewId = type + '-img-' + counter;
        const detailsId = type + '-details-' + counter;
        const imgInputId = type + '-img-input-' + counter;

        const hasImage = blockData.image && blockData.image !== '';
        const imgTag = hasImage
            ? '<img src="{{ asset('storage') }}/' + blockData.image + '">'
            : '<span style="color:#999;">Belum ada gambar</span>';

        const html = `
            <div class="packaging-block">
                <table style="width:100%; border-collapse:collapse;">
                    <tr>
                        <td style="width:30%; border-right:2px solid #333; position:relative;">
                            <button type="button" class="btn btn-danger btn-xs" onclick="removePackagingBlock(this)" style="position:absolute; top:5px; right:5px; z-index:10;" title="Hapus Baris Ini">
                                <i class="fa fa-trash"></i>
                            </button>
                            <div style="text-align:center;">
                                <div id="${previewId}" class="img-preview-area">${imgTag}</div>
                                <input type="file" id="${imgInputId}" accept="image/*" style="display:none;">
                                <button type="button" class="btn btn-info btn-sm" onclick="document.getElementById('${imgInputId}').click()">
                                    <i class="fa fa-upload"></i> ${hasImage ? 'Ganti Gambar' : 'Upload Gambar'}
                                </button>
                                <input type="hidden" id="${previewId}-path" class="packaging-image-path" data-type="${type}" data-block="${counter}" value="${blockData.image || ''}">
                            </div>
                        </td>
                        <td style="width:70%;">
                            <div id="${detailsId}" class="packaging-details-container"></div>
                            <button type="button" class="btn btn-success btn-xs" onclick="addPackagingDetail('${detailsId}', '${type}', ${counter})">
                                <i class="fa fa-plus"></i> Tambah Keterangan
                            </button>
                        </td>
                    </tr>
                </table>
            </div>
        `;

        $('#' + containerId).append(html);

        $('#' + imgInputId).on('change', function() {
            const file = this.files[0];
            if (!file) return;
            uploadImageFile(file, $('#' + previewId), $('#' + previewId + '-path'), type + '_packaging', counter);
        });

        if (blockData.details && Array.isArray(blockData.details)) {
            blockData.details.forEach(function(detail) {
                addPackagingDetail(detailsId, type, counter);
                const container = $('#' + detailsId);
                const lastRow = container.find('.packaging-detail-row').last();
                lastRow.find('input.pkg-label').val(detail.label || '');
                lastRow.find('textarea.pkg-value').val(detail.value || '');
            });
        }
    }

    // ====== MARKING DESIGN / DESAIN PENANDAAN KEMASAN ======
    function addMarkingSection(title, details, images) {
        const container = $('#marking-design-container');
        const sectionId = 'ms-' + Date.now();
        const imagesContainerId = 'ms-imgs-' + Date.now();

        const html = `
            <div class="marking-section">
                <div class="marking-section-header">
                    <div class="row">
                        <div class="col-md-10">
                            <input type="text" class="form-control marking-section-title" placeholder="Nama Bagian (contoh: Untuk Depan, Untuk Belakang)" value="${title || ''}" style="font-weight:600;">
                        </div>
                        <div class="col-md-2 text-right">
                            <button type="button" class="btn btn-danger btn-sm" onclick="$(this).closest('.marking-section').remove()" title="Hapus Section">
                                <i class="fa fa-trash"></i> Hapus Section
                            </button>
                        </div>
                    </div>
                </div>
                <div class="marking-section-body">
                    <div style="margin-bottom:20px;">
                        <h5 style="font-weight:600; margin-bottom:10px;"><i class="fa fa-image"></i> Gambar Marking Design</h5>
                        <div id="${imagesContainerId}" class="marking-images-container"></div>
                        <button type="button" class="btn btn-info btn-xs" onclick="addMarkingImage('${imagesContainerId}')">
                            <i class="fa fa-plus"></i> Tambah Gambar
                        </button>
                    </div>
                    <hr>
                    <div>
                        <h5 style="font-weight:600; margin-bottom:10px;"><i class="fa fa-list"></i> Keterangan</h5>
                        <div class="marking-details-container"></div>
                        <button type="button" class="btn btn-success btn-xs" onclick="addMarkingDetail(this)">
                            <i class="fa fa-plus"></i> Tambah Keterangan
                        </button>
                    </div>
                </div>
            </div>
        `;

        container.append(html);
        const section = container.find('.marking-section').last();

        if (details && Array.isArray(details)) {
            details.forEach(function(d) {
                addMarkingDetail(section.find('.btn-success')[0], d.label, d.value);
            });
        }

        if (images && Array.isArray(images)) {
            images.forEach(function(imgPath) {
                if (imgPath) {
                    addMarkingImageWithData(imagesContainerId, imgPath);
                }
            });
        }

        // If no images and no details provided, add one default image slot and one detail
        if ((!images || images.length === 0) && (!details || details.length === 0)) {
            addMarkingImage(imagesContainerId);
            addMarkingDetail(section.find('.btn-success')[0], '', '');
        }
    }

    function addMarkingImage(containerId) {
        const container = $('#' + containerId);
        const imageId = 'mip-' + Date.now();
        const inputId = 'mi-' + Date.now();

        const html = `
            <div class="marking-image-item">
                <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.marking-image-item').remove()" style="position:absolute; top:5px; right:5px; z-index:10;" title="Hapus Gambar">
                    <i class="fa fa-times"></i>
                </button>
                <div id="${imageId}" class="thumb">
                    <span style="color:#999; font-size:11px;">Belum ada gambar</span>
                </div>
                <input type="file" id="${inputId}" accept="image/*" style="display:none;">
                <button type="button" class="btn btn-info btn-xs" onclick="document.getElementById('${inputId}').click()" style="width:100%;">
                    <i class="fa fa-upload"></i> Upload
                </button>
                <input type="hidden" class="marking-image-path" value="">
            </div>
        `;

        container.append(html);

        $('#' + inputId).on('change', function() {
            const file = this.files[0];
            if (!file) return;
            const item = $(this).closest('.marking-image-item');
            const thumb = item.find('.thumb');
            const hiddenPath = item.find('.marking-image-path');

            thumb.html('<i class="fa fa-spinner fa-spin fa-2x"></i>');

            const sectionEl = container.closest('.marking-section');
            const sectionIdx = $('#marking-design-container > .marking-section').index(sectionEl);

            uploadImageFile(file, thumb, hiddenPath, 'marking_design', sectionIdx);
        });
    }

    function addMarkingImageWithData(containerId, imgPath) {
        // Add image slot and immediately fill it
        addMarkingImage(containerId);
        const container = $('#' + containerId);
        const item = container.find('.marking-image-item').last();
        const thumb = item.find('.thumb');
        const hiddenPath = item.find('.marking-image-path');

        thumb.html('<img src="{{ asset('storage') }}/' + imgPath + '">');
        hiddenPath.val(imgPath);
        item.find('.btn-info').text('Ganti');
    }

    function addMarkingDetail(btn, label, value) {
        const section = $(btn).closest('.marking-section');
        const container = section.find('.marking-details-container');

        const html = `
            <div class="row marking-detail-row" style="margin-bottom:10px; padding:8px; border-bottom:1px solid #eee;">
                <div class="col-md-4">
                    <input type="text" class="form-control input-sm marking-detail-label" placeholder="Label (contoh: Tipe, Finishing)" value="${label || ''}" style="font-weight:600;">
                </div>
                <div class="col-md-1 marking-colon" style="text-align:center; padding-top:6px;">
                    <strong>:</strong>
                </div>
                <div class="col-md-6">
                    <textarea class="form-control input-sm marking-detail-value" placeholder="Diisi disini..." rows="2">${value || ''}</textarea>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.marking-detail-row').remove()" title="Hapus">
                        <i class="fa fa-times"></i>
                    </button>
                </div>
            </div>
        `;
        container.append(html);
    }

    // ====== ADDITIONAL NOTES / KETERANGAN ======
    function addNoteSection(title, points) {
        const container = $('#additional-notes-container');
        const html = `
            <div class="note-section panel panel-default">
                <div class="panel-heading">
                    <div class="row">
                        <div class="col-md-10">
                            <input type="text" class="form-control input-sm note-title" placeholder="Judul Catatan" value="${title || ''}">
                        </div>
                        <div class="col-md-2 text-right">
                            <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.note-section').remove()"><i class="fa fa-trash"></i> Hapus</button>
                        </div>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="note-points-container"></div>
                    <button type="button" class="btn btn-default btn-xs" onclick="addNotePoint(this)"><i class="fa fa-plus"></i> Poin</button>
                </div>
            </div>
        `;
        container.append(html);

        if (points) {
            const section = container.find('.note-section').last();
            points.forEach(function(p) {
                addNotePoint(section.find('.btn-default')[0], p);
            });
        }
    }

    function addNotePoint(btn, value) {
        const section = $(btn).closest('.note-section');
        const container = section.find('.note-points-container');
        const html = `
            <div class="input-group" style="margin-bottom:4px;">
                <input type="text" class="form-control input-sm note-point" placeholder="Poin catatan" value="${value || ''}">
                <span class="input-group-btn">
                    <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.input-group').remove()"><i class="fa fa-times"></i></button>
                </span>
            </div>
        `;
        container.append(html);
    }

    // ====== SIGNATURES / TANDA TANGAN ======
    function addSignature(role, name, position, date, locked, signatureImage) {
        const container = $('#signatures-container');
        const sigId = ++sigBlockCounter;
        const isMaker = (role || '').trim() === 'Dibuat Oleh';
        function ro(v) { return locked && v && v.trim() ? ' readonly' : ''; }
        function bg(v) { return locked && v && v.trim() ? ' style="background:#f9f9f9;"' : ''; }

        const removeBtn = locked ? '' : '<button type="button" class="btn btn-danger btn-xs pull-right" onclick="$(this).closest(\'.sig-block\').remove()" title="Hapus"><i class="fa fa-times"></i></button>';
        const lockedBadge = '';

        var sigPreviewHtml = '<span style="color:#999;font-size:10px;">Tanda Tangan</span>';
        var sigVal = '';
        if (signatureImage && signatureImage.trim()) {
            sigPreviewHtml = '<img src="{{ asset('storage') }}/' + signatureImage + '" style="max-height:60px; max-width:100%;">';
            sigVal = signatureImage;
        }

        let html;
        if (isMaker) {
            html = `
                <div class="col-md-6 sig-block" data-sig-id="${sigId}" data-fixed="1" data-role="${role || ''}" data-name="${name || ''}" data-position="${position || ''}" data-date="${date || ''}" data-sig-image="${sigVal}" style="margin-bottom:20px;">
                    <div style="border:1px solid #ddd; border-radius:4px; padding:15px; background:#fff; height:100%;">
                        <div style="min-height:40px; font-weight:700; font-size:13px;">${role || 'Peran / Jabatan'}</div>
                        <div style="margin:15px 0; min-height:40px; text-align:center;">${sigVal ? sigPreviewHtml : ''}</div>
                        <div style="font-weight:600; border-bottom:1px solid #bbb; padding-bottom:2px; margin-bottom:6px;">${name || '&nbsp;'}</div>
                        <div style="border-bottom:1px solid #bbb; padding-bottom:2px; margin-bottom:6px;">${position || '&nbsp;'}</div>
                        <div style="border-bottom:1px solid #bbb; padding-bottom:2px; margin-bottom:6px;">${date || '&nbsp;'}</div>
                    </div>
                    <div style="margin-top:4px; min-height:20px;">
                        ${lockedBadge}
                    </div>
                </div>
            `;
        } else {
            html = `
                <div class="col-md-6 sig-block" data-sig-id="${sigId}" style="margin-bottom:20px;">
                    <div style="border:1px solid #ddd; border-radius:4px; padding:15px; background:#fff; height:100%;">
                        <div style="min-height:40px;">
                            <input type="text" class="form-control input-sm sig-role" placeholder="Peran / Jabatan" value="${role || ''}" style="font-weight:700; font-size:13px; border:none; border-bottom:1px solid #bbb; border-radius:0; background:transparent; padding:0;" readonly>
                        </div>
                        <div style="margin:15px 0;">
                            <div id="sig-preview-${sigId}" class="sig-img-area">${sigPreviewHtml}</div>
                            <div style="text-align:center; margin-top:6px;">
                                <button type="button" class="btn btn-xs btn-default" onclick="document.getElementById('sig-input-${sigId}').click()">
                                    <i class="fa fa-upload"></i> ${sigVal ? 'Ganti Tanda Tangan' : 'Upload Tanda Tangan'}
                                </button>
                            </div>
                            <input type="file" id="sig-input-${sigId}" accept="image/*" style="display:none;">
                            <input type="hidden" class="sig-image-path" value="${sigVal}">
                        </div>
                        <div style="margin-bottom:6px;">
                            <input type="text" class="form-control input-sm sig-name" placeholder="Nama lengkap" value="${name || ''}" style="border:none; border-bottom:1px solid #bbb; border-radius:0; background:transparent; padding:0; font-weight:600;">
                        </div>
                        <div style="margin-bottom:6px;">
                            <input type="text" class="form-control input-sm sig-position" placeholder="Jabatan" value="${position || ''}" style="border:none; border-bottom:1px solid #bbb; border-radius:0; background:transparent; padding:0;">
                        </div>
                        <div style="margin-bottom:6px;">
                            <input type="date" class="form-control input-sm sig-date" value="${date || ''}" style="border:none; border-bottom:1px solid #bbb; border-radius:0; background:transparent; padding:0;">
                        </div>
                    </div>
                    <div style="margin-top:4px; min-height:20px;">
                        ${lockedBadge}
                        ${removeBtn}
                    </div>
                </div>
            `;
        }

        container.append(html);

        if (isMaker) return;

        // Image upload handler
        $('#' + 'sig-input-' + sigId).on('change', function() {
            const file = this.files[0];
            if (!file) return;
            var $preview = $('#sig-preview-' + sigId);
            var $pathInput = $preview.siblings('.sig-image-path');
            var idx = container.find('.sig-block').index($preview.closest('.sig-block'));
            uploadImageFile(file, $preview, $pathInput, 'signatures', idx);
        });
    }

    // ====== LOAD EXISTING DATA ======
    // ====== AUTO-SAVE TRIGGERS ======
    $(document).on('input', '#guidance-form input, #guidance-form textarea', function() {
        triggerAutoSave();
    });

    $(document).ready(function() {
        const data = @json($guidance);

        if (data.primary_packaging && Array.isArray(data.primary_packaging)) {
            data.primary_packaging.forEach(function(block) {
                addPackagingBlockWithData('primary', block);
            });
        }
        if (data.secondary_packaging && Array.isArray(data.secondary_packaging)) {
            data.secondary_packaging.forEach(function(block) {
                addPackagingBlockWithData('secondary', block);
            });
        }
        if (data.marking_design) {
            data.marking_design.forEach(function(section) {
                addMarkingSection(section.section_title, section.details, section.images);
            });
        }
        if (data.additional_notes) {
            data.additional_notes.forEach(function(note) {
                addNoteSection(note.title, note.points);
            });
        }
        if (data.signatures) {
            data.signatures.forEach(function(sig) {
                var hasData = (sig.role && sig.role.trim()) || (sig.name && sig.name.trim()) || (sig.position && sig.position.trim()) || (sig.date && sig.date.trim());
                addSignature(sig.role, sig.name, sig.position, sig.date, hasData, sig.signature_image);
            });
        }

        initialLoadComplete = true;

        // Watch for DOM changes (element add/remove) to trigger auto-save
        var observer = new MutationObserver(function() {
            triggerAutoSave();
        });
        observer.observe(document.getElementById('guidance-form'), {
            childList: true,
            subtree: true
        });
    });

    // ====== FORM SUBMIT (manual save, same as auto-save) ======
    $('#guidance-form').on('submit', function(e) {
        e.preventDefault();
        clearToasts();
        clearTimeout(autoSaveTimer);
        doAutoSave();
    });

    function buildPackagingData(type) {
        const result = [];
        $('#' + type + '-packaging-rows .packaging-block').each(function() {
            const block = $(this);
            const pathInput = block.find('.packaging-image-path');
            const image = pathInput.val() || '';
            const details = [];
            block.find('.packaging-detail-row').each(function() {
                details.push({
                    label: $(this).find('.pkg-label').val() || '',
                    value: $(this).find('.pkg-value').val() || ''
                });
            });
            result.push({ image: image, details: details });
        });
        return result;
    }

    function buildMarkingData() {
        const result = [];
        $('#marking-design-container > .marking-section').each(function() {
            const section = $(this);
            const title = section.find('.marking-section-title').val() || '';
            const details = [];
            section.find('.marking-detail-row').each(function() {
                details.push({
                    label: $(this).find('.marking-detail-label').val() || '',
                    value: $(this).find('.marking-detail-value').val() || ''
                });
            });
            const images = [];
            section.find('.marking-image-path').each(function() {
                var val = $(this).val();
                if (val) images.push(val);
            });
            result.push({ section_title: title, images: images, details: details });
        });
        return result;
    }

    function buildNotesData() {
        const result = [];
        $('.note-section').each(function() {
            const title = $(this).find('.note-title').val() || '';
            const points = [];
            $(this).find('.note-point').each(function() {
                points.push($(this).val() || '');
            });
            result.push({ title: title, points: points });
        });
        return result;
    }

    function buildSignaturesData() {
        const result = [];
        $('.sig-block').each(function() {
            var $block = $(this);
            if ($block.find('.sig-role').length) {
                result.push({
                    role: $block.find('.sig-role').val() || '',
                    name: $block.find('.sig-name').val() || '',
                    position: $block.find('.sig-position').val() || '',
                    date: $block.find('.sig-date').val() || '',
                    signature_image: $block.find('.sig-image-path').val() || ''
                });
            } else {
                result.push({
                    role: $block.data('role') || '',
                    name: $block.data('name') || '',
                    position: $block.data('position') || '',
                    date: $block.data('date') || '',
                    signature_image: $block.data('sig-image') || ''
                });
            }
        });
        return result;
    }
    </script>
    @endif
</body>
</html>
