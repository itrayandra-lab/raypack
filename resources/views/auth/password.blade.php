@extends('layouts.app')
@section('title', 'Ganti Password')
@section('header', 'Ganti Password')
@section('content')
<form method="POST" action="{{ route('password.update') }}" class="max-w-md space-y-4">
    @csrf @method('PUT')
    <label class="field">Password lama<input type="password" name="current_password" required autocomplete="current-password" class="input"></label>
    <label class="field">Password baru<input type="password" name="password" required minlength="8" autocomplete="new-password" class="input"><span class="hint">Minimal 8 karakter.</span></label>
    <label class="field">Ulangi password baru<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="input"></label>
    <button class="btn btn-primary">Simpan Password</button>
</form>
@endsection
