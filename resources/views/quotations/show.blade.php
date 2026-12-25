@extends('layouts.app')
@section('title', $quotation->quote_number)
@section('header', "Quotation {$quotation->quote_number}")
@section('actions')
    @role('owner|sales')
        @if ($quotation->status === 'DRAFT')
            <a href="{{ route('quotations.edit', $quotation) }}" class="px-3 py-2 rounded border text-sm">Ubah</a>
            <form method="POST" action="{{ route('quotations.send', $quotation) }}">@csrf<button class="bg-sky-700 text-white px-3 py-2 rounded text-sm">Tandai Terkirim</button></form>
        @endif
        @if ($quotation->status === 'SENT')
            <form method="POST" action="{{ route('quotations.approve', $quotation) }}">@csrf<button class="bg-emerald-700 text-white px-3 py-2 rounded text-sm">Setujui (Customer Setuju)</button></form>
        @endif
        @if (in_array($quotation->status, ['SENT', 'REJECTED']))
            <form method="POST" action="{{ route('quotations.revise', $quotation) }}">@csrf<button class="px-3 py-2 rounded border text-sm">Buat Revisi</button></form>
        @endif
        @if ($quotation->status === 'APPROVED')
            <a href="{{ route('quotations.convert.form', $quotation) }}" class="bg-slate-900 text-white px-3 py-2 rounded text-sm">Konversi ke PO Customer</a>
        @endif
        <a href="{{ route('quotations.pdf', $quotation) }}" target="_blank" class="px-3 py-2 rounded border text-sm">Cetak PDF</a>
    @endrole
    @role('owner')
        @if ($quotation->status === 'SENT')
            <form method="POST" action="{{ route('quotations.reject', $quotation) }}">@csrf<button class="bg-rose-700 text-white px-3 py-2 rounded text-sm">Tolak</button></form>
        @endif
    @endrole
@endsection
@section('content')
<div class="grid md:grid-cols-3 gap-4 text-sm mb-4">
    <div><p class="text-slate-500">Customer</p><p class="font-medium">{{ $quotation->customer->name }}</p></div>
    <div><p class="text-slate-500">Tanggal</p><p class="font-medium">{{ $quotation->quote_date->format('d/m/Y') }}</p></div>
    <div><p class="text-slate-500">Status</p><p class="font-medium">{{ $quotation->status }} · Revisi {{ $quotation->revision_number }}</p>
        @if ($quotation->parent) <p class="text-xs text-slate-500">Revisi dari {{ $quotation->parent->quote_number }}</p>@endif</div>
</div>
@php
    $belowMin = $quotation->items->contains(fn ($i) => (float) $i->margin < \App\Models\Setting::getNumber('min_margin'));
    $total = $quotation->items->sum(fn ($i) => $i->qty * (float) $i->selling_price);
@endphp
@if ($belowMin && $quotation->status === 'SENT')
    <div class="mb-4 rounded bg-amber-100 text-amber-800 px-4 py-2 text-sm">Ada margin di bawah standar. Persetujuan hanya bisa diberikan oleh Owner.</div>
@endif
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left">
        <tr><th class="p-2">Produk</th><th class="p-2 text-right">Qty</th>
            @role('owner|purchasing')<th class="p-2 text-right">HPP</th>@endrole
            <th class="p-2 text-right">JIS</th><th class="p-2 text-right">Margin</th><th class="p-2 text-right">Harga Jual / unit</th><th class="p-2 text-right">Subtotal</th><th class="p-2">Harga Sebelumnya</th></tr>
    </thead>
    <tbody>
    @foreach ($quotation->items as $i)
        <tr class="border-t">
            <td class="p-2">{{ $i->product->name }} <span class="text-xs text-slate-500">({{ $i->product->origin_type }})</span></td>
            <td class="p-2 text-right">{{ $i->qty }}</td>
            @role('owner|purchasing')<td class="p-2 text-right">{{ rp($i->hpp) }}</td>@endrole
            <td class="p-2 text-right">{{ rp($i->jis_amount) }}</td>
            <td class="p-2 text-right">{{ rp($i->margin) }}</td>
            <td class="p-2 text-right font-medium">{{ rp($i->selling_price) }}</td>
            <td class="p-2 text-right">{{ rp($i->qty * $i->selling_price) }}</td>
            <td class="p-2 text-xs">
                @if ($i->previous_price !== null)
                    {{ rp($i->previous_price) }}<br><span class="text-slate-500">{{ $i->previous_quote_date->format('d/m/Y') }}</span>
                @else <span class="text-slate-400">—</span>@endif
            </td>
        </tr>
    @endforeach
    </tbody>
    <tfoot><tr class="border-t font-semibold"><td colspan="6" class="p-2 text-right">Total</td><td class="p-2 text-right">{{ rp($total) }}</td><td></td></tr></tfoot>
</table>
@if ($quotation->notes)<p class="mt-4 text-sm"><span class="text-slate-500">Catatan:</span> {{ $quotation->notes }}</p>@endif
@endsection
