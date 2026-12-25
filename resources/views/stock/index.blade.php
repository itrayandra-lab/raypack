@extends('layouts.app')
@section('title', 'Stok')
@section('header', 'Stok Barang')
@section('lead')<p class="mt-2 max-w-2xl text-sm text-white/65">Dihitung otomatis dari PO Supplier yang diterima, Surat Jalan yang dikirim, dan penyesuaian.</p>@endsection
@section('actions')
    @can('stock.adjust')
        <a href="{{ route('stock.pick') }}" class="btn btn-primary">+ Penyesuaian Stok</a>
    @endcan
@endsection
@section('content')
@php
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $showValue = auth()->user()->can('stock.value');
@endphp
@if ($showValue)<p class="mb-4 text-sm text-slate-500">Nilai persediaan (HPP): <span class="font-serif text-xl tabular-nums text-ink">{{ rp($value) }}</span></p>@endif
<x-search placeholder="Cari nama atau SKU" />
<div class="table-wrap">
<table class="table">
    <thead><tr><th>SKU</th><th>Produk</th><th class="!text-right">Stok fisik</th><th class="!text-right">Akan masuk</th><th class="!text-right">Perlu dikirim</th><th class="!text-right">Tersedia</th></tr></thead>
    <tbody>
    @forelse ($products as $p)
        @php $s = $stock[$p->id] ?? ['on_hand' => 0, 'incoming' => 0, 'to_ship' => 0, 'available' => 0]; @endphp
        <tr>
            <td class="whitespace-nowrap">{{ $p->sku }}</td>
            <td class="min-w-48"><a href="{{ route('stock.show', $p) }}" class="link">{{ $p->name }}</a> <span class="text-xs text-slate-500">{{ $p->unit }}</span></td>
            <td class="num {{ $s['on_hand'] < 0 ? 'font-semibold text-rose-700' : '' }}">{{ $n($s['on_hand']) }}</td>
            <td class="num">{{ $n($s['incoming']) }}</td>
            <td class="num">{{ $n($s['to_ship']) }}</td>
            <td class="num font-semibold {{ $s['available'] < 0 ? 'text-rose-700' : '' }}">{{ $n($s['available']) }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty">Tidak ada produk.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<p class="hint mt-3">Tersedia = stok fisik + akan masuk − perlu dikirim. Angka minus berarti barang perlu dipesan, atau stok awal belum diisi (buka produknya lalu buat penyesuaian).</p>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
