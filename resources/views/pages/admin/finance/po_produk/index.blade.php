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
                <table id="po-produk-table" class="table table-bordered table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No. PO</th>
                            <th>Tanggal PO</th>
                            <th>Customer / Brand</th>
                            <th>Nama Produk</th>
                            @can('view qty po product')
                            <th>Qty</th>
                            @endcan
                            @can('view price po product')
                            <th>Harga/Qty</th>
                            <th>Total</th>
                            @endcan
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
    $('#po-produk-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('po-produk.index') }}",
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'po_number', name: 'purchaseOrder.po_number', orderable: true, searchable: false },
            { data: 'po_date_fmt', name: 'purchaseOrder.po_date', orderable: true, searchable: false },
            { data: 'customer_brand', orderable: false, searchable: false },
            { data: 'product_name', name: 'product.name', orderable: true, searchable: false },
            @can('view qty po product')
            { data: 'qty_display', name: 'qty', orderable: true, searchable: false, className: 'text-right' },
            @endcan
            @can('view price po product')
            { data: 'price_fmt', name: 'price_per_qty', orderable: true, searchable: false, className: 'text-right' },
            { data: 'total_fmt', orderable: false, searchable: false, className: 'text-right' },
            @endcan
        ]
    });
});
</script>
@endpush
