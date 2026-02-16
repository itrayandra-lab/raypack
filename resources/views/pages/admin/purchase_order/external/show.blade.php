@extends('layouts.admin.app')
@section('title', 'View Purchase Order Eksternal')
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Purchase Order Eksternal Details</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-4">
                        <table class="table table-borderless">
                            <tr>
                                <th>PO Number</th>
                                <td>{{ $purchaseOrder->po_number }}</td>
                            </tr>
                            <tr>
                                <th>Date</th>
                                <td>{{ $purchaseOrder->po_date->format('d F Y') }}</td>
                            </tr>
                            <tr>
                                <th>Currency</th>
                                <td>{{ $purchaseOrder->currency->name ?? '-' }} (Rate: {{ number_format($purchaseOrder->items->first()->currency_rate ?? 1, 2, ',', '.') }})</td>
                            </tr>
                            <tr>
                                <th>Created By</th>
                                <td>{{ $purchaseOrder->creator ? $purchaseOrder->creator->name : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-4">
                        <table class="table table-borderless">
                            <tr>
                                <th>Customer</th>
                                <td>{{ $purchaseOrder->customer ? $purchaseOrder->customer->nama_customer : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <td>{{ $purchaseOrder->category ? $purchaseOrder->category->name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Brand</th>
                                <td>{{ $purchaseOrder->brand ? $purchaseOrder->brand->brand_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Supplier</th>
                                <td>{{ $purchaseOrder->supplier ? $purchaseOrder->supplier->supplier_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td><span class="badge">{{ $purchaseOrder->statusAttribute ? $purchaseOrder->statusAttribute->name : '-' }}</span></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-4">
                        <table class="table table-borderless">
                            <tr>
                                <th>Source</th>
                                <td>{{ $purchaseOrder->source ? $purchaseOrder->source->name : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr>
                <h4>Items</h4>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Product / Description</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Subtotal</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchaseOrder->items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->product ? $item->product->name : '-' }}</strong><br>
                                <small class="text-muted">{{ $item->description }}</small>
                            </td>
                            <td>{{ $item->qty }}</td>
                            <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->price_per_qty, 2, ',', '.') }}</td>
                            <td>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}</td>
                            <td>{{ $item->notes }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-right">Subtotal</th>
                            <th>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->subtotal, 2, ',', '.') }}</th>
                            <td></td>
                        </tr>
                        <tr>
                            <th colspan="3" class="text-right">Tax ({{ $purchaseOrder->tax_status ? 'Yes' : 'No' }})</th>
                            <th>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->tax, 2, ',', '.') }}</th>
                            <td></td>
                        </tr>
                        <tr>
                            <th colspan="3" class="text-right">Grand Total</th>
                            <th>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->grand_total, 2, ',', '.') }}</th>
                            <td></td>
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
                    <a href="{{ route('purchase-orders.external.index') }}" class="btn btn-default">Back</a>
                    
                    @php
                        $user = Auth::user();
                        $isAdmin = $user->hasAnyRole(['Super Admin', 'Finance', 'admin', 'finance']);
                        $status = $purchaseOrder->statusOrder ? $purchaseOrder->statusOrder->code : '';
                        $isLocked = $purchaseOrder->is_locked;
                        $hasActiveRequest = $purchaseOrder->activeRequest;
                        $routePrefix = 'purchase-orders.external';
                    @endphp

                    {{-- Request Handling (Finance) --}}
                    @if($isAdmin && $hasActiveRequest)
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

                    @php
                        $user = Auth::user();
                        $isMarketing = $user->hasAnyRole(['Marketing', 'MARKETING', 'marketing']);
                        $isFinance = $user->hasAnyRole(['Finance', 'finance', 'FINANCE']);
                        $isPPICRegis = $user->hasAnyRole(['ppic', 'PPIC', 'regis', 'REGIS']);
                        $isAdmin = $user->hasAnyRole(['Super Admin', 'admin', 'ADMIN']);
                        
                        $status = $purchaseOrder->statusOrder ? $purchaseOrder->statusOrder->code : '';
                        $isLocked = $purchaseOrder->is_locked;
                        $hasActiveRequest = $purchaseOrder->activeRequest;
                        
                        $isApprovedEdit = $hasActiveRequest && 
                                          ($hasActiveRequest->typeAttribute->code ?? '') == 'REQ_TYPE_EDIT' && 
                                          ($hasActiveRequest->statusAttribute->code ?? '') == 'REQ_APPROVED';
                        
                        $hasPendingRequest = $hasActiveRequest && 
                                             ($hasActiveRequest->statusAttribute->code ?? '') == 'REQ_PENDING';
                                             
                        $routePrefix = request()->routeIs('purchase-orders.internal.*') ? 'purchase-orders.internal' : 'purchase-orders.external';
                    @endphp

                    {{-- 1. Request Handling (Finance reviews requests) --}}
                    @if(($isFinance || $isAdmin) && $hasPendingRequest)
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

                    {{-- 2. Stage-based Buttons --}}
                    @if($status === 'DRAFT_SO')
                        {{-- Finance can Confirm Draft --}}
                        @if($isFinance || $isAdmin)
                            <form action="{{ route($routePrefix . '.confirm', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Konfirmasi Purchase Order ini?')">Konfirmasi</button>
                            </form>
                        @endif
                        {{-- Marketing only has Back (already handled by common Back button) --}}
                    @elseif($status === 'CONFIRM_SO')
                        {{-- If Edit Request is Approved, Marketing sees Edit button --}}
                        @if($isMarketing && $isApprovedEdit)
                            <a href="{{ route($routePrefix . '.edit', $purchaseOrder->id) }}" class="btn btn-primary">Edit (Approved)</a>
                        @endif
                        
                        {{-- PPIC/Regis see 'Proses' --}}
                        @if($isPPICRegis || $isAdmin)
                             @if(!$hasPendingRequest)
                                <form action="{{ route($routePrefix . '.process', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                    @csrf
                                    <button type="submit" class="btn btn-info" onclick="return confirm('Proses Purchase Order ini?')">Proses</button>
                                </form>
                             @endif
                        @endif
                    @elseif($status === 'PROCESS_SO')
                        {{-- PPIC/Regis see 'Selesai' --}}
                        @if($isPPICRegis || $isAdmin)
                            <form action="{{ route($routePrefix . '.complete', $purchaseOrder->id) }}" method="POST" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-success" onclick="return confirm('Selesaikan Purchase Order ini?')">Selesai</button>
                            </form>
                        @endif
                    @endif

                    {{-- 3. Ajukan Edit/Cancel (Marketing only) --}}
                    @if($status !== 'DONE_SO' && $status !== 'CANCELED_SO')
                        @if($isMarketing)
                            {{-- Ajukan Edit: Only if NO active request --}}
                            @if(!$hasActiveRequest)
                                <button class="btn btn-warning btn-ajukan" data-id="{{ $purchaseOrder->id }}" data-type="edit">Ajukan Edit</button>
                            @endif

                            {{-- Ajukan Cancel: If no pending request and (no active request OR approved edit) --}}
                            @if(!$hasPendingRequest && (!$hasActiveRequest || $isApprovedEdit))
                                <button class="btn btn-danger btn-ajukan" data-id="{{ $purchaseOrder->id }}" data-type="cancel">Ajukan Cancel</button>
                            @endif
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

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
                    url: "{{ route('purchase-orders.external.destroy', '') }}/" + id,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        window.location.href = "{{ route('purchase-orders.external.index') }}";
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
