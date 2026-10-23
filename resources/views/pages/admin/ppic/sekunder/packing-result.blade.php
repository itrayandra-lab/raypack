@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $pageTitle }}</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('info'))
                    <div class="alert alert-info alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('info') }}
                    </div>
                @endif

                <div class="table-responsive">
                    <table id="packing-result-table" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>ID Dus</th>
                                <th>No Dus</th>
                                <th>Produk</th>
                                <th>Batch</th>
                                <th>Qty</th>
                                <th>Keterangan</th>
                                <th>Status QC</th>
                                <th>Status Gudang</th>
                                <th>Tgl. Buat</th>
                                <th>Dibuat Oleh</th>
                                <th style="width:80px;">Aksi</th>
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
    const table = $('#packing-result-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('ppic.sekunder.packing-result') }}',
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'box_code_label', name: 'box_code', orderable: true },
            { data: 'box_number_label', name: 'box_number', orderable: true },
            { data: 'produk', name: 'product_name', orderable: false },
            { data: 'batch', name: 'batch_number', orderable: true },
            { data: 'qty_label', name: 'total_units', orderable: true, className: 'text-right' },
            { data: 'remarks_label', name: 'remarks', orderable: false },
            { data: 'qc_status_label', name: 'qc_status', orderable: true, className: 'text-center' },
            { data: 'warehouse_status_label', name: 'warehouse_status', orderable: true, className: 'text-center' },
            { data: 'created_at_label', name: 'created_at', orderable: true },
            { data: 'created_by_label', name: 'created_by', orderable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ],
        order: [[9, 'desc']],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data hasil packing.",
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