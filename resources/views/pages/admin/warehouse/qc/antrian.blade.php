@extends('layouts.admin.app')
@section('title', 'Antrian Quality Control')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap.min.css">
<style>
.filter-box {
    background: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 12px 16px;
    margin-bottom: 16px;
}
.filter-box .form-group {
    margin-bottom: 0;
}
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Antrian Quality Control</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                {{-- Filter --}}
                <div class="filter-box">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Jenis Gudang</label>
                                <select id="filter-category" class="form-control">
                                    <option value="">Semua Jenis Gudang</option>
                                    <option value="Gudang Bahan Baku">Gudang Bahan Baku</option>
                                    <option value="Gudang Bahan Pengemas">Gudang Bahan Pengemas</option>
                                    <option value="Gudang Produk Jadi">Gudang Produk Jadi</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Cari Batch / Item</label>
                                <input type="text" id="filter-search" class="form-control" placeholder="Ketik batch number atau nama item...">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="button" id="btn-reset" class="btn btn-default btn-block">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped" id="table-qc">
                        <thead>
                            <tr>
                                <th>Batch Number</th>
                                <th>Nama Item</th>
                                <th>Jenis Gudang</th>
                                <th>Tanggal Masuk</th>
                                <th>Qty Total</th>
                                <th>Supplier</th>
                                <th>Status QC</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap.min.js"></script>
<script>
$(document).ready(function () {
    let table = $('#table-qc').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.qc.antrian') }}",
            data: function (d) {
                d.warehouses_category = $('#filter-category').val();
                d.search = $('#filter-search').val();
            }
        },
        columns: [
            { data: 'batch_number', name: 'batch_number' },
            { data: 'item_name', name: 'item_name' },
            { data: 'warehouses_category', name: 'warehouses_category' },
            { data: 'date_in_fmt', name: 'date_in' },
            { data: 'qty_display', name: 'qty_total', orderable: false, searchable: false },
            { data: 'supplier_name', name: 'supplier_name' },
            { data: 'status_badge', name: 'status_qc' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[3, 'desc']], // Order by date_in descending (terbaru di atas)
        pageLength: 25,
        language: {
            processing: "Memuat data...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada stok dalam antrian QC",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            infoEmpty: "Tidak ada data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });

    // Filter custom on change (tanpa reload halaman)
    $('#filter-category').on('change', function () {
        table.draw();
    });

    // Filter search custom dengan debounce
    let searchTimeout;
    $('#filter-search').on('keyup', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            table.draw();
        }, 500); // Delay 500ms untuk mengurangi request
    });

    // Reset filter
    $('#btn-reset').on('click', function () {
        $('#filter-category').val('');
        $('#filter-search').val('');
        table.search('').draw(); // Reset juga pencarian DataTables bawaan
    });
});
</script>
@endpush
