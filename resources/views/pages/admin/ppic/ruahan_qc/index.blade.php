@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<style>
    .status-nav-wrapper { overflow-x: auto; padding-bottom: 10px; }
    .status-nav-wrapper::-webkit-scrollbar { display: none; }
    .status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 12px; min-width: max-content; }
    .status-item { flex: 1; }
    .status-link { display: flex; align-items: center; padding: 10px 15px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important; transition: all 0.2s ease-in-out; }
    .status-link:hover { background: #fcfcfc; border-color: #ccc; }
    .status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
    .status-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-right: 12px; color: #fff; font-size: 14px; }
    .bg-gray { background-color: #808b96; }
    .bg-primary { background-color: #337ab7; }
    .bg-success { background-color: #27ae60; }
    .bg-danger { background-color: #e74c3c; }
    .bg-warning { background-color: #f0ad4e; }
    .bg-info { background-color: #5bc0de; }
    .status-info { display: flex; flex-direction: column; }
    .status-label { font-size: 11px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
    .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
    .status-link.active .status-label { color: #337ab7; }
    .table-responsive { overflow-x: visible; }
    .table-responsive .dropdown-menu { position: absolute !important; }
    /* Tombol Cek Ruahan kiri + Search kanan, sejajar */
    .dt-top { margin-bottom: 10px; }
    .dt-top > div { display: flex; align-items: center; }
    .dt-top-left { justify-content: flex-start; gap: 6px; flex-wrap: wrap; }
    #ruahan-qc-table_filter { display: flex; align-items: center; justify-content: flex-end; gap: 8px; margin: 0; width: 100%; }
    #ruahan-qc-table_filter label { margin: 0; font-weight: normal; }
    /* Info kiri + Length tengah + Pagination kanan, sejajar tabel */
    .dt-bottom { margin-top: 10px; }
    .dt-bottom > div { display: flex; align-items: center; min-height: 34px; }
    .dt-bottom > div:first-child { justify-content: flex-start; }
    .dt-bottom > div:nth-child(2) { justify-content: center; }
    .dt-bottom > div:last-child { justify-content: flex-end; }
    .dt-bottom .dataTables_info { padding-top: 0; white-space: nowrap; }
    #ruahan-qc-table_length { text-align: center; }
    #ruahan-qc-table_length label { margin: 0; font-weight: normal; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; }
    #ruahan-qc-table_length select { width: auto; display: inline-block; margin: 0; }
    #ruahan-qc-table_paginate { text-align: right; }
    #ruahan-qc-table_paginate .pagination { margin: 0; vertical-align: middle; }
    #ruahan-qc-table_paginate .pagination > li > a { padding: 5px 10px; }
</style>
<div class="row" style="margin-bottom:15px;">
    <div class="col-md-12">
        <div class="status-nav-wrapper">
            <ul class="status-nav">
                <li class="status-item">
                    <a href="{{ route('ppic.ruahan-qc.index', ['status' => 'all']) }}" class="status-link {{ $statusFilter === 'all' ? 'active' : '' }}" data-status="all">
                        <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                        <div class="status-info"><span class="status-label">Semua</span><span class="status-count">{{ $statusCounts['all'] }}</span></div>
                    </a>
                </li>
                <li class="status-item">
                    <a href="{{ route('ppic.ruahan-qc.index', ['status' => 'draft']) }}" class="status-link {{ $statusFilter === 'draft' ? 'active' : '' }}" data-status="draft">
                        <span class="status-icon bg-gray"><i class="fa fa-pencil"></i></span>
                        <div class="status-info"><span class="status-label">Draft</span><span class="status-count">{{ $statusCounts['draft'] }}</span></div>
                    </a>
                </li>
                <li class="status-item">
                    <a href="{{ route('ppic.ruahan-qc.index', ['status' => 'pending']) }}" class="status-link {{ $statusFilter === 'pending' ? 'active' : '' }}" data-status="pending">
                        <span class="status-icon bg-info"><i class="fa fa-hourglass-half"></i></span>
                        <div class="status-info"><span class="status-label">Pending</span><span class="status-count">{{ $statusCounts['pending'] }}</span></div>
                    </a>
                </li>
                <li class="status-item">
                    <a href="{{ route('ppic.ruahan-qc.index', ['status' => 'diterima']) }}" class="status-link {{ $statusFilter === 'diterima' ? 'active' : '' }}" data-status="diterima">
                        <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                        <div class="status-info"><span class="status-label">Diterima</span><span class="status-count">{{ $statusCounts['diterima'] }}</span></div>
                    </a>
                </li>
                <li class="status-item">
                    <a href="{{ route('ppic.ruahan-qc.index', ['status' => 'revisi']) }}" class="status-link {{ $statusFilter === 'revisi' ? 'active' : '' }}" data-status="revisi">
                        <span class="status-icon bg-warning"><i class="fa fa-repeat"></i></span>
                        <div class="status-info"><span class="status-label">Revisi</span><span class="status-count">{{ $statusCounts['revisi'] }}</span></div>
                    </a>
                </li>
                <li class="status-item">
                    <a href="{{ route('ppic.ruahan-qc.index', ['status' => 'ditolak']) }}" class="status-link {{ $statusFilter === 'ditolak' ? 'active' : '' }}" data-status="ditolak">
                        <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                        <div class="status-info"><span class="status-label">Ditolak</span><span class="status-count">{{ $statusCounts['ditolak'] }}</span></div>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title" style="margin:0;">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
                @endif
                <div class="table-responsive">
                    <table id="ruahan-qc-table" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>QC / Batch</th>
                                <th>Produk</th>
                                <th>Tanggal / Checker</th>
                                <th>Status</th>
                                <th style="width:100px;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@can('ppic.produksi.update')
<div class="modal fade" id="importRuahanModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="import-ruahan-form" enctype="multipart/form-data">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-upload"></i> Import Migrasi Ruahan QC</h4>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        Mirror 5 tabel DB, relasi pakai <code>batch_no</code> (bukan id) — mis. <code>1026 004</code>.<br>
                        Sheet <code>t_mixing_qc</code>: 1 baris = 1 QC. Wajib: <code>batch_no</code>, <code>product_name</code>, <code>status</code>.<br>
                        Sheet <code>t_mixing_qc_item</code>: 1 baris = 1 poin 1 batch (9 baris per batch).<br>
                        Sheet <code>t_mixing_qc_visco</code>: 1 baris = 1 sampel visco (kolom <code>qc_round</code> penanda round).<br>
                        Sheet <code>t_mixing_qc_record</code>: histori header per round. Wajib: <code>batch_no</code>, <code>qc_round</code>, <code>status</code>.<br>
                        Sheet <code>t_mixing_qc_item_record</code>: histori poin per round. Wajib: <code>batch_no</code>, <code>qc_round</code>, <code>point_pengecekan</code>.<br>
                        Batch harus sudah ada di data produksi. Batch yang sudah ada di QC dilewati (skip); histori yang sudah ada tidak diduplikat.<br>
                        Status QC: <code>draft, pending, diterima, revisi, ditolak</code>.
                        Status poin: <code>sesuai / tidak_sesuai</code>.
                    </div>
                    <div class="form-group">
                        <label>Pilih File Excel <span class="text-danger">*</span></label>
                        <input type="file" name="file" id="import_ruahan_file" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <small class="text-muted">Format: .xlsx, .xls, .csv (maks 10MB)</small>
                    </div>
                    <div class="form-group">
                        <a href="{{ route('ppic.ruahan-qc.template') }}" class="btn btn-warning btn-sm"><i class="fa fa-download"></i> Download Template Excel</a>
                    </div>
                    <div id="import-ruahan-result" style="display:none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="import-ruahan-btn"><i class="fa fa-upload"></i> Import</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    let currentStatus = '{{ $statusFilter }}';
    const exportUrlBase = '{{ route('ppic.ruahan-qc.export') }}';
    @can('ppic.produksi.update')
    const batchBaruUrl = '{{ route('ppic.ruahan-qc.create') }}';
    const templateUrl = '{{ route('ppic.ruahan-qc.template') }}';
    const importUrl = '{{ route('ppic.ruahan-qc.import') }}';
    const topLeftBtns = '<a href="' + batchBaruUrl + '" class="btn btn-success btn-sm"><i class="fa fa-plus"></i> Cek Ruahan</a>'
        + ' <a href="javascript:void(0)" id="btn-export-ruahan" class="btn btn-primary btn-sm"><i class="fa fa-file-excel-o"></i> Export</a>'
        + ' <a href="' + templateUrl + '" class="btn btn-warning btn-sm"><i class="fa fa-download"></i> Template</a>'
        + ' <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#importRuahanModal"><i class="fa fa-upload"></i> Import</button>';
    @else
    const importUrl = '';
    const topLeftBtns = '<a href="javascript:void(0)" id="btn-export-ruahan" class="btn btn-primary btn-sm"><i class="fa fa-file-excel-o"></i> Export</a>';
    @endcan
    const table = $('#ruahan-qc-table').DataTable({
        processing: true,
        serverSide: true,
        // atas: tombol Cek Ruahan kiri + search kanan
        // bawah: info | length | pagination dalam 1 baris sejajar
        dom: '<"row dt-top"<"col-sm-6 dt-top-left"><"col-sm-6"f>>rt<"row dt-bottom"<"col-sm-4"i><"col-sm-4"l><"col-sm-4"p>>',
        ajax: {
            url: '{{ route('ppic.ruahan-qc.index') }}',
            data: function (d) { d.status = currentStatus; }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'qc_info', name: 'qc_info', orderable: false },
            { data: 'produk', name: 'produk', orderable: false },
            { data: 'tgl', name: 'tgl', orderable: false, searchable: false },
            { data: 'status', name: 'status', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ],
        order: [],
        initComplete: function () {
            // Tombol aksi di kiri atas, sejajar search
            $('.dt-top-left').html(topLeftBtns);
        },
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Belum ada record ruahan.",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: { first: "Pertama", last: "Terakhir", next: "Selanjutnya", previous: "Sebelumnya" }
        }
    });

    $('.status-link').on('click', function (e) {
        e.preventDefault();
        $('.status-link').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    $(document).on('click', '#btn-export-ruahan', function () {
        window.location.href = exportUrlBase + '?status=' + currentStatus;
    });

    $('#import-ruahan-form').on('submit', function (e) {
        e.preventDefault();
        const fileInput = $('#import_ruahan_file')[0];
        if (!fileInput.files.length) { return; }
        const fd = new FormData();
        fd.append('file', fileInput.files[0]);
        fd.append('_token', '{{ csrf_token() }}');
        const btn = $('#import-ruahan-btn');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengimpor...');
        $('#import-ruahan-result').hide().html('');
        $.ajax({
            url: importUrl,
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (res) {
                $('#import-ruahan-result').show().html('<div class="alert alert-success">' + res.message + '</div>');
                table.ajax.reload();
            },
            error: function (xhr) {
                let msg = 'Gagal import.';
                if (xhr.responseJSON && xhr.responseJSON.message) { msg = xhr.responseJSON.message; }
                else if (xhr.responseJSON && xhr.responseJSON.errors && xhr.responseJSON.errors.file) { msg = xhr.responseJSON.errors.file.join('<br>'); }
                $('#import-ruahan-result').show().html('<div class="alert alert-danger">' + msg + '</div>');
            },
            complete: function () {
                btn.prop('disabled', false).html('<i class="fa fa-upload"></i> Import');
            }
        });
    });
});
</script>
@endpush
