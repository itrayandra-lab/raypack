@extends('layouts.app')
@section('title', $invoice->invoice_number)
@section('header', "Invoice {$invoice->invoice_number}")
@section('badge')<x-status :value="$invoice->payment_status" />@endsection
@section('actions')
    <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="btn btn-ghost">Cetak PDF</a>
    @can('invoices.manage')
        @if (! $invoice->verified_at && $invoice->payments->isEmpty())
            <form method="POST" action="{{ route('invoices.destroy', $invoice) }}" data-delete>@csrf @method('DELETE')<button class="btn btn-danger">Hapus</button></form>
        @endif
        @if (! $invoice->verified_at)
            <form method="POST" action="{{ route('invoices.verify', $invoice) }}" data-confirm="Verifikasi invoice ini?">@csrf<button class="btn btn-info">Verifikasi Invoice</button></form>
        @endif
    @endcan
@endsection
@section('content')
<x-flow :po="$invoice->poCustomer" />
@php
    $manage = auth()->user()->can('invoices.manage');
    $schedule = \App\Support\PaymentSchedule::amounts($invoice->poCustomer->payment_schedule, (float) $invoice->subtotal + (float) $invoice->tax_amount - (float) $invoice->dp_amount);
@endphp
<dl class="meta mb-4 grid gap-4 text-sm md:grid-cols-4">
    <div><dt>Customer</dt><dd>{{ $invoice->poCustomer->customer->name }}</dd></div>
    <div><dt>PO Customer</dt><dd><a class="link" href="{{ route('po-customers.show', $invoice->po_customer_id) }}">{{ $invoice->poCustomer->po_number }}</a></dd>
        <dd class="text-xs !font-normal">{{ $invoice->basis === 'PO' ? 'Ditagih seluruh PO, per termin' : 'Per Surat Jalan' }}</dd></div>
    <div><dt>Tgl Invoice / Jatuh Tempo</dt><dd>{{ $invoice->invoice_date->format('d/m/Y') }} / {{ $invoice->due_date->format('d/m/Y') }}</dd></div>
    <div><dt>Verifikasi</dt><dd>{{ $invoice->verified_at ? $invoice->verifier?->name.' · '.$invoice->verified_at->format('d/m/Y H:i') : 'Belum' }}</dd></div>
</dl>

<div class="table-wrap mb-4">
<table class="table">
    <thead><tr>@if ($invoice->basis === 'SJ')<th>Surat Jalan</th>@endif<th>Produk</th><th class="!text-right">Qty</th><th class="!text-right">Harga Jual</th><th class="!text-right">Subtotal</th></tr></thead>
    <tbody>
    @foreach ($invoice->lines() as $line)
        <tr>
            @if ($invoice->basis === 'SJ')<td class="whitespace-nowrap">{{ $line['do'] }}</td>@endif
            <td class="min-w-48">{{ $line['item']->product->name }}</td>
            <td class="num">{{ number_format($line['qty'], 0, ',', '.') }}</td><td class="num">{{ rp($line['item']->selling_price) }}</td>
            <td class="num">{{ rp($line['qty'] * $line['item']->selling_price) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>

<div class="grid gap-6 md:grid-cols-2">
    <div>
        @if ($schedule)
            <h2 class="mb-2 text-sm font-semibold">Jadwal Termin</h2>
            <div class="mb-4 space-y-1 rounded-lg border border-slate-200 p-3 text-sm">
                @foreach ($schedule as $t)
                    <p class="flex justify-between gap-3"><span>{{ $t['percent'] }}% {{ $t['label'] }}</span><span class="tabular-nums">{{ rp($t['amount']) }}</span></p>
                @endforeach
            </div>
        @endif
    </div>
    <div class="space-y-1 text-sm">
        <div class="flex justify-between"><span>Subtotal</span><span>{{ rp($invoice->subtotal) }}</span></div>
        <div class="flex justify-between"><span>PPN 11%</span><span>{{ rp($invoice->tax_amount) }}</span></div>
        @if ((float) $invoice->charges_amount > 0)<div class="flex justify-between"><span>Biaya tambahan</span><span>{{ rp($invoice->charges_amount) }}</span></div>@endif
        @if ((float) $invoice->dp_amount > 0)<div class="flex justify-between"><span>DP</span><span>- {{ rp($invoice->dp_amount) }}</span></div>@endif
        <div class="flex justify-between border-t border-slate-200 pt-1 text-base font-semibold"><span>Total Tagihan</span><span>{{ rp($invoice->total_amount) }}</span></div>
        <div class="flex justify-between"><span>Sudah dibayar</span><span>{{ rp($invoice->paid_amount) }}</span></div>
        <div class="flex justify-between font-semibold"><span>Sisa tertagih</span><span>{{ rp($invoice->remainingAmount()) }}</span></div>
        <div class="flex justify-between text-slate-500"><span>JIS / Infak</span><span>{{ rp($invoice->jis_amount) }}</span></div>
    </div>
</div>

<div class="mt-8 grid gap-4 xl:grid-cols-2">
    <section class="min-w-0">
        <h2 class="mb-2 text-sm font-semibold">Riwayat Pembayaran</h2>
        <x-payments :payments="$invoice->payments" :manage="$manage" :void-route="fn ($p) => route('invoices.payments.void', [$invoice, $p])" />
    </section>
    <section class="min-w-0">
        <h2 class="mb-2 text-sm font-semibold">Biaya Tambahan</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Tanggal</th><th>Keterangan</th><th class="!text-right">Jumlah</th>@if ($manage)<th><span class="sr-only">Aksi</span></th>@endif</tr></thead>
                <tbody>
                @forelse ($invoice->charges as $c)
                    <tr><td class="whitespace-nowrap">{{ $c->charged_at->format('d/m/Y') }}</td><td>{{ $c->description }}</td><td class="num">{{ rp($c->amount) }}</td>
                        @if ($manage)<td class="text-right"><form method="POST" action="{{ route('invoices.charges.destroy', [$invoice, $c]) }}" data-delete>@csrf @method('DELETE')<button class="font-medium text-rose-700 hover:underline">Hapus</button></form></td>@endif</tr>
                @empty
                    <tr><td colspan="4" class="empty !py-4">Tidak ada biaya tambahan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

@can('invoices.manage')
<div class="mt-4 grid gap-4 md:grid-cols-2">
    @if ($invoice->payment_status === 'PAID')
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><p class="font-medium">Tagihan sudah lunas.</p></div>
    @else
        <form method="POST" action="{{ route('invoices.payment', $invoice) }}" class="space-y-3 rounded-lg border border-slate-200 p-4" x-data="{ amount: '', label: '' }" data-confirm="Catat pembayaran ini? Pembayaran tidak bisa dihapus.">
            @csrf
            <p class="text-sm font-semibold">Catat Pembayaran Masuk</p>
            @if ($schedule)
                <div class="flex flex-wrap gap-2">
                    @foreach ($schedule as $t)
                        <button type="button" class="btn btn-ghost !py-1 text-xs" @click="amount = {{ min($t['amount'], $invoice->remainingAmount()) }}; label = {{ \Illuminate\Support\Js::from($t['percent'].'% '.$t['label']) }}">{{ $t['percent'] }}%</button>
                    @endforeach
                </div>
            @endif
            <div class="grid gap-3 md:grid-cols-2">
                <label class="field">Tanggal bayar<input type="date" name="paid_at" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="input"></label>
                <label class="field">Jumlah (IDR)<input type="number" min="0.01" step="0.01" max="{{ $invoice->remainingAmount() }}" name="amount" x-model="amount" required class="input"></label>
            </div>
            <label class="field">Keterangan<input name="label" x-model="label" maxlength="100" class="input" placeholder="mis. DP 50%"></label>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <button type="button" class="link text-sm" @click="amount = {{ $invoice->remainingAmount() }}; label = label || 'Pelunasan'">Isi sisa tagihan</button>
                <button class="btn btn-success">Simpan Pembayaran</button>
            </div>
        </form>
    @endif
    <div class="space-y-4">
        <form method="POST" action="{{ route('invoices.charges.store', $invoice) }}" class="space-y-3 rounded-lg border border-slate-200 p-4">
            @csrf
            <p class="text-sm font-semibold">Tambah Biaya</p>
            <div class="grid gap-3 md:grid-cols-2">
                <label class="field">Tanggal<input type="date" name="charged_at" value="{{ now()->toDateString() }}" required class="input"></label>
                <label class="field">Jumlah (IDR)<input type="number" min="1" step="0.01" name="charge_amount" required class="input"></label>
            </div>
            <label class="field">Keterangan<input name="description" maxlength="200" required class="input" placeholder="mis. Pengiriman by air 1.000 pcs"></label>
            <button class="btn btn-ghost">Tambah Biaya</button>
        </form>
        <form method="POST" action="{{ route('invoices.jis', $invoice) }}" class="space-y-3 rounded-lg border border-slate-200 p-4">
            @csrf
            <p class="text-sm font-semibold">Status Penyaluran JIS / Infak</p>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="disbursed" value="1" @checked($invoice->jis_disbursed)> Sudah disalurkan</label>
            @if ($invoice->jis_disbursed_at)<p class="hint">Ditandai {{ $invoice->jis_disbursed_at->format('d/m/Y H:i') }}</p>@endif
            <button class="btn btn-primary">Simpan Status</button>
        </form>
    </div>
</div>
@endcan
@endsection
