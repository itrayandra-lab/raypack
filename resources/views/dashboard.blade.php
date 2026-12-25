@extends('layouts.app')
@section('title', 'Dashboard')
@section('header', 'Selamat datang, '.auth()->user()->name)
@section('breadcrumb', now()->translatedFormat('l, d F Y'))
@section('content')
@php
    $cards = [
        ['Quotation menunggu', $quotationsPending, route('quotations.index', ['status' => 'SENT']), 'border-sky-500', null],
        ['PO Customer aktif', $poOpen, route('po-customers.index'), 'border-amber-500', null],
        ['PO Supplier dipesan', $poSupplierOrdered, route('po-suppliers.index'), 'border-violet-500', null],
        ['Invoice belum lunas', $invoicesUnpaid, route('invoices.index'), 'border-emerald-500', null],
        ['Invoice jatuh tempo', $invoicesOverdue, route('invoices.index'), 'border-rose-500', $invoicesOverdue > 0],
    ];
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
    @foreach ($cards as [$label, $value, $href, $border, $alert])
        <a href="{{ $href }}" class="block rounded-xl border border-slate-200 border-t-4 {{ $border }} bg-white p-4 hover:shadow-md transition">
            <p class="text-sm text-slate-500">{{ $label }}</p>
            <p class="mt-1 text-3xl font-bold {{ $alert ? 'text-rose-600' : 'text-slate-900' }}">{{ $value }}</p>
        </a>
    @endforeach
</div>

<div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2">
        <h2 class="font-semibold text-slate-900 mb-3">Aksi cepat</h2>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
            @role('owner|sales')
                <a href="{{ route('quotations.create') }}" class="rounded-lg border p-4 hover:border-amber-400 hover:bg-amber-50 transition"><p class="font-medium">+ Quotation baru</p><p class="text-xs text-slate-500">Buat penawaran harga</p></a>
                <a href="{{ route('customers.create') }}" class="rounded-lg border p-4 hover:border-amber-400 hover:bg-amber-50 transition"><p class="font-medium">+ Customer baru</p><p class="text-xs text-slate-500">Tambah data customer</p></a>
            @endrole
            @role('owner|purchasing')
                <a href="{{ route('po-suppliers.create') }}" class="rounded-lg border p-4 hover:border-amber-400 hover:bg-amber-50 transition"><p class="font-medium">+ PO Supplier</p><p class="text-xs text-slate-500">Pesan barang ke supplier</p></a>
                <a href="{{ route('products.create') }}" class="rounded-lg border p-4 hover:border-amber-400 hover:bg-amber-50 transition"><p class="font-medium">+ Produk baru</p><p class="text-xs text-slate-500">Tambah master produk</p></a>
            @endrole
            @role('owner|finance')
                <a href="{{ route('reports.profit') }}" class="rounded-lg border p-4 hover:border-amber-400 hover:bg-amber-50 transition"><p class="font-medium">Laporan keuntungan</p><p class="text-xs text-slate-500">Omzet, HPP, JIS, laba</p></a>
            @endrole
            <a href="{{ route('po-customers.index') }}" class="rounded-lg border p-4 hover:border-amber-400 hover:bg-amber-50 transition"><p class="font-medium">Daftar PO Customer</p><p class="text-xs text-slate-500">Pantau progres pengiriman</p></a>
        </div>
    </div>

    <div>
        <h2 class="font-semibold text-slate-900 mb-3">Alur dokumen</h2>
        <ol class="space-y-2 text-sm">
            @foreach (['Quotation', 'PO Customer', 'PO Supplier', 'Surat Jalan', 'Invoice'] as $i => $step)
                <li class="flex items-center gap-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-900 text-white text-xs font-semibold">{{ $i + 1 }}</span>
                    <span class="font-medium">{{ $step }}</span>
                </li>
            @endforeach
        </ol>
        <p class="mt-3 text-xs text-slate-500">Quotation yang sudah disetujui bisa langsung dikonversi menjadi PO Customer.</p>
    </div>
</div>
@endsection
