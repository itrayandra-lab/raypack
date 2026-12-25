@extends('layouts.app')
@section('title', 'Surat Jalan')
@section('header', 'Surat Jalan (Delivery Order)')
@section('content')
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">No SJ</th><th class="p-2">Tanggal</th><th class="p-2">PO Customer</th><th class="p-2">Customer</th><th class="p-2">Status</th><th class="p-2"></th></tr></thead>
    <tbody>
    @forelse ($dos as $d)
        <tr class="border-t">
            <td class="p-2">{{ $d->do_number }}</td><td class="p-2">{{ $d->delivery_date->format('d/m/Y') }}</td>
            <td class="p-2">{{ $d->poCustomer->po_number }}</td><td class="p-2">{{ $d->poCustomer->customer->name }}</td><td class="p-2">{{ $d->status }}</td>
            <td class="p-2 text-right"><a href="{{ route('delivery-orders.show', $d) }}" class="text-sky-700">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="p-4 text-center text-slate-500">Belum ada surat jalan.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="mt-4">{{ $dos->links() }}</div>
@endsection
