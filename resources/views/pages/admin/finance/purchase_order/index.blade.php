@extends('layouts.admin.app')
@section('title', 'Purchase Orders')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Data Purchase Order</h3>
            </div>
            <div class="panel-body">
                
                <div class="status-nav-wrapper">
                    <ul class="status-nav">
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                <div class="status-info">
                                    <span class="status-label">All PO</span>
                                    <span class="status-count">{{ $counts['all'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="draft">
                                <span class="status-icon bg-warning"><i class="fa fa-file-o"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Draft</span>
                                    <span class="status-count">{{ $counts['draft'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="confirmed">
                                <span class="status-icon bg-info"><i class="fa fa-check"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Confirmed</span>
                                    <span class="status-count">{{ $counts['confirmed'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="done">
                                <span class="status-icon bg-success"><i class="fa fa-check-circle"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Done</span>
                                    <span class="status-count">{{ $counts['done'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="cancel">
                                <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Cancel</span>
                                    <span class="status-count">{{ $counts['cancel'] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>

                @can('create purchase orders')
                    <div class="mb-3" style="margin-bottom: 15px;">
                        <a href="{{ route('purchase-orders.create') }}" class="btn btn-primary">
                            <i class="fa fa-plus"></i> Create Purchase Order
                        </a>
                    </div>
                @endcan

                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="po-table">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Date</th>
                                <th>PO Number</th>
                                <th>Customer</th>
                                <th>Grand Total</th>
                                <th>Status</th>
                                <th width="10%">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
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
    padding: 10px 15px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    text-decoration: none !important;
    transition: all 0.2s ease-in-out;
}
.status-link:hover {
    background: #fcfcfc;
    border-color: #ccc;
    color: inherit;
}
.status-link.active {
    border-color: #337ab7;
    background: #f4f8fb;
    border-width: 2px;
}
.status-icon {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 12px;
    color: #fff;
    font-size: 14px;
}
.bg-gray { background-color: #808b96; }
.bg-info { background-color: #3498db; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-danger { background-color: #e74c3c; }
.bg-primary { background-color: #337ab7; }

.status-info {
    display: flex;
    flex-direction: column;
}
.status-label {
    font-size: 11px;
    color: #888;
    font-weight: 600;
    text-transform: uppercase;
    line-height: 1;
    margin-bottom: 4px;
}
.status-count {
    font-size: 16px;
    font-weight: 700;
    color: #333;
    line-height: 1;
}
.status-link.active .status-label {
    color: #337ab7;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    let currentFilter = 'all';
    
    const table = $('#po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('purchase-orders.index') }}",
            data: function(d) {
                if(currentFilter !== 'all') {
                    d.filter = currentFilter;
                }
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'date', name: 'po_date' },
            { data: 'po_number_link', name: 'po_number' },
            { data: 'customer_name', name: 'customer.nama_customer' },
            { data: 'grand_total', name: 'grand_total' },
            { data: 'status_label', name: 'statusOrder.name' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[1, 'desc']]
    });

    $('.status-filter').on('click', function(e) {
        e.preventDefault();
        const status = $(this).data('status');
        
        $('.status-filter').removeClass('active');
        $(this).addClass('active');

        currentFilter = status;
        table.ajax.reload();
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
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "{{ url('portal/purchase-orders') }}/" + id,
                type: 'DELETE',
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted!',
                        text: 'Purchase Order has been deleted.',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(function() {
                        $('#po-table').DataTable().ajax.reload();
                    });
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: xhr.responseJSON?.message || 'Something went wrong.'
                    });
                }
            });
        }
    });
}
</script>
@endpush
