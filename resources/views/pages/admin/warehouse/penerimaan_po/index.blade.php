@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.select2-container { width: 100% !important; }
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
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Supplier</label>
                            <select id="filter-supplier" class="form-control select2-supplier">
                                <option value="">Semua Supplier</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}">{{ $sup->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>No. PO</label>
                            <input type="text" id="filter-po-number" class="form-control" placeholder="Cari nomor PO...">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Dari Tanggal</label>
                            <input type="date" id="filter-date-from" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-2">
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

        {{-- Main Panel --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <table id="gr-table" class="table table-bordered table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>No. Penerimaan</th>
                            <th>No. PO</th>
                            <th>Tanggal Terima</th>
                            <th>Supplier</th>
                            <th>Status</th>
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
    // Initialize Select2
    $('.select2-supplier').select2({
        placeholder: 'Pilih Supplier',
        allowClear: true
    });

    let currentStatus = 'all';
    let currentSupplier = '';
    let currentPoNumber = '';
    let currentDateFrom = '';
    let currentDateTo = '';

    const table = $('#gr-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.penerimaan-po.index') }}",
            data: function (d) {
                d.status_filter = currentStatus;
                d.supplier_id = currentSupplier;
                d.po_number = currentPoNumber;
                d.date_from = currentDateFrom;
                d.date_to = currentDateTo;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'receipt_number_link', name: 'receipt_number' },
            { data: 'po_number', orderable: false, searchable: false },
            { data: 'received_date_fmt', name: 'received_date' },
            { data: 'supplier_name', name: 'supplier.supplier_name' },
            { data: 'status_badge', orderable: false, searchable: false },
            { data: 'created_by_name', name: 'creator.name' },
            { data: 'action', orderable: false, searchable: false },
        ]
    });

    $('#btn-filter').on('click', function () {
        currentSupplier = $('#filter-supplier').val();
        currentPoNumber = $('#filter-po-number').val();
        currentDateFrom = $('#filter-date-from').val();
        currentDateTo = $('#filter-date-to').val();
        table.ajax.reload();
    });

    // Enter key untuk search
    $('#filter-po-number').on('keypress', function(e) {
        if (e.which === 13) {
            $('#btn-filter').click();
        }
    });
});
</script>
@endpush
