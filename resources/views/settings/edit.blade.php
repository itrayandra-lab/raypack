@extends('layouts.app')
@section('title', 'Pengaturan')
@section('header', 'Pengaturan')
@section('content')
<form method="POST" action="{{ route('settings.update') }}" class="max-w-3xl space-y-6">
    @csrf @method('PUT')
    <fieldset class="space-y-4">
        <legend class="mb-2 font-semibold text-slate-900">JIS / Infak dan margin</legend>
        <div class="grid gap-4 md:grid-cols-3">
            <label class="field">JIS per unit — Lokal (Rp)<input type="number" min="0" step="1" name="jis_lokal" value="{{ old('jis_lokal', $jis_lokal) }}" required class="input"></label>
            <label class="field">JIS per unit — Impor (Rp)<input type="number" min="0" step="1" name="jis_import" value="{{ old('jis_import', $jis_import) }}" required class="input"></label>
            <label class="field">Margin minimum per unit (Rp)<input type="number" min="0" step="1" name="min_margin" value="{{ old('min_margin', $min_margin) }}" required class="input"></label>
        </div>
        <p class="hint">Quotation dengan margin di bawah batas hanya bisa disetujui Owner. Perubahan JIS tidak mengubah dokumen yang sudah dibuat.</p>
    </fieldset>
    <fieldset class="space-y-4">
        <legend class="mb-2 font-semibold text-slate-900">Identitas perusahaan (tampil di PDF)</legend>
        <div class="grid gap-4 md:grid-cols-2">
            <label class="field">Nama perusahaan<input name="company_name" value="{{ old('company_name', $company_name) }}" required maxlength="100" class="input"></label>
            <label class="field">Tagline<input name="company_tagline" value="{{ old('company_tagline', $company_tagline) }}" maxlength="150" class="input"></label>
            <label class="field">Telepon<input name="company_phone" value="{{ old('company_phone', $company_phone) }}" maxlength="50" class="input"></label>
            <label class="field">Email<input type="email" name="company_email" value="{{ old('company_email', $company_email) }}" maxlength="100" class="input"></label>
        </div>
        <label class="field">Alamat<textarea name="company_address" rows="2" maxlength="300" class="input">{{ old('company_address', $company_address) }}</textarea></label>
        <label class="field">Nama penanda tangan<input name="signer_name" value="{{ old('signer_name', $signer_name) }}" maxlength="100" class="input"><span class="hint">Tercetak di bawah "Authorized Sign". Jika kosong, dipakai nama pembuat dokumen.</span></label>
        <label class="field">Syarat &amp; ketentuan bawaan quotation<textarea name="quote_terms" rows="5" maxlength="2000" class="input">{{ old('quote_terms', $quote_terms) }}</textarea></label>
        <label class="field">Rekening pembayaran<textarea name="bank_account" rows="2" maxlength="300" placeholder="Nama bank, nomor rekening, atas nama" class="input">{{ old('bank_account', $bank_account) }}</textarea><span class="hint">Dicetak di PDF invoice.</span></label>
    </fieldset>
    <button class="btn btn-primary">Simpan Pengaturan</button>
</form>
@endsection
