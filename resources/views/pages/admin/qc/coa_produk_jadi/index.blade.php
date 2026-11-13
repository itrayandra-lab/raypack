@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title" style="margin:0;">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                <div class="row" style="margin-bottom:10px;">
                    <div class="col-md-8">
                        @can('coa.produkjadi.process')
                        <a href="{{ route('qc.coa-finished-goods.create') }}" class="btn btn-success btn-sm">
                            <i class="fa fa-plus"></i> Buat COA
                        </a>
                        @endcan
                    </div>
                    <div class="col-md-4">
                        <div class="input-group input-group-sm">
                            <input type="text" id="coa-search" class="form-control" placeholder="Cari no. batch, brand, produk, QC...">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-default" id="coa-search-btn"><i class="fa fa-search"></i></button>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="coa-table" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>No. Batch</th>
                                <th>Brand</th>
                                <th>Nama Produk</th>
                                <th>QC</th>
                                <th style="width:200px;">Aksi</th>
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
    const table = $('#coa-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('qc.coa-finished-goods.index') }}',
        dom: 'lrtip',
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'batch', name: 'batch_number' },
            { data: 'brand', name: 'brand_name' },
            { data: 'product', name: 'product_name' },
            { data: 'qc', name: 'qc', orderable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-nowrap' },
        ],
        order: [],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Belum ada COA Produk Jadi.",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            paginate: { first: "Pertama", last: "Terakhir", next: "Selanjutnya", previous: "Sebelumnya" }
        }
    });

    let searchTimer;
    $('#coa-search').on('keyup', function () {
        clearTimeout(searchTimer);
        const keyword = this.value;
        searchTimer = setTimeout(function () { table.search(keyword).draw(); }, 400);
    });
    $('#coa-search-btn').on('click', function () {
        table.search($('#coa-search').val()).draw();
    });
});
</script>
@endpush
