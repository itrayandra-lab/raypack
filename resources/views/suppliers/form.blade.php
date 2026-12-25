@extends('layouts.app')
@section('title', 'Form Supplier')
@section('header', $supplier->exists ? 'Ubah Supplier' : 'Supplier Baru')
@section('content')
<form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="space-y-4 max-w-3xl">
    @csrf @if ($supplier->exists) @method('PUT') @endif
    <div class="grid md:grid-cols-2 gap-4">
        <label class="text-sm">Kode Supplier<input name="code" value="{{ old('code', $supplier->code) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Nama Supplier<input name="name" value="{{ old('name', $supplier->name) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Kategori
            <select name="origin_type" class="mt-1 w-full border rounded px-3 py-2">
                @foreach (['LOKAL', 'IMPORT'] as $o)<option value="{{ $o }}" @selected(old('origin_type', $supplier->origin_type) === $o)>{{ $o }}</option>@endforeach
            </select></label>
        <label class="text-sm">Negara Asal<input name="country" value="{{ old('country', $supplier->country) }}" class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Mata Uang
            <select name="currency" class="mt-1 w-full border rounded px-3 py-2">
                @foreach (['IDR', 'USD', 'RMB'] as $c)<option value="{{ $c }}" @selected(old('currency', $supplier->currency) === $c)>{{ $c }}</option>@endforeach
            </select></label>
        <label class="text-sm">Kurs Konversi ke IDR<input type="number" step="0.0001" min="0.0001" name="exchange_rate" value="{{ old('exchange_rate', $supplier->exchange_rate) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">PIC<input name="pic_name" value="{{ old('pic_name', $supplier->pic_name) }}" class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Telepon<input name="phone" value="{{ old('phone', $supplier->phone) }}" class="mt-1 w-full border rounded px-3 py-2"></label>
    </div>
    <label class="text-sm block">Alamat<textarea name="address" rows="2" class="mt-1 w-full border rounded px-3 py-2">{{ old('address', $supplier->address) }}</textarea></label>
    <div class="flex gap-2"><button class="bg-slate-900 text-white px-4 py-2 rounded">Simpan</button>
        <a href="{{ route('suppliers.index') }}" class="px-4 py-2 rounded border">Batal</a></div>
</form>
@endsection
