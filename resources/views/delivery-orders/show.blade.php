@extends('layouts.app')
@section('title', $deliveryOrder->do_number)
@section('header', "Surat Jalan {$deliveryOrder->do_number}")
@section('actions')
    <a href="{{ route('delivery-orders.pdf', $deliveryOrder) }}" target="_blank" class="px-3 py-2 rounded border text-sm">Cetak PDF</a>
    @role('owner|sales')
        @if ($deliveryOrder->status === 'DRAFT')
            <form method="POST" action="{{ route('delivery-orders.status', $deliveryOrder) }}">@csrf<input type="hidden" name="status" value="SHIPPED"><button class="bg-sky-700 text-white px-3 py-2 rounded text-sm">Tandai Dikirim</button></form>
        @endif
        @if ($deliveryOrder->status === 'SHIPPED')
            <form method="POST" action="{{ route('delivery-orders.status', $deliveryOrder) }}">@csrf<input type="hidden" name="status" value="DELIVERED"><button class="bg-emerald-700 text-white px-3 py-2 rounded text-sm">Tandai Diterima</button></form>
        @endif
    @endrole
@endsection
@section('content')
<div class="grid md:grid-cols-4 gap-4 text-sm mb-4">
    <div><p class="text-slate-500">PO Customer</p><p class="font-medium">{{ $deliveryOrder->poCustomer->po_number }}</p></div>
    <div><p class="text-slate-500">Customer</p><p class="font-medium">{{ $deliveryOrder->poCustomer->customer->name }}</p></div>
    <div><p class="text-slate-500">Tanggal / Ekspedisi</p><p class="font-medium">{{ $deliveryOrder->delivery_date->format('d/m/Y') }} / {{ $deliveryOrder->expedition_name ?? '—' }}</p></div>
    <div><p class="text-slate-500">Plat / Supir / Penerima</p><p class="font-medium">{{ $deliveryOrder->vehicle_number ?? '—' }} / {{ $deliveryOrder->driver_name ?? '—' }} / {{ $deliveryOrder->recipient_name ?? '—' }}</p></div>
</div>
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">Produk</th><th class="p-2">SKU</th><th class="p-2 text-right">Qty Kirim</th></tr></thead>
    <tbody>
    @foreach ($deliveryOrder->items as $i)
        <tr class="border-t"><td class="p-2">{{ $i->poCustomerItem->product->name }}</td><td class="p-2">{{ $i->poCustomerItem->product->sku }}</td><td class="p-2 text-right">{{ $i->qty_shipped }}</td></tr>
    @endforeach
    </tbody>
</table>
<p class="mt-4 text-sm">Status: <span class="font-medium">{{ $deliveryOrder->status }}</span>@if($deliveryOrder->status !== 'DELIVERED') — hanya Surat Jalan DELIVERED yang bisa ditagihkan.@endif</p>
@endsection
