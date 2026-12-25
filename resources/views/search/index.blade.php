@extends('layouts.app')
@section('title', 'Cari')
@section('header', 'Pencarian')
@section('lead')<p class="mt-2 text-sm text-white/65">{{ $q === '' ? 'Ketik nomor dokumen, nama customer, supplier, atau produk.' : 'Hasil untuk "'.$q.'"' }}</p>@endsection
@section('content')
<form method="GET" class="mb-5 flex flex-wrap gap-2">
    <input type="search" name="q" value="{{ $q }}" minlength="2" required autofocus placeholder="Minimal 2 huruf" aria-label="Kata kunci" class="input !mt-0 sm:!w-96">
    <button class="btn btn-primary">Cari</button>
</form>
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @foreach ($groups as $label => $rows)
        <section class="rounded-lg border border-slate-200 p-4">
            <h2 class="mb-2 !text-lg">{{ $label }}</h2>
            <ul class="divide-y divide-slate-200/80 text-sm">
                @foreach ($rows as [$title, $sub, $href])
                    <li class="py-2"><a href="{{ $href }}" class="link">{{ $title }}</a><p class="truncate text-xs text-slate-500">{{ $sub }}</p></li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
@if ($q !== '' && $groups->isEmpty())<p class="empty">{{ mb_strlen($q) < 2 ? 'Ketik minimal 2 huruf.' : 'Tidak ada yang cocok.' }}</p>@endif
@endsection
