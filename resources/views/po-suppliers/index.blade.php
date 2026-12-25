@extends('layouts.app')
@section('title', 'PO Supplier')
@section('header', 'PO Supplier (Purchase Order)')
@can('po-suppliers.manage')
    @section('actions')
        <a href="{{ route('po-suppliers.create') }}" class="btn btn-primary">+ PO Supplier</a>
    @endsection
@endcan
@section('content')
<x-search placeholder="Cari nomor atau supplier" :statuses="['DRAFT', 'ORDERED', 'RECEIVED', 'CANCELLED']" />
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Nomor</th><th>Supplier</th><th>Untuk PO Customer</th><th>ETA</th><th class="!text-right">Total (IDR)</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
    <tbody>
    @forelse ($pos as $po)
        <tr>
            <td class="whitespace-nowrap"><a href="{{ route('po-suppliers.show', $po) }}" class="link">{{ $po->po_supplier_number }}</a></td><td>{{ $po->supplier->name }}</td>
            <td class="whitespace-nowrap">{{ $po->poCustomer?->po_number ?? 'Stok gudang' }}</td>
            <td class="whitespace-nowrap">{{ $po->eta_date?->format('d/m/Y') ?? '—' }}</td><td class="num">{{ rp($po->total_amount) }}</td>
            <td><x-status :value="$po->status" /></td>
            <td class="text-right"><a href="{{ route('po-suppliers.show', $po) }}" class="link">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="empty">{{ request()->hasAny(['q', 'status']) ? 'Tidak ada PO Supplier yang cocok.' : 'Belum ada PO Supplier.' }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $pos->links() }}</div>
@endsection
