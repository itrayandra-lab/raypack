@extends('layouts.app')
@section('title', 'Hutang Supplier')
@section('header', 'Hutang Supplier')
@section('content')
@include('reports._tabs')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2"><p class="text-sm text-slate-500">PO dipesan atau diterima yang belum lunas, di luar ongkir dan bea masuk.</p><a href="?export=excel" class="btn btn-ghost">Export Excel</a></div>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>No PO</th><th>Supplier</th><th>Tanggal</th><th>Status</th><th class="!text-right">Harga Barang</th><th class="!text-right">Dibayar</th><th class="!text-right">Sisa</th><th class="!text-right">Sisa (IDR)</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        @php $m = fn ($v) => $r['currency'].' '.number_format($v, $r['currency'] === 'IDR' ? 0 : 2, ',', '.'); @endphp
        <tr><td class="whitespace-nowrap"><a class="link" href="{{ route('po-suppliers.show', $r['id']) }}">{{ $r['po'] }}</a></td><td>{{ $r['supplier'] }}</td><td class="whitespace-nowrap">{{ $r['date']->format('d/m/Y') }}</td><td>{{ $r['status'] }}</td>
            <td class="num">{{ $m($r['total']) }}</td><td class="num">{{ $m($r['paid']) }}</td><td class="num font-semibold">{{ $m($r['remaining']) }}</td><td class="num">{{ rp($r['remaining_idr']) }}</td></tr>
    @empty
        <tr><td colspan="8" class="empty">Tidak ada hutang ke supplier.</td></tr>
    @endforelse
    </tbody>
    @if ($rows->isNotEmpty())<tfoot><tr><td colspan="7" class="text-right">Total hutang (perkiraan rupiah)</td><td class="num">{{ rp($rows->sum('remaining_idr')) }}</td></tr></tfoot>@endif
</table>
</div>
@endsection
