@extends('layouts.app')
@section('title', 'Supplier')
@section('header', 'Master Supplier')
@section('actions')
    <a href="{{ route('suppliers.create') }}" class="btn btn-primary">+ Supplier</a>
@endsection
@section('content')
<x-search placeholder="Cari nama atau kode" />
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Negara</th><th>Mata Uang</th><th class="!text-right">Kurs</th><th><span class="sr-only">Aksi</span></th></tr></thead>
    <tbody>
    @forelse ($suppliers as $s)
        <tr>
            <td>{{ $s->code }}</td><td class="font-medium">{{ $s->name }}</td><td>{{ $s->origin_type === 'IMPORT' ? 'Impor' : 'Lokal' }}</td>
            <td>{{ $s->country ?: '—' }}</td><td>{{ $s->currency }}</td><td class="num">{{ number_format($s->exchange_rate, 2, ',', '.') }}</td>
            <td class="whitespace-nowrap text-right">
                <a href="{{ route('suppliers.edit', $s) }}" class="link">Ubah</a>
                <form method="POST" action="{{ route('suppliers.destroy', $s) }}" class="inline" data-delete>@csrf @method('DELETE')
                    <button class="ml-3 font-medium text-rose-700 hover:underline">Hapus</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="empty">{{ request('q') ? 'Tidak ada supplier yang cocok.' : 'Belum ada supplier.' }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $suppliers->links() }}</div>
@endsection
