@extends('layouts.app')
@section('title', 'Pengguna')
@section('header', 'Pengguna')
@section('actions')
    <a href="{{ route('users.create') }}" class="btn btn-primary">+ Pengguna</a>
    <a href="{{ route('access.edit') }}" class="btn btn-ghost">Atur hak akses</a>
@endsection
@section('content')
<x-search placeholder="Cari nama atau email" />
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Sales ID</th><th>Telepon</th><th><span class="sr-only">Aksi</span></th></tr></thead>
    <tbody>
    @forelse ($users as $u)
        <tr>
            <td class="font-medium">{{ $u->name }} @unless ($u->is_active)<span class="badge bg-rose-100 text-rose-800">Nonaktif</span>@endunless</td><td>{{ $u->email }}</td>
            <td>{{ $u->roles->map(fn ($r) => ucfirst($r->name))->implode(', ') ?: '—' }}</td>
            <td>{{ $u->sales_code ?: '—' }}</td><td>{{ $u->phone ?: '—' }}</td>
            <td class="whitespace-nowrap text-right">
                <a href="{{ route('users.edit', $u) }}" class="link">Ubah</a>
                @unless ($u->is(auth()->user()))
                    <form method="POST" action="{{ route('users.destroy', $u) }}" class="inline" data-delete>@csrf @method('DELETE')
                        <button class="ml-3 font-medium text-rose-700 hover:underline">Hapus</button></form>
                @endunless
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty">Tidak ada pengguna yang cocok.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
