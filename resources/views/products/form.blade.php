@extends('layouts.app')
@section('title', 'Form Produk')
@section('header', $product->exists ? 'Ubah Produk' : 'Produk Baru')
@section('content')
<form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="space-y-4 max-w-3xl">
    @csrf @if ($product->exists) @method('PUT') @endif
    <div class="grid md:grid-cols-2 gap-4">
        <label class="text-sm">SKU / Kode Barang<input name="sku" value="{{ old('sku', $product->sku) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Nama Item<input name="name" value="{{ old('name', $product->name) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Kategori Asal
            <select name="origin_type" class="mt-1 w-full border rounded px-3 py-2">
                @foreach (['LOKAL', 'IMPORT'] as $o)<option value="{{ $o }}" @selected(old('origin_type', $product->origin_type) === $o)>{{ $o }}</option>@endforeach
            </select></label>
        <label class="text-sm">Satuan
            <select name="unit" class="mt-1 w-full border rounded px-3 py-2">
                @foreach (['pcs', 'set', 'karton'] as $u)<option value="{{ $u }}" @selected(old('unit', $product->unit) === $u)>{{ $u }}</option>@endforeach
            </select></label>
        <label class="text-sm">MOQ<input type="number" min="1" name="moq" value="{{ old('moq', $product->moq ?? 1) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">HPP Terakhir (Rp)<input type="number" min="0" step="0.01" name="last_hpp" value="{{ old('last_hpp', $product->last_hpp ?? 0) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
    </div>
    <label class="text-sm block">Spesifikasi<textarea name="specification" rows="3" class="mt-1 w-full border rounded px-3 py-2">{{ old('specification', $product->specification) }}</textarea></label>
    <div class="flex gap-2"><button class="bg-slate-900 text-white px-4 py-2 rounded">Simpan</button>
        <a href="{{ route('products.index') }}" class="px-4 py-2 rounded border">Batal</a></div>
</form>
@endsection
