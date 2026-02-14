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
                                <th>Status</th>
                                <td><span class="badge">{{ $purchaseOrder->statusAttribute ? $purchaseOrder->statusAttribute->name : '-' }}</span></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">Customer</th>
                                <td>{{ $purchaseOrder->customer ? $purchaseOrder->customer->nama_customer : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Supplier</th>
                                <td>{{ $purchaseOrder->supplier ? $purchaseOrder->supplier->supplier_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Address</th>
                                <td>{{ $purchaseOrder->source ? $purchaseOrder->source->address : '-' }}</td>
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
                                    <strong>{{ $item->product ? $item->product->name : '-' }}</strong><br>
                                    <small class="text-muted">{{ $item->description }}</small>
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
                            <th colspan="{{ ($isBulkOrFG || $isService) ? ($isBulkOrFG ? 4 : 3) : 3 }}" class="text-right">Total</th>
                            <th>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->subtotal, 2, ',', '.') }}</th>
                            @if(!$isBulkOrFG && !$isService)
                                <td></td>
                            @endif
                        </tr>
                        <tr>
                            <th colspan="{{ ($isBulkOrFG || $isService) ? ($isBulkOrFG ? 4 : 3) : 3 }}" class="text-right">Tax</th>
                            <th>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->tax, 2, ',', '.') }}</th>
                            @if(!$isBulkOrFG && !$isService)
                                <td></td>
                            @endif
                        </tr>
                        <tr>
                            <th colspan="{{ ($isBulkOrFG || $isService) ? ($isBulkOrFG ? 4 : 3) : 3 }}" class="text-right">Grand Total</th>
                            <th>{{ $purchaseOrder->currency->code ?? 'IDR' }} {{ number_format($purchaseOrder->grand_total, 2, ',', '.') }}</th>
                            @if(!$isBulkOrFG && !$isService)
                                <td></td>
                            @endif
                        </tr>
                    </tfoot>
                </table>

            </div>
            <div class="panel-footer text-right">
                <a href="{{ route('purchase-orders.internal.index') }}" class="btn btn-default">Back</a>
                
                @php
                    $isAdminFinance = Auth::user()->hasAnyRole(['admin', 'finance']);
                @endphp

                @if($purchaseOrder->statusAttribute && $purchaseOrder->statusAttribute->code === 'KONFIRMASI_SO' && Auth::user()->hasAnyRole(['admin', 'ppic']))
                    <button type="button" class="btn btn-success btn-process" data-id="{{ $purchaseOrder->id }}">Proses Order</button>
                @endif

                @if($purchaseOrder->statusAttribute && $purchaseOrder->statusAttribute->code === 'PROSES_SO' && Auth::user()->hasAnyRole(['admin', 'ppic', 'finance']))
                    <button type="button" class="btn btn-success btn-complete" data-id="{{ $purchaseOrder->id }}">Selesaikan Order</button>
                @endif
                
                @if($isAdminFinance || $purchaseOrder->statusAttribute->code === 'DRAFT_SO')
                    <a href="{{ route('purchase-orders.internal.edit', $purchaseOrder->id) }}" class="btn btn-primary">Edit</a>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.btn-process').click(function() {
        updateStatus("{{ route('purchase-orders.process', $purchaseOrder->id) }}", "Proses");
    });

    $('.btn-complete').click(function() {
        updateStatus("{{ route('purchase-orders.complete', $purchaseOrder->id) }}", "Selesaikan");
    });

    function updateStatus(url, actionText) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You want to " + actionText + " this Purchase Order?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, ' + actionText + ' it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        Swal.fire('Success', response.success, 'success').then(() => {
                            location.reload();
                        });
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
