@extends('layouts.app')
@section('title', 'Surat Jalan')
@section('header', 'Surat Jalan (Delivery Order)')
@section('actions')
    @can('delivery.manage')
        <a href="{{ route('delivery-orders.pick') }}" class="btn btn-primary">+ Surat Jalan</a>
    @endcan
@endsection
@section('content')
<x-search placeholder="Cari nomor SJ, PO, atau customer" :statuses="['DRAFT', 'SHIPPED', 'DELIVERED']" />
<div class="table-wrap">
<table class="table">
    <thead><tr><th>No SJ</th><th>Tanggal</th><th>PO Customer</th><th>Customer</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
    <tbody>
    @forelse ($dos as $d)
        <tr>
            <td class="whitespace-nowrap"><a href="{{ route('delivery-orders.show', $d) }}" class="link">{{ $d->do_number }}</a></td><td class="whitespace-nowrap">{{ $d->delivery_date->format('d/m/Y') }}</td>
            <td class="whitespace-nowrap">{{ $d->poCustomer->po_number }}</td><td>{{ $d->poCustomer->customer->name }}</td><td><x-status :value="$d->status" /></td>
            <td class="text-right"><a href="{{ route('delivery-orders.show', $d) }}" class="link">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty">{{ request()->hasAny(['q', 'status']) ? 'Tidak ada surat jalan yang cocok.' : 'Belum ada surat jalan. Buat dari halaman PO Customer.' }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $dos->links() }}</div>
@endsection
