@extends('layouts.admin.app')
@section('title', 'Purchase Order Internal')
@section('content')

@section('content')

 <div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Data Purchase Order Internal</h3>
            </div>
            <div class="panel-body">
                
                <div class="status-nav-wrapper">
                    <ul class="status-nav">
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                <span class="status-icon bg-info"><i class="fa fa-list"></i></span>
                                <div class="status-info">
                                    <span class="status-label">All Purchase Order</span>
                                    <span class="status-count">{{ $counts['all'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="draft">
                                <span class="status-icon bg-warning"><i class="fa fa-file-text-o"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Draft</span>
                                    <span class="status-count">{{ $counts['draft'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="request">
                                <span class="status-icon bg-danger"><i class="fa fa-exclamation-circle"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Request (Edit/Cancel)</span>
                                    <span class="status-count">{{ $counts['request'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="confirmed">
                                <span class="status-icon bg-primary" style="background-color: #3c8dbc"><i class="fa fa-check"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Confirmed</span>
                                    <span class="status-count">{{ $counts['confirmed'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="proses">
                                <span class="status-icon bg-info" style="background-color: #00c0ef"><i class="fa fa-refresh"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Process</span>
                                    <span class="status-count">{{ $counts['proses'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="cancel">
                                <span class="status-icon bg-danger" style="background-color: #dd4b39"><i class="fa fa-ban"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Cancel</span>
                                    <span class="status-count">{{ $counts['cancel'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="selesai">
                                <span class="status-icon bg-success"><i class="fa fa-check-circle"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Finish</span>
                                    <span class="status-count">{{ $counts['finish'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>

                @if(!Auth::user()->hasAnyRole(['finance', 'Finance']))
                <div class="panel-action mb-3">
                    <a href="{{ route('purchase-orders.internal.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Buat Purchase Order Internal
                    </a>
                </div>
                @endif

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
<style>
.status-nav-wrapper {
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 20px;
}
.status-nav-wrapper::-webkit-scrollbar {
    display: none;
}
.status-nav {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 12px;
    min-width: max-content;
}
.status-item {
    flex: 1;
}
.status-link {
    display: flex;
    align-items: center;
    padding: 15px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 4px; /* Using existing theme style usually square/slightly rounded */
    text-decoration: none !important;
    transition: all 0.2s ease-in-out;
}
.status-link:hover {
    background: #fcfcfc;
    border-color: #ccc;
    color: inherit;
}
.status-link.active {
    border-color: #337ab7; /* Primary color */
    background: #f4f8fb;
    border-left: 5px solid #337ab7;
}
.status-icon {
    width: 40px;
    height: 40px;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
    color: #fff;
    font-size: 18px;
}
.bg-gray { background-color: #d2d6de; color: #444; }
.bg-info { background-color: #00c0ef; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #00a65a; }
.bg-danger { background-color: #dd4b39; }

.status-info {
    display: flex;
    flex-direction: column;
}
.status-label {
    font-size: 12px;
    color: #888;
    font-weight: 600;
    text-transform: uppercase;
    margin-bottom: 5px;
}
.status-count {
    font-size: 20px;
    font-weight: 700;
    color: #333;
    line-height: 1;
}
</style>
<script>
$(document).ready(function() {
    let currentFilter = 'all';

    const table = $('#po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('purchase-orders.internal.index') }}",
            data: function(d) {
                if(currentFilter !== 'all') {
                    d.filter = currentFilter;
                }
            }
        },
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

    // Handle card clicks
    $('.status-filter').on('click', function(e) {
        e.preventDefault();
        const status = $(this).data('status');
        
        // Update UI
        $('.status-filter').removeClass('active');
        $(this).addClass('active');

        // Update Filter and Reload Table
        currentFilter = status;
        table.ajax.reload();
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
