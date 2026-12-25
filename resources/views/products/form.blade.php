@extends('layouts.app')
@section('title', 'Form Produk')
@section('header', $product->exists ? 'Ubah Produk' : 'Produk Baru')
@section('content')
<form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-4">
    @csrf @if ($product->exists) @method('PUT') @endif
    <div class="grid gap-4 md:grid-cols-2">
        <label class="field">SKU / Kode Barang<input name="sku" value="{{ old('sku', $product->sku) }}" required maxlength="50" class="input"></label>
        <label class="field">Nama Item<input name="name" value="{{ old('name', $product->name) }}" required maxlength="200" class="input"></label>
        <label class="field">Kategori Asal
            <select name="origin_type" class="input">
                @foreach (['LOKAL' => 'Lokal', 'IMPORT' => 'Impor'] as $o => $label)<option value="{{ $o }}" @selected(old('origin_type', $product->origin_type) === $o)>{{ $label }}</option>@endforeach
            </select></label>
        <label class="field">Satuan
            <select name="unit" class="input">
                @foreach (['pcs', 'set', 'karton'] as $u)<option value="{{ $u }}" @selected(old('unit', $product->unit) === $u)>{{ $u }}</option>@endforeach
            </select></label>
        <label class="field">MOQ<input type="number" min="1" name="moq" value="{{ old('moq', $product->moq ?? 1) }}" required class="input"></label>
        <label class="field">HPP Terakhir (Rp)<input type="number" min="0" step="0.01" name="last_hpp" value="{{ old('last_hpp', (float) $product->last_hpp) }}" required class="input"><span class="hint">Diperbarui otomatis saat barang dari PO Supplier diterima.</span></label>
    </div>
    <label class="field">Spesifikasi<textarea name="specification" rows="4" class="input" placeholder="Material, pump, bottle, cap, printing">{{ old('specification', $product->specification) }}</textarea></label>
    <div class="grid gap-4 md:grid-cols-2">
        <label class="field">Isi per karton<input type="number" min="1" name="qty_per_carton" value="{{ old('qty_per_carton', $product->qty_per_carton) }}" class="input"><span class="hint">Dipakai untuk menghitung koli di Surat Jalan.</span></label>
        <div x-data="{ preview: {{ \Illuminate\Support\Js::from($product->imageUrl()) }} }">
            <label class="field">Foto produk<input type="file" name="image" accept=".jpg,.jpeg,.png" class="input" @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview"><span class="hint">JPG/PNG, maksimal 4 MB. Tampil di quotation, invoice, dan Surat Jalan.</span></label>
            <img x-show="preview" x-cloak :src="preview" alt="Foto produk" class="mt-2 h-28 rounded-lg border border-slate-200 object-contain">
        </div>
    </div>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button>
        <a href="{{ route('products.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
