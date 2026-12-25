@extends('layouts.app')
@section('title', 'Produk')
@section('header', 'Master Produk Packaging')
@can('products.manage')
    @section('actions')
        <a href="{{ route('products.create') }}" class="btn btn-primary">+ Produk</a>
    @endsection
@endcan
@section('content')
@php $manage = auth()->user()->can('products.manage'); @endphp
<x-search placeholder="Cari nama atau SKU" />
<div class="table-wrap">
<table class="table">
    <thead><tr><th>SKU</th><th>Nama</th><th>Asal</th><th>Satuan</th><th class="!text-right">MOQ</th>
        @if ($manage)<th class="!text-right">HPP Terakhir</th><th><span class="sr-only">Aksi</span></th>@endif</tr></thead>
    <tbody>
    @forelse ($products as $p)
        <tr>
            <td class="whitespace-nowrap">{{ $p->sku }}</td><td class="font-medium"><div class="flex min-w-40 items-center gap-3">
                @if ($p->imageUrl())<img src="{{ $p->imageUrl() }}" alt="" loading="lazy" class="size-10 rounded border border-slate-200 object-contain">
                @else<span class="size-10 shrink-0 rounded border border-dashed border-slate-300"></span>@endif
                {{ $p->name }}</div></td><td>{{ $p->origin_type === 'IMPORT' ? 'Impor' : 'Lokal' }}</td>
            <td>{{ $p->unit }}</td><td class="num">{{ number_format($p->moq, 0, ',', '.') }}</td>
            @if ($manage)
                <td class="num">{{ rp($p->last_hpp) }}</td>
                <td class="whitespace-nowrap text-right">
                    <a href="{{ route('products.edit', $p) }}" class="link">Ubah</a>
                    <form method="POST" action="{{ route('products.destroy', $p) }}" class="inline" data-delete>@csrf @method('DELETE')
                        <button class="ml-3 font-medium text-rose-700 hover:underline">Hapus</button></form>
                </td>
            @endif
        </tr>
    @empty
        <tr><td colspan="7" class="empty">{{ request('q') ? 'Tidak ada produk yang cocok.' : 'Belum ada produk.' }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
