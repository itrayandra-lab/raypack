@extends('layouts.app')
@section('title', $deliveryOrder->do_number)
@section('header', "Surat Jalan {$deliveryOrder->do_number}")
@section('badge')<x-status :value="$deliveryOrder->status" />@endsection
@section('actions')
    @can('delivery.manage')
        @if ($deliveryOrder->status === 'DRAFT')
            <form method="POST" action="{{ route('delivery-orders.destroy', $deliveryOrder) }}" data-delete>@csrf @method('DELETE')<button class="btn btn-danger">Hapus</button></form>
        @endif
        <a href="{{ route('delivery-orders.pdf', $deliveryOrder) }}" target="_blank" class="btn btn-ghost">Cetak PDF</a>
        @if ($deliveryOrder->status === 'DRAFT')
            <form method="POST" action="{{ route('delivery-orders.status', $deliveryOrder) }}" data-confirm="Barang sudah dikirim?">@csrf<input type="hidden" name="status" value="SHIPPED"><button class="btn btn-info">Tandai Dikirim</button></form>
        @endif
        @if ($deliveryOrder->status === 'SHIPPED')
            <form method="POST" action="{{ route('delivery-orders.status', $deliveryOrder) }}" data-confirm="Barang sudah diterima customer? Setelah itu bisa ditagihkan.">@csrf<input type="hidden" name="status" value="DELIVERED"><button class="btn btn-success">Tandai Diterima</button></form>
        @endif
    @endcan
@endsection
@section('content')
<x-flow :po="$deliveryOrder->poCustomer" />
<dl class="meta mb-4 grid gap-4 text-sm md:grid-cols-4">
    <div><dt>PO Customer</dt><dd><a class="link" href="{{ route('po-customers.show', $deliveryOrder->po_customer_id) }}">{{ $deliveryOrder->poCustomer->po_number }}</a></dd></div>
    <div><dt>Customer</dt><dd>{{ $deliveryOrder->poCustomer->customer->name }}</dd></div>
    <div><dt>Tanggal / Ekspedisi</dt><dd>{{ $deliveryOrder->delivery_date->format('d/m/Y') }} / {{ $deliveryOrder->expedition_name ?? '—' }}</dd></div>
    <div><dt>Plat / Supir / Penerima</dt><dd>{{ $deliveryOrder->vehicle_number ?? '—' }} / {{ $deliveryOrder->driver_name ?? '—' }} / {{ $deliveryOrder->recipient_name ?? '—' }}</dd></div>
    <div class="md:col-span-4"><dt>Alamat Kirim</dt><dd>{{ $deliveryOrder->shipping_address ?: $deliveryOrder->poCustomer->customer->address ?: '—' }}</dd></div>
</dl>
@php $totalCartons = 0; @endphp
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Barang</th><th>Jenis</th><th class="!text-right">Qty Kirim</th><th class="!text-right">Isi / Karton</th><th class="!text-right">Koli</th></tr></thead>
    <tbody>
    @foreach ($deliveryOrder->items as $i)
        @php $c = \App\Support\Cartons::count($i->qty_shipped, $i->qty_per_carton); $totalCartons += $c; @endphp
        <tr><td>{{ $i->poCustomerItem->product->name }} <span class="text-xs text-slate-500">{{ $i->poCustomerItem->product->sku }}</span></td><td>Produk PO</td>
            <td class="num">{{ number_format($i->qty_shipped, 0, ',', '.') }}</td><td class="num">{{ $i->qty_per_carton ? number_format($i->qty_per_carton, 0, ',', '.') : '—' }}</td><td class="num">{{ $c ?: '—' }}</td></tr>
    @endforeach
    @foreach ($deliveryOrder->extras as $x)
        @php $c = \App\Support\Cartons::count($x->qty, $x->qty_per_carton); $totalCartons += $c; @endphp
        <tr><td>{{ $x->description }}</td><td>{{ \App\Models\DeliveryOrderExtra::KINDS[$x->kind] }}</td>
            <td class="num">{{ number_format($x->qty, 0, ',', '.') }}</td><td class="num">{{ $x->qty_per_carton ? number_format($x->qty_per_carton, 0, ',', '.') : '—' }}</td><td class="num">{{ $c ?: '—' }}</td></tr>
    @endforeach
    </tbody>
    <tfoot><tr><td colspan="4" class="text-right">Total koli</td><td class="num">{{ number_format($totalCartons, 0, ',', '.') }}</td></tr></tfoot>
</table>
</div>
@if ($deliveryOrder->notes)<p class="mt-3 text-sm"><span class="text-slate-500">Keterangan:</span> {{ $deliveryOrder->notes }}</p>@endif
@if ($deliveryOrder->status !== 'DELIVERED')<p class="hint mt-3">Hanya Surat Jalan yang sudah diterima customer yang bisa ditagihkan.</p>@endif
@endsection
