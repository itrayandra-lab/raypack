@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-download"></i> {{ $page }} (Produksi)</h3>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped" id="booking-releases-table" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width:4%;">No</th>
                                <th style="width:18%;">Nama Produk</th>
                                <th style="width:10%;">Brand</th>
                                <th style="width:12%;">Dibooking Oleh</th>
                                <th style="width:13%;">Tanggal Booking</th>
                                <th style="width:10%;">No. Batch</th>
                                <th style="width:10%;">Tgl Produksi</th>
                                <th style="width:12%;">Status Turun</th>
                                <th style="width:11%;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-download"></i> Rencana Penurunan Bahan</h3>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped" id="material-check-booking-table" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width:4%;">No</th>
                                <th style="width:22%;">Nama Produk</th>
                                <th style="width:12%;">Brand</th>
                                <th style="width:13%;">Dibooking Oleh</th>
                                <th style="width:14%;">Tanggal Booking</th>
                                <th style="width:8%;">Jml Item</th>
                                <th style="width:13%;">Status</th>
                                <th style="width:10%;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

        <div style="margin-top:12px;">
            <a href="{{ route('warehouse.gudang-bb.index') }}" class="btn btn-default">
                <i class="fa fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#booking-releases-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route("warehouse.gudang-bb.booking-releases") }}',
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'product_display', name: 'pr.name', searchable: true },
            { data: 'brand_name', name: 'b.brand_name', searchable: true },
            { data: 'creator_name', name: 'u.name', searchable: true },
            { data: 'booking_date_fmt', name: 'p.created_at', orderable: true, searchable: false },
            { data: 'batch_no', name: 't_production_items.batch_no' },
            { data: 'production_date_fmt', name: 't_production_items.production_date', orderable: true, searchable: false },
            { data: 'release_status', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', orderable: false, searchable: false, className: 'text-center' },
        ],
        order: [[4, 'desc']],
        language: {
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            infoFiltered: '(difilter dari _MAX_ total data)',
            zeroRecords: 'Tidak ditemukan',
            paginate: { previous: '<', next: '>' },
        },
    });

    $('#material-check-booking-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route("warehouse.gudang-bb.booking-releases.material-check-data") }}',
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'product_display', name: 'pr.name', searchable: true },
            { data: 'brand_name', name: 'b.brand_name', searchable: true },
            { data: 'creator_name', name: 'u.name', searchable: true },
            { data: 'booking_date_fmt', name: 't_ppic_material_check.created_at', orderable: true, searchable: false },
            { data: 'total_items', orderable: false, searchable: false, className: 'text-center' },
            { data: 'release_status', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', orderable: false, searchable: false, className: 'text-center' },
        ],
        order: [[4, 'desc']],
        language: {
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            infoFiltered: '(difilter dari _MAX_ total data)',
            zeroRecords: 'Tidak ditemukan',
            paginate: { previous: '<', next: '>' },
        },
    });
});
</script>
@endpush