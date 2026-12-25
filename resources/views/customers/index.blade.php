@extends('layouts.app')
@section('title', 'Customer')
@section('header', 'Master Customer')
@section('actions')
    <a href="{{ route('customers.create') }}" class="bg-slate-900 text-white px-3 py-2 rounded text-sm">+ Customer</a>
@endsection
@section('content')
<form class="mb-4"><input name="q" value="{{ request('q') }}" placeholder="Cari nama / kode" class="border rounded px-3 py-2 w-72"></form>
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">Kode</th><th class="p-2">Nama</th><th class="p-2">PIC</th><th class="p-2">TOP</th><th class="p-2">PKP</th><th class="p-2"></th></tr></thead>
    <tbody>
    @forelse ($customers as $c)
        <tr class="border-t">
            <td class="p-2">{{ $c->code }}</td><td class="p-2">{{ $c->name }}</td><td class="p-2">{{ $c->pic_name }}</td>
            <td class="p-2">{{ $c->top_days }} hari</td><td class="p-2">{{ $c->is_pkp ? 'Ya' : 'Tidak' }}</td>
            <td class="p-2 text-right whitespace-nowrap">
                <a href="{{ route('customers.edit', $c) }}" class="text-sky-700">Ubah</a>
                <form method="POST" action="{{ route('customers.destroy', $c) }}" class="inline" onsubmit="return confirm('Hapus customer?')">@csrf @method('DELETE')
                    <button class="text-rose-700 ml-2">Hapus</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="p-4 text-center text-slate-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="mt-4">{{ $customers->links() }}</div>
@endsection
