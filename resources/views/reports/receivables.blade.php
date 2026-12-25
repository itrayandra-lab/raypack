@extends('layouts.app')
@section('title', 'Umur Piutang')
@section('header', 'Umur Piutang')
@section('content')
@include('reports._tabs')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2"><p class="text-sm text-slate-500">Posisi per {{ now()->format('d/m/Y') }}</p><a href="?export=excel" class="btn btn-ghost">Export Excel</a></div>
<dl class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-5">
    @foreach (\App\Services\ReportingService::AGE_BUCKETS as $bucket)
        <div class="rounded-lg border border-slate-200 p-3"><dt class="text-xs text-slate-500">{{ $bucket }}</dt><dd class="font-serif text-lg whitespace-nowrap tabular-nums {{ ! $loop->first && $rows->where('bucket', $bucket)->sum('remaining') > 0 ? 'text-rose-700' : '' }}">{{ rp($rows->where('bucket', $bucket)->sum('remaining')) }}</dd></div>
    @endforeach
</dl>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>No Invoice</th><th>Customer</th><th>Jatuh Tempo</th><th class="!text-right">Terlambat</th><th class="!text-right">Total</th><th class="!text-right">Dibayar</th><th class="!text-right">Sisa</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr><td class="whitespace-nowrap"><a class="link" href="{{ route('invoices.show', $r['id']) }}">{{ $r['invoice'] }}</a></td><td>{{ $r['customer'] }}</td><td class="whitespace-nowrap">{{ $r['due']->format('d/m/Y') }}</td>
            <td class="num {{ $r['late'] ? 'font-semibold text-rose-700' : '' }}">{{ $r['late'] ? $r['late'].' hari' : '—' }}</td><td class="num">{{ rp($r['total']) }}</td><td class="num">{{ rp($r['paid']) }}</td><td class="num font-semibold">{{ rp($r['remaining']) }}</td></tr>
    @empty
        <tr><td colspan="7" class="empty">Tidak ada piutang.</td></tr>
    @endforelse
    </tbody>
    @if ($rows->isNotEmpty())<tfoot><tr><td colspan="6" class="text-right">Total piutang</td><td class="num">{{ rp($rows->sum('remaining')) }}</td></tr></tfoot>@endif
</table>
</div>
@endsection
