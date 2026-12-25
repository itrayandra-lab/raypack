@extends('layouts.app')
@section('title', 'PO Customer')
@section('header', 'PO Customer (Sales Order)')
@section('content')
<form class="mb-4 flex gap-2">
    <select name="status" class="border rounded px-3 py-2"><option value="">Semua status</option>
        @foreach (['OPEN', 'PARTIAL_DELIVERED', 'COMPLETED', 'CANCELLED'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>@endforeach
    </select>
    <button class="px-3 py-2 rounded border">Filter</button>
</form>
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">No PO Raypack</th><th class="p-2">Ref PO Customer</th><th class="p-2">Customer</th><th class="p-2">Tanggal</th><th class="p-2">Status</th><th class="p-2"></th></tr></thead>
    <tbody>
    @forelse ($pos as $po)
        <tr class="border-t">
            <td class="p-2">{{ $po->po_number }}</td><td class="p-2">{{ $po->customer_po_ref }}</td><td class="p-2">{{ $po->customer->name }}</td>
            <td class="p-2">{{ $po->po_date->format('d/m/Y') }}</td><td class="p-2">{{ $po->status }}</td>
            <td class="p-2 text-right"><a href="{{ route('po-customers.show', $po) }}" class="text-sky-700">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="p-4 text-center text-slate-500">Belum ada PO. Buat dari quotation yang sudah APPROVED.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="mt-4">{{ $pos->links() }}</div>
@endsection
