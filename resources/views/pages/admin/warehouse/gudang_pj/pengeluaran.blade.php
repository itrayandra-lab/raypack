@extends('layouts.admin.app')
@section('title', 'Riwayat Pengeluaran Produk Jadi')
@section('content')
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
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-filter" class="btn btn-primary btn-block">
                                <i class="fa fa-search"></i> Cari
                            </button>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-reset" class="btn btn-default btn-block">
                                <i class="fa fa-times"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Card --}}
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title" style="margin:0">Riwayat Pengeluaran Produk Jadi</h3>
                <div class="panel-options" style="margin:0">
                    <a href="{{ route('warehouse.gudang-pj.index') }}" class="btn btn-sm btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali ke Stok
                    </a>
                </div>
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

                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    Halaman ini menampilkan rekap semua pengeluaran produk jadi yang telah diproses (termasuk pengeluaran per dus).
                    Untuk pengeluaran baru, gunakan tombol <strong>Pengeluaran</strong> pada halaman daftar stok.
                </div>

                <div class="table-responsive">
                    <table id="pengeluaran-table" class="table table-bordered table-hover table-striped" style="width:100%">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th>Tanggal</th>
                                <th>Batch</th>
                                <th>Produk</th>
                                <th>Qty Keluar</th>
                                <th>Referensi</th>
                                <th>Diproses Oleh</th>
                                <th>Catatan</th>
                                <th width="10%">Aksi</th>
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
    let filterDateFrom = '';
    let filterDateTo   = '';

    const table = $('#pengeluaran-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.gudang-pj.pengeluaran') }}",
            data: function (d) {
                d.date_from = filterDateFrom;
                d.date_to   = filterDateTo;
            }
        },
        columns: [
            { data: 'DT_RowIndex',          orderable: false, searchable: false, className: 'text-center' },
            { data: 'tanggal_keluar',       name: 'transaction_date' },
            { data: 'batch_number_display', name: 'batch_number' },
            { data: 'produk_label',         orderable: false, searchable: false },
            { data: 'qty_out_display',      orderable: false, searchable: false },
            { data: 'reference_no_display', name: 'reference_no' },
            { data: 'creator_name',         name: 'creator.name' },
            { data: 'notes_display',        name: 'notes' },
            { data: 'action',               orderable: false, searchable: false, className: 'text-center' },
        ],
        order: [[1, 'desc']],
        language: {
            processing:   "Memproses...",
            lengthMenu:   "Tampilkan _MENU_ data",
            zeroRecords:  "Belum ada riwayat pengeluaran produk jadi",
            info:         "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty:    "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search:       "Cari:",
            paginate: { first: "Pertama", last: "Terakhir", next: "Selanjutnya", previous: "Sebelumnya" }
        }
    });

    $('#btn-filter').on('click', function () {
        filterDateFrom = $('#filter-date-from').val();
        filterDateTo   = $('#filter-date-to').val();
        table.ajax.reload();
    });

    $('#btn-reset').on('click', function () {
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');
        filterDateFrom = '';
        filterDateTo   = '';
        table.ajax.reload();
    });
});
</script>
@endpush
