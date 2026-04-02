@extends('layouts.admin.app')
@section('title', 'View Purchase Order Internal')
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Purchase Order Internal Details</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">PO Number</th>
                                <td>{{ $purchaseOrder->po_number }}</td>
                            </tr>
                            <tr>
                                <th>Date</th>
                                <td>{{ $purchaseOrder->po_date->format('d F Y') }}</td>
                            </tr>
                            <tr>
                                <th>From</th>
                                <td>{{ $purchaseOrder->source ? $purchaseOrder->source->nama : '-' }}</td>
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
                                    <span class="badge {{ $categoryBadgeClass }}">{{ $purchaseOrder->category ? $purchaseOrder->category->name : '-' }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>
                                    @php
                                        $statusBadgeClass = 'badge-default';
                                        if ($purchaseOrder->statusOrder) {
                                            switch($purchaseOrder->statusOrder->code) {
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
                                    <span class="badge {{ $statusBadgeClass }}">{{ $purchaseOrder->statusOrder ? $purchaseOrder->statusOrder->name : '-' }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">Customer</th>
                                <td>{{ $purchaseOrder->customer ? $purchaseOrder->customer->full_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Supplier</th>
                                <td>{{ $purchaseOrder->supplier ? $purchaseOrder->supplier->full_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Address</th>
                                <td>{{ $purchaseOrder->source ? $purchaseOrder->source->address : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Currency</th>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }}</td>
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
                                @can('view purchase order prices')
                                <th>Price</th>
                                <th>Total</th>
                                @endcan
                            @elseif($isService)
                                <th>Description</th>
                                <th>QTY</th>
                                @can('view purchase order prices')
                                <th>Price</th>
                                <th>Subtotal</th>
                                @endcan
                            @else
                                <th>Product / Description</th>
                                <th>Qty</th>
                                @can('view purchase order prices')
                                <th>Price</th>
                                <th>Subtotal</th>
                                @endcan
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
                                        @php
                                            $prodName = ($item->product->status == 'Proses BPOM' || empty($item->product->name))
                                                ? ($item->product->formulation->product_name ?? $item->product->name ?? '-')
                                                : $item->product->name;
                                        @endphp
                                        <strong>{{ strtoupper($item->product->brand->brand_name ?? '') }} {{ $prodName }}</strong>
                                        @if($item->product->no_bpom)
                                            <br><small class="text-muted">{{ $item->product->no_bpom }}</small>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                    @if($item->formula)
                                        <br><small class="text-info"><i class="fa fa-flask"></i> {{ $item->formula->formula_no }}</small>
                                    @endif
                                </td>
                                <td>{{ $item->netto ? formatIndo($item->netto) : '-' }} {{ $item->uom->symbol ?? '' }}</td>
                                <td>{{ formatIndo($item->qty) }}</td>
                                @can('view purchase order prices')
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->price_per_qty, 2, ',', '.') }}</td>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}</td>
                                @endcan
                            @elseif($isService)
                                <td>
                                    @if($item->product)
                                        @php
                                            $prodName = ($item->product->status == 'Proses BPOM' || empty($item->product->name))
                                                ? ($item->product->formulation->product_name ?? $item->product->name ?? '-')
                                                : $item->product->name;
                                        @endphp
                                        {{ strtoupper($item->product->brand->brand_name ?? '') }} {{ $prodName }}
                                    @elseif($item->description)
                                        {{ $item->description }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                    @if($item->formula)
                                        <br><small class="text-info"><i class="fa fa-flask"></i> {{ $item->formula->formula_no }}</small>
                                    @endif
                                </td>
                                <td>{{ formatIndo($item->qty) }}</td>
                                @can('view purchase order prices')
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->price_per_qty, 2, ',', '.') }}</td>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}</td>
                                @endcan
                            @else
                                <td>
                                    @if($item->product)
                                        @php
                                            $prodName = ($item->product->status == 'Proses BPOM' || empty($item->product->name))
                                                ? ($item->product->formulation->product_name ?? $item->product->name ?? '-')
                                                : $item->product->name;
                                        @endphp
                                        <strong>{{ strtoupper($item->product->brand->brand_name ?? '') }} {{ $prodName }}</strong>
                                        @if($item->product->no_bpom)
                                            <br><small class="text-muted">{{ $item->product->no_bpom }}</small>
                                        @endif
                                    @elseif($item->description)
                                        <strong>{{ $item->description }}</strong>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                    @if($item->formula)
                                        <br><small class="text-info"><i class="fa fa-flask"></i> {{ $item->formula->formula_no }}</small>
                                    @endif
                                </td>
                                <td>{{ formatIndo($item->qty) }}</td>
                                @can('view purchase order prices')
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->price_per_qty, 2, ',', '.') }}</td>
                                <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}</td>
                                @endcan
                                <td>{{ $item->notes }}</td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                    @can('view purchase order prices')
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
                    @endcan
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
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                <div class="mt-4" style="margin-top: 20px;">
                    <a href="{{ route($routePrefix . '.index') }}" class="btn btn-default">Back</a>
                    
                    @php
                        $user = Auth::user();
                        
                        // Determine mode based on type
                        $mode = ($type ?? 'in') === 'in' ? 'in' : 'out';
                        
                        // Permission checks - specific to workflow
                        $canEditPO = $user->can('edit purchase orders ' . $mode);
                        $canRequestEdit = $user->can('request edit purchase orders ' . $mode);
                        $canRequestCancel = $user->can('request cancel purchase orders ' . $mode);
                        $canApproveRequests = $user->can('approve purchase order requests');
                        $canConfirmPO = $user->can('confirm purchase orders ' . $mode);
                        $canProcessPO = $user->can('process purchase orders ' . $mode);
                        
                        $status = $purchaseOrder->statusOrder ? $purchaseOrder->statusOrder->code : '';
                        $hasActiveRequest = $purchaseOrder->activeRequest;
                        
                        $isApprovedEdit = $hasActiveRequest && 
                                          ($hasActiveRequest->typeAttribute->code ?? '') == 'REQ_TYPE_EDIT' && 
                                          ($hasActiveRequest->statusAttribute->code ?? '') == 'REQ_APPROVED';
                        
                        $hasPendingRequest = $hasActiveRequest && 
                                             ($hasActiveRequest->statusAttribute->code ?? '') == 'REQ_PENDING';
                    @endphp

                    {{-- 1. Request Handling (Finance reviews pending requests) --}}
                    @if($canApproveRequests && $hasPendingRequest)
                        <div class="alert alert-info" style="margin-top: 10px;">
                            <strong>Request Pending:</strong> {{ $hasActiveRequest->typeAttribute->name ?? '-' }} - Reason: {{ $hasActiveRequest->reason }}
                        </div>
                        <form action="{{ route($routePrefix . '.approve-finance', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                            @csrf
                            <button type="submit" class="btn btn-success" onclick="return confirm('Approve Request?')">Approve Request</button>
                        </form>
                        <form action="{{ route($routePrefix . '.reject-finance', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                            @csrf
                            <button type="submit" class="btn btn-danger" onclick="return confirm('Reject Request?')">Reject Request</button>
                        </form>
                    @endif

                    {{-- 2. Stage-based Buttons by Status --}}
                    @if($status === 'DRAFT_PO')
                        {{-- Finance can Confirm Draft to Confirmed --}}
                        @if($canConfirmPO)
                            <form action="{{ route($routePrefix . '.confirm', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Konfirmasi Purchase Order ini?')">Konfirmasi</button>
                            </form>
                            <form action="{{ route($routePrefix . '.reject', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Tolak Purchase Order ini?')">Tolak</button>
                            </form>
                        @endif
                        
                    @elseif($status === 'CONFIRM_PO')
                        {{-- Marketing can Edit if request approved --}}
                        @if($canEditPO && $isApprovedEdit)
                            <a href="{{ route($routePrefix . '.edit', $purchaseOrder->id) }}" class="btn btn-primary">Edit (Approved)</a>
                        @endif
                        
                        {{-- PPIC can set to Pending --}}
                        @can('set pending purchase orders')
                            <form action="{{ route($routePrefix . '.set-pending', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Set Purchase Order ini ke Pending?')">Set Pending</button>
                            </form>
                        @endcan
                        
                        {{-- PPIC/Regis can Process (Confirmed → Process) --}}
                        @if($canProcessPO && !$hasPendingRequest)
                            <form action="{{ route($routePrefix . '.process', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-info" onclick="return confirm('Proses Purchase Order ini?')">Proses</button>
                            </form>
                        @endif
                        
                    @elseif($status === 'PENDING_PO')
                        {{-- PPIC can move from Pending to Confirmed --}}
                        @can('set pending purchase orders')
                            <form action="{{ route($routePrefix . '.confirm', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Konfirmasi Purchase Order ini?')">Konfirmasi</button>
                            </form>
                        @endcan
                        
                    @elseif($status === 'PROCESS_PO')
                        {{-- PPIC can set to Pending from Process --}}
                        @can('set pending purchase orders')
                            <form action="{{ route($routePrefix . '.set-pending', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Set Purchase Order ini ke Pending?')">Set Pending</button>
                            </form>
                        @endcan
                        
                        {{-- PPIC/Regis can Complete (Process → Done) --}}
                        @if($canProcessPO)
                            <form action="{{ route($routePrefix . '.complete', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-success" onclick="return confirm('Selesaikan Purchase Order ini?')">Selesai</button>
                            </form>
                        @endif
                        
                    @elseif($status === 'DONE_PO')
                        {{-- PPIC can Send (Done → Sent) --}}
                        @can('send purchase orders')
                            <form action="{{ route($routePrefix . '.send', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Kirim Purchase Order ini?')"><i class="fa fa-truck"></i> Kirim</button>
                            </form>
                        @endcan
                    @endif

                    {{-- 3. Request Edit/Cancel (Marketing) - Hide when status is DRAFT_SO --}}
                    @if($status !== 'DONE_PO' && $status !== 'CANCELED_PO' && $status !== 'DRAFT_PO' && $status !== 'SENT_PO')
                        {{-- Ajukan Edit: Only if NO active request --}}
                        @if($canRequestEdit && !$hasActiveRequest)
                            <button class="btn btn-warning btn-ajukan" data-id="{{ $purchaseOrder->id }}" data-type="edit">Ajukan Edit</button>
                        @endif

                        {{-- Ajukan Cancel: If no pending request and (no active request OR approved edit) --}}
                        @if($canRequestCancel && !$hasPendingRequest && (!$hasActiveRequest || $isApprovedEdit))
                            <button class="btn btn-danger btn-ajukan" data-id="{{ $purchaseOrder->id }}" data-type="cancel">Ajukan Cancel</button>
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

@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('.btn-ajukan').on('click', function() {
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
                url: "{{ route($routePrefix . '.requests.store') }}",
                type: "POST",
                data: $(this).serialize(),
                success: function(response) {
                    $('#requestModal').modal('hide');
                    Swal.fire('Success', response.success, 'success').then(() => {
                        location.reload();
                    });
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
            confirmButtonText: 'Yes, cancel it!'
        }).then((result) => {
            if (result.isConfirmed) {
                
                $.ajax({
                    url: "{{ url('portal/purchase-orders/internal') }}/" + id,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        window.location.href = "{{ route($routePrefix . '.index') }}";
                    },
                    error: function(xhr) {
                        Swal.fire('Error!', 'Something went wrong.', 'error');
                    }
                });
            }
        })
    }
</script>
@endpush
