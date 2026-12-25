@extends('layouts.app')
@section('title', 'Surat Jalan Baru')
@section('header', "Surat Jalan untuk {$poCustomer->po_number}")
@section('content')
@php
    $customer = $poCustomer->customer;
    $addresses = $customer->addresses->map(fn ($a) => ['label' => $a->label ?: 'Alamat pengiriman', 'address' => $a->address]);
    if ($customer->address) $addresses->push(['label' => 'Alamat kantor', 'address' => $customer->address]);
@endphp
<form method="POST" action="{{ route('delivery-orders.store', $poCustomer) }}" class="space-y-4" x-data>
    @csrf
    <p class="text-sm">Customer: <span class="font-medium">{{ $customer->name }}</span></p>
    <div class="grid gap-4 md:grid-cols-3">
        <label class="field">Tanggal Kirim<input type="date" name="delivery_date" value="{{ old('delivery_date', now()->toDateString()) }}" required class="input"></label>
        <label class="field md:col-span-2">Alamat Kirim
            <select name="shipping_address" class="input">
                @forelse ($addresses as $a)<option value="{{ $a['address'] }}" @selected(old('shipping_address') === $a['address'])>{{ $a['label'] }} — {{ $a['address'] }}</option>
                @empty<option value="">(customer belum punya alamat)</option>@endforelse
            </select></label>
        <label class="field">Ekspedisi<input name="expedition_name" value="{{ old('expedition_name') }}" maxlength="100" class="input"></label>
        <label class="field">Plat Nomor<input name="vehicle_number" value="{{ old('vehicle_number') }}" maxlength="30" class="input"></label>
        <label class="field">Nama Supir<input name="driver_name" value="{{ old('driver_name') }}" maxlength="100" class="input"></label>
        <label class="field">Penerima<input name="recipient_name" value="{{ old('recipient_name', $customer->pic_name) }}" maxlength="100" class="input"></label>
    </div>
    <div class="flex justify-end"><button type="button" class="link text-sm" @click="$root.querySelectorAll('[data-remaining]').forEach(el => el.value = el.dataset.remaining)">Isi semua sisa</button></div>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Produk</th><th class="!text-right">Qty PO</th><th class="!text-right">Sudah Terkirim</th><th class="!text-right">Sisa</th><th class="w-40">Qty Kirim</th><th class="w-32">Isi / Karton</th></tr></thead>
        <tbody>
        @foreach ($poCustomer->items as $i)
            @if ($i->remainingQty() > 0)
            <tr>
                <td class="min-w-48">{{ $i->product->name }}</td><td class="num">{{ number_format($i->qty, 0, ',', '.') }}</td><td class="num">{{ number_format($i->delivered_qty, 0, ',', '.') }}</td>
                <td class="num">{{ number_format($i->remainingQty(), 0, ',', '.') }}</td>
                <td><input type="number" min="0" max="{{ $i->remainingQty() }}" name="qty[{{ $i->id }}]" value="{{ old("qty.$i->id", 0) }}" data-remaining="{{ $i->remainingQty() }}" aria-label="Qty kirim {{ $i->product->name }}" class="input !mt-0 min-w-28"></td>
                <td><input type="number" min="1" name="per[{{ $i->id }}]" value="{{ old("per.$i->id", $i->product->qty_per_carton) }}" aria-label="Isi per karton {{ $i->product->name }}" class="input !mt-0 min-w-24"></td>
            </tr>
            @endif
        @endforeach
        @if ($poCustomer->items->every(fn ($i) => $i->remainingQty() === 0))
            <tr><td colspan="6" class="empty !py-4">Semua barang PO sudah dikirim. Surat Jalan ini hanya untuk komponen atau pengganti reject.</td></tr>
        @endif
        </tbody>
    </table>
    </div>
    @php $extras = array_values(old('extras', [])); @endphp
    <div class="space-y-2 rounded-lg border border-slate-200 p-3" x-data="extraRows({{ \Illuminate\Support\Js::from($extras) }})">
        <p class="text-sm font-medium">Komponen &amp; pengganti reject</p>
        <p class="hint">Cap, inner, spoon, pump, atau barang pengganti reject. Tercetak di Surat Jalan dan tidak mengurangi sisa PO.</p>
        <template x-for="(row, i) in rows" :key="row.key">
            <div class="grid gap-2 md:grid-cols-12">
                <select :name="`extras[${i}][kind]`" x-model="row.kind" aria-label="Jenis" class="input !mt-0 md:col-span-3">
                    @foreach (\App\Models\DeliveryOrderExtra::KINDS as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <input :name="`extras[${i}][description]`" x-model="row.description" required maxlength="200" placeholder="Nama barang" aria-label="Nama barang" class="input !mt-0 md:col-span-4">
                <input type="number" min="1" :name="`extras[${i}][qty]`" x-model="row.qty" required placeholder="Qty" aria-label="Qty" class="input !mt-0 md:col-span-2">
                <input type="number" min="1" :name="`extras[${i}][qty_per_carton]`" x-model="row.qty_per_carton" placeholder="Isi / karton" aria-label="Isi per karton" class="input !mt-0 md:col-span-2">
                <button type="button" class="text-xs font-medium text-rose-700 hover:underline md:col-span-1" @click="rows.splice(i, 1)">Hapus</button>
            </div>
        </template>
        <div class="flex flex-wrap gap-4 text-sm">
            <button type="button" class="link" @click="add('KOMPONEN')">+ Komponen</button>
            <button type="button" class="link" @click="add('REJECT')">+ Pengganti reject</button>
        </div>
    </div>
    <label class="field">Keterangan<textarea name="notes" rows="2" maxlength="500" class="input" placeholder="mis. Packing list container ke 2A">{{ old('notes') }}</textarea></label>

    <div class="flex gap-2"><button class="btn btn-primary">Simpan Surat Jalan</button>
        <a href="{{ route('po-customers.show', $poCustomer) }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
