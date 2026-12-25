@extends('layouts.app')
@section('title', 'Surat Jalan Baru')
@section('header', "Surat Jalan untuk {$poCustomer->po_number}")
@section('content')
<form method="POST" action="{{ route('delivery-orders.store', $poCustomer) }}" class="space-y-4">
    @csrf
    <p class="text-sm">Customer: <span class="font-medium">{{ $poCustomer->customer->name }}</span></p>
    <div class="grid md:grid-cols-4 gap-4">
        <label class="text-sm">Tanggal Kirim<input type="date" name="delivery_date" value="{{ old('delivery_date', now()->toDateString()) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Ekspedisi<input name="expedition_name" value="{{ old('expedition_name') }}" class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Plat Nomor<input name="vehicle_number" value="{{ old('vehicle_number') }}" class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Nama Supir<input name="driver_name" value="{{ old('driver_name') }}" class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Penerima<input name="recipient_name" value="{{ old('recipient_name') }}" class="mt-1 w-full border rounded px-3 py-2"></label>
    </div>
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left"><tr><th class="p-2">Produk</th><th class="p-2 text-right">Qty PO</th><th class="p-2 text-right">Sudah Terkirim</th><th class="p-2 text-right">Sisa</th><th class="p-2 w-40">Qty Kirim</th></tr></thead>
        <tbody>
        @foreach ($poCustomer->items as $i)
            @if ($i->remainingQty() > 0)
            <tr class="border-t">
                <td class="p-2">{{ $i->product->name }}</td><td class="p-2 text-right">{{ $i->qty }}</td><td class="p-2 text-right">{{ $i->delivered_qty }}</td>
                <td class="p-2 text-right">{{ $i->remainingQty() }}</td>
                <td class="p-2"><input type="number" min="0" max="{{ $i->remainingQty() }}" name="qty[{{ $i->id }}]" value="{{ old("qty.$i->id", 0) }}" class="border rounded px-2 py-1 w-full"></td>
            </tr>
            @endif
        @endforeach
        </tbody>
    </table>
    <div class="flex gap-2"><button class="bg-slate-900 text-white px-4 py-2 rounded">Simpan Surat Jalan</button>
        <a href="{{ route('po-customers.show', $poCustomer) }}" class="px-4 py-2 rounded border">Batal</a></div>
</form>
@endsection
