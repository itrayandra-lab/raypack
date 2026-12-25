@extends('layouts.app')
@section('title', 'Form Customer')
@section('header', $customer->exists ? 'Ubah Customer' : 'Customer Baru')
@section('content')
@php
    $action = $customer->exists ? route('customers.update', $customer) : route('customers.store');
    $addresses = old('addresses', $customer->exists ? $customer->addresses->map(fn ($a) => ['label' => $a->label, 'address' => $a->address])->all() : []);
    $addresses = array_values($addresses ?: [['label' => '', 'address' => '']]);
@endphp
<form method="POST" action="{{ $action }}" class="space-y-4 max-w-3xl">
    @csrf @if ($customer->exists) @method('PUT') @endif
    <div class="grid md:grid-cols-2 gap-4">
        <label class="text-sm">Kode Customer<input name="code" value="{{ old('code', $customer->code) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Nama Perusahaan (PT/CV)<input name="name" value="{{ old('name', $customer->name) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">PIC<input name="pic_name" value="{{ old('pic_name', $customer->pic_name) }}" class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">No. Telepon / WA<input name="phone" value="{{ old('phone', $customer->phone) }}" class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">NPWP<input name="npwp" value="{{ old('npwp', $customer->npwp) }}" class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="text-sm">Term of Payment (hari)<input type="number" min="0" name="top_days" value="{{ old('top_days', $customer->top_days ?? 0) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
    </div>
    <label class="text-sm block">Alamat Kantor<textarea name="address" rows="2" class="mt-1 w-full border rounded px-3 py-2">{{ old('address', $customer->address) }}</textarea></label>
    <label class="text-sm flex items-center gap-2"><input type="checkbox" name="is_pkp" value="1" @checked(old('is_pkp', $customer->is_pkp))> PKP (dikenakan PPN 11%)</label>

    <div x-data="{ rows: {{ \Illuminate\Support\Js::from($addresses) }} }" class="space-y-2">
        <p class="text-sm font-medium">Alamat Pengiriman</p>
        <template x-for="(row, i) in rows" :key="i">
            <div class="flex gap-2">
                <input :name="`addresses[${i}][label]`" x-model="row.label" placeholder="Label (Gudang, Pabrik)" class="border rounded px-3 py-2 w-48">
                <input :name="`addresses[${i}][address]`" x-model="row.address" placeholder="Alamat" class="border rounded px-3 py-2 flex-1">
                <button type="button" class="text-rose-700" @click="rows.splice(i, 1)">Hapus</button>
            </div>
        </template>
        <button type="button" class="text-sky-700 text-sm" @click="rows.push({label:'', address:''})">+ Tambah alamat</button>
    </div>

    <div class="flex gap-2"><button class="bg-slate-900 text-white px-4 py-2 rounded">Simpan</button>
        <a href="{{ route('customers.index') }}" class="px-4 py-2 rounded border">Batal</a></div>
</form>
@endsection
