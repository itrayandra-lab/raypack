@extends('layouts.admin.app')
@section('title', 'Purchase Order Internal')
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Data Purchase Order Internal</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action mb-3">
                    <a href="{{ route('purchase-orders.internal.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Buat Purchase Order Internal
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

<!-- Request Modal -->
<div class="modal fade" id="requestModal" tabindex="-1" role="dialog" aria-labelledby="requestModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="requestModalLabel">Ajukan Request</h4>
            </div>
            <form id="requestForm">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="purchase_order_id" id="req_po_id">
                    <input type="hidden" name="type" id="req_type">
                    <div class="form-group">
                        <label for="reason">Alasan <span class="text-danger">*</span></label>
                        <textarea name="reason" id="reason" class="form-control" rows="4" required placeholder="Masukkan alasan request..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitRequest">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    const table = $('#po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('purchase-orders.internal.index') }}",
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

    $(document).on('click', '.btn-ajukan', function() {
        const id = $(this).data('id');
        const type = $(this).data('type');
        $('#req_po_id').val(id);
        $('#req_type').val(type);
        $('#requestModalLabel').text('Ajukan ' + (type === 'edit' ? 'Edit' : 'Cancel') + ' PO');
        $('#reason').val('');
        $('#requestModal').modal('show');
    });

    $('#requestForm').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#btnSubmitRequest');
        btn.prop('disabled', true).text('Submitting...');

        $.ajax({
            url: "{{ route('purchase-orders.requests.store') }}",
            type: "POST",
            data: $(this).serialize(),
            success: function(response) {
                $('#requestModal').modal('hide');
                table.ajax.reload();
                Swal.fire('Success', response.success, 'success');
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON.message || 'Something went wrong', 'error');
            },
            complete: function() {
                btn.prop('disabled', false).text('Submit Request');
            }
        });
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
                url: "{{ url('portal/purchase-orders/internal') }}/" + id,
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
