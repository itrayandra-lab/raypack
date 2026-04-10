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
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif

                <div style="margin-bottom:14px;">
                    @can('create penerimaan barang')
                    <a href="{{ route('penerimaan-barang.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Buat Penerimaan Barang
                    </a>
                    @endcan
                </div>

                <table id="table-pb" class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>No Penerimaan</th>
                            <th>Tujuan</th>
                            <th>Tanggal Masuk</th>
                            <th>No Surat Jalan</th>
                            <th>Supplier</th>
                            <th>Customer</th>
                            <th>Nama Pengirim</th>
                            <th>Status</th>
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
    $('#table-pb').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('penerimaan-barang.index') }}',
            data: function(d) {
                @if(isset($destination) && $destination)
                d.destination = '{{ $destination }}';
                @endif
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'receipt_number' },
            { data: 'destination' },
            { data: 'received_date_fmt' },
            { data: 'delivery_note', defaultContent: '-' },
            { data: 'supplier_name', defaultContent: '-' },
            { data: 'customer_name', defaultContent: '-' },
            { data: 'sender_name', defaultContent: '-' },
            { data: 'status_badge', orderable: false },
            { data: 'action', orderable: false, searchable: false },
        ]
    });
});
</script>
@endpush
