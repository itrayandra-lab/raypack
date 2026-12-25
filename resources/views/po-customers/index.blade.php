@extends('layouts.app')
@section('title', 'PO Customer')
@section('header', 'PO Customer (Sales Order)')
@section('actions')
    @can('quotations.manage')
        <a href="{{ route('po-customers.pick') }}" class="btn btn-primary">+ PO Customer</a>
    @endcan
@endsection
@section('content')
<x-search placeholder="Cari nomor PO, ref, atau customer" :statuses="['OPEN', 'PARTIAL_DELIVERED', 'COMPLETED', 'CANCELLED']" />
<div class="table-wrap">
<table class="table">
    <thead><tr><th>No PO Raypack</th><th>Ref PO Customer</th><th>Customer</th><th>Tanggal</th><th>ETD</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
    <tbody>
    @forelse ($pos as $po)
        <tr>
            <td class="whitespace-nowrap"><a href="{{ route('po-customers.show', $po) }}" class="link">{{ $po->po_number }}</a></td>
            <td>{{ $po->customer_po_ref }}</td><td>{{ $po->customer->name }}</td>
            <td class="whitespace-nowrap">{{ $po->po_date->format('d/m/Y') }}</td><td class="whitespace-nowrap">{{ $po->expected_delivery_date?->format('d/m/Y') ?? '—' }}</td>
            <td><x-status :value="$po->status" /></td>
            <td class="text-right"><a href="{{ route('po-customers.show', $po) }}" class="link">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="empty">{{ request()->hasAny(['q', 'status']) ? 'Tidak ada PO yang cocok.' : 'Belum ada PO. Buat dari quotation yang sudah disetujui.' }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $pos->links() }}</div>
@endsection
