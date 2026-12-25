@extends('layouts.app')
@section('title', 'Laporan Keuntungan')
@section('header', 'Laporan Keuntungan Raypack')
@section('content')
@include('reports._filter')
<dl class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-4">
    @foreach (['Omzet' => $totals['omzet'], 'HPP' => $totals['hpp'], 'JIS' => $totals['jis'], 'Laba Bersih' => $totals['laba']] as $label => $value)
        <div class="rounded-lg border border-slate-200 p-3"><dt class="text-sm text-slate-500">{{ $label }}</dt><dd class="font-serif text-xl whitespace-nowrap tabular-nums md:text-2xl {{ $value < 0 ? 'text-rose-700' : '' }}">{{ rp($value) }}</dd></div>
    @endforeach
</dl>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>No Invoice</th><th>Customer</th><th>Produk</th><th class="!text-right">Qty</th><th class="!text-right">Omzet</th><th class="!text-right">HPP</th><th class="!text-right">JIS</th><th class="!text-right">Laba Bersih</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr><td class="whitespace-nowrap">{{ $r['invoice'] }}</td><td>{{ $r['customer'] }}</td><td>{{ $r['product'] }}</td>
            <td class="num">{{ number_format($r['qty'], 0, ',', '.') }}</td><td class="num">{{ rp($r['omzet']) }}</td><td class="num">{{ rp($r['hpp']) }}</td>
            <td class="num">{{ rp($r['jis']) }}</td><td class="num font-medium {{ $r['laba'] < 0 ? 'text-rose-700' : '' }}">{{ rp($r['laba']) }}</td></tr>
    @empty
        <tr><td colspan="8" class="empty">Tidak ada data pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
