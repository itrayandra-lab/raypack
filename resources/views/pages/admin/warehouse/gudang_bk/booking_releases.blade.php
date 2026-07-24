@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-download"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped" id="booking-releases-table" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width:5%;">No</th>
                                <th style="width:25%;">Nama Produk</th>
                                <th style="width:15%;">Dibooking Oleh</th>
                                <th style="width:13%;">Tanggal Booking</th>
                                <th style="width:13%;">No. Batch</th>
                                <th style="width:13%;">Status Turun</th>
                                <th style="width:18%;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

                <div style="margin-top:12px;">
                    <a href="{{ route('warehouse.gudang-bk.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var table = $('#booking-releases-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route("warehouse.gudang-bk.booking-releases") }}',
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'product_name', name: 'product_name', searchable: true },
            { data: 'creator_name', name: 'u.name', searchable: true },
            { data: 'booking_date_fmt', name: 't_ppic_packaging_check.created_at', orderable: true, searchable: false },
            { data: 'production_batch_no', name: 'production_batch_no', searchable: true, className: 'text-center' },
            { data: 'release_status', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', orderable: false, searchable: false, className: 'text-center' },
        ],
        order: [[3, 'desc']],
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