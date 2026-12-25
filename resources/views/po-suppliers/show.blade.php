@extends('layouts.app')
@section('title', $poSupplier->po_supplier_number)
@section('header', "PO Supplier {$poSupplier->po_supplier_number}")
@section('actions')
    <a href="{{ route('po-suppliers.pdf', $poSupplier) }}" target="_blank" class="px-3 py-2 rounded border text-sm">Cetak PDF</a>
    @role('owner|purchasing')
        @if ($poSupplier->status === 'DRAFT')
            <form method="POST" action="{{ route('po-suppliers.order', $poSupplier) }}">@csrf<button class="bg-sky-700 text-white px-3 py-2 rounded text-sm">Tandai ORDERED</button></form>
        @endif
        @if ($poSupplier->status === 'ORDERED')
            <form method="POST" action="{{ route('po-suppliers.receive', $poSupplier) }}">@csrf<button class="bg-emerald-700 text-white px-3 py-2 rounded text-sm">Barang Diterima</button></form>
        @endif
    @endrole
@endsection
@section('content')
<div class="grid md:grid-cols-4 gap-4 text-sm mb-4">
    <div><p class="text-slate-500">Supplier</p><p class="font-medium">{{ $poSupplier->supplier->name }} ({{ $poSupplier->supplier->origin_type }})</p></div>
    <div><p class="text-slate-500">Status</p><p class="font-medium">{{ $poSupplier->status }}</p></div>
    <div><p class="text-slate-500">Tanggal / ETA</p><p class="font-medium">{{ $poSupplier->po_date->format('d/m/Y') }} / {{ $poSupplier->eta_date?->format('d/m/Y') ?? '—' }}</p></div>
    <div><p class="text-slate-500">Untuk PO Customer</p><p class="font-medium">{{ $poSupplier->poCustomer?->po_number ?? 'Stok gudang' }}</p></div>
</div>
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">Produk</th><th class="p-2 text-right">Qty</th><th class="p-2 text-right">Harga Beli</th><th class="p-2 text-right">Subtotal</th><th class="p-2 text-right">HPP Aktual / unit (IDR)</th></tr></thead>
    <tbody>
    @foreach ($poSupplier->items as $i)
        <tr class="border-t">
            <td class="p-2">{{ $i->product->name }}</td><td class="p-2 text-right">{{ $i->qty }}</td>
            <td class="p-2 text-right">{{ number_format($i->unit_cost, 2, ',', '.') }}</td><td class="p-2 text-right">{{ number_format($i->subtotal, 2, ',', '.') }}</td>
            <td class="p-2 text-right">{{ rp($landed[$i->id]) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
<div class="mt-4 text-sm text-right space-y-1">
    <p>Kurs ke IDR: {{ number_format($poSupplier->exchange_rate, 4, ',', '.') }} · Ongkir: {{ rp($poSupplier->freight_cost) }} · Bea masuk: {{ rp($poSupplier->import_duty) }}</p>
    <p class="font-semibold">Total (IDR): {{ rp($poSupplier->total_amount) }}</p>
</div>
@endsection
