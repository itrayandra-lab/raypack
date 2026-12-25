@extends('layouts.app')
@section('title', 'Rekap JIS / Infak')
@section('header', 'Rekap JIS / Infak (Lokal @300 · Impor @500)')
@section('content')
@include('reports._filter')
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">Tanggal</th><th class="p-2">No Invoice</th><th class="p-2">Customer</th><th class="p-2 text-right">Qty Lokal</th><th class="p-2 text-right">JIS Lokal</th><th class="p-2 text-right">Qty Impor</th><th class="p-2 text-right">JIS Impor</th><th class="p-2 text-right">Total JIS</th><th class="p-2">Penyaluran</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr class="border-t"><td class="p-2">{{ $r['date'] }}</td><td class="p-2">{{ $r['invoice'] }}</td><td class="p-2">{{ $r['customer'] }}</td>
            <td class="p-2 text-right">{{ $r['lokal_qty'] }}</td><td class="p-2 text-right">{{ rp($r['lokal_jis']) }}</td>
            <td class="p-2 text-right">{{ $r['import_qty'] }}</td><td class="p-2 text-right">{{ rp($r['import_jis']) }}</td>
            <td class="p-2 text-right font-medium">{{ rp($r['total_jis']) }}</td><td class="p-2">{{ $r['disbursed'] }}</td></tr>
    @empty
        <tr><td colspan="9" class="p-4 text-center text-slate-500">Tidak ada data pada periode ini.</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr class="border-t font-semibold"><td colspan="7" class="p-2 text-right">Total JIS periode</td><td class="p-2 text-right">{{ rp($rows->sum('total_jis')) }}</td><td></td></tr></tfoot>
</table>
@endsection
