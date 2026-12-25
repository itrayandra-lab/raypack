@extends('layouts.app')
@section('title', 'Customer')
@section('header', 'Master Customer')
@section('actions')
    <a href="{{ route('customers.create') }}" class="btn btn-primary">+ Customer</a>
@endsection
@section('content')
<x-search placeholder="Cari nama atau kode" />
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Kode</th><th>Nama</th><th>PIC</th><th>Telepon</th><th>TOP</th><th>PKP</th><th><span class="sr-only">Aksi</span></th></tr></thead>
    <tbody>
    @forelse ($customers as $c)
        <tr>
            <td>{{ $c->code }}</td><td class="font-medium"><a href="{{ route('customers.show', $c) }}" class="link">{{ $c->name }}</a></td><td>{{ $c->pic_name ?: '—' }}</td><td>{{ $c->phone ?: '—' }}</td>
            <td class="whitespace-nowrap">{{ $c->top_days }} hari</td><td>{{ $c->is_pkp ? 'Ya' : 'Tidak' }}</td>
            <td class="whitespace-nowrap text-right">
                <a href="{{ route('customers.edit', $c) }}" class="link">Ubah</a>
                <form method="POST" action="{{ route('customers.destroy', $c) }}" class="inline" data-delete>@csrf @method('DELETE')
                    <button class="ml-3 font-medium text-rose-700 hover:underline">Hapus</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="empty">{{ request('q') ? 'Tidak ada customer yang cocok.' : 'Belum ada customer.' }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $customers->links() }}</div>
@endsection
