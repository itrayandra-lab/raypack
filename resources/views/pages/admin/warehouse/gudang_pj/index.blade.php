@extends('layouts.admin.app')
@section('title', 'Stok Gudang Produk Jadi')
@section('content')
<style>
    .table-responsive { overflow-x: visible; }
    .table-responsive .dropdown-menu { position: absolute !important; }
    .dt-toolbar { margin-bottom: 12px; }
    #table-search { max-width: 320px; }
</style>
<div class="row">
    <div class="col-md-12">

        {{-- Filter Card --}}
        <div class="panel panel-default">
            <div class="panel-heading" style="cursor:pointer;" data-toggle="collapse" data-target="#filter-collapse">
                <h3 class="panel-title"><i class="fa fa-filter"></i> Filter Pencarian <span class="caret"></span></h3>
            </div>
            <div class="panel-body collapse" id="filter-collapse">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Status QC</label>
                            <select id="filter-status-qc" class="form-control">
                                <option value="">Semua Status QC</option>
                                @foreach(['Check QC', 'Release', 'Tolak', 'Karantina'] as $s)
                                    <option value="{{ $s }}">{{ $s }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Dari Tanggal</label>
                            <input type="date" id="filter-date-from" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Sampai Tanggal</label>
                            <input type="date" id="filter-date-to" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <div>
                                <button type="button" id="btn-filter" class="btn btn-primary"><i class="fa fa-search"></i> Cari</button>
                                <button type="button" id="btn-reset" class="btn btn-default"><i class="fa fa-times"></i> Reset</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Card --}}
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title" style="margin:0">Stok Gudang Produk Jadi</h3>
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

                {{-- Toolbar: button kiri, search kanan --}}
                <div class="row dt-toolbar">
                    <div class="col-sm-6">
                        <a href="{{ route('warehouse.gudang-pj.create') }}" class="btn btn-success btn-sm">
                            <i class="fa fa-plus"></i> Tambah Produk Jadi
                        </a>
                        <a href="{{ route('warehouse.gudang-pj.receiving') }}" class="btn btn-info btn-sm">
                            <i class="fa fa-inbox"></i> Penerimaan
                        </a>
                        <a href="{{ route('warehouse.gudang-pj.pengeluaran') }}" class="btn btn-warning btn-sm">
                            <i class="fa fa-sign-out"></i> Pengeluaran
                        </a>
                    </div>
                    <div class="col-sm-6">
                        <div class="input-group pull-right" style="max-width:320px;">
                            <input type="text" id="table-search" class="form-control input-sm" placeholder="Cari batch / produk...">
                            <span class="input-group-btn">
                                <button type="button" id="btn-search" class="btn btn-primary btn-sm"><i class="fa fa-search"></i></button>
                                <button type="button" id="btn-clear-search" class="btn btn-default btn-sm"><i class="fa fa-times"></i></button>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="finishgood-table" class="table table-bordered table-hover table-striped" style="width:100%">
                        <thead>
                            <tr>
                                <th width="4%">#</th>
                                <th>Batch Number</th>
                                <th>Nama Produk</th>
                                <th>Tanggal Masuk</th>
                                <th>Exp. Date</th>
                                <th>Qty Total</th>
                                <th>Qty Tersedia</th>
                                <th>Qty Reserved</th>
                                <th>Status QC</th>
                                <th width="8%">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });

    const table = $('#finishgood-table').DataTable({
        processing: true,
        serverSide: true,
        searching: true,
        // Hilangkan search bawaan, pakai #table-search di toolbar atas kanan
        dom: 'rt<"row"<"col-sm-5"i><"col-sm-7"p>>',
        ajax: {
            url: "{{ route('warehouse.gudang-pj.index') }}",
            data: function (d) {
                d.status_qc = $('#filter-status-qc').val();
                d.date_from = $('#filter-date-from').val();
                d.date_to   = $('#filter-date-to').val();
                // DataTables sudah mengirim d.search.value dari table.search()
            }
        },
        columns: [
            { data: 'DT_RowIndex',          orderable: false, searchable: false, className: 'text-center' },
            { data: 'batch_number_display', name: 'batch_number' },
            { data: 'produk_label',         orderable: false, searchable: false },
            { data: 'tanggal_masuk',        name: 'date_in' },
            { data: 'expiry_display',       name: 'expiry_date' },
            { data: 'qty_total_display',    orderable: false, searchable: false },
            { data: 'qty_available_display', orderable: false, searchable: false },
            { data: 'qty_reserved_display', orderable: false, searchable: false },
            { data: 'status_qc_display',   name: 'status_qc' },
            { data: 'action',               orderable: false, searchable: false },
        ],
        order: [[3, 'desc']],
        language: {
            processing:   "Memproses...",
            lengthMenu:   "Tampilkan _MENU_ data",
            zeroRecords:  "Belum ada data stok produk jadi.",
            info:         "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty:    "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search:       "Cari:",
            paginate: { first: "Pertama", last: "Terakhir", next: "Selanjutnya", previous: "Sebelumnya" }
        }
    });

    // Search toolbar kanan atas -> DataTables global search (debounce 400ms)
    let searchTimer = null;
    $('#table-search').on('keyup', function () {
        clearTimeout(searchTimer);
        const val = this.value;
        searchTimer = setTimeout(function () {
            table.search(val).draw();
        }, 400);
    });
    $('#btn-search').on('click', function () {
        table.search($('#table-search').val()).draw();
    });
    $('#btn-clear-search').on('click', function () {
        $('#table-search').val('');
        table.search('').draw();
    });

    $('#btn-filter').on('click', function () {
        table.ajax.reload();
    });

    $('#btn-reset').on('click', function () {
        $('#filter-status-qc').val('');
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');
        $('#table-search').val('');
        table.search('').ajax.reload();
    });

    // Hapus via AJAX DELETE (soft delete), lalu reload tanpa reset paging
    $(document).on('click', '.btn-delete-pj', function (e) {
        e.preventDefault();
        const url = $(this).data('url');
        const batch = $(this).data('batch');
        if (!confirm('Yakin hapus batch ' + batch + '? Data dihapus sementara (soft delete) dan riwayat tetap tersimpan.')) {
            return;
        }
        $.ajax({
            url: url,
            type: 'POST',
            data: { _method: 'DELETE' },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function (res) {
                alert(res.message || 'Data berhasil dihapus.');
                table.ajax.reload(null, false);
            },
            error: function (xhr) {
                let msg = 'Gagal menghapus data.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                alert(msg);
            }
        });
    });
});
</script>
@endpush
