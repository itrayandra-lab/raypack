@extends('layouts.app')
@section('title', 'Quotation')
@section('header', 'Quotation (Penawaran Harga)')
@section('actions')
    <a href="{{ route('quotations.create') }}" class="btn btn-primary">+ Quotation</a>
@endsection
@section('content')
<x-search placeholder="Cari nomor atau customer" :statuses="['DRAFT', 'SENT', 'APPROVED', 'REJECTED']" />
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Nomor</th><th>Tanggal</th><th>Customer</th><th>Revisi</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
    <tbody>
    @forelse ($quotations as $q)
        <tr>
            <td class="whitespace-nowrap"><a href="{{ route('quotations.show', $q) }}" class="link">{{ $q->quote_number }}</a></td>
            <td class="whitespace-nowrap">{{ $q->quote_date->format('d/m/Y') }}</td>
            <td>{{ $q->customer->name }}</td>
            <td>{{ $q->revision_number }}</td>
            <td><x-status :value="$q->status" /></td>
            <td class="text-right"><a href="{{ route('quotations.show', $q) }}" class="link">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty">{{ request()->hasAny(['q', 'status']) ? 'Tidak ada quotation yang cocok.' : 'Belum ada quotation.' }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $quotations->links() }}</div>
@endsection
