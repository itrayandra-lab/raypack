@extends('layouts.app')
@section('title', $poCustomer->po_number)
@section('header', "PO Customer {$poCustomer->po_number}")
@section('actions')
    @role('owner|purchasing')
        <a href="{{ route('po-suppliers.create', $poCustomer) }}" class="bg-sky-700 text-white px-3 py-2 rounded text-sm">Buat PO Supplier</a>
    @endrole
    @role('owner|sales')
        @if (! in_array($poCustomer->status, ['COMPLETED', 'CANCELLED']))
            <a href="{{ route('delivery-orders.create', $poCustomer) }}" class="bg-slate-900 text-white px-3 py-2 rounded text-sm">Buat Surat Jalan</a>
        @endif
        <a href="{{ route('invoices.create', $poCustomer) }}" class="px-3 py-2 rounded border text-sm">Buat Invoice</a>
    @endrole
@endsection
@section('content')
<div class="grid md:grid-cols-4 gap-4 text-sm mb-4">
    <div><p class="text-slate-500">Customer</p><p class="font-medium">{{ $poCustomer->customer->name }}</p></div>
    <div><p class="text-slate-500">Ref PO Customer</p><p class="font-medium">{{ $poCustomer->customer_po_ref }}</p></div>
    <div><p class="text-slate-500">Tanggal PO / ETD</p><p class="font-medium">{{ $poCustomer->po_date->format('d/m/Y') }} / {{ $poCustomer->expected_delivery_date?->format('d/m/Y') ?? '—' }}</p></div>
    <div><p class="text-slate-500">Status</p><p class="font-medium">{{ $poCustomer->status }}</p>
        @if ($poCustomer->attachment_path)<a href="{{ asset('storage/'.$poCustomer->attachment_path) }}" target="_blank" class="text-sky-700 text-xs">Lihat file PO asli</a>@endif</div>
</div>

<h2 class="font-semibold mt-6 mb-2">Item</h2>
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">Produk</th><th class="p-2 text-right">Qty PO</th><th class="p-2 text-right">Terkirim</th><th class="p-2 text-right">Sisa</th>
        <th class="p-2 text-right">Harga Jual</th>@if($showHpp)<th class="p-2 text-right">HPP</th>@endif<th class="p-2 text-right">JIS</th></tr></thead>
    <tbody>
    @foreach ($poCustomer->items as $i)
        <tr class="border-t">
            <td class="p-2">{{ $i->product->name }}</td><td class="p-2 text-right">{{ $i->qty }}</td><td class="p-2 text-right">{{ $i->delivered_qty }}</td>
            <td class="p-2 text-right">{{ $i->remainingQty() }}</td><td class="p-2 text-right">{{ rp($i->selling_price) }}</td>
            @if($showHpp)<td class="p-2 text-right">{{ rp($i->hpp) }}</td>@endif
            <td class="p-2 text-right">{{ rp($i->jis_amount) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<div class="grid md:grid-cols-3 gap-6 mt-6 text-sm">
    <div><h3 class="font-semibold mb-2">PO Supplier</h3>
        @forelse ($poCustomer->poSuppliers as $s)
            <p><a href="{{ route('po-suppliers.show', $s) }}" class="text-sky-700">{{ $s->po_supplier_number }}</a> — {{ $s->status }}</p>
        @empty <p class="text-slate-500">Belum ada.</p>@endforelse
    </div>
    <div><h3 class="font-semibold mb-2">Surat Jalan</h3>
        @forelse ($poCustomer->deliveryOrders as $d)
            <p><a href="{{ route('delivery-orders.show', $d) }}" class="text-sky-700">{{ $d->do_number }}</a> — {{ $d->status }}</p>
        @empty <p class="text-slate-500">Belum ada.</p>@endforelse
    </div>
    <div><h3 class="font-semibold mb-2">Invoice</h3>
        @forelse ($poCustomer->invoices as $inv)
            <p><a href="{{ route('invoices.show', $inv) }}" class="text-sky-700">{{ $inv->invoice_number }}</a> — {{ $inv->payment_status }}</p>
        @empty <p class="text-slate-500">Belum ada.</p>@endforelse
    </div>
</div>
@endsection
