@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <div class="table-responsive">
                    <table id="bulk-stock-table" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>Batch Number</th>
                                <th>Produk</th>
                                <th>Tanggal Masuk</th>
                                <th>Exp. Date</th>
                                <th>Berat Total</th>
                                <th>Berat Tersedia</th>
                                <th>Berat Reserved</th>
                                <th>Status QC</th>
                                <th style="width:60px;">Aksi</th>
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
    $('#bulk-stock-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route("warehouse.bulk-stock.index") }}',
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'batch_number', name: 'batch_number' },
            { data: 'produk', name: 'produk', orderable: false },
            { data: 'tanggal_masuk', name: 'date_in', searchable: false },
            { data: 'expired_date_display', name: 'expiry_date', orderable: false, searchable: false },
            { data: 'berat_total', name: 'qty_total', searchable: false, className: 'text-right' },
            { data: 'berat_tersedia', name: 'qty_available', searchable: false, className: 'text-right' },
            { data: 'berat_reserved', name: 'qty_reserved', searchable: false, className: 'text-right' },
            { data: 'status_qc_badge', name: 'status_qc', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' },
        ],
        order: [[0, 'asc']],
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
});
</script>
@endpush
