@extends('layouts.admin.app')
@section('title', 'Purchase Request')
@section('content')

<div class="row">
    <div class="col-md-12">

        <!-- Status Cards -->
        <div class="row" style="margin-bottom:15px">
            <div class="col-md-2 col-sm-4 col-xs-6">
                <div class="panel panel-default status-card" data-status="all" style="cursor:pointer;border-bottom:3px solid #808b96">
                    <div class="panel-body text-center">
                        <h4 class="text-muted">{{ $counts['all'] }}</h4>
                        <small>Semua</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 col-xs-6">
                <div class="panel panel-default status-card" data-status="Draft" style="cursor:pointer;border-bottom:3px solid #aaa">
                    <div class="panel-body text-center">
                        <h4 class="text-muted">{{ $counts['Draft'] }}</h4>
                        <small>Draft</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 col-xs-6">
                <div class="panel panel-default status-card" data-status="Submitted" style="cursor:pointer;border-bottom:3px solid #f39c12">
                    <div class="panel-body text-center">
                        <h4 class="text-warning">{{ $counts['Submitted'] }}</h4>
                        <small>Submitted</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 col-xs-6">
                <div class="panel panel-default status-card" data-status="Approved" style="cursor:pointer;border-bottom:3px solid #27ae60">
                    <div class="panel-body text-center">
                        <h4 class="text-success">{{ $counts['Approved'] }}</h4>
                        <small>Approved</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 col-xs-6">
                <div class="panel panel-default status-card" data-status="Rejected" style="cursor:pointer;border-bottom:3px solid #e74c3c">
                    <div class="panel-body text-center">
                        <h4 class="text-danger">{{ $counts['Rejected'] }}</h4>
                        <small>Rejected</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Data Purchase Request</h3>
            </div>
            <div class="panel-body">
                @can('create purchase requests')
                <div class="mb-3" style="margin-bottom:10px">
                    <a href="{{ route('purchase-requests.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Buat Purchase Request
                    </a>
                </div>
                @endcan

                <table id="pr-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No Request</th>
                            <th>Tanggal</th>
                            <th>Requester</th>
                            <th>Items</th>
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
<style>
.status-card.active-card { box-shadow: 0 0 0 2px #337ab7; }
</style>
<script>
$(document).ready(function () {
    let currentStatus = 'all';

    const table = $('#pr-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('purchase-requests.index') }}",
            data: function (d) {
                d.status_filter = currentStatus;
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'request_number', name: 'request_number' },
            { data: 'request_date_fmt', name: 'request_date' },
            { data: 'requester_name', name: 'requester.name' },
            { data: 'items_count', name: 'items_count', orderable: false, searchable: false },
            { data: 'status_badge', name: 'status' },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ],
        order: [[0, 'desc']],
    });

    // Status card filter
    $('.status-card').on('click', function () {
        $('.status-card').removeClass('active-card');
        $(this).addClass('active-card');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    // Submit
    window.submitRequest = function (id) {
        Swal.fire({
            title: 'Submit Purchase Request?',
            text: 'Request akan dikirim untuk disetujui.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Submit',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.post("{{ url('portal/purchase-requests') }}/" + id + "/submit", { _token: "{{ csrf_token() }}" })
                    .done(res => { table.ajax.reload(); Swal.fire('Berhasil', res.message, 'success'); })
                    .fail(xhr => { Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error'); });
            }
        });
    };

    // Approve
    window.approveRequest = function (id) {
        Swal.fire({
            title: 'Approve Purchase Request?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Approve',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.post("{{ url('portal/purchase-requests') }}/" + id + "/approve", { _token: "{{ csrf_token() }}" })
                    .done(res => { table.ajax.reload(); Swal.fire('Berhasil', res.message, 'success'); })
                    .fail(xhr => { Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error'); });
            }
        });
    };

    // Reject
    window.rejectRequest = function (id) {
        Swal.fire({
            title: 'Reject Purchase Request?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Reject',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.post("{{ url('portal/purchase-requests') }}/" + id + "/reject", { _token: "{{ csrf_token() }}" })
                    .done(res => { table.ajax.reload(); Swal.fire('Berhasil', res.message, 'success'); })
                    .fail(xhr => { Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error'); });
            }
        });
    };

    // Delete
    window.deleteRequest = function (id) {
        Swal.fire({
            title: 'Hapus Purchase Request?',
            text: 'Data tidak dapat dikembalikan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/purchase-requests') }}/" + id,
                    type: 'DELETE',
                    data: { _token: "{{ csrf_token() }}" }
                })
                .done(res => { table.ajax.reload(); Swal.fire('Dihapus', res.message, 'success'); })
                .fail(xhr => { Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error'); });
            }
        });
    };
});
</script>
@endpush
