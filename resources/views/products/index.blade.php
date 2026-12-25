@extends('layouts.app')
@section('title', 'Produk')
@section('header', 'Master Produk Packaging')
@section('actions')
    @role('owner|purchasing')<a href="{{ route('products.create') }}" class="bg-slate-900 text-white px-3 py-2 rounded text-sm">+ Produk</a>@endrole
@endsection
@section('content')
<form class="mb-4"><input name="q" value="{{ request('q') }}" placeholder="Cari nama / SKU" class="border rounded px-3 py-2 w-72"></form>
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">SKU</th><th class="p-2">Nama</th><th class="p-2">Asal</th><th class="p-2">Satuan</th><th class="p-2">MOQ</th>
        @role('owner|purchasing')<th class="p-2">HPP Terakhir</th>@endrole<th class="p-2"></th></tr></thead>
    <tbody>
    @forelse ($products as $p)
        <tr class="border-t">
            <td class="p-2">{{ $p->sku }}</td><td class="p-2">{{ $p->name }}</td><td class="p-2">{{ $p->origin_type }}</td>
            <td class="p-2">{{ $p->unit }}</td><td class="p-2">{{ $p->moq }}</td>
            @role('owner|purchasing')<td class="p-2">{{ rp($p->last_hpp) }}</td>@endrole
            <td class="p-2 text-right whitespace-nowrap">
                @role('owner|purchasing')
                    <a href="{{ route('products.edit', $p) }}" class="text-sky-700">Ubah</a>
                    <form method="POST" action="{{ route('products.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus produk?')">@csrf @method('DELETE')
                        <button class="text-rose-700 ml-2">Hapus</button></form>
                @endrole
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="p-4 text-center text-slate-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
