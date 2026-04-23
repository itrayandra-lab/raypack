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

                {{-- Filter --}}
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
                </div>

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
<script>
$(document).ready(function () {
    let currentStatus = 'all';
    let currentSupplier = '';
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
        currentDateFrom = $('#filter-date-from').val();
        currentDateTo = $('#filter-date-to').val();
        table.ajax.reload();
    });
});
</script>
@endpush
