@extends('layouts.app')
@section('title', 'Supplier')
@section('header', 'Master Supplier')
@section('actions')
    <a href="{{ route('suppliers.create') }}" class="bg-slate-900 text-white px-3 py-2 rounded text-sm">+ Supplier</a>
@endsection
@section('content')
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">Kode</th><th class="p-2">Nama</th><th class="p-2">Kategori</th><th class="p-2">Negara</th><th class="p-2">Mata Uang</th><th class="p-2">Kurs</th><th class="p-2"></th></tr></thead>
    <tbody>
    @forelse ($suppliers as $s)
        <tr class="border-t">
            <td class="p-2">{{ $s->code }}</td><td class="p-2">{{ $s->name }}</td><td class="p-2">{{ $s->origin_type }}</td>
            <td class="p-2">{{ $s->country }}</td><td class="p-2">{{ $s->currency }}</td><td class="p-2">{{ number_format($s->exchange_rate, 2, ',', '.') }}</td>
            <td class="p-2 text-right whitespace-nowrap">
                <a href="{{ route('suppliers.edit', $s) }}" class="text-sky-700">Ubah</a>
                <form method="POST" action="{{ route('suppliers.destroy', $s) }}" class="inline" onsubmit="return confirm('Hapus supplier?')">@csrf @method('DELETE')
                    <button class="text-rose-700 ml-2">Hapus</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="p-4 text-center text-slate-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="mt-4">{{ $suppliers->links() }}</div>
@endsection
