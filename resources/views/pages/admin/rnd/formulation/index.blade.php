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
                <table id="table-list" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Code Request</th>
                            <th>No Formulation</th>
                            <th>Customer</th>
                            <th>Brand</th>
                            <th>Product Name</th>
                            <th>Pengerjaan</th>
                            <th>Tanggal Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
    <style>
        .bg-danger {
            background: #ff4e4e !important;
            color: white !important;
        }
    </style>
@endpush
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const table = $('#table-list').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route('formulation.index') }}',
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, width: '5%' },
                { data: 'code', name: 'code' },
                { 
                    data: 'no_formulation', 
                    name: 'no_formulation', 
                    orderable: false, 
                    searchable: false,
                    createdCell: function(td, cellData, rowData) {
                        if (!rowData.has_formulation) $(td).addClass('bg-danger text-white');
                    }
                },
                { data: 'customer_id', name: 'customer.name' },
                { data: 'brand_id', name: 'brand.name' },
                { data: 'product_name', name: 'product_name' },
                { data: 'is_processed', name: 'is_processed' },
                { data: 'created_at_text', name: 'created_at', orderable: true, searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false, width: '12%', className: 'text-center' }
            ],
            order: [[6, 'desc']], 
            pageLength: 25,
            responsive: true,
            language: {
                processing: "Memuat data...",
                emptyTable: "Tidak ada data request sample",
                zeroRecords: "Tidak ditemukan data yang cocok",
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                infoFiltered: "(difilter dari _MAX_ total data)",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Berikutnya",
                    previous: "Sebelumnya"
                }
            }
        });
    });
</script>
@endpush