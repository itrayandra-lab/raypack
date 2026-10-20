@extends('layouts.admin.app')
@section('title', 'Riwayat Pengeluaran Produk Jadi')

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
                            <label>Produk</label>
                            <select id="filter-product" class="form-control" style="width:100%"></select>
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
                    Halaman ini menampilkan riwayat semua pengeluaran produk jadi yang telah diproses (termasuk pengeluaran per dus).
                </div>

                <div class="table-responsive">
                    <table id="movements-table" class="table table-bordered table-hover table-striped" style="width:100%">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="10%">Tanggal Keluar</th>
                                <th width="10%">Batch Number</th>
                                <th width="30%">Produk Jadi</th>
                                <th width="10%">Qty Keluar</th>
                                <th width="15%">Referensi</th>
                                <th width="15%">Oprator</th>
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
    $('#filter-creator').select2({
        placeholder: 'Semua User',
        allowClear: true,
        language: { noResults: function() { return "Tidak ada hasil"; } }
    });

    $('#filter-product').select2({
        ajax: {
            url: "{{ route('warehouse.gudang-pj.search-products') }}",
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    search: params.term,
                    page: params.page || 1,
                };
            },
            processResults: function (data) {
                return {
                    results: data.results,
                    pagination: data.pagination,
                };
            },
            cache: true
        },
        placeholder: 'Semua Produk',
        minimumInputLength: 0,
        allowClear: true,
        width: '100%',
        language: { noResults: function() { return "Tidak ada hasil"; } }
    });

    // Muat 20 produk pertama saat dropdown dibuka; scroll memuat halaman berikutnya.
    $('#filter-product').on('select2:open', function () {
        var $search = $(this).data('select2').dropdown.$search;
        if ($search && !$search.val()) {
            $search.trigger('input');
        }
    });

    let filterProduct = '';
    let filterCreator = '';
    let filterDateFrom = '';
    let filterDateTo = '';

    const table = $('#movements-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.gudang-pj.pengeluaran') }}",
            data: function (d) {
                d.product_id = filterProduct;
                d.creator_id = filterCreator;
                d.date_from = filterDateFrom;
                d.date_to = filterDateTo;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'tanggal_keluar', name: 'transaction_date' },
            { data: 'batch_number_display', name: 'batch_number' },
            { data: 'produk', orderable: false, searchable: false },
            { data: 'qty_out_display', orderable: false, searchable: false },
            { data: 'reference_no_display', name: 'reference_no' },
            { data: 'oprator', name: 'creator.name' },
            { data: 'notes_display', name: 'notes' },
            { data: 'action', orderable: false, searchable: false, className: 'text-center' },
        ],
        order: [[1, 'desc']],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Belum ada riwayat pengeluaran produk jadi",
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

    $('#btn-filter').on('click', function () {
        filterProduct = $('#filter-product').val() || '';
        filterCreator = $('#filter-creator').val();
        filterDateFrom = $('#filter-date-from').val();
        filterDateTo = $('#filter-date-to').val();
        table.ajax.reload();
    });

    $('#btn-reset').on('click', function () {
        $('#filter-product').val(null).trigger('change');
        $('#filter-creator').val('').trigger('change');
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');

        filterProduct = '';
        filterCreator = '';
        filterDateFrom = '';
        filterDateTo = '';

        table.ajax.reload();
    });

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
                    url: '{{ route("warehouse.gudang-pj.pengeluaran.destroy", "") }}/' + id,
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
