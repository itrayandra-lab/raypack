@extends('layouts.app')
@section('title', 'Laporan Keuntungan')
@section('header', 'Laporan Keuntungan Raypack')
@section('content')
@include('reports._filter')
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">No Invoice</th><th class="p-2">Customer</th><th class="p-2">Produk</th><th class="p-2 text-right">Qty</th><th class="p-2 text-right">Omzet</th><th class="p-2 text-right">HPP</th><th class="p-2 text-right">JIS</th><th class="p-2 text-right">Laba Bersih</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr class="border-t"><td class="p-2">{{ $r['invoice'] }}</td><td class="p-2">{{ $r['customer'] }}</td><td class="p-2">{{ $r['product'] }}</td>
            <td class="p-2 text-right">{{ $r['qty'] }}</td><td class="p-2 text-right">{{ rp($r['omzet']) }}</td><td class="p-2 text-right">{{ rp($r['hpp']) }}</td>
            <td class="p-2 text-right">{{ rp($r['jis']) }}</td><td class="p-2 text-right font-medium">{{ rp($r['laba']) }}</td></tr>
    @empty
        <tr><td colspan="8" class="p-4 text-center text-slate-500">Tidak ada data pada periode ini.</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr class="border-t font-semibold"><td colspan="4" class="p-2 text-right">Total</td>
        <td class="p-2 text-right">{{ rp($totals['omzet']) }}</td><td class="p-2 text-right">{{ rp($totals['hpp']) }}</td>
        <td class="p-2 text-right">{{ rp($totals['jis']) }}</td><td class="p-2 text-right">{{ rp($totals['laba']) }}</td></tr></tfoot>
</table>
@endsection
