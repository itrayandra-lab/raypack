@extends('layouts.app')
@section('title', 'Rekap JIS / Infak')
@section('header', 'Rekap JIS / Infak')
@section('content')
@include('reports._filter')
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Tanggal</th><th>No Invoice</th><th>Customer</th><th class="!text-right">Qty Lokal</th><th class="!text-right">JIS Lokal</th><th class="!text-right">Qty Impor</th><th class="!text-right">JIS Impor</th><th class="!text-right">Total JIS</th><th>Penyaluran</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr><td class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($r['date'])->format('d/m/Y') }}</td><td class="whitespace-nowrap">{{ $r['invoice'] }}</td><td>{{ $r['customer'] }}</td>
            <td class="num">{{ number_format($r['lokal_qty'], 0, ',', '.') }}</td><td class="num">{{ rp($r['lokal_jis']) }}</td>
            <td class="num">{{ number_format($r['import_qty'], 0, ',', '.') }}</td><td class="num">{{ rp($r['import_jis']) }}</td>
            <td class="num font-medium">{{ rp($r['total_jis']) }}</td><td class="whitespace-nowrap">{{ $r['disbursed'] }}</td></tr>
    @empty
        <tr><td colspan="9" class="empty">Tidak ada data pada periode ini.</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr><td colspan="7" class="text-right">Total JIS periode</td><td class="num">{{ rp($rows->sum('total_jis')) }}</td><td></td></tr></tfoot>
</table>
</div>
@endsection
