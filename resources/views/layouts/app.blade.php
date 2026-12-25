<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Raypack ERP') · Raypack ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        table thead th { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #64748b; background: #f8fafc; font-weight: 600; }
        tbody tr:hover { background: #f8fafc; }
        input, select, textarea { border-color: #cbd5e1; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245, 158, 11, .25); }
        .btn { display: inline-flex; align-items: center; gap: .4rem; padding: .5rem .9rem; border-radius: .5rem; font-size: .875rem; font-weight: 500; transition: background .15s; }
        .btn-primary { background: #0f172a; color: #fff; } .btn-primary:hover { background: #1e293b; }
        .btn-amber { background: #f59e0b; color: #0f172a; } .btn-amber:hover { background: #d97706; color: #fff; }
        .btn-success { background: #059669; color: #fff; } .btn-success:hover { background: #047857; }
        .btn-info { background: #0284c7; color: #fff; } .btn-info:hover { background: #0369a1; }
        .btn-danger { background: #e11d48; color: #fff; } .btn-danger:hover { background: #be123c; }
        .btn-ghost { border: 1px solid #cbd5e1; color: #334155; background: #fff; } .btn-ghost:hover { background: #f1f5f9; }
        .badge { display: inline-block; padding: .15rem .55rem; border-radius: 999px; font-size: 11px; font-weight: 600; }
    </style>
</head>
@php
    $menu = [
        ['title' => 'Utama', 'items' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'match' => 'dashboard', 'roles' => null],
        ]],
        ['title' => 'Master Data', 'items' => [
            ['label' => 'Customer', 'route' => 'customers.index', 'match' => 'customers.*', 'roles' => ['owner', 'sales']],
            ['label' => 'Supplier', 'route' => 'suppliers.index', 'match' => 'suppliers.*', 'roles' => ['owner', 'purchasing']],
            ['label' => 'Produk', 'route' => 'products.index', 'match' => 'products.*', 'roles' => null],
        ]],
        ['title' => 'Penjualan', 'items' => [
            ['label' => 'Quotation', 'route' => 'quotations.index', 'match' => 'quotations.*', 'roles' => ['owner', 'sales']],
            ['label' => 'PO Customer', 'route' => 'po-customers.index', 'match' => 'po-customers.*', 'roles' => null],
            ['label' => 'Surat Jalan', 'route' => 'delivery-orders.index', 'match' => 'delivery-orders.*', 'roles' => ['owner', 'sales', 'finance']],
            ['label' => 'Invoice', 'route' => 'invoices.index', 'match' => 'invoices.*', 'roles' => ['owner', 'sales', 'finance']],
        ]],
        ['title' => 'Pembelian', 'items' => [
            ['label' => 'PO Supplier', 'route' => 'po-suppliers.index', 'match' => 'po-suppliers.*', 'roles' => ['owner', 'purchasing', 'finance']],
        ]],
        ['title' => 'Keuangan', 'items' => [
            ['label' => 'Laporan', 'route' => 'reports.profit', 'match' => 'reports.*', 'roles' => ['owner', 'finance']],
            ['label' => 'Pengaturan', 'route' => 'settings.edit', 'match' => 'settings.*', 'roles' => ['owner']],
        ]],
    ];
    $user = auth()->user();
@endphp
<body class="bg-slate-100 text-slate-800 antialiased" x-data="{ navOpen: false }">
<div class="flex min-h-screen">
    {{-- Overlay untuk sidebar di layar kecil --}}
    <div x-show="navOpen" x-cloak x-transition.opacity @click="navOpen = false" class="fixed inset-0 bg-slate-900/50 z-30 md:hidden"></div>

    <aside :class="navOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed md:sticky top-0 left-0 z-40 h-screen w-64 shrink-0 bg-slate-900 text-slate-300 flex flex-col transition-transform duration-200 md:translate-x-0">
        <div class="px-5 py-5 border-b border-slate-800">
            <a href="{{ route('dashboard') }}" class="block">
                <span class="text-lg font-bold text-white">Raypack <span class="text-amber-400">ERP</span></span>
                <span class="block text-xs text-slate-500">Packaging · Penjualan & Keuangan</span>
            </a>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5 text-sm">
            @foreach ($menu as $group)
                @php $visible = collect($group['items'])->filter(fn ($i) => $i['roles'] === null || $user->hasAnyRole($i['roles'])); @endphp
                @if ($visible->isNotEmpty())
                    <div>
                        <p class="px-3 mb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $group['title'] }}</p>
                        @foreach ($visible as $item)
                            @php $active = request()->routeIs($item['match']); @endphp
                            <a href="{{ route($item['route']) }}" @click="navOpen = false"
                               class="flex items-center px-3 py-2 rounded-lg mb-0.5 transition {{ $active ? 'bg-slate-800 text-white font-medium border-l-4 border-amber-400' : 'hover:bg-slate-800 hover:text-white border-l-4 border-transparent' }}">
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-slate-800 p-4">
            <p class="text-sm font-medium text-white truncate">{{ $user->name }}</p>
            <p class="text-xs text-slate-500 truncate">{{ $user->getRoleNames()->implode(', ') }}</p>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button class="w-full btn btn-ghost !bg-transparent !text-slate-300 !border-slate-700 hover:!bg-slate-800 justify-center">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col">
        {{-- Hanya tombol menu untuk layar kecil; tidak ada top bar navigasi --}}
        <div class="md:hidden flex items-center gap-3 bg-white border-b px-4 py-3">
            <button @click="navOpen = true" class="btn btn-ghost">☰ Menu</button>
            <span class="font-semibold">Raypack ERP</span>
        </div>

        <main class="w-full max-w-7xl mx-auto p-4 md:p-8">
            <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
                <div>
                    @hasSection('breadcrumb')<p class="text-xs uppercase tracking-wider text-slate-500 mb-1">@yield('breadcrumb')</p>@endif
                    <h1 class="text-2xl font-bold text-slate-900">@yield('header', 'Raypack ERP')</h1>
                </div>
                <div class="flex flex-wrap gap-2">@yield('actions')</div>
            </div>

            @if (session('ok'))
                <div class="mb-4 flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3">✓ <span>{{ session('ok') }}</span></div>
            @endif
            @if (session('error'))
                <div class="mb-4 flex items-start gap-2 rounded-lg border border-rose-200 bg-rose-50 text-rose-800 px-4 py-3">⚠ <span>{{ session('error') }}</span></div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 text-rose-800 px-4 py-3">
                    <p class="font-medium mb-1">Periksa kembali isian Anda:</p>
                    <ul class="list-disc ml-5 text-sm">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 md:p-6 overflow-x-auto">
                @yield('content')
            </div>
        </main>
    </div>
</div>
</body>
</html>
