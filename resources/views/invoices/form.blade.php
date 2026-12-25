@extends('layouts.app')
@section('title', 'Invoice Baru')
@section('header', "Invoice untuk {$poCustomer->po_number}")
@section('content')
@php
    $customer = $poCustomer->customer;
    $canSj = ! $hasFullInvoice && $deliveryOrders->isNotEmpty();
    $canPo = ! $hasInvoice;
    $basis = old('basis', $canPo ? 'PO' : 'SJ');
    $config = [
        'values' => $deliveryOrders->mapWithKeys(fn ($do) => [$do->id => $do->items->sum(fn ($i) => $i->qty_shipped * (float) $i->poCustomerItem->selling_price)]),
        'selected' => array_map('strval', old('delivery_order_ids', $deliveryOrders->pluck('id')->all())),
        'dp' => (float) old('dp_amount', 0),
        'isPkp' => $customer->is_pkp,
        'basis' => $basis,
        'poValue' => $poCustomer->total(),
    ];
@endphp
<p class="mb-4 text-sm">Customer: <span class="font-medium">{{ $customer->name }}</span>
    · TOP {{ $customer->top_days }} hari · {{ $customer->is_pkp ? 'PKP (PPN 11%)' : 'Non-PKP' }}</p>
@if (! $canSj && ! $canPo)
    <p class="note mb-4">{{ $hasFullInvoice ? 'PO ini sudah ditagih seluruhnya. Catat pembayaran per termin di invoice tersebut.' : 'Belum ada Surat Jalan yang sudah diterima customer dan belum ditagihkan.' }}</p>
    <a href="{{ route('po-customers.show', $poCustomer) }}" class="btn btn-ghost">Kembali ke PO</a>
@else
<form method="POST" action="{{ route('invoices.store', $poCustomer) }}" class="max-w-4xl space-y-4" data-confirm="Buat invoice ini? Periksa dulu dasar penagihan dan nilainya." x-data="invoiceForm({{ \Illuminate\Support\Js::from($config) }})">
    @csrf
    <fieldset class="grid gap-3 md:grid-cols-2">
        <legend class="mb-1 text-sm font-medium">Dasar penagihan</legend>
        <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3 text-sm {{ $canPo ? 'hover:bg-slate-50' : 'opacity-50' }}">
            <input type="radio" name="basis" value="PO" x-model="basis" @disabled(! $canPo) class="mt-1">
            <span><strong>Seluruh PO, dibayar per termin</strong><span class="block text-slate-600">Satu invoice senilai PO; DP dan pelunasan dicatat bertahap.</span></span></label>
        <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3 text-sm {{ $canSj ? 'hover:bg-slate-50' : 'opacity-50' }}">
            <input type="radio" name="basis" value="SJ" x-model="basis" @disabled(! $canSj) class="mt-1">
            <span><strong>Per Surat Jalan</strong><span class="block text-slate-600">{{ $canSj ? 'Hanya barang yang sudah diterima customer.' : 'Belum ada Surat Jalan diterima yang bisa ditagih.' }}</span></span></label>
    </fieldset>

    <div x-show="basis === 'PO'" x-cloak class="table-wrap">
        <table class="table">
            <thead><tr><th>Produk</th><th class="!text-right">Qty PO</th><th class="!text-right">Harga</th><th class="!text-right">Subtotal</th></tr></thead>
            <tbody>
            @foreach ($poCustomer->items as $i)
                <tr><td>{{ $i->product->name }}</td><td class="num">{{ number_format($i->qty, 0, ',', '.') }}</td><td class="num">{{ rp($i->selling_price) }}</td><td class="num">{{ rp($i->qty * $i->selling_price) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>

    @if ($canSj)
    <fieldset class="space-y-2" x-show="basis === 'SJ'" x-cloak>
        <legend class="mb-1 text-sm font-medium">Pilih Surat Jalan</legend>
        @foreach ($deliveryOrders as $do)
            <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3 text-sm hover:bg-slate-50">
                <input type="checkbox" name="delivery_order_ids[]" value="{{ $do->id }}" x-model="selected" class="mt-1">
                <span class="flex-1"><strong>{{ $do->do_number }}</strong> · {{ $do->delivery_date->format('d/m/Y') }}
                    <span class="block text-slate-600">@foreach ($do->items as $it){{ $it->poCustomerItem->product->name }} × {{ $it->qty_shipped }}@if(! $loop->last), @endif @endforeach</span></span>
                <span class="font-medium tabular-nums">{{ rp($config['values'][$do->id]) }}</span>
            </label>
        @endforeach
    </fieldset>
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <label class="field">Tanggal Invoice<input type="date" name="invoice_date" value="{{ old('invoice_date', now()->toDateString()) }}" required class="input"></label>
        <label class="field" x-show="basis === 'SJ'" x-cloak>DP sudah diterima (IDR, jika ada)<input type="number" min="0" step="0.01" name="dp_amount" x-model="dp" :disabled="basis !== 'SJ'" class="input"></label>
    </div>
    <div class="ml-auto w-full space-y-1 text-sm md:w-80">
        <div class="flex justify-between"><span>Subtotal</span><span class="tabular-nums" x-text="$rp(subtotal())"></span></div>
        <div class="flex justify-between"><span>PPN 11%</span><span class="tabular-nums" x-text="$rp(tax())"></span></div>
        <div class="flex justify-between" x-show="basis === 'SJ'"><span>DP</span><span class="tabular-nums" x-text="'- ' + $rp(dp)"></span></div>
        <div class="flex justify-between border-t border-slate-200 pt-1 text-base font-semibold"><span>Total Tagihan</span><span class="tabular-nums" :class="total() < 0 && 'text-rose-700'" x-text="$rp(total())"></span></div>
    </div>
    <div class="flex gap-2"><button class="btn btn-primary" :disabled="(basis === 'SJ' && !selected.length) || total() < 0">Buat Invoice</button>
        <a href="{{ route('po-customers.show', $poCustomer) }}" class="btn btn-ghost">Batal</a></div>
</form>
@endif
@endsection
