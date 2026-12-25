@extends('layouts.app')
@section('title', 'Form Pengguna')
@section('header', $user->exists ? 'Ubah Pengguna' : 'Pengguna Baru')
@section('content')
<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="max-w-3xl space-y-4" autocomplete="off">
    @csrf @if ($user->exists) @method('PUT') @endif
    <div class="grid gap-4 md:grid-cols-2">
        <label class="field">Nama<input name="name" value="{{ old('name', $user->name) }}" required maxlength="100" class="input"></label>
        <label class="field">Email<input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="150" class="input"></label>
        <label class="field">Peran
            <select name="role" class="input">
                @foreach (\App\Http\Controllers\UserController::ROLES as $value => $label)<option value="{{ $value }}" @selected(old('role', $user->roles->first()?->name ?? 'sales') === $value)>{{ $label }}</option>@endforeach
            </select></label>
        <label class="field">Password<input type="password" name="password" minlength="8" autocomplete="new-password" @required(! $user->exists) class="input">
            <span class="hint">{{ $user->exists ? 'Kosongkan jika tidak diganti.' : 'Minimal 8 karakter.' }}</span></label>
        <label class="field">Sales ID<input name="sales_code" value="{{ old('sales_code', $user->sales_code) }}" maxlength="20" class="input" placeholder="mis. FL0001"></label>
        <label class="field">Nomor telepon<input name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" class="input"></label>
    </div>
    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="size-4" @checked(old('is_active', $user->exists ? $user->is_active : true))>
        Akun aktif <span class="text-slate-500">— akun nonaktif tidak bisa masuk dan sesinya langsung diakhiri</span>
    </label>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button>
        <a href="{{ route('users.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
