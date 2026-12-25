@extends('layouts.app')
@section('title', 'Laporan Zizah')
@section('header', 'Laporan Zizah (Rekap Kontrol & Keuangan Internal)')
@section('content')
@include('reports._filter', ['pdf' => true])
<div class="table-wrap">
<table class="table">
    <thead><tr><th>PO Customer</th><th>Ref Customer</th><th>Customer</th><th>PO Supplier</th><th>Surat Jalan</th><th>Invoice</th><th class="!text-right">Omzet</th><th class="!text-right">HPP</th><th class="!text-right">JIS</th><th class="!text-right">Margin</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr><td class="whitespace-nowrap">{{ $r['po_number'] }}</td><td>{{ $r['customer_po_ref'] }}</td><td class="min-w-40">{{ $r['customer'] }}</td>
            <td class="min-w-44">{{ $r['po_supplier'] ?: '—' }}</td><td class="min-w-44">{{ $r['delivery_order'] ?: '—' }}</td><td class="min-w-44">{{ $r['invoice'] ?: '—' }}</td>
            <td class="num">{{ rp($r['omzet']) }}</td><td class="num">{{ rp($r['hpp']) }}</td>
            <td class="num">{{ rp($r['jis']) }}</td><td class="num font-medium">{{ rp($r['margin']) }}</td></tr>
    @empty
        <tr><td colspan="10" class="empty">Tidak ada data pada periode ini.</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr><td colspan="6" class="text-right">Total</td><td class="num">{{ rp($rows->sum('omzet')) }}</td><td class="num">{{ rp($rows->sum('hpp')) }}</td><td class="num">{{ rp($rows->sum('jis')) }}</td><td class="num">{{ rp($rows->sum('margin')) }}</td></tr></tfoot>
</table>
</div>
@endsection
