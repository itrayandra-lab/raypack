@extends('layouts.app')
@section('title', $poSupplier->po_supplier_number)
@section('header', "PO Supplier {$poSupplier->po_supplier_number}")
@section('badge')<x-status :value="$poSupplier->status" />@endsection
@section('actions')
    @can('po-suppliers.manage')
        @if (in_array($poSupplier->status, ['DRAFT', 'ORDERED']))
            <form method="POST" action="{{ route('po-suppliers.cancel', $poSupplier) }}" data-confirm="Batalkan PO Supplier ini?" data-danger>@csrf<button class="btn btn-danger">Batalkan</button></form>
        @endif
        <a href="{{ route('po-suppliers.pdf', $poSupplier) }}" target="_blank" class="btn btn-ghost">Cetak PDF</a>
        @if ($poSupplier->status === 'DRAFT')
            <form method="POST" action="{{ route('po-suppliers.order', $poSupplier) }}" data-confirm="PO sudah dikirim ke supplier?">@csrf<button class="btn btn-info">Tandai Dipesan</button></form>
        @endif
        @if ($poSupplier->status === 'ORDERED')
            <form method="POST" action="{{ route('po-suppliers.receive', $poSupplier) }}" data-confirm="Barang sudah diterima? HPP produk dan PO Customer akan diperbarui dan tidak bisa dibatalkan.">@csrf<button class="btn btn-success">Barang Diterima</button></form>
        @endif
    @endcan
@endsection
@section('content')
@if ($poSupplier->poCustomer)<x-flow :po="$poSupplier->poCustomer" />@endif
<dl class="meta mb-4 grid gap-4 text-sm md:grid-cols-3">
    <div><dt>Supplier</dt><dd>{{ $poSupplier->supplier->name }} ({{ $poSupplier->supplier->origin_type === 'IMPORT' ? 'Impor' : 'Lokal' }})</dd></div>
    <div><dt>Tanggal / ETA</dt><dd>{{ $poSupplier->po_date->format('d/m/Y') }} / {{ $poSupplier->eta_date?->format('d/m/Y') ?? '—' }}</dd></div>
    <div><dt>Untuk PO Customer</dt><dd>@if ($poSupplier->poCustomer)<a class="link" href="{{ route('po-customers.show', $poSupplier->poCustomer) }}">{{ $poSupplier->poCustomer->po_number }}</a>@else Stok gudang @endif</dd></div>
</dl>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Produk</th><th class="!text-right">Qty</th><th class="!text-right">Harga Beli ({{ $poSupplier->currency }})</th><th class="!text-right">Subtotal</th><th class="!text-right">HPP Aktual / unit (IDR)</th></tr></thead>
    <tbody>
    @foreach ($poSupplier->items as $i)
        <tr>
            <td class="min-w-48">{{ $i->product->name }}</td><td class="num">{{ number_format($i->qty, 0, ',', '.') }}</td>
            <td class="num">{{ number_format($i->unit_cost, 2, ',', '.') }}</td><td class="num">{{ number_format($i->subtotal, 2, ',', '.') }}</td>
            <td class="num">{{ rp($landed[$i->id]) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
<div class="mt-4 space-y-1 text-right text-sm">
    <p>Kurs ke IDR: {{ number_format($poSupplier->exchange_rate, 4, ',', '.') }} · Ongkir: {{ rp($poSupplier->freight_cost) }} · Bea masuk: {{ rp($poSupplier->import_duty) }}</p>
    <p class="text-base font-semibold">Total (IDR): {{ rp($poSupplier->total_amount) }}</p>
</div>
@can('po-suppliers.view')
    @php
        $currency = $poSupplier->currency;
        $money = fn ($v) => $currency.' '.number_format($v, $currency === 'IDR' ? 0 : 2, ',', '.');
        $manage = auth()->user()->can('po-suppliers.pay');
        $payable = in_array($poSupplier->status, ['ORDERED', 'RECEIVED']);
    @endphp
    <section class="mt-8">
        <p class="kicker">Hutang supplier</p>
        <h2 class="mt-1 mb-3">Pembayaran ke {{ $poSupplier->supplier->name }}</h2>
        <dl class="meta mb-3 grid grid-cols-3 gap-4 text-sm">
            <div><dt>Harga barang</dt><dd class="tabular-nums">{{ $money($poSupplier->goodsTotal()) }}</dd></div>
            <div><dt>Sudah dibayar</dt><dd class="tabular-nums">{{ $money($poSupplier->paidTotal()) }}</dd></div>
            <div><dt>Sisa hutang</dt><dd class="tabular-nums">{{ $money($poSupplier->status === 'CANCELLED' ? 0 : $poSupplier->outstanding()) }}</dd></div>
        </dl>
        <x-payments :payments="$poSupplier->payments" :manage="$manage" :foreign="$currency === 'IDR' ? null : $currency" :void-route="fn ($p) => route('po-suppliers.payments.void', [$poSupplier, $p])" />
        @if ($manage && $payable && $poSupplier->outstanding() > 0)
            <form method="POST" action="{{ route('po-suppliers.pay', $poSupplier) }}" class="mt-4 space-y-3 rounded-lg border border-slate-200 p-4" data-confirm="Catat pembayaran ke supplier ini?" x-data="{ amount: '' }">
                @csrf
                <p class="text-sm font-semibold">Catat Pembayaran Keluar</p>
                <div class="grid gap-3 md:grid-cols-4">
                    <label class="field">Tanggal bayar<input type="date" name="paid_at" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="input"></label>
                    <label class="field">Jumlah ({{ $currency }})<input type="number" min="0.01" step="0.01" max="{{ $poSupplier->outstanding() }}" name="amount" x-model="amount" required class="input"></label>
                    <label class="field">Kurs saat bayar<input type="number" step="0.0001" min="0.0001" name="exchange_rate" value="{{ (float) $poSupplier->exchange_rate }}" required @readonly($currency === 'IDR') class="input read-only:bg-slate-100"></label>
                    <label class="field">Keterangan<input name="label" maxlength="100" class="input" placeholder="mis. DP 30%"></label>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <button type="button" class="link text-sm" @click="amount = {{ $poSupplier->outstanding() }}">Isi sisa hutang</button>
                    <button class="btn btn-success">Simpan Pembayaran</button>
                </div>
            </form>
        @endif
    </section>
@endcan
@endsection
