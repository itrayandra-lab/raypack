@extends('layouts.app')
@section('title', 'Invoice')
@section('header', request()->boolean('overdue') ? 'Invoice Lewat Jatuh Tempo' : 'Invoice (Tagihan)')
@section('actions')
    @can('invoices.create')
        <a href="{{ route('invoices.pick') }}" class="btn btn-primary">+ Invoice</a>
    @endcan
@endsection
@section('content')
<x-search placeholder="Cari nomor invoice atau customer" :statuses="['UNPAID', 'PARTIAL', 'PAID', 'OVERDUE']" />
<div class="table-wrap">
<table class="table">
    <thead><tr><th>No Invoice</th><th>Customer</th><th>Tgl Invoice</th><th>Jatuh Tempo</th><th class="!text-right">Total</th><th class="!text-right">Dibayar</th><th>Status</th><th>Verifikasi</th><th><span class="sr-only">Aksi</span></th></tr></thead>
    <tbody>
    @forelse ($invoices as $inv)
        <tr>
            <td class="whitespace-nowrap"><a href="{{ route('invoices.show', $inv) }}" class="link">{{ $inv->invoice_number }}</a></td><td>{{ $inv->poCustomer->customer->name }}</td>
            <td class="whitespace-nowrap">{{ $inv->invoice_date->format('d/m/Y') }}</td>
            <td class="whitespace-nowrap {{ $inv->payment_status !== 'PAID' && $inv->due_date->isBefore(today()) ? 'font-semibold text-rose-700' : '' }}">{{ $inv->due_date->format('d/m/Y') }}</td>
            <td class="num">{{ rp($inv->total_amount) }}</td><td class="num">{{ rp($inv->paid_amount) }}</td>
            <td><x-status :value="$inv->payment_status" /></td>
            <td>{{ $inv->verified_at ? 'Terverifikasi' : '—' }}</td>
            <td class="text-right"><a href="{{ route('invoices.show', $inv) }}" class="link">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="9" class="empty">{{ request()->hasAny(['q', 'status', 'overdue']) ? 'Tidak ada invoice yang cocok.' : 'Belum ada invoice. Buat dari halaman PO Customer.' }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $invoices->links() }}</div>
@endsection
