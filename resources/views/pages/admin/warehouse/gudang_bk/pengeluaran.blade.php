@extends('layouts.admin.app')
@section('title', 'Riwayat Pengeluaran Bahan Pengemas')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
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
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-filter"></i> Filter Pencarian</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Supplier</label>
                            <select id="filter-supplier" class="form-control select2" style="width:100%">
                                <option value="">Semua Supplier</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}">{{ $sup->supplier_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Diproses Oleh</label>
                            <select id="filter-creator" class="form-control select2" style="width:100%">
                                <option value="">Semua User</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Dari Tanggal</label>
                            <input type="date" id="filter-date-from" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Sampai Tanggal</label>
                            <input type="date" id="filter-date-to" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-1">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-filter" class="btn btn-primary btn-block">
                                <i class="fa fa-search"></i> Cari
                            </button>
                        </div>
                    </div>
                    <div class="col-md-1">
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
            <div class="panel-heading">
                <h3 class="panel-title">Riwayat Pengeluaran Bahan Pengemas</h3>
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
                    Halaman ini menampilkan riwayat semua pengeluaran bahan pengemas yang telah diproses.
                </div>

                <div class="table-responsive">
                    <table id="movements-table" class="table table-bordered table-hover table-striped" style="width:100%">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th>Tanggal Transaksi</th>
                                <th>Batch Number</th>
                                <th>Item</th>
                                <th>Supplier</th>
                                <th>Qty Keluar</th>
                                <th>Referensi</th>
                                <th>Diproses Oleh</th>
                                <th>Waktu Proses</th>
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
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    $('.select2').select2({
        placeholder: 'Pilih...',
        allowClear: true,
        language: { noResults: function() { return "Tidak ada hasil"; } }
    });

    let filterSupplier = '';
    let filterCreator  = '';
    let filterDateFrom = '';
    let filterDateTo   = '';

    const table = $('#movements-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.gudang-bk.pengeluaran') }}",
            data: function (d) {
                d.supplier_id = filterSupplier;
                d.creator_id  = filterCreator;
                d.date_from   = filterDateFrom;
                d.date_to     = filterDateTo;
            }
        },
        columns: [
            { data: 'DT_RowIndex',              orderable: false, searchable: false, className: 'text-center' },
            { data: 'transaction_date_display', name: 'transaction_date' },
            { data: 'batch_number_display',     name: 'batch_number' },
            { data: 'item_name',                name: 'stock.packagingType.package_name' },
            { data: 'supplier_name',            name: 'stock.supplier.supplier_name' },
            { data: 'qty_out_display',          orderable: false, searchable: false },
            { data: 'reference_no_display',     name: 'reference_no' },
            { data: 'creator_name',             name: 'creator.name' },
            { data: 'created_at_display',       name: 'created_at' },
            { data: 'notes_display',            name: 'notes' },
            { data: 'action', orderable: false, searchable: false, className: 'text-center' },
        ],
        order: [[1, 'desc']],
        language: {
            processing:   "Memproses...",
            lengthMenu:   "Tampilkan _MENU_ data",
            zeroRecords:  "Belum ada riwayat pengeluaran bahan pengemas",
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

    $('#btn-filter').on('click', function () {
        filterSupplier = $('#filter-supplier').val();
        filterCreator  = $('#filter-creator').val();
        filterDateFrom = $('#filter-date-from').val();
        filterDateTo   = $('#filter-date-to').val();
        table.ajax.reload();
    });

    $('#btn-reset').on('click', function () {
        $('#filter-supplier').val('').trigger('change');
        $('#filter-creator').val('').trigger('change');
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');
        filterSupplier = '';
        filterCreator  = '';
        filterDateFrom = '';
        filterDateTo   = '';
        table.ajax.reload();
    });

    // Delete pengeluaran
    $(document).on('click', '.btn-delete-pengeluaran', function(e) {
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
        }).then(function(result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("warehouse.gudang-bk.pengeluaran.destroy", ["movement" => ":id"]) }}'.replace(':id', id),
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    success: function(res) {
                        if (res.success) {
                            Swal.fire('Berhasil', res.message, 'success');
                            table.ajax.reload(null, false);
                        } else {
                            Swal.fire('Gagal', res.message || 'Terjadi kesalahan.', 'error');
                        }
                    },
                    error: function(xhr) {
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
