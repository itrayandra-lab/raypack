@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        {{-- Card Filter --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-filter"></i> Filter Pencarian</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Tanggal Dari</label>
                            <input type="date" id="filter-date-from" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Tanggal Sampai</label>
                            <input type="date" id="filter-date-to" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Nomor PO</label>
                            <input type="text" id="filter-po-number" class="form-control" placeholder="Nomor PO">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Nama Produk</label>
                            <input type="text" id="filter-product-name" class="form-control" placeholder="Nama Produk">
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

        {{-- Card Riwayat Cek --}}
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
                    <table id="history-table" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Tanggal Cek</th>
                                <th>Nomor PO</th>
                                <th>Produk</th>
                                <th>Qty Produksi</th>
                                <th>Overhead</th>
                                <th>Status Bahan</th>
                                <th>Booking</th>
                                <th>Revisi</th>
                                <th style="width: 100px;">Aksi</th>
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
    let filterDateTo = '';
    let filterPoNumber = '';
    let filterProductName = '';

    const table = $('#history-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ppic.material-check.history') }}",
            data: function (d) {
                d.date_from = filterDateFrom;
                d.date_to = filterDateTo;
                d.po_number = filterPoNumber;
                d.product_name = filterProductName;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'created_info', name: 'created_at' },
            { data: 'po_number_display', name: 'purchaseOrder.po_number' },
            { data: 'product_name', name: 'poItem.product.name' },
            { data: 'qty_produksi', orderable: false, searchable: false },
            { data: 'overhead_display', orderable: false, searchable: false },
            { data: 'status_summary', orderable: false, searchable: false },
            { data: 'booking_status', orderable: false, searchable: false },
            { data: 'revision_info', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', orderable: false, searchable: false },
        ],
        order: [[1, 'desc']], // Order by created_at descending
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada riwayat sesi cek",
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
        filterDateFrom = $('#filter-date-from').val();
        filterDateTo = $('#filter-date-to').val();
        filterPoNumber = $('#filter-po-number').val();
        filterProductName = $('#filter-product-name').val();
        table.ajax.reload();
    });

    $('#btn-reset').on('click', function () {
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');
        $('#filter-po-number').val('');
        $('#filter-product-name').val('');
        filterDateFrom = '';
        filterDateTo = '';
        filterPoNumber = '';
        filterProductName = '';
        table.ajax.reload();
    });
});
</script>
@endpush
