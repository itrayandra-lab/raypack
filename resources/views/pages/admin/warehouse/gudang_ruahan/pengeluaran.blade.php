@extends('layouts.admin.app')
@section('title', 'Riwayat Pengeluaran Stok Ruahan')

@push('styles')
<style>
.select2-container--default .select2-selection--single {
    height: 34px; border: 1px solid #d2d6de; border-radius: 4px;
}
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 32px; padding-left: 12px; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 32px; }
</style>
@endpush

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
                <h3 class="panel-title" style="margin:0">Riwayat Pengeluaran Stok Ruahan</h3>
                <div class="panel-options" style="margin:0">
                    <a href="{{ route('warehouse.gudang-ruahan.index') }}" class="btn btn-sm btn-default">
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

                <div class="table-responsive">
                    <table id="movements-table" class="table table-bordered table-hover table-striped" style="width:100%">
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

    // ---- DataTable ----
    let filterDateFrom = '';
    let filterDateTo   = '';

    const table = $('#movements-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.gudang-ruahan.pengeluaran') }}",
            data: function (d) {
                d.date_from = filterDateFrom;
                d.date_to   = filterDateTo;
            }
        },
        columns: [
            { data: 'DT_RowIndex',                orderable: false, searchable: false, className: 'text-center' },
            { data: 'tanggal_keluar',             name: 'transaction_date' },
            { data: 'batch_number_display',       name: 'batch_number' },
            { data: 'produk_label',               name: 'produk_label' },
            { data: 'qty_out_display',            orderable: false, searchable: false },
            { data: 'reference_no_display',       name: 'reference_no' },
            { data: 'creator_name',               name: 'creator.name' },
            { data: 'notes_display',              name: 'notes' },
            { data: 'action',                     orderable: false, searchable: false, className: 'text-center' },
        ],
        order: [[1, 'desc']],
        language: {
            processing:   "Memproses...",
            lengthMenu:   "Tampilkan _MENU_ data",
            zeroRecords:  "Belum ada riwayat pengeluaran",
            info:         "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty:    "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search:       "Cari:",
            paginate: {
                first:    "Pertama",
                last:     "Terakhir",
                next:     "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });

    // ---- Filter ----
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

    // ---- Delete pengeluaran ----
    $(document).on('click', '.btn-delete-pengeluaran', function (e) {
        e.preventDefault();
        var id    = $(this).data('id');
        var batch = $(this).data('batch');
        Swal.fire({
            title: 'Hapus Pengeluaran?',
            text: 'Stok "' + batch + '" akan dikembalikan. Lanjutkan?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dd4b39',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("warehouse.gudang-ruahan.pengeluaran.destroy", ["movement" => ":id"]) }}'.replace(':id', id),
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    success: function (res) {
                        if (res.success) {
                            Swal.fire('Berhasil', res.message, 'success');
                            table.ajax.reload(null, false);
                        } else {
                            Swal.fire('Gagal', res.message || 'Terjadi kesalahan.', 'error');
                        }
                    },
                    error: function (xhr) {
                        var msg = 'Terjadi kesalahan.';
                        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                        Swal.fire('Gagal', msg, 'error');
                    }
                });
            }
        });
    });

});
</script>
@endpush
