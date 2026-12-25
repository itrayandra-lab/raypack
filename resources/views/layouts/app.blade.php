<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/images/favicon.png">
    <meta name="theme-color" content="#0a1426">
    <title>@yield('title', 'Raypack ERP') · Raypack ERP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $menu = [
        ['title' => 'Utama', 'items' => [
            ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'dashboard', 'match' => 'dashboard', 'can' => null],
        ]],
        ['title' => 'Master Data', 'items' => [
            ['label' => 'Customer', 'icon' => 'users', 'route' => 'customers.index', 'match' => 'customers.*', 'can' => 'customers.manage'],
            ['label' => 'Supplier', 'icon' => 'truck', 'route' => 'suppliers.index', 'match' => 'suppliers.*', 'can' => 'suppliers.manage'],
            ['label' => 'Produk', 'icon' => 'box', 'route' => 'products.index', 'match' => 'products.*', 'can' => null],
            ['label' => 'Stok', 'icon' => 'stack', 'route' => 'stock.index', 'match' => 'stock.*', 'can' => null],
        ]],
        ['title' => 'Penjualan', 'items' => [
            ['label' => 'Quotation', 'icon' => 'quote', 'route' => 'quotations.index', 'match' => 'quotations.*', 'can' => 'quotations.manage'],
            ['label' => 'PO Customer', 'icon' => 'clipboard', 'route' => 'po-customers.index', 'match' => 'po-customers.*', 'can' => null],
            ['label' => 'Surat Jalan', 'icon' => 'send', 'route' => 'delivery-orders.index', 'match' => 'delivery-orders.*', 'can' => 'delivery.view'],
            ['label' => 'Invoice', 'icon' => 'receipt', 'route' => 'invoices.index', 'match' => 'invoices.*', 'can' => 'invoices.view'],
        ]],
        ['title' => 'Pembelian', 'items' => [
            ['label' => 'PO Supplier', 'icon' => 'cart', 'route' => 'po-suppliers.index', 'match' => 'po-suppliers.*', 'can' => 'po-suppliers.view'],
        ]],
        ['title' => 'Keuangan', 'items' => [
            ['label' => 'Laporan', 'icon' => 'chart', 'route' => 'reports.profit', 'match' => 'reports.*', 'can' => 'reports.view'],
            ['label' => 'Pengguna', 'icon' => 'badge', 'route' => 'users.index', 'match' => 'users.*', 'can' => 'admin'],
            ['label' => 'Hak Akses', 'icon' => 'key', 'route' => 'access.edit', 'match' => 'access.*', 'can' => 'admin'],
            ['label' => 'Aktivitas', 'icon' => 'history', 'route' => 'activity.index', 'match' => 'activity.*', 'can' => 'admin'],
            ['label' => 'Pengaturan', 'icon' => 'sliders', 'route' => 'settings.edit', 'match' => 'settings.*', 'can' => 'admin'],
        ]],
    ];
    $user = auth()->user();
    $section = collect($menu)->first(fn ($g) => collect($g['items'])->contains(fn ($i) => request()->routeIs($i['match'])))['title'] ?? 'Raypack';
    $chrome = \App\Support\PageChrome::for(request()->route()?->getName(), $user);
    $wide = 'relative mx-auto w-full max-w-[92rem]';
@endphp
<body class="canvas min-h-dvh text-slate-800 antialiased" x-data="{ navOpen: false }" @keydown.escape.window="navOpen = false">
<a href="#page" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 btn btn-primary">Lewati ke konten</a>
<div class="flex min-h-dvh">
    <div x-show="navOpen" x-cloak x-transition.opacity @click="navOpen = false" class="fixed inset-0 z-30 bg-midnight/60 backdrop-blur-sm md:hidden"></div>

    <aside :class="navOpen && '!visible !translate-x-0'"
           class="night aside fixed left-0 top-0 z-40 flex h-dvh w-64 shrink-0 flex-col transition-all duration-200 md:sticky max-md:-translate-x-full max-md:invisible">
        <div class="border-b border-white/10 px-5 py-3">
            <a href="{{ route('dashboard') }}" class="block">
                <img src="/images/raypack-logo-white.png" alt="Raypack" class="h-7 w-auto">
                <span class="mt-1.5 block text-[10px] tracking-[0.18em] text-white/55 uppercase">Packaging Intelligence</span>
            </a>
        </div>

        <form action="{{ route('search') }}" method="GET" role="search" class="px-3 pt-3">
            <input type="search" name="q" minlength="2" required value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="Cari dokumen atau nama…" aria-label="Cari dokumen atau nama" class="aside-search">
        </form>

        <nav id="nav" class="min-h-0 flex-1 space-y-2 overflow-y-auto px-3 py-2.5 [scrollbar-width:none]">
            @foreach ($menu as $group)
                @php $visible = collect($group['items'])->filter(fn ($i) => $i['can'] === null || $user->can($i['can'])); @endphp
                @if ($visible->isNotEmpty())
                    <div>
                        <p class="kicker px-3 !text-[9px] !leading-4">{{ $group['title'] }}</p>
                        @foreach ($visible as $item)
                            <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['match'])) aria-current="page" @endif class="nav-link">
                                <x-icon :name="$item['icon']" />{{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="p-2.5">
            <div class="glass-dark p-2.5">
                <div class="flex items-center gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full border border-amber-400/50 bg-terracotta/25 font-serif text-base text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-white">{{ $user->name }}</p>
                        <p class="truncate text-xs text-white/55">{{ $user->getRoleNames()->map(fn ($r) => ucfirst($r))->implode(', ') }}</p>
                    </div>
                </div>
                <div class="mt-2 flex gap-2">
                    <a href="{{ route('password.edit') }}" class="btn btn-ghost flex-1 !px-2 !py-1.5 !text-xs"><x-icon name="key" class="!size-3.5" />Password</a>
                    <form method="POST" action="{{ route('logout') }}" class="flex-1" data-native>
                        @csrf
                        <button class="btn btn-ghost w-full !px-2 !py-1.5 !text-xs"><x-icon name="logout" class="!size-3.5" />Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <div class="sticky top-0 z-20 flex items-center gap-3 border-b border-white/10 bg-midnight/90 px-4 py-2.5 text-white backdrop-blur-xl md:hidden">
            <button type="button" @click="navOpen = true" :aria-expanded="navOpen" aria-label="Buka menu" class="rounded-[10px] border border-white/20 bg-white/5 p-2"><x-icon name="menu" /></button>
            <img src="/images/raypack-logo-white.png" alt="Raypack" class="h-5 w-auto">
        </div>

        <main id="page" tabindex="-1" class="flex flex-1 flex-col outline-none">
            <header class="hero">
                @if ($chrome['art'])
                    <img src="/images/photo/{{ $chrome['art'] }}.webp" alt="" aria-hidden="true" class="hero-photo">
                    <span class="hero-veil" aria-hidden="true"></span>
                @endif
                <div class="{{ $wide }} flex items-center {{ $chrome['art'] ? 'lg:min-h-48' : '' }}">
                    <div class="min-w-0 {{ $chrome['art'] ? 'lg:max-w-[60%]' : '' }}">
                        <p class="kicker mb-2">@hasSection('breadcrumb') @yield('breadcrumb') @else {{ $section }} @endif</p>
                        <div class="flex flex-wrap items-center gap-3">
                            <h1 class="break-words text-white">@yield('header', 'Raypack ERP')</h1>
                            @yield('badge')
                        </div>
                        @hasSection('lead')
                            @yield('lead')
                        @elseif ($chrome['lead'])
                            <p class="mt-2 max-w-2xl text-sm leading-6 text-white/65">{{ $chrome['lead'] }}</p>
                        @endif
                        @hasSection('actions')<div class="mt-5 flex flex-wrap items-center gap-2">@yield('actions')</div>@endif
                    </div>
                </div>
                @if ($chrome['stats'])
                    <div class="{{ $wide }} mt-5 grid grid-cols-2 gap-3 {{ count($chrome['stats']) === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-4' }}">
                        @foreach ($chrome['stats'] as [$label, $value, $href, $alert])
                            <{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif class="glass-dark stat {{ $href ? 'transition hover:-translate-y-0.5 hover:border-amber-400/60' : '' }}">
                                <span class="text-xs text-white/60">{{ $label }}</span>
                                <span class="mt-1 block truncate font-serif text-xl tabular-nums md:text-3xl {{ $alert ? 'text-rose-300' : 'text-white' }}">{{ $value }}</span>
                            </{{ $href ? 'a' : 'div' }}>
                        @endforeach
                    </div>
                @endif
                @yield('hero')
            </header>

            <div class="relative -mt-10 w-full px-3 pb-10 md:-mt-12 md:px-10">
                <div class="{{ $wide }}">
                    @if ($errors->any())
                        <div role="alert" class="mb-4 rounded-2xl border border-rose-200 bg-rose-50/95 px-4 py-3 text-rose-800 shadow-lg backdrop-blur">
                            <p class="mb-1 font-medium">Periksa kembali isian Anda:</p>
                            <ul class="ml-5 list-disc text-sm">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif

                    @hasSection('bare')
                        @yield('content')
                    @elseif ($chrome['tips'])
                        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_21rem]">
                            <div class="card min-w-0">@yield('content')</div>
                            <aside class="night overflow-hidden rounded-2xl p-5 xl:sticky xl:top-5">
                                <p class="kicker">Panduan singkat</p>
                                <h2 class="mt-1 text-white">Sebelum menyimpan</h2>
                                <ol class="mt-4 space-y-2.5">
                                    @foreach ($chrome['tips'] as $i => $tip)
                                        <li class="glass-dark flex gap-3 p-3 text-[13px] leading-5 text-white/80">
                                            <span class="flex size-6 shrink-0 items-center justify-center rounded-full border border-amber-400/50 bg-terracotta/20 font-serif text-xs text-white">{{ $i + 1 }}</span>{{ $tip }}
                                        </li>
                                    @endforeach
                                </ol>
                                @if ($chrome['art'])<img src="/images/photo/{{ $chrome['art'] }}.webp" alt="" aria-hidden="true" class="mt-4 h-36 w-full rounded-xl object-cover object-right max-xl:hidden">@endif
                            </aside>
                        </div>
                    @else
                        <div class="card">@yield('content')</div>
                    @endif
                </div>
            </div>

            <footer class="paper-foot mt-auto px-4 pb-24 pt-6 md:px-10 md:pb-40">
                <div class="{{ $wide }} flex flex-wrap items-center justify-between gap-2 border-t border-slate-300/70 pt-4 text-xs text-slate-500">
                    <p><span class="font-serif text-sm text-ink">Raypack ERP</span> · Sistem penjualan, pembelian, stok, dan keuangan kemasan.</p>
                    <p>{{ now()->translatedFormat('d F Y') }}</p>
                </div>
            </footer>

            <script type="application/json" id="flash">{!! json_encode(['ok' => session('ok'), 'error' => session('error'), 'invalid' => $errors->any() ? 'Ada isian yang perlu diperbaiki.' : null], JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        </main>
    </div>
</div>
</body>
</html>
