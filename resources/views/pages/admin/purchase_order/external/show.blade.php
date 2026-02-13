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

            </div>
            <div class="panel-footer">
                <a href="{{ route('purchase-orders.external.index') }}" class="btn btn-default">Back</a>
                <a href="{{ route('purchase-orders.external.edit', $purchaseOrder->id) }}" class="btn btn-primary">Edit</a>
            </div>
        </div>
    </div>
</div>

@endsection
