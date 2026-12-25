@extends('layouts.app')
@section('title', 'Form Customer')
@section('header', $customer->exists ? 'Ubah Customer' : 'Customer Baru')
@section('content')
@php
    $action = $customer->exists ? route('customers.update', $customer) : route('customers.store');
    $addresses = old('addresses', $customer->exists ? $customer->addresses->map(fn ($a) => ['label' => $a->label, 'address' => $a->address])->all() : []);
    $addresses = array_values($addresses ?: [['label' => '', 'address' => '']]);
@endphp
<form method="POST" action="{{ $action }}" class="max-w-3xl space-y-4">
    @csrf @if ($customer->exists) @method('PUT') @endif
    <div class="grid gap-4 md:grid-cols-2">
        <label class="field">Kode Customer<input name="code" value="{{ old('code', $customer->code) }}" required maxlength="20" class="input"></label>
        <label class="field">Nama Perusahaan (PT/CV)<input name="name" value="{{ old('name', $customer->name) }}" required maxlength="150" class="input"></label>
        <label class="field">PIC<input name="pic_name" value="{{ old('pic_name', $customer->pic_name) }}" maxlength="100" class="input"></label>
        <label class="field">No. Telepon / WA<input type="tel" name="phone" value="{{ old('phone', $customer->phone) }}" maxlength="30" class="input"></label>
        <label class="field">NPWP<input name="npwp" value="{{ old('npwp', $customer->npwp) }}" maxlength="30" class="input"></label>
        <label class="field">Term of Payment (hari)<input type="number" min="0" name="top_days" value="{{ old('top_days', $customer->top_days ?? 0) }}" required class="input"><span class="hint">Jatuh tempo invoice dihitung dari angka ini.</span></label>
    </div>
    <label class="field">Alamat Kantor<textarea name="address" rows="2" class="input">{{ old('address', $customer->address) }}</textarea></label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_pkp" value="1" @checked(old('is_pkp', $customer->is_pkp))> PKP (dikenakan PPN 11%)</label>

    <fieldset x-data="addressRows({{ \Illuminate\Support\Js::from($addresses) }})" class="space-y-2">
        <legend class="mb-1 text-sm font-medium">Alamat Pengiriman</legend>
        <template x-for="(row, i) in rows" :key="row.key">
            <div class="flex flex-col gap-2 sm:flex-row">
                <input :name="`addresses[${i}][label]`" x-model="row.label" placeholder="Label (Gudang, Pabrik)" aria-label="Label alamat" class="input !mt-0 sm:!w-52">
                <input :name="`addresses[${i}][address]`" x-model="row.address" placeholder="Alamat lengkap" aria-label="Alamat pengiriman" class="input !mt-0 flex-1">
                <button type="button" class="btn btn-danger" @click="rows.splice(i, 1)">Hapus</button>
            </div>
        </template>
        <button type="button" class="link text-sm" @click="add()">+ Tambah alamat</button>
    </fieldset>

    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button>
        <a href="{{ route('customers.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
