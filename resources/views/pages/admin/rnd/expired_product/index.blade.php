@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row" style="margin-bottom:15px;">
    <div class="col-md-12">
        <div class="status-filter-container">
            <div class="status-nav-wrapper">
                <ul class="status-nav">
                    <li class="status-item">
                        <a href="javascript:void(0)" class="status-link status-filter active" data-filter="all">
                            <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                            <div class="status-info">
                                <span class="status-label">Semua</span>
                                <span class="status-count">{{ $totalCount }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="javascript:void(0)" class="status-link status-filter" data-filter="belum">
                            <span class="status-icon bg-danger"><i class="fa fa-clock-o"></i></span>
                            <div class="status-info">
                                <span class="status-label">Belum Ada Expired</span>
                                <span class="status-count">{{ $belumCount }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="javascript:void(0)" class="status-link status-filter" data-filter="sudah">
                            <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                            <div class="status-info">
                                <span class="status-label">Sudah Ada Expired</span>
                                <span class="status-count">{{ $sudahCount }}</span>
                            </div>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('error') }}
                    </div>
                @endif

                <div class="table-responsive">
                    <div style="margin-bottom:12px; display:flex; gap:8px; flex-wrap:wrap;">
                        <a href="#" id="btnExport" class="btn btn-sm btn-success">
                            <i class="fa fa-file-excel-o"></i> Export Excel
                        </a>
                        @can('edit rnd expired products')
                        <button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#modalImport">
                            <i class="fa fa-upload"></i> Import Excel
                        </button>
                        @endcan
                        <span class="help-block" style="margin:6px 0 0 4px;">Export mengikuti filter aktif (Semua / Belum / Sudah). Kolom: Nama Produk, No Batch, Expired Date.</span>
                    </div>
                    <table id="expired-table" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>Batch / Produksi</th>
                                <th>No. Formulasi</th>
                                <th>Produk</th>
                                <th>Tgl Produksi</th>
                                <th>Expired Date</th>
                                <th style="width:120px;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Modal Input Expired Date --}}
<div class="modal fade" id="modalExpired" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form method="POST" action="" id="formExpired">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Input Expired Date</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Batch Number</label>
                        <p class="form-control-static"><strong id="batchDisplay">-</strong></p>
                    </div>
                    <div class="form-group">
                        <label>Produk</label>
                        <p class="form-control-static" id="produkDisplay">-</p>
                    </div>
                    <div class="form-group">
                        <label>Expired Date <span style="color:red;">*</span></label>
                        <input type="month" name="expired_date" id="expiredDateInput" class="form-control" required>
                        <p class="help-block">Format: MM/YYYY (contoh: 07/2026)</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Import Expired Date --}}
@can('edit rnd expired products')
<div class="modal fade" id="modalImport" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formImport" enctype="multipart/form-data">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Import Expired Date via Excel</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>File Excel <span style="color:red;">*</span></label>
                        <input type="file" name="file" id="importFile" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <p class="help-block">
                            Gunakan file hasil <strong>Export Excel</strong>. Kolom yang dibaca: <strong>No Batch</strong> (kolom C) & <strong>Expired Date</strong> (kolom D, format MM/YYYY contoh: 07/2026).<br>
                            Kolom <strong>Nama Produk</strong> hanya info dan diabaikan saat import. Data dicocokkan berdasarkan <strong>No Batch</strong>.
                        </p>
                    </div>
                    <div id="importResult" style="display:none; margin-top:10px;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" id="btnImportSubmit" class="btn btn-warning"><i class="fa fa-upload"></i> Upload & Update</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan
@endsection

@push('styles')
<style>
    .status-nav-wrapper {
        overflow-x: auto;
        padding-bottom: 10px;
    }
    .status-nav-wrapper::-webkit-scrollbar { display: none; }
    .status-nav {
        display: flex;
        list-style: none;
        padding: 0;
        margin: 0;
        gap: 12px;
        min-width: max-content;
    }
    .status-item { flex: 1; }
    .status-link {
        display: flex;
        align-items: center;
        padding: 10px 15px;
        background: #fff;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        text-decoration: none !important;
        transition: all 0.2s ease-in-out;
    }
    .status-link:hover { background: #fcfcfc; border-color: #ccc; }
    .status-link.active {
        border-color: #337ab7;
        background: #f4f8fb;
        border-width: 2px;
    }
    .status-icon {
        width: 32px; height: 32px; border-radius: 6px;
        display: flex; align-items: center; justify-content: center;
        margin-right: 12px; color: #fff; font-size: 14px;
    }
    .bg-gray { background-color: #808b96; }
    .bg-info { background-color: #3498db; }
    .bg-warning { background-color: #f39c12; }
    .bg-primary { background-color: #337ab7; }
    .bg-success { background-color: #27ae60; }
    .bg-danger { background-color: #e74c3c; }
    .status-info { display: flex; flex-direction: column; }
    .status-label {
        font-size: 11px; color: #888; font-weight: 600;
        text-transform: uppercase; line-height: 1; margin-bottom: 4px;
    }
    .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
    .status-link.active .status-label { color: #337ab7; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    let currentFilter = 'all';

    const table = $('#expired-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("expired-products.index") }}',
            data: function (d) {
                d.filter = currentFilter;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'batch_no', name: 'batch_no' },
            { data: 'no_formulasi', name: 'f.formula_no' },
            { data: 'produk', name: 'produk', orderable: false },
            { data: 'production_date', name: 'production_date', searchable: false },
            { data: 'expired_date_display', name: 'expired_date', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ],
        order: [],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data.",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });

    $('.status-filter').on('click', function (e) {
        e.preventDefault();
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentFilter = $(this).data('filter');
        table.ajax.reload();
    });

    $('#btnExport').on('click', function (e) {
        e.preventDefault();
        var exportUrl = '{{ route("expired-products.export") }}' + '?filter=' + currentFilter;
        window.location.href = exportUrl;
    });

    $(document).on('click', '.btn-input-expired', function () {
        var itemId = $(this).data('item-id');
        var batch = $(this).data('batch');
        var produk = $(this).data('produk');
        var expired = $(this).data('expired');
        var url = '{{ route("expired-products.update", "__ID__") }}'.replace('__ID__', itemId);
        $('#batchDisplay').text(batch);
        $('#produkDisplay').text(produk);
        $('#expiredDateInput').val(expired);
        $('#formExpired').attr('action', url);
        $('#modalExpired').modal('show');
    });

    // Import Excel via AJAX
    $('#formImport').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('#btnImportSubmit');
        var $result = $('#importResult');
        var file = $('#importFile')[0].files[0];

        if (!file) {
            $result.removeClass().addClass('alert alert-warning').html('<i class="fa fa-exclamation-circle"></i> Pilih file Excel terlebih dahulu.').show();
            return;
        }

        var formData = new FormData(this);
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        $result.hide().removeClass();

        $.ajax({
            url: '{{ route("expired-products.import") }}',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            success: function (res) {
                $btn.prop('disabled', false).html('<i class="fa fa-upload"></i> Upload & Update');
                if (res.success) {
                    $result.removeClass().addClass('alert alert-success').html('<i class="fa fa-check-circle"></i> ' + res.message).show();
                    table.ajax.reload(null, false);
                    // Auto close modal after 2s
                    setTimeout(function () {
                        $('#modalImport').modal('hide');
                        $('#importFile').val('');
                        $result.hide();
                    }, 2000);
                } else {
                    $result.removeClass().addClass('alert alert-danger').html('<i class="fa fa-times-circle"></i> ' + (res.message || 'Import gagal')).show();
                }
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html('<i class="fa fa-upload"></i> Upload & Update');
                var msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                else if (xhr.responseJSON && xhr.responseJSON.errors) msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                $result.removeClass().addClass('alert alert-danger').html('<i class="fa fa-times-circle"></i> ' + msg).show();
            }
        });
    });

    // Reset modal when closed
    $('#modalImport').on('hidden.bs.modal', function () {
        $('#formImport')[0].reset();
        $('#importResult').hide().removeClass();
    });
});
</script>
@endpush
