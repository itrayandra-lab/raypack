@extends('layouts.app')
@section('title', 'Invoice Baru')
@section('header', "Invoice untuk {$poCustomer->po_number}")
@section('content')
<form method="POST" action="{{ route('invoices.store', $poCustomer) }}" class="space-y-4 max-w-4xl">
    @csrf
    <p class="text-sm">Customer: <span class="font-medium">{{ $poCustomer->customer->name }}</span>
        · TOP {{ $poCustomer->customer->top_days }} hari · {{ $poCustomer->customer->is_pkp ? 'PKP (PPN 11%)' : 'Non-PKP' }}</p>
    @if ($deliveryOrders->isEmpty())
        <p class="rounded bg-amber-100 text-amber-800 px-4 py-2 text-sm">Belum ada Surat Jalan berstatus DELIVERED yang belum ditagihkan.</p>
    @else
        <div class="space-y-2">
            <p class="text-sm font-medium">Pilih Surat Jalan</p>
            @foreach ($deliveryOrders as $do)
                <label class="flex items-start gap-2 border rounded p-3 text-sm">
                    <input type="checkbox" name="delivery_order_ids[]" value="{{ $do->id }}" class="mt-1" @checked(in_array($do->id, old('delivery_order_ids', [])))>
                    <span><strong>{{ $do->do_number }}</strong> · {{ $do->delivery_date->format('d/m/Y') }}
                        <span class="block text-slate-600">@foreach ($do->items as $it){{ $it->poCustomerItem->product->name }} × {{ $it->qty_shipped }}@if(! $loop->last), @endif @endforeach</span></span>
                </label>
            @endforeach
        </div>
        <div class="grid md:grid-cols-3 gap-4">
            <label class="text-sm">Tanggal Invoice<input type="date" name="invoice_date" value="{{ old('invoice_date', now()->toDateString()) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
            <label class="text-sm">DP (IDR, jika ada)<input type="number" min="0" step="0.01" name="dp_amount" value="{{ old('dp_amount', 0) }}" class="mt-1 w-full border rounded px-3 py-2"></label>
        </div>
        <button class="bg-slate-900 text-white px-4 py-2 rounded">Buat Invoice</button>
    @endif
</form>
@endsection
