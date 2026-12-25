@extends('layouts.app')
@section('title', 'Form Supplier')
@section('header', $supplier->exists ? 'Ubah Supplier' : 'Supplier Baru')
@section('content')
<form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="max-w-3xl space-y-4"
      x-data="{ currency: {{ \Illuminate\Support\Js::from(old('currency', $supplier->currency)) }} }">
    @csrf @if ($supplier->exists) @method('PUT') @endif
    <div class="grid gap-4 md:grid-cols-2">
        <label class="field">Kode Supplier<input name="code" value="{{ old('code', $supplier->code) }}" required maxlength="20" class="input"></label>
        <label class="field">Nama Supplier<input name="name" value="{{ old('name', $supplier->name) }}" required maxlength="150" class="input"></label>
        <label class="field">Kategori
            <select name="origin_type" class="input">
                @foreach (['LOKAL' => 'Lokal', 'IMPORT' => 'Impor'] as $o => $label)<option value="{{ $o }}" @selected(old('origin_type', $supplier->origin_type) === $o)>{{ $label }}</option>@endforeach
            </select></label>
        <label class="field">Negara Asal<input name="country" value="{{ old('country', $supplier->country) }}" maxlength="100" class="input"></label>
        <label class="field">Mata Uang
            <select name="currency" x-model="currency" class="input">
                @foreach (['IDR', 'USD', 'RMB'] as $c)<option value="{{ $c }}" @selected(old('currency', $supplier->currency) === $c)>{{ $c }}</option>@endforeach
            </select></label>
        <label class="field">Kurs Konversi ke IDR<input type="number" step="0.0001" min="0.0001" name="exchange_rate" value="{{ old('exchange_rate', (float) $supplier->exchange_rate) }}" required :readonly="currency === 'IDR'" class="input read-only:bg-slate-100">
            <span class="hint" x-text="currency === 'IDR' ? 'Rupiah selalu memakai kurs 1.' : 'Nilai 1 ' + currency + ' dalam Rupiah.'"></span></label>
        <label class="field">PIC<input name="pic_name" value="{{ old('pic_name', $supplier->pic_name) }}" maxlength="100" class="input"></label>
        <label class="field">Telepon<input type="tel" name="phone" value="{{ old('phone', $supplier->phone) }}" maxlength="30" class="input"></label>
    </div>
    <label class="field">Alamat<textarea name="address" rows="2" class="input">{{ old('address', $supplier->address) }}</textarea></label>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button>
        <a href="{{ route('suppliers.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
