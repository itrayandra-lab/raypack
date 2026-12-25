@extends('layouts.app')
@section('title', $quotation->quote_number)
@section('header', "Quotation {$quotation->quote_number}")
@section('badge')<x-status :value="$quotation->status" />@endsection
@php
    $minMargin = \App\Models\Setting::getNumber('min_margin');
    $belowMin = $quotation->items->contains(fn ($i) => (float) $i->margin < $minMargin);
    $total = $quotation->total();
    $showHpp = auth()->user()->can('cost.view');
    $order = $quotation->poCustomers->firstWhere('status', '!=', 'CANCELLED');
    $expired = $quotation->valid_until?->isBefore(today());
@endphp
@section('actions')
    @can('quotations.manage')
        @if ($quotation->status === 'DRAFT')
            <a href="{{ route('quotations.edit', $quotation) }}" class="btn btn-ghost">Ubah</a>
            <form method="POST" action="{{ route('quotations.destroy', $quotation) }}" data-delete>@csrf @method('DELETE')<button class="btn btn-danger">Hapus</button></form>
            <form method="POST" action="{{ route('quotations.send', $quotation) }}" data-confirm="Tandai quotation ini sudah dikirim ke customer? Setelah itu isinya tidak bisa diubah.">@csrf<button class="btn btn-info">Tandai Terkirim</button></form>
        @endif
        @if (in_array($quotation->status, ['SENT', 'REJECTED']) && ! $newer)
            <form method="POST" action="{{ route('quotations.revise', $quotation) }}" data-confirm="Buat revisi sebagai Draft baru? HPP dan JIS dihitung ulang dengan data terbaru.">@csrf<button class="btn btn-ghost">Buat Revisi</button></form>
        @endif
        @if ($quotation->status === 'SENT' && ! $newer && (! $belowMin || auth()->user()->can('quotations.approve-low')))
            <form method="POST" action="{{ route('quotations.approve', $quotation) }}" data-confirm="Customer sudah setuju dengan penawaran ini?">@csrf<button class="btn btn-success">Setujui</button></form>
        @endif
        @if ($quotation->status === 'APPROVED' && ! $order)
            <a href="{{ route('quotations.convert.form', $quotation) }}" class="btn btn-primary">Konversi ke PO Customer</a>
        @endif
        <a href="{{ route('quotations.pdf', $quotation) }}" target="_blank" class="btn btn-ghost">Cetak PDF</a>
    @endcan
    @can('quotations.reject')
        @if ($quotation->status === 'SENT')
            <form method="POST" action="{{ route('quotations.reject', $quotation) }}" data-confirm="Tolak quotation ini?" data-danger>@csrf<button class="btn btn-danger">Tolak</button></form>
        @endif
    @endcan
@endsection
@section('content')
<x-flow :po="$quotation->poCustomers->firstWhere('status', '!=', 'CANCELLED')" :quotation="$quotation" />
<dl class="meta mb-4 grid gap-4 text-sm md:grid-cols-4">
    <div><dt>Customer</dt><dd>{{ $quotation->customer->name }}</dd>@if ($quotation->subject)<dd class="text-xs !font-normal">{{ $quotation->subject }}</dd>@endif</div>
    <div><dt>Tanggal</dt><dd>{{ $quotation->quote_date->format('d/m/Y') }}</dd></div>
    <div><dt>Berlaku sampai</dt><dd class="{{ $expired ? '!text-rose-700' : '' }}">{{ $quotation->valid_until?->format('d/m/Y') ?? '—' }}@if ($expired) (lewat)@endif</dd></div>
    <div><dt>Revisi</dt><dd>{{ $quotation->revision_number }}</dd>
        @if ($quotation->parent)<dd class="text-xs !font-normal">Revisi dari <a class="link" href="{{ route('quotations.show', $quotation->parent) }}">{{ $quotation->parent->quote_number }}</a></dd>@endif</div>
</dl>
@if ($newer)
    <p class="note mb-4">Sudah ada revisi yang lebih baru: <a class="link" href="{{ route('quotations.show', $newer) }}">{{ $newer->quote_number }}</a>.</p>
@endif
@if ($order)
    <p class="note mb-4">Sudah menjadi PO Customer: <a class="link" href="{{ route('po-customers.show', $order) }}">{{ $order->po_number }}</a>.</p>
@endif
@if ($belowMin && $quotation->status === 'SENT')
    <p class="note mb-4">Ada margin di bawah standar. Persetujuan hanya bisa diberikan oleh Owner.</p>
@endif
@php $hasPrev = $quotation->items->contains(fn ($i) => $i->previous_price !== null); @endphp
<div class="table-wrap">
<table class="table">
    <thead>
        <tr><th>Produk</th><th class="!text-right">Qty</th>
            @if ($showHpp)<th class="!text-right">HPP</th>@endif
            <th class="!text-right">JIS</th><th class="!text-right">Margin</th><th class="!text-right">Harga Jual / unit</th><th class="!text-right">Subtotal</th>@if ($hasPrev)<th>Harga Sebelumnya</th>@endif</tr>
    </thead>
    <tbody>
    @foreach ($quotation->items as $i)
        <tr>
            <td class="min-w-72">
                <div class="flex gap-3">
                    @if ($i->product->imageUrl())<img src="{{ $i->product->imageUrl() }}" alt="" class="size-12 rounded border border-slate-200 object-contain">@endif
                    <div>{{ $i->product->name }} <span class="text-xs text-slate-500">({{ $i->product->origin_type === 'IMPORT' ? 'Impor' : 'Lokal' }})</span>
                        @if ($i->is_option)<span class="badge bg-slate-100 text-slate-700">Opsi</span>@endif
                        @if ($i->specification)<p class="whitespace-pre-line text-xs text-slate-500">{{ $i->specification }}</p>@endif
                        @if ($i->note)<p class="text-xs text-rose-700">{{ $i->note }}</p>@endif
                    </div>
                </div></td>
            <td class="num">{{ number_format($i->qty, 0, ',', '.') }}</td>
            @if ($showHpp)<td class="num">{{ rp($i->hpp) }}</td>@endif
            <td class="num">{{ rp($i->jis_amount) }}</td>
            <td class="num {{ (float) $i->margin < $minMargin ? 'text-amber-700 font-semibold' : '' }}">{{ rp($i->margin) }}</td>
            <td class="num font-medium">{{ rp($i->selling_price) }}</td>
            <td class="num">{{ rp($i->qty * $i->selling_price) }}</td>
            @if ($hasPrev)<td class="whitespace-nowrap text-xs">
                @if ($i->previous_price !== null)
                    {{ rp($i->previous_price) }}<br><span class="text-slate-500">{{ $i->previous_quote_date->format('d/m/Y') }}</span>
                @else <span class="text-slate-400">—</span>@endif
            </td>@endif
        </tr>
    @endforeach
    </tbody>
    <tfoot><tr><td colspan="{{ $showHpp ? 6 : 5 }}" class="text-right">Total</td><td class="num">{{ rp($total) }}</td>@if ($hasPrev)<td></td>@endif</tr></tfoot>
</table>
</div>
@if ($quotation->payment_schedule || $quotation->terms)
<div class="mt-4 grid gap-4 text-sm md:grid-cols-2">
    @if ($quotation->payment_schedule)
        <div class="rounded-lg border border-slate-200 p-3"><h3 class="mb-2 font-semibold">Termin Pembayaran{{ $quotation->customer->is_pkp ? ' (termasuk PPN 11%)' : '' }}</h3>
            @foreach (\App\Support\PaymentSchedule::amounts($quotation->payment_schedule, $quotation->customer->is_pkp ? round($total * 1.11, 2) : $total) as $t)
                <p class="flex justify-between gap-3"><span>{{ $t['percent'] }}% {{ $t['label'] }}</span><span class="tabular-nums">{{ rp($t['amount']) }}</span></p>
            @endforeach
        </div>
    @endif
    @if ($quotation->terms)
        <div class="rounded-lg border border-slate-200 p-3"><h3 class="mb-2 font-semibold">Syarat &amp; Ketentuan</h3><p class="whitespace-pre-line">{{ $quotation->terms }}</p></div>
    @endif
</div>
@endif
@if ($quotation->notes)<p class="mt-4 text-sm"><span class="text-slate-500">Catatan:</span> {{ $quotation->notes }}</p>@endif
@endsection
