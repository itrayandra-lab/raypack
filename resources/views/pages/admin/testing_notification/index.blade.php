@extends('layouts.admin.app')
@section('title', 'Testing Notification')
@section('content')
<div class="row">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-paper-plane"></i> Kirim Notifikasi Testing</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <form action="{{ route('testing-notification.send') }}" method="POST">
                    @csrf

                    <div class="form-group {{ $errors->has('send_to') ? 'has-error' : '' }}">
                        <label>Kirim Ke <span class="text-danger">*</span></label>
                        <div>
                            <div class="radio radio-inline">
                                <input type="radio" name="send_to" value="all" id="send_to_all"
                                    {{ old('send_to', 'all') === 'all' ? 'checked' : '' }}>
                                <label for="send_to_all">Semua User</label>
                            </div>
                            <div class="radio radio-inline">
                                <input type="radio" name="send_to" value="user" id="send_to_user"
                                    {{ old('send_to') === 'user' ? 'checked' : '' }}>
                                <label for="send_to_user">User Tertentu</label>
                            </div>
                        </div>
                        @error('send_to')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group {{ $errors->has('user_id') ? 'has-error' : '' }}" id="user-select-group" style="{{ old('send_to') === 'user' ? '' : 'display:none' }}">
                        <label>Pilih User <span class="text-danger">*</span></label>
                        <select name="user_id" class="form-control select2">
                            <option value="">-- Pilih User --</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }} ({{ $user->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('user_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group {{ $errors->has('type') ? 'has-error' : '' }}">
                        <label>Tipe Notifikasi <span class="text-danger">*</span></label>
                        <select name="type" class="form-control">
                            @foreach($types as $t)
                                <option value="{{ $t }}" {{ old('type', 'info') === $t ? 'selected' : '' }}>
                                    {{ ucfirst($t) }}
                                </option>
                            @endforeach
                        </select>
                        @error('type')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group {{ $errors->has('title') ? 'has-error' : '' }}">
                        <label>Judul <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control"
                               value="{{ old('title', 'Testing Notification') }}" required>
                        @error('title')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group {{ $errors->has('message') ? 'has-error' : '' }}">
                        <label>Pesan <span class="text-danger">*</span></label>
                        <textarea name="message" class="form-control" rows="4" required>{{ old('message', 'Ini adalah notifikasi percobaan.') }}</textarea>
                        @error('message')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group {{ $errors->has('redirect_url') ? 'has-error' : '' }}">
                        <label>Redirect URL (opsional)</label>
                        <input type="text" name="redirect_url" class="form-control"
                               value="{{ old('redirect_url') }}" placeholder="https://...">
                        @error('redirect_url')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <hr>
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-send"></i> Kirim Notifikasi
                    </button>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container { width: 100% !important; }
    .select2-container--default .select2-selection--single { height:34px; border:1px solid #ccc; border-radius:4px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:34px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height:34px; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    $('.select2').select2({ placeholder: '-- Pilih --', allowClear: true, width: '100%' });

    $('input[name="send_to"]').on('change', function () {
        if ($(this).val() === 'user') {
            $('#user-select-group').show();
        } else {
            $('#user-select-group').hide();
            $('#user_id').val(null).trigger('change.select2');
        }
    });
});
</script>
@endpush
