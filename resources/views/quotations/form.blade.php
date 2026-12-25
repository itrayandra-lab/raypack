@extends('layouts.app')
@section('title', 'Form Quotation')
@section('header', $quotation->exists ? "Ubah Quotation {$quotation->quote_number}" : 'Quotation Baru')
@section('content')
@php
    $rows = old('items', $items->map(fn ($i) => ['product_id' => $i->product_id, 'qty' => $i->qty, 'margin' => $i->margin])->values()->all());
    $rows = $rows ?: [['product_id' => '', 'qty' => 1, 'margin' => 0]];
@endphp
<form method="POST" action="{{ $quotation->exists ? route('quotations.update', $quotation) : route('quotations.store') }}" class="space-y-4">
    @csrf @if ($quotation->exists) @method('PUT') @endif
    <div class="grid md:grid-cols-4 gap-4">
        <label class="text-sm md:col-span-2">Customer
            <select name="customer_id" required class="mt-1 w-full border rounded px-3 py-2">
                <option value="">— pilih —</option>
                @foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', $quotation->customer_id) == $c->id)>{{ $c->name }}</option>@endforeach
            </select></label>
        <label class="text-sm">Tanggal<input type="date" name="quote_date" value="{{ old('quote_date', $quotation->quote_date?->format('Y-m-d')) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Berlaku sampai<input type="date" name="valid_until" value="{{ old('valid_until', $quotation->valid_until?->format('Y-m-d')) }}" class="mt-1 w-full border rounded px-3 py-2"></label>
    </div>

    <div x-data="{ rows: {{ \Illuminate\Support\Js::from($rows) }} }" class="space-y-2">
        <p class="text-sm font-medium">Item Penawaran</p>
        <p class="text-xs text-slate-500">Harga jual = HPP + JIS (otomatis: Lokal Rp {{ number_format(\App\Models\Setting::getNumber('jis_lokal'), 0, ',', '.') }}, Impor Rp {{ number_format(\App\Models\Setting::getNumber('jis_import'), 0, ',', '.') }}) + margin per unit.</p>
        <template x-for="(row, i) in rows" :key="i">
            <div class="flex flex-wrap gap-2 items-end">
                <select :name="`items[${i}][product_id]`" x-model="row.product_id" required class="border rounded px-3 py-2 flex-1 min-w-64">
                    <option value="">— produk —</option>
                    @foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->sku }} — {{ $p->name }} ({{ $p->origin_type }})</option>@endforeach
                </select>
                <input type="number" min="1" :name="`items[${i}][qty]`" x-model="row.qty" required placeholder="Qty" class="border rounded px-3 py-2 w-28">
                <input type="number" min="0" step="0.01" :name="`items[${i}][margin]`" x-model="row.margin" required placeholder="Margin / unit" class="border rounded px-3 py-2 w-40">
                <button type="button" class="text-rose-700" @click="rows.splice(i, 1)" x-show="rows.length > 1">Hapus</button>
            </div>
        </template>
        <button type="button" class="text-sky-700 text-sm" @click="rows.push({product_id:'', qty:1, margin:0})">+ Tambah item</button>
    </div>

    <label class="text-sm block">Catatan<textarea name="notes" rows="2" class="mt-1 w-full border rounded px-3 py-2">{{ old('notes', $quotation->notes) }}</textarea></label>
    <div class="flex gap-2"><button class="bg-slate-900 text-white px-4 py-2 rounded">Simpan Draft</button>
        <a href="{{ route('quotations.index') }}" class="px-4 py-2 rounded border">Batal</a></div>
</form>
@endsection
