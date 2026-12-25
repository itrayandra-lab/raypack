@extends('layouts.app')
@section('title', 'Laporan Zizah')
@section('header', 'Laporan Zizah (Rekap Kontrol & Keuangan Internal)')
@section('content')
@include('reports._filter', ['extra' => true])
<p class="mb-3 text-sm"><a href="?{{ http_build_query(request()->except('export') + ['export' => 'pdf']) }}" class="text-sky-700">Cetak PDF</a></p>
<div class="overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">PO Customer</th><th class="p-2">Ref Customer</th><th class="p-2">Customer</th><th class="p-2">PO Supplier</th><th class="p-2">Surat Jalan</th><th class="p-2">Invoice</th><th class="p-2 text-right">Omzet</th><th class="p-2 text-right">HPP</th><th class="p-2 text-right">JIS</th><th class="p-2 text-right">Margin</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr class="border-t align-top"><td class="p-2">{{ $r['po_number'] }}</td><td class="p-2">{{ $r['customer_po_ref'] }}</td><td class="p-2">{{ $r['customer'] }}</td>
            <td class="p-2">{{ $r['po_supplier'] ?: '—' }}</td><td class="p-2">{{ $r['delivery_order'] ?: '—' }}</td><td class="p-2">{{ $r['invoice'] ?: '—' }}</td>
            <td class="p-2 text-right">{{ rp($r['omzet']) }}</td><td class="p-2 text-right">{{ rp($r['hpp']) }}</td>
            <td class="p-2 text-right">{{ rp($r['jis']) }}</td><td class="p-2 text-right font-medium">{{ rp($r['margin']) }}</td></tr>
    @empty
        <tr><td colspan="10" class="p-4 text-center text-slate-500">Tidak ada data pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
