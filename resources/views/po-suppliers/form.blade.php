@extends('layouts.app')
@section('title', 'PO Supplier Baru')
@section('header', $poCustomer ? "PO Supplier untuk {$poCustomer->po_number}" : 'PO Supplier Baru (Stok Gudang)')
@section('content')
@php
    $rows = old('items', $items->map(fn ($i) => [
        'po_customer_item_id' => $i->id, 'product_id' => (string) $i->product_id,
        'qty' => $i->remaining_to_order, 'unit_cost' => 0,
    ])->values()->all());
    $rows = array_values($rows ?: ($poCustomer ? [] : [['po_customer_item_id' => '', 'product_id' => '', 'qty' => 1, 'unit_cost' => 0]]));
    $config = [
        'rows' => $rows,
        'suppliers' => $suppliers->map(fn ($s) => ['id' => $s->id, 'currency' => $s->currency, 'rate' => (float) $s->exchange_rate]),
        'supplierId' => old('supplier_id'),
        'rate' => (float) old('exchange_rate', 1),
        'freight' => (float) old('freight_cost', 0),
        'duty' => (float) old('import_duty', 0),
    ];
@endphp
@if ($suppliers->isEmpty())
    <p class="note">Belum ada supplier. <a class="link" href="{{ route('suppliers.create') }}">Tambah supplier</a> terlebih dahulu.</p>
@elseif ($poCustomer && $items->isEmpty() && ! old('items'))
    <p class="note">Semua item PO Customer ini sudah dipesan ke supplier. <a class="link" href="{{ route('po-customers.show', $poCustomer) }}">Kembali ke PO</a></p>
@else
<form method="POST" action="{{ route('po-suppliers.store') }}" class="space-y-4" x-data="poSupplierForm({{ \Illuminate\Support\Js::from($config) }})">
    @csrf
    @if ($poCustomer) <input type="hidden" name="po_customer_id" value="{{ $poCustomer->id }}"> @endif
    <div class="grid gap-4 md:grid-cols-4">
        <label class="field md:col-span-2">Supplier
            <select name="supplier_id" x-model="supplierId" @change="pickSupplier()" required class="input">
                <option value="">— pilih —</option>
                @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }} ({{ $s->origin_type === 'IMPORT' ? 'Impor' : 'Lokal' }}, {{ $s->currency }})</option>@endforeach
            </select></label>
        <label class="field">Tanggal PO<input type="date" name="po_date" value="{{ old('po_date', now()->toDateString()) }}" required class="input"></label>
        <label class="field">ETA<input type="date" name="eta_date" value="{{ old('eta_date') }}" class="input"></label>
        <label class="field">Kurs ke IDR<input type="number" step="0.0001" min="0.0001" name="exchange_rate" x-model="rate" required :readonly="currency() === 'IDR'" class="input read-only:bg-slate-100"><span class="hint">Terisi dari data supplier, bisa disesuaikan.</span></label>
        <label class="field">Ongkir (IDR)<input type="number" step="0.01" min="0" name="freight_cost" x-model="freight" class="input"></label>
        <label class="field">Bea Masuk (IDR)<input type="number" step="0.01" min="0" name="import_duty" x-model="duty" class="input"></label>
    </div>

    <div class="space-y-3">
        <p class="text-sm font-medium">Item — harga beli dalam <span x-text="currency()"></span></p>
        <template x-for="(row, i) in rows" :key="row.key">
            <div class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 md:grid-cols-12 md:items-end">
                <input type="hidden" :name="`items[${i}][po_customer_item_id]`" :value="row.po_customer_item_id">
                <label class="field md:col-span-6">Produk
                    <select :name="`items[${i}][product_id]`" x-model="row.product_id" required class="input">
                        <option value="">— pilih produk —</option>
                        @foreach ($products as $p)<option value="{{ $p->id }}" x-bind:selected="row.product_id == '{{ $p->id }}'">{{ $p->sku }} — {{ $p->name }}</option>@endforeach
                    </select></label>
                <label class="field md:col-span-2">Qty<input type="number" min="1" :name="`items[${i}][qty]`" x-model="row.qty" required class="input"></label>
                <label class="field md:col-span-3">Harga beli / unit<input type="number" min="0" step="0.01" :name="`items[${i}][unit_cost]`" x-model="row.unit_cost" required class="input"></label>
                <button type="button" class="btn btn-danger md:col-span-1" @click="rows.splice(i, 1)" x-show="rows.length > 1">Hapus</button>
            </div>
        </template>
        <button type="button" class="link text-sm" @click="add()">+ Tambah item</button>
    </div>
    <div class="text-right text-sm">
        <p>Subtotal: <span class="tabular-nums" x-text="currency() + ' ' + subtotal().toLocaleString('id-ID')"></span></p>
        <p>Total perkiraan (IDR): <span class="text-lg font-bold tabular-nums" x-text="$rp(total())"></span></p>
    </div>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan PO Supplier</button>
        <a href="{{ $poCustomer ? route('po-customers.show', $poCustomer) : route('po-suppliers.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endif
@endsection
