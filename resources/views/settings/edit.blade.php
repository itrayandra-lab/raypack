@extends('layouts.app')
@section('title', 'Pengaturan')
@section('header', 'Pengaturan JIS & Margin Standar')
@section('content')
<form method="POST" action="{{ route('settings.update') }}" class="space-y-4 max-w-md">
    @csrf @method('PUT')
    <label class="text-sm block">JIS per unit — Lokal (Rp)<input type="number" min="0" step="1" name="jis_lokal" value="{{ old('jis_lokal', $jis_lokal) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
    <label class="text-sm block">JIS per unit — Impor (Rp)<input type="number" min="0" step="1" name="jis_import" value="{{ old('jis_import', $jis_import) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
    <label class="text-sm block">Margin minimum standar per unit (Rp)<input type="number" min="0" step="1" name="min_margin" value="{{ old('min_margin', $min_margin) }}" required class="mt-1 w-full border rounded px-3 py-2"></label>
    <p class="text-xs text-slate-500">Quotation dengan margin di bawah nilai ini hanya bisa disetujui Owner.</p>
    <button class="bg-slate-900 text-white px-4 py-2 rounded">Simpan</button>
</form>
@endsection
