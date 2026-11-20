@extends('layouts.admin.app')

@section('title', 'Quotation')

@section('content')
<div class="row">
    <div class="col-md-12">
        @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Quotation</h3>
            </div>
            <div class="panel-body">
                @can('create quotations')
                    <div style="margin-bottom:12px;">
                        <a class="btn btn-success btn-sm" href="{{ route('costing.quotations.create') }}"><i class="fa fa-plus"></i> Buat Quotation</a>
                    </div>
                @endcan
                <table id="quotations-table" class="table table-bordered table-striped" style="width:100%;">
                    <thead><tr><th>No</th><th>No Quotation</th><th>Customer</th><th>Jumlah Produk</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('#quotations-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route('costing.quotations.index') }}',
            order: [],
            pageLength: 25,
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'label', name: 'quotation_no' },
                { data: 'customer_name', orderable: false },
                { data: 'items_count', searchable: false },
                { data: 'status_label', name: 'status' },
                { data: 'tanggal', name: 'created_at', searchable: false },
                { data: 'action', orderable: false, searchable: false, className: 'text-nowrap' }
            ]
        });
    });
</script>
@endpush
