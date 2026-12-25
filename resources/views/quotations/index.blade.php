@extends('layouts.app')
@section('title', 'Quotation')
@section('header', 'Quotation (Penawaran Harga)')
@section('actions')
    <a href="{{ route('quotations.create') }}" class="bg-slate-900 text-white px-3 py-2 rounded text-sm">+ Quotation</a>
@endsection
@section('content')
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">No</th><th class="p-2">Tanggal</th><th class="p-2">Customer</th><th class="p-2">Revisi</th><th class="p-2">Status</th><th class="p-2"></th></tr></thead>
    <tbody>
    @forelse ($quotations as $q)
        <tr class="border-t">
            <td class="p-2"><a href="{{ route('quotations.show', $q) }}" class="text-sky-700">{{ $q->quote_number }}</a></td>
            <td class="p-2">{{ $q->quote_date->format('d/m/Y') }}</td>
            <td class="p-2">{{ $q->customer->name }}</td>
            <td class="p-2">{{ $q->revision_number }}</td>
            <td class="p-2">{{ $q->status }}</td>
            <td class="p-2 text-right"><a href="{{ route('quotations.show', $q) }}" class="text-sky-700">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="p-4 text-center text-slate-500">Belum ada quotation.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="mt-4">{{ $quotations->links() }}</div>
@endsection
