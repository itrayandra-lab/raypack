@extends('layouts.app')
@section('title', 'Kartu Stok '.$product->sku)
@section('header', $product->name)
@section('breadcrumb', 'Kartu stok · '.$product->sku)
@section('actions')<a href="{{ route('stock.index') }}" class="btn btn-ghost">Kembali</a>@endsection
@section('content')
@php $n = fn ($v) => number_format($v, 0, ',', '.'); @endphp
<dl class="meta mb-4 grid grid-cols-2 gap-4 text-sm md:grid-cols-4">
    <div><dt>Stok fisik</dt><dd class="font-serif text-2xl {{ $summary['on_hand'] < 0 ? '!text-rose-700' : '' }}">{{ $n($summary['on_hand']) }} {{ $product->unit }}</dd></div>
    <div><dt>Akan masuk</dt><dd class="font-serif text-2xl">{{ $n($summary['incoming']) }}</dd></div>
    <div><dt>Perlu dikirim</dt><dd class="font-serif text-2xl">{{ $n($summary['to_ship']) }}</dd></div>
    <div><dt>Tersedia</dt><dd class="font-serif text-2xl {{ $summary['available'] < 0 ? '!text-rose-700' : '' }}">{{ $n($summary['available']) }}</dd></div>
</dl>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Dokumen / alasan</th><th class="!text-right">Masuk</th><th class="!text-right">Keluar</th><th class="!text-right">Saldo</th></tr></thead>
    <tbody>
    @forelse ($ledger as $row)
        <tr>
            <td class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($row['date'])->format('d/m/Y') }}</td><td>{{ $row['type'] }}</td>
            <td>@if ($row['url'] && (! str_contains($row['url'], 'delivery-orders') || auth()->user()->can('delivery.view')) && (! str_contains($row['url'], 'po-suppliers') || auth()->user()->can('po-suppliers.view')))<a class="link" href="{{ $row['url'] }}">{{ $row['ref'] }}</a>@else{{ $row['ref'] }}@endif</td>
            <td class="num">{{ $row['qty'] > 0 ? $n($row['qty']) : '' }}</td><td class="num">{{ $row['qty'] < 0 ? $n(-$row['qty']) : '' }}</td>
            <td class="num font-semibold {{ $row['balance'] < 0 ? 'text-rose-700' : '' }}">{{ $n($row['balance']) }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty">Belum ada mutasi stok.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@can('stock.adjust')
    <form method="POST" action="{{ route('stock.adjust', $product) }}" class="mt-6 space-y-3 rounded-lg border border-slate-200 p-4" data-confirm="Simpan penyesuaian stok?">
        @csrf
        <p class="text-sm font-semibold">Penyesuaian stok (stok awal, opname, barang rusak)</p>
        <div class="grid gap-3 md:grid-cols-4">
            <label class="field">Tanggal<input type="date" name="adjusted_at" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="input"></label>
            <label class="field">Jumlah (+ masuk, − keluar)<input type="number" step="1" name="qty" required class="input"></label>
            <label class="field md:col-span-2">Alasan<input name="reason" maxlength="200" required class="input" placeholder="mis. Stok awal gudang"></label>
        </div>
        <button class="btn btn-primary">Simpan Penyesuaian</button>
    </form>
@endcan
@endsection
