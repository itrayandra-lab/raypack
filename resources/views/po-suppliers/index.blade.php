@extends('layouts.app')
@section('title', 'PO Supplier')
@section('header', 'PO Supplier (Purchase Order)')
@section('actions')
    @role('owner|purchasing')<a href="{{ route('po-suppliers.create') }}" class="bg-slate-900 text-white px-3 py-2 rounded text-sm">+ PO Supplier</a>@endrole
@endsection
@section('content')
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">No</th><th class="p-2">Supplier</th><th class="p-2">Untuk PO Customer</th><th class="p-2">ETA</th><th class="p-2">Total (IDR)</th><th class="p-2">Status</th><th class="p-2"></th></tr></thead>
    <tbody>
    @forelse ($pos as $po)
        <tr class="border-t">
            <td class="p-2">{{ $po->po_supplier_number }}</td><td class="p-2">{{ $po->supplier->name }}</td>
            <td class="p-2">{{ $po->poCustomer?->po_number ?? 'Stok gudang' }}</td>
            <td class="p-2">{{ $po->eta_date?->format('d/m/Y') ?? '—' }}</td><td class="p-2">{{ rp($po->total_amount) }}</td>
            <td class="p-2">{{ $po->status }}</td>
            <td class="p-2 text-right"><a href="{{ route('po-suppliers.show', $po) }}" class="text-sky-700">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="p-4 text-center text-slate-500">Belum ada PO Supplier.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="mt-4">{{ $pos->links() }}</div>
@endsection
