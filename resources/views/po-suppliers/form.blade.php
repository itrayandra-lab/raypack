@extends('layouts.app')
@section('title', 'PO Supplier Baru')
@section('header', $poCustomer ? "PO Supplier untuk {$poCustomer->po_number}" : 'PO Supplier Baru (Stok Gudang)')
@section('content')
@php
    $rows = old('items', $items->map(fn ($i) => [
        'po_customer_item_id' => $i->id, 'product_id' => $i->product_id,
        'qty' => max(0, $i->qty - $i->ordered_qty), 'unit_cost' => 0,
    ])->values()->all());
    $rows = $rows ?: [['po_customer_item_id' => '', 'product_id' => '', 'qty' => 1, 'unit_cost' => 0]];
@endphp
<form method="POST" action="{{ route('po-suppliers.store') }}" class="space-y-4">
    @csrf
    @if ($poCustomer) <input type="hidden" name="po_customer_id" value="{{ $poCustomer->id }}"> @endif
    <div class="grid md:grid-cols-4 gap-4">
        <label class="text-sm md:col-span-2">Supplier
            <select name="supplier_id" required class="mt-1 w-full border rounded px-3 py-2">
                <option value="">— pilih —</option>
                @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }} ({{ $s->origin_type }}, {{ $s->currency }})</option>@endforeach
            </select></label>
        <label class="text-sm">Tanggal PO<input type="date" name="po_date" value="{{ old('po_date', now()->toDateString()) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">ETA<input type="date" name="eta_date" value="{{ old('eta_date') }}" class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Kurs ke IDR<input type="number" step="0.0001" min="0.0001" name="exchange_rate" value="{{ old('exchange_rate', 1) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Ongkir (IDR)<input type="number" step="0.01" min="0" name="freight_cost" value="{{ old('freight_cost', 0) }}" class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Bea Masuk (IDR)<input type="number" step="0.01" min="0" name="import_duty" value="{{ old('import_duty', 0) }}" class="mt-1 w-full border rounded px-3 py-2"></label>
    </div>

    <div x-data="{ rows: {{ \Illuminate\Support\Js::from($rows) }} }" class="space-y-2">
        <p class="text-sm font-medium">Item (harga beli dalam mata uang supplier)</p>
        <template x-for="(row, i) in rows" :key="i">
            <div class="flex flex-wrap gap-2 items-end">
                <input type="hidden" :name="`items[${i}][po_customer_item_id]`" x-model="row.po_customer_item_id">
                <select :name="`items[${i}][product_id]`" x-model="row.product_id" required class="border rounded px-3 py-2 flex-1 min-w-64">
                    <option value="">— produk —</option>
                    @foreach (\App\Models\Product::orderBy('name')->get() as $p)<option value="{{ $p->id }}">{{ $p->sku }} — {{ $p->name }}</option>@endforeach
                </select>
                <input type="number" min="1" :name="`items[${i}][qty]`" x-model="row.qty" required placeholder="Qty" class="border rounded px-3 py-2 w-28">
                <input type="number" min="0" step="0.01" :name="`items[${i}][unit_cost]`" x-model="row.unit_cost" required placeholder="Harga beli" class="border rounded px-3 py-2 w-40">
                <button type="button" class="text-rose-700" @click="rows.splice(i, 1)" x-show="rows.length > 1">Hapus</button>
            </div>
        </template>
        <button type="button" class="text-sky-700 text-sm" @click="rows.push({po_customer_item_id:'', product_id:'', qty:1, unit_cost:0})">+ Tambah item</button>
    </div>
    <div class="flex gap-2"><button class="bg-slate-900 text-white px-4 py-2 rounded">Simpan PO Supplier</button>
        <a href="{{ $poCustomer ? route('po-customers.show', $poCustomer) : route('po-suppliers.index') }}" class="px-4 py-2 rounded border">Batal</a></div>
</form>
@endsection
