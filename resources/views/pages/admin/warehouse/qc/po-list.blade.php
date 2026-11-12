@extends('layouts.admin.app')

@section('title', 'List PO')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">List PO</h3>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 60px;">No</th>
                                <th>No PO</th>
                                <th>Customer</th>
                                <th>Nama Produk</th>
                                <th class="text-right">Qty</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $item)
                                <tr>
                                    <td class="text-center">{{ $items->firstItem() + $loop->index }}</td>
                                    <td>{{ $item->purchaseOrder?->po_number ?? '-' }}</td>
                                    <td>{{ $item->purchaseOrder?->customer?->full_name ?? '-' }}</td>
                                    <td>{{ $item->product?->name ?? $item->formula?->product_name ?? '-' }}</td>
                                    <td class="text-right">{{ number_format((float) $item->qty, 0, ',', '.') }}</td>
                                    <td>{{ $item->purchaseOrder?->po_date ? \Carbon\Carbon::parse($item->purchaseOrder->po_date)->format('d/m/Y') : '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Belum ada PO.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $items->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
