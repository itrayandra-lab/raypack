@extends('layouts.app')
@section('title', 'Hak Akses')
@section('header', 'Hak Akses per Peran')
@section('lead')<p class="mt-2 max-w-2xl text-sm text-white/65">Centang apa yang boleh dilakukan tiap peran. Owner selalu boleh semuanya, dan hanya Owner yang mengelola pengguna, pengaturan, dan riwayat aktivitas.</p>@endsection
@section('actions')<a href="{{ route('users.index') }}" class="btn btn-ghost">Kelola pengguna</a>@endsection
@section('content')
<form method="POST" action="{{ route('access.update') }}">
    @csrf @method('PUT')
    <div class="table-wrap">
    <table class="table max-sm:text-xs max-sm:[&_td]:!px-1.5 max-sm:[&_th]:!px-1.5 max-sm:[&_th]:!tracking-normal max-sm:[&_th]:!text-[10px]">
        <thead><tr><th>Fitur</th><th class="!text-center">Owner</th>@foreach (config('access.roles') as $label)<th class="!text-center">{{ $label }}</th>@endforeach</tr></thead>
        @foreach (config('access.groups') as $group => $permissions)
            <tbody>
                <tr><th colspan="{{ 2 + count(config('access.roles')) }}" class="bg-slate-100 px-3 py-2 text-left font-serif text-base font-medium text-ink">{{ $group }}</th></tr>
                @foreach ($permissions as $key => $p)
                    <tr>
                        <td class="sm:min-w-52">{{ $p['label'] }}</td>
                        <td class="text-center"><input type="checkbox" checked disabled aria-label="Owner: {{ $p['label'] }}" class="size-4"></td>
                        @foreach (config('access.roles') as $role => $label)
                            <td class="text-center"><input type="checkbox" name="access[{{ $role }}][]" value="{{ $key }}" aria-label="{{ $label }}: {{ $p['label'] }}" class="size-4" @checked(isset($granted[$role][$key]))></td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        @endforeach
    </table>
    </div>
    <p class="hint mt-3">Izin yang saling bergantung ikut tercentang otomatis saat disimpan. Perubahan berlaku pada klik berikutnya.</p>
    <button class="btn btn-primary mt-4">Simpan Hak Akses</button>
</form>
@endsection
