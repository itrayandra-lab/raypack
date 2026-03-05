@extends('layouts.admin.app')
@section('title', 'View Purchase Order')
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Purchase Order Details</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">PO Number</th>
                                <td>{{ $purchaseOrder->PO_number }}</td>
                            </tr>
                            <tr>
                                <th>Date</th>
                                <td>{{ \Carbon\Carbon::parse($purchaseOrder->PO_date)->format('d F Y') }}</td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <td>
                                    @php
                                        $categoryBadgeClass = 'badge-default';
                                        if ($purchaseOrder->category) {
                                            switch($purchaseOrder->category->code) {
                                                case 'FG':
                                                    $categoryBadgeClass = 'badge-primary';
                                                    break;
                                                case 'BULK':
                                                    $categoryBadgeClass = 'badge-info';
                                                    break;
                                                case 'SERVICE':
                                                    $categoryBadgeClass = 'badge-warning';
                                                    break;
                                                case 'LEGAL':
                                                    $categoryBadgeClass = 'badge-success';
                                                    break;
                                            }
                                        }
                                    @endphp
                                    <span class="badge {{ $categoryBadgeClass }}">{{ $purchaseOrder->category->name ?? '-' }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>
                                    @php
                                        $statusBadgeClass = 'badge-default';
                                        if ($purchaseOrder->status) {
                                            switch($purchaseOrder->status->code) {
                                                case 'DRAFT_PO':
                                                    $statusBadgeClass = 'badge-secondary';
                                                    break;
                                                case 'CONFIRM_PO':
                                                    $statusBadgeClass = 'badge-primary';
                                                    break;
                                                case 'PENDING_PO':
                                                    $statusBadgeClass = 'badge-warning';
                                                    break;
                                                case 'PROCESS_PO':
                                                    $statusBadgeClass = 'badge-info';
                                                    break;
                                                case 'DONE_PO':
                                                    $statusBadgeClass = 'badge-success';
                                                    break;
                                                case 'SENT_PO':
                                                    $statusBadgeClass = 'badge-primary';
                                                    break;
                                                case 'CANCELED_PO':
                                                    $statusBadgeClass = 'badge-danger';
                                                    break;
                                            }
                                        }
                                    @endphp
                                    <span class="badge {{ $statusBadgeClass }}">{{ $purchaseOrder->status->name ?? '-' }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>Currency</th>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">Customer</th>
                                <td>{{ $purchaseOrder->customer->full_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Brand</th>
                                <td>{{ $purchaseOrder->brand->brand_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Supplier</th>
                                <td>{{ $purchaseOrder->supplier->full_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Created By</th>
                                <td>{{ $purchaseOrder->creator->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Created At</th>
                                <td>{{ $purchaseOrder->created_at->format('d F Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr>
                <h4>Items</h4>
                @php
                    $isBulkOrFG = $purchaseOrder->category && in_array($purchaseOrder->category->code, ['FG', 'BULK']);
                    $isService = $purchaseOrder->category && in_array($purchaseOrder->category->code, ['SERVICE', 'LEGAL']);
                    
                    if (!function_exists('formatIndo')) {
                        function formatIndo($value) {
                            return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
                        }
                    }
                @endphp
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            @if($isBulkOrFG)
                                <th>Product</th>
                                <th>Netto</th>
                                <th>QTY</th>
                                <th>Price</th>
                                <th>Total</th>
                            @elseif($isService)
                                <th>Description</th>
                                <th>QTY</th>
                                <th>Price</th>
                                <th>Subtotal</th>
                            @else
                                <th>Product / Description</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Subtotal</th>
                                <th>Notes</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchaseOrder->items as $item)
                        <tr>
                            @if($isBulkOrFG)
                                <td>
                                    @if($item->product)
                                        <strong>{{ strtoupper($item->product->brand->brand_name ?? '') }} {{ $item->product->name }}</strong><br>
                                        <small class="text-muted">{{ $item->product->no_bpom ?? '-' }}</small>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $item->netto ? formatIndo($item->netto) : '-' }} {{ $item->uom->symbol ?? '' }}</td>
                                <td>{{ formatIndo($item->qty) }}</td>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->price_per_qty, 2, ',', '.') }}</td>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}</td>
                            @elseif($isService)
                                <td>{{ $item->description }}</td>
                                <td>{{ formatIndo($item->qty) }}</td>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->price_per_qty, 2, ',', '.') }}</td>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}</td>
                            @else
                                <td>
                                    @if($item->product)
                                        <strong>{{ $item->product->name }}</strong><br>
                                        <small class="text-muted">{{ $item->product->brand->brand_name ?? '' }}</small>
                                    @else
                                        <strong>{{ $item->description }}</strong>
                                    @endif
                                </td>
                                <td>{{ formatIndo($item->qty) }}</td>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->price_per_qty, 2, ',', '.') }}</td>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}</td>
                                <td>{{ $item->notes }}</td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="{{ ($isBulkOrFG || $isService) ? ($isBulkOrFG ? 4 : 3) : 3 }}" class="text-right">Subtotal</th>
                            <th>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->subtotal, 2, ',', '.') }}</th>
                            @if(!$isBulkOrFG && !$isService)
                                <td></td>
                            @endif
                        </tr>
                        <tr>
                            <th colspan="{{ ($isBulkOrFG || $isService) ? ($isBulkOrFG ? 4 : 3) : 3 }}" class="text-right">Tax ({{ $purchaseOrder->tax_status ? 'Yes' : 'No' }})</th>
                            <th>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->tax, 2, ',', '.') }}</th>
                            @if(!$isBulkOrFG && !$isService)
                                <td></td>
                            @endif
                        </tr>
                        <tr class="bg-primary" style="background-color: #f0f8ff;">
                            <th colspan="{{ ($isBulkOrFG || $isService) ? ($isBulkOrFG ? 4 : 3) : 3 }}" class="text-right">Grand Total</th>
                            <th style="font-size: 16px;">{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->grand_total, 2, ',', '.') }}</th>
                            @if(!$isBulkOrFG && !$isService)
                                <td></td>
                            @endif
                        </tr>
                    </tfoot>
                </table>

                @if($purchaseOrder->requests->count() > 0)
                    <hr>
                    <h4>Request History</h4>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Requested By</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($purchaseOrder->requests as $req)
                                <tr>
                                    <td>{{ $req->typeAttribute->name ?? '-' }}</td>
                                    <td>{{ $req->reason }}</td>
                                    <td>
                                        @php
                                            $badgeClass = 'badge-warning';
                                            if ($req->statusAttribute && $req->statusAttribute->code == 'REQ_APPROVED') $badgeClass = 'badge-success';
                                            elseif ($req->statusAttribute && $req->statusAttribute->code == 'REQ_REJECTED') $badgeClass = 'badge-danger';
                                            elseif ($req->statusAttribute && $req->statusAttribute->code == 'REQ_COMPLETED') $badgeClass = 'badge-info';
                                        @endphp
                                        <span class="badge {{ $badgeClass }}">{{ $req->statusAttribute->name ?? '-' }}</span>
                                    </td>
                                    <td>{{ $req->requester->name ?? '-' }}</td>
                                    <td>{{ $req->created_at->format('d F Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                <div class="mt-4" style="margin-top: 20px;">
                    <a href="{{ route('purchase-orders.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                    
                    @php
                        $user = Auth::user();
                        $status = $purchaseOrder->status ? $purchaseOrder->status->code : '';
                        $hasActiveRequest = $purchaseOrder->activeRequest;
                        
                        $isApprovedEdit = $hasActiveRequest && 
                                          ($hasActiveRequest->typeAttribute->code ?? '') == 'REQ_TYPE_EDIT' && 
                                          ($hasActiveRequest->statusAttribute->code ?? '') == 'REQ_APPROVED';
                        
                        $hasPendingRequest = $hasActiveRequest && 
                                             ($hasActiveRequest->statusAttribute->code ?? '') == 'REQ_PENDING';
                        
                        $canApproveRequests = $user->can('approve Purchase Order requests');
                        $canRequestEdit = $user->can('request Purchase Orders');
                        $canRequestCancel = $user->can('request Purchase Orders');
                    @endphp

                    {{-- 1. Request Handling (Finance reviews pending requests) --}}
                    @if($canApproveRequests && $hasPendingRequest)
                        <div class="alert alert-info" style="margin-top: 10px;">
                            <strong>Request Pending:</strong> {{ $hasActiveRequest->typeAttribute->name ?? '-' }} - Reason: {{ $hasActiveRequest->reason }}
                        </div>
                        <form action="{{ route('purchase-orders.requests.approve', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                            @csrf
                            <button type="submit" class="btn btn-success" onclick="return confirm('Approve Request?')">
                                <i class="fa fa-check"></i> Approve Request
                            </button>
                        </form>
                        <form action="{{ route('purchase-orders.requests.reject', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                            @csrf
                            <button type="submit" class="btn btn-danger" onclick="return confirm('Reject Request?')">
                                <i class="fa fa-times"></i> Reject Request
                            </button>
                        </form>
                    @endif

                    {{-- Stage-based Buttons by Status --}}
                    @if($status === 'DRAFT_PO')
                        {{-- Finance can Confirm Draft to Confirmed --}}
                        @can('confirm Purchase Orders')
                            <form action="{{ route('purchase-orders.confirm', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Konfirmasi Purchase Order ini?')">
                                    <i class="fa fa-check"></i> Konfirmasi
                                </button>
                            </form>
                            <form action="{{ route('purchase-orders.reject', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Tolak Purchase Order ini?')">
                                    <i class="fa fa-times"></i> Tolak
                                </button>
                            </form>
                        @endcan
                        
                        @can('edit Purchase Orders')
                            <a href="{{ route('purchase-orders.edit', $purchaseOrder->id) }}" class="btn btn-warning">
                                <i class="fa fa-edit"></i> Edit
                            </a>
                        @endcan
                        
                    @elseif($status === 'CONFIRM_PO')
                        {{-- PPIC can set to Pending --}}
                        @can('set pending Purchase Orders')
                            <form action="{{ route('purchase-orders.set-pending', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Set Purchase Order ini ke Pending?')">
                                    <i class="fa fa-hourglass-half"></i> Set Pending
                                </button>
                            </form>
                        @endcan
                        
                        {{-- PPIC can Process (Confirmed → Process) --}}
                        @can('process Purchase Orders')
                            <form action="{{ route('purchase-orders.process', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-info" onclick="return confirm('Proses Purchase Order ini?')">
                                    <i class="fa fa-refresh"></i> Proses
                                </button>
                            </form>
                        @endcan
                        
                    @elseif($status === 'PENDING_PO')
                        {{-- PPIC can move from Pending to Confirmed --}}
                        @can('set pending Purchase Orders')
                            <form action="{{ route('purchase-orders.confirm', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Konfirmasi Purchase Order ini?')">
                                    <i class="fa fa-check"></i> Konfirmasi
                                </button>
                            </form>
                        @endcan
                        
                    @elseif($status === 'PROCESS_PO')
                        {{-- PPIC can set to Pending from Process --}}
                        @can('set pending Purchase Orders')
                            <form action="{{ route('purchase-orders.set-pending', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Set Purchase Order ini ke Pending?')">
                                    <i class="fa fa-hourglass-half"></i> Set Pending
                                </button>
                            </form>
                        @endcan
                        
                        {{-- PPIC can Complete (Process → Done) --}}
                        @can('process Purchase Orders')
                            <form action="{{ route('purchase-orders.complete', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-success" onclick="return confirm('Selesaikan Purchase Order ini?')">
                                    <i class="fa fa-check-circle"></i> Selesai
                                </button>
                            </form>
                        @endcan
                        
                    @elseif($status === 'DONE_PO')
                        {{-- PPIC can Send (Done → Sent) --}}
                        @can('send Purchase Orders')
                            <form action="{{ route('purchase-orders.send', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Kirim Purchase Order ini?')">
                                    <i class="fa fa-truck"></i> Kirim
                                </button>
                            </form>
                        @endcan
                    @endif
                    
                    @can('delete Purchase Orders')
                        @if($status === 'DRAFT_PO')
                            <button type="button" class="btn btn-danger" onclick="deleteData({{ $purchaseOrder->id }})">
                                <i class="fa fa-trash"></i> Delete
                            </button>
                        @endif
                    @endcan
                    
                    {{-- 3. Request Edit/Cancel (Marketing) - Hide when status is DRAFT_PO --}}
                    @if($status !== 'DONE_PO' && $status !== 'CANCELED_PO' && $status !== 'DRAFT_PO' && $status !== 'SENT_PO')
                        {{-- Ajukan Edit: Only if NO active request --}}
                        @if($canRequestEdit && !$hasActiveRequest)
                            <button class="btn btn-warning btn-ajukan" data-id="{{ $purchaseOrder->id }}" data-type="edit">
                                <i class="fa fa-pencil-square-o"></i> Ajukan Edit
                            </button>
                        @endif

                        {{-- Ajukan Cancel: If no pending request and (no active request OR approved edit) --}}
                        @if($canRequestCancel && !$hasPendingRequest && (!$hasActiveRequest || $isApprovedEdit))
                            <button class="btn btn-danger btn-ajukan" data-id="{{ $purchaseOrder->id }}" data-type="cancel">
                                <i class="fa fa-ban"></i> Ajukan Cancel
                            </button>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Request Modal --}}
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
                    <input type="hidden" name="sales_order_id" id="req_PO_id">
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

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.btn-ajukan').on('click', function() {
        const id = $(this).data('id');
        const type = $(this).data('type');
        $('#req_PO_id').val(id);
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
                Swal.fire('Success', response.success, 'success').then(() => {
                    location.reload();
                });
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON.error || 'Something went wrong', 'error');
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
                        window.location.href = "{{ route('purchase-orders.index') }}";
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

