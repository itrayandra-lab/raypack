@extends('layouts.admin.app')
@section('title', 'Purchase Order Requests')
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Data Purchase Order Requests</h3>
            </div>
            <div class="panel-body">
                <table id="request-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Date Requested</th>
                            <th>PO Number</th>
                            <th>Type</th>
                            <th>Requester</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Action</th>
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
$(document).ready(function() {
    const table = $('#request-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('purchase-orders.requests.index') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'created_at', name: 'created_at', render: function(data) {
                return moment(data).format('DD-MM-YYYY HH:mm');
            }},
            { data: 'purchase_order.po_number', name: 'purchaseOrder.po_number' },
            { data: 'type', name: 'type' },
            { data: 'requester.name', name: 'requester.name' },
            { data: 'reason', name: 'reason' },
            { data: 'status_attribute.name', name: 'statusAttribute.name' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    $(document).on('click', '.btn-approve', function() {
        const id = $(this).data('id');
        reviewRequest(id, 'approve');
    });

    $(document).on('click', '.btn-reject', function() {
        const id = $(this).data('id');
        reviewRequest(id, 'reject');
    });

    function reviewRequest(id, action) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You are about to " + action + " this request.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: action === 'approve' ? '#22ad44' : '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, ' + action + ' it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/purchase-orders/requests') }}/" + id + "/" + action,
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        table.ajax.reload();
                        Swal.fire('Success', response.success, 'success');
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON.message || 'Something went wrong', 'error');
                    }
                });
            }
        });
    }
});
</script>
@endpush
