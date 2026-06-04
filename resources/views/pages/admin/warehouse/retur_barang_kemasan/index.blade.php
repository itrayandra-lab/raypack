@extends('layouts.admin.app')
@section('title', $page)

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
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Supplier</label>
                            <select id="filter-supplier" class="form-control select2" style="width:100%">
                                <option value="">Semua Supplier</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}">{{ $sup->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Dari Tanggal</label>
                            <input type="date" id="filter-date-from" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Sampai Tanggal</label>
                            <input type="date" id="filter-date-to" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button id="btn-filter" class="btn btn-primary btn-block">
                                <i class="fa fa-search"></i> Cari
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Card --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @can('wh-bk.return.create')
                <div style="margin-bottom: 15px;">
                    <a href="{{ route('warehouse.retur-barang-kemasan.create') }}" class="btn btn-warning">
                        <i class="fa fa-undo"></i> Buat Retur Barang Kemasan
                    </a>
                </div>
                @endcan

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
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    $('#filter-supplier').select2({
        placeholder: 'Pilih Supplier',
        allowClear: true,
        language: { noResults: function() { return "Tidak ada hasil"; } }
    });

    let currentSupplier = '';
    let currentDateFrom = '';
    let currentDateTo = '';

    const table = $('#retur-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.retur-barang-kemasan.index') }}",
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
