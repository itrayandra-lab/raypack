@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Service Legal Review - Purchase Order Details</h3>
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
                                <th>Customer</th>
                                <td>{{ $purchaseOrder->customer ? $purchaseOrder->customer->full_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Brand</th>
                                <td>{{ $purchaseOrder->brand ? $purchaseOrder->brand->brand_name : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">Supplier</th>
                                <td>{{ $purchaseOrder->supplier ? $purchaseOrder->supplier->full_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <td><span class="badge badge-info">{{ $purchaseOrder->category ? $purchaseOrder->category->name : '-' }}</span></td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>
                                    @php
                                        $badgeClass = 'badge-secondary';
                                        if ($purchaseOrder->statusOrder) {
                                            switch($purchaseOrder->statusOrder->code) {
                                                case 'DRAFT_SO': $badgeClass = 'badge-secondary'; break;
                                                case 'REQUEST_SO': $badgeClass = 'badge-warning'; break;
                                                case 'CONFIRM_SO': $badgeClass = 'badge-info'; break;
                                                case 'PROCESS_SO': $badgeClass = 'badge-primary'; break;
                                                case 'DONE_SO': $badgeClass = 'badge-success'; break;
                                                case 'CANCELED_SO': $badgeClass = 'badge-danger'; break;
                                            }
                                        }
                                    @endphp
                                    <span class="badge {{ $badgeClass }}">{{ $purchaseOrder->statusOrder ? $purchaseOrder->statusOrder->name : '-' }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>From</th>
                                <td>{{ $purchaseOrder->source ? $purchaseOrder->source->nama : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr>
                <h4>Service Items</h4>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th width="50%">Description</th>
                            <th width="15%">Quantity</th>
                            <th width="15%">Price</th>
                            <th width="20%">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchaseOrder->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td>{{ number_format($item->qty, 0) }}</td>
                            <td>{{ $purchaseOrder->currency ? $purchaseOrder->currency->code : 'IDR' }} {{ number_format($item->price_per_qty, 2, ',', '.') }}</td>
                            <td>{{ $purchaseOrder->currency ? $purchaseOrder->currency->code : 'IDR' }} {{ number_format($item->qty * $item->price_per_qty, 2, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-right">Subtotal</th>
                            <th>{{ $purchaseOrder->currency ? $purchaseOrder->currency->code : 'IDR' }} {{ number_format($purchaseOrder->subtotal, 2, ',', '.') }}</th>
                        </tr>
                        <tr>
                            <th colspan="3" class="text-right">Tax ({{ $purchaseOrder->tax_status ? '11%' : '0%' }})</th>
                            <th>{{ $purchaseOrder->currency ? $purchaseOrder->currency->code : 'IDR' }} {{ number_format($purchaseOrder->tax, 2, ',', '.') }}</th>
                        </tr>
                        <tr>
                            <th colspan="3" class="text-right">Grand Total</th>
                            <th>{{ $purchaseOrder->currency ? $purchaseOrder->currency->code : 'IDR' }} {{ number_format($purchaseOrder->grand_total, 2, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>

                <div class="mt-4" style="margin-top: 20px;">
                    <a href="{{ route('registration.service-legal-review.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
