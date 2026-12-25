@extends('layouts.app')
@section('title', $poCustomer->po_number)
@section('header', "PO Customer {$poCustomer->po_number}")
@section('badge')<x-status :value="$poCustomer->status" />@endsection
@php
    $user = auth()->user();
    $cancelled = $poCustomer->status === 'CANCELLED';
    $remaining = $poCustomer->items->sum(fn ($i) => $i->remainingQty());
    $canBuy = $user->can('po-suppliers.view');
    $canSell = $user->can('invoices.view');
@endphp
@section('actions')
    @if (! $cancelled)
        @can('po-customers.cancel')
            @if ($poCustomer->status === 'OPEN' && $poCustomer->deliveryOrders->isEmpty() && $poCustomer->invoices->isEmpty() && $poCustomer->poSuppliers->where('status', '!=', 'CANCELLED')->isEmpty())
                <form method="POST" action="{{ route('po-customers.cancel', $poCustomer) }}" data-confirm="Batalkan PO Customer ini?" data-danger>@csrf<button class="btn btn-danger">Batalkan PO</button></form>
            @endif
        @endcan
        @can('po-suppliers.manage')
            @if ($poCustomer->canBeBought())<a href="{{ route('po-suppliers.create', $poCustomer) }}" class="btn btn-info">Buat PO Supplier</a>@endif
        @endcan
        @can('invoices.create')
            @if ($poCustomer->canBeBilled())<a href="{{ route('invoices.create', $poCustomer) }}" class="btn btn-ghost">Buat Invoice</a>@endif
        @endcan
        @can('delivery.manage')
            <a href="{{ route('delivery-orders.create', $poCustomer) }}" class="btn {{ $remaining > 0 ? 'btn-primary' : 'btn-ghost' }}">{{ $remaining > 0 ? 'Buat Surat Jalan' : 'Surat Jalan susulan' }}</a>
        @endcan
    @endif
@endsection
@section('content')
<x-flow :po="$poCustomer" />
<dl class="meta mb-4 grid gap-4 text-sm md:grid-cols-4">
    <div><dt>Customer</dt><dd>{{ $poCustomer->customer->name }}</dd></div>
    <div><dt>Ref PO Customer</dt><dd>{{ $poCustomer->customer_po_ref }}</dd></div>
    <div><dt>Tanggal PO / ETD</dt><dd>{{ $poCustomer->po_date->format('d/m/Y') }} / {{ $poCustomer->expected_delivery_date?->format('d/m/Y') ?? '—' }}</dd></div>
    <div><dt>Sumber</dt><dd>@if ($poCustomer->quotation && $user->can('quotations.view'))<a class="link" href="{{ route('quotations.show', $poCustomer->quotation) }}">{{ $poCustomer->quotation->quote_number }}</a>@else{{ $poCustomer->quotation?->quote_number ?? '—' }}@endif</dd>
        @if ($poCustomer->attachment_path && $user->can('po-customers.file'))<dd class="text-xs"><a href="{{ route('po-customers.attachment', $poCustomer) }}" target="_blank" class="link">Lihat file PO asli</a></dd>@endif</div>
</dl>

<h2 class="mb-2 mt-6 font-semibold">Item</h2>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Produk</th><th class="!text-right">Qty PO</th><th class="!text-right">Terkirim</th><th class="!text-right">Sisa</th>
        <th class="!text-right">Harga Jual</th>@if($showHpp)<th class="!text-right">HPP</th>@endif<th class="!text-right">JIS</th></tr></thead>
    <tbody>
    @foreach ($poCustomer->items as $i)
        @php $percent = $i->qty ? min(100, round($i->delivered_qty / $i->qty * 100)) : 0; @endphp
        <tr>
            <td class="min-w-48">{{ $i->product->name }}
                <div class="mt-1 h-1.5 w-40 rounded-full bg-slate-200" role="progressbar" aria-label="Progres kirim" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"><div class="h-1.5 rounded-full bg-emerald-600" style="width: {{ $percent }}%"></div></div></td>
            <td class="num">{{ number_format($i->qty, 0, ',', '.') }}</td><td class="num">{{ number_format($i->delivered_qty, 0, ',', '.') }}</td>
            <td class="num">{{ number_format($i->remainingQty(), 0, ',', '.') }}</td><td class="num">{{ rp($i->selling_price) }}</td>
            @if($showHpp)<td class="num">{{ rp($i->hpp) }}</td>@endif
            <td class="num">{{ rp($i->jis_amount) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>

<div class="mt-6 grid gap-4 text-sm md:grid-cols-3">
    <div class="rounded-lg border border-slate-200 p-3"><h3 class="mb-2 font-semibold">PO Supplier</h3>
        @forelse ($poCustomer->poSuppliers as $s)
            <p class="mb-1 flex flex-wrap items-center justify-between gap-2">@if ($canBuy)<a href="{{ route('po-suppliers.show', $s) }}" class="link">{{ $s->po_supplier_number }}</a>@else<span>{{ $s->po_supplier_number }}</span>@endif <x-status :value="$s->status" /></p>
        @empty <p class="text-slate-500">Belum ada.</p>@endforelse
    </div>
    <div class="rounded-lg border border-slate-200 p-3"><h3 class="mb-2 font-semibold">Surat Jalan</h3>
        @forelse ($poCustomer->deliveryOrders as $d)
            <p class="mb-1 flex flex-wrap items-center justify-between gap-2">@if ($user->can('delivery.view'))<a href="{{ route('delivery-orders.show', $d) }}" class="link">{{ $d->do_number }}</a>@else<span>{{ $d->do_number }}</span>@endif <x-status :value="$d->status" /></p>
        @empty <p class="text-slate-500">Belum ada.</p>@endforelse
    </div>
    <div class="rounded-lg border border-slate-200 p-3"><h3 class="mb-2 font-semibold">Invoice</h3>
        @forelse ($poCustomer->invoices as $inv)
            <p class="mb-1 flex flex-wrap items-center justify-between gap-2">@if ($canSell)<a href="{{ route('invoices.show', $inv) }}" class="link">{{ $inv->invoice_number }}</a>@else<span>{{ $inv->invoice_number }}</span>@endif <x-status :value="$inv->payment_status" /></p>
        @empty <p class="text-slate-500">Belum ada.</p>@endforelse
    </div>
</div>
@endsection
