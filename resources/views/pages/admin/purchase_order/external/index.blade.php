@extends('layouts.admin.app')
@section('title', 'Purchase Order Eksternal')
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Data Purchase Order Eksternal</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action mb-3">
                    <a href="{{ route('purchase-orders.external.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Buat Purchase Order Eksternal
                    </a>
                </div>

                <table id="po-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Date</th>
                            <th>PO Number</th>
                            <th>Customer</th>
                            <th>Status</th>
                            <th>Grand Total</th>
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
    const table = $('#po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('purchase-orders.external.index') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'date', name: 'po_date' },
            { data: 'po_number', name: 'po_number' },
            { data: 'customer_name', name: 'customer.nama_customer' },
            { data: 'status_label', name: 'statusAttribute.name' },
            { data: 'grand_total', name: 'grand_total', render: $.fn.dataTable.render.number('.', ',', 2, 'Rp ') },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });
});

function deleteData(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "{{ url('portal/purchase-orders/external') }}/" + id,
                type: 'DELETE',
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    $('#po-table').DataTable().ajax.reload();
                    Swal.fire(
                        'Deleted!',
                        'Your file has been deleted.',
                        'success'
                    )
                },
                error: function(xhr) {
                    Swal.fire(
                        'Error!',
                        'Something went wrong.',
                        'error'
                    )
                }
            });
        }
    })
}
</script>
@endpush
