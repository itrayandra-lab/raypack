@extends('layouts.app')
@section('title', 'Dashboard')
@section('breadcrumb', now()->translatedFormat('l, d F Y'))
@section('header', 'Selamat datang, '.auth()->user()->name)
@section('bare', true)
@section('lead')
    <p class="mt-2 text-sm text-white/70">{{ $tasks->isEmpty() ? 'Tidak ada pekerjaan tertunda.' : $tasks->count().' pekerjaan menunggu'.($tasks->where('tone', 'bad')->count() ? ', '.$tasks->where('tone', 'bad')->count().' mendesak' : '').'.' }}</p>
@endsection
@section('actions')
    @can('quotations.manage')
        <a href="{{ route('quotations.create') }}" class="btn btn-primary">+ Quotation</a>
    @endcan
    @can('customers.manage')
        <a href="{{ route('customers.create') }}" class="btn btn-ghost">+ Customer</a>
    @endcan
    @can('po-suppliers.manage')
        <a href="{{ route('po-suppliers.create') }}" class="btn btn-ghost">+ PO Supplier</a>
    @endcan
    @can('products.manage')
        <a href="{{ route('products.create') }}" class="btn btn-ghost">+ Produk</a>
    @endcan
@endsection
@section('hero')
    <div class="relative mx-auto mt-5 grid w-full max-w-[92rem] grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach ($kpis as [$label, $value, $note, $href, $alert])
            <a href="{{ $href }}" class="glass-dark stat transition hover:-translate-y-0.5 hover:border-amber-400/60">
                <span class="text-xs text-white/65">{{ $label }}</span>
                <span class="mt-1 block truncate font-serif text-xl tabular-nums text-white md:text-3xl">{{ $value }}</span>
                <span class="mt-0.5 block truncate text-xs {{ $alert ? 'font-medium text-rose-300' : 'text-white/55' }}">{{ $note }}</span>
            </a>
        @endforeach
    </div>
@endsection
@section('content')
@php $tones = ['bad' => ['bg-rose-600', 'Mendesak'], 'warn' => ['bg-amber-500', 'Perlu dikerjakan'], 'info' => ['bg-sky-500', 'Dipantau']]; @endphp
<div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_23rem]">
    <section class="card min-w-0" x-data="{ filter: '', all: false }">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-ink">Perlu dikerjakan</h2>
            @if ($tasks->pluck('stage')->unique()->count() > 1)
                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Saring tahap">
                    <button type="button" class="chip" :aria-pressed="filter === ''" @click="filter = ''">Semua <b>{{ $tasks->count() }}</b></button>
                    @foreach ($tasks->countBy('stage') as $stage => $n)
                        <button type="button" class="chip" :aria-pressed="filter === '{{ $stage }}'" @click="filter = '{{ $stage }}'">{{ $stage }} <b>{{ $n }}</b></button>
                    @endforeach
                </div>
            @endif
        </div>
        <ul class="divide-y divide-slate-200/80">
            @forelse ($tasks as $i => $t)
                <li class="flex items-center gap-3 py-2.5" x-show="filter === '' ? (all || {{ $i }} < 12) : filter === '{{ $t['stage'] }}'" @if ($i >= 12) x-cloak @endif>
                    <span class="size-2.5 shrink-0 rounded-full {{ $tones[$t['tone']][0] }}" title="{{ $tones[$t['tone']][1] }}"><span class="sr-only">{{ $tones[$t['tone']][1] }}</span></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-900">{{ $t['title'] }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $t['stage'] }} · {{ $t['detail'] }}</p>
                    </div>
                    <a href="{{ $t['href'] }}" class="btn btn-ghost !px-3 !py-1.5 !text-xs">{{ $t['action'] }}</a>
                </li>
            @empty
                <li class="empty">Semua beres. Mulai dari tombol di atas untuk membuat dokumen baru.</li>
            @endforelse
        </ul>
        @if ($tasks->count() > 12)
            <button type="button" class="link mt-3 text-sm" x-show="filter === ''" @click="all = !all" x-text="all ? 'Ringkas' : 'Tampilkan semua ({{ $tasks->count() }})'"></button>
        @endif
    </section>

        <section class="card !min-h-0 min-w-0">
            <h2 class="mb-2 text-ink">Alur berjalan</h2>
            <ul class="divide-y divide-slate-200/80 text-sm">
                @foreach ($pipeline as [$label, $n, $href])
                    <li><a href="{{ $href }}" class="flex items-center justify-between py-2 hover:text-amber-700"><span>{{ $label }}</span><span class="font-serif text-lg tabular-nums {{ $n ? 'text-ink' : 'text-slate-400' }}">{{ $n }}</span></a></li>
                @endforeach
            </ul>
        </section>

        @if ($trend->isNotEmpty())
            @php $max = max(1, $trend->max('value')); $short_rp = fn ($v) => $v >= 1e9 ? number_format($v / 1e9, 1, ',', '.').' M' : ($v >= 1e6 ? number_format($v / 1e6, 1, ',', '.').' jt' : number_format($v, 0, ',', '.')); @endphp
            <section class="card !min-h-0 min-w-0">
                <h2 class="text-ink">Omzet 6 bulan</h2>
                <p class="mb-3 text-xs text-slate-500">Nilai invoice sebelum PPN</p>
                <div class="flex h-44 items-end gap-2 border-b border-slate-300" aria-hidden="true">
                    @foreach ($trend as $m)
                        <div class="flex h-full flex-1 flex-col items-center justify-end" title="{{ $m['name'] }}: {{ rp($m['value']) }}">
                            @if ($m['value'] > 0 && ($loop->last || $m['value'] == $max))<span class="mb-1 text-[10px] font-medium whitespace-nowrap text-slate-600">{{ $short_rp($m['value']) }}</span>@endif
                            <span class="w-full max-w-14 rounded-t bg-amber-600" style="height: {{ $m['value'] > 0 ? max(2, round($m['value'] / $max * 82)) : 0 }}%"></span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-1 flex gap-2 text-center text-[11px] text-slate-500" aria-hidden="true">@foreach ($trend as $m)<span class="flex-1">{{ $m['label'] }}</span>@endforeach</div>
                <table class="sr-only"><caption>Omzet per bulan</caption>@foreach ($trend as $m)<tr><th>{{ $m['name'] }}</th><td>{{ rp($m['value']) }}</td></tr>@endforeach</table>
            </section>
        @endif

        <section class="card !min-h-0 min-w-0 {{ $trend->isEmpty() ? 'xl:col-span-2' : '' }}">
            <h2 class="mb-2 text-ink">Stok kurang</h2>
            <ul class="divide-y divide-slate-200/80 text-sm">
                @forelse ($short as $p)
                    <li class="flex items-center justify-between gap-3 py-2"><a href="{{ route('stock.show', $p['id']) }}" class="link truncate">{{ $p['name'] }}</a><span class="font-medium tabular-nums whitespace-nowrap text-rose-700">{{ number_format($p['available'], 0, ',', '.') }}</span></li>
                @empty
                    <li class="py-2 text-slate-500">Semua produk cukup.</li>
                @endforelse
            </ul>
        </section>
</div>
@endsection
