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

                <div class="row" style="margin-bottom:12px">
                    <div class="col-md-3">
                        <select id="filter-supplier" class="form-control">
                            <option value="">Semua Supplier</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="date" id="filter-date-from" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <input type="date" id="filter-date-to" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <button id="btn-filter" class="btn btn-default btn-block">
                            <i class="fa fa-filter"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-3 text-right">
                        <a href="{{ route('warehouse.retur-barang.create') }}" class="btn btn-warning">
                            <i class="fa fa-undo"></i> Buat Retur Barang
                        </a>
                    </div>
                </div>

                <table id="retur-table" class="table table-bordered table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>No. Retur</th>
                            <th>No. PO</th>
                            <th>Tanggal Retur</th>
                            <th>Supplier</th>
                            <th>No. Invoice Retur</th>
                            <th>Dibuat Oleh</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    let currentSupplier = '';
    let currentDateFrom = '';
    let currentDateTo = '';

    const table = $('#retur-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.retur-barang.index') }}",
            data: function (d) {
                d.supplier_id = currentSupplier;
                d.date_from = currentDateFrom;
                d.date_to = currentDateTo;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'nomor_retur_link', name: 'nomor_retur' },
            { data: 'po_number', orderable: false, searchable: false },
            { data: 'tanggal_retur_fmt', name: 'tanggal_retur' },
            { data: 'supplier_name', name: 'supplier.supplier_name' },
            { data: 'no_invoice_retur', name: 'no_invoice_retur' },
            { data: 'dibuat_oleh_name', name: 'dibuatOleh.name' },
            { data: 'action', orderable: false, searchable: false },
        ]
    });

    $('#btn-filter').on('click', function () {
        currentSupplier = $('#filter-supplier').val();
        currentDateFrom = $('#filter-date-from').val();
        currentDateTo = $('#filter-date-to').val();
        table.ajax.reload();
    });
});
</script>
@endpush
