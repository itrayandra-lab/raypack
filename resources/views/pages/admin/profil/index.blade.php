@extends('layouts.admin.app')
@section('title', $page)

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Perbarui {{ $page }}</h3>
            </div>

            <div class="panel-body">
                <form action="{{ route('users.profilUpdate') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row m-t-20">
                        {{-- Kolom Kiri --}}
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Nama <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required
                                       placeholder="Masukkan nama"
                                       value="{{ old('name', $user->name) }}">
                                @error('name')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label>Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" required
                                       placeholder="Masukkan email"
                                       value="{{ old('email', $user->email) }}">
                                @error('email')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        {{-- Kolom Kanan --}}
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Password Baru</label>
                                <input type="password" name="password" id="password" class="form-control"
                                       placeholder="Masukkan password baru (kosongkan jika tidak ingin mengubah)">
                                @error('password')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label>Konfirmasi Password</label>
                                <input type="password" name="password_confirmation" class="form-control"
                                       data-parsley-equalto="#password"
                                       placeholder="Konfirmasi password baru">
                            </div>
                        </div>

                        {{-- Tombol Simpan --}}
                        <div class="col-sm-12 text-right">
                            <button type="submit" class="btn btn-primary waves-effect waves-light">
                                Simpan Perubahan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
