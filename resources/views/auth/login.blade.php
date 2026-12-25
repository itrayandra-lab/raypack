<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/images/favicon.png">
    <meta name="theme-color" content="#0a1426">
    <title>Masuk · Raypack ERP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="night photo flex min-h-dvh items-center p-5 antialiased md:p-10" style="background-image: linear-gradient(90deg, rgb(3 10 22 / 0.92) 20%, rgb(3 10 22 / 0.55)), url('/images/photo/gudang.webp'); background-size: cover; background-position: center;">
<main class="mx-auto grid w-full max-w-6xl items-center gap-10 lg:grid-cols-[1.15fr_1fr]">
    <section>
        <img src="/images/raypack-logo-white.png" alt="Raypack" class="h-9 w-auto">
        <p class="kicker mt-10">Penjualan × Pembelian × Keuangan</p>
        <h1 class="mt-3 text-4xl leading-[1.08] text-white md:text-6xl" style="font-weight:500">Dari penawaran<br>sampai <em class="not-italic text-terracotta">pelunasan</em>,<br>dalam satu sistem.</h1>
        <p class="mt-5 max-w-md text-[15px] leading-7 text-white/70">Quotation, PO, Surat Jalan, invoice bertermin, dan laporan untuk packaging lokal maupun impor.</p>
        <ul class="mt-8 hidden gap-3 sm:grid sm:grid-cols-3">
            @foreach ([['quote', 'Penawaran', 'Foto, spesifikasi, termin'], ['send', 'Pengiriman', 'Koli, komponen, reject'], ['receipt', 'Tagihan', 'DP, pelunasan, laporan']] as [$icon, $title, $text])
                <li class="glass-dark p-4">
                    <span class="flex size-9 items-center justify-center rounded-xl border border-amber-400/40 bg-terracotta/15 text-amber-400"><x-icon :name="$icon" /></span>
                    <p class="mt-3 text-sm font-medium text-white">{{ $title }}</p>
                    <p class="mt-0.5 text-xs text-white/55">{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    <form method="POST" action="{{ route('login') }}" data-native x-data="{ show: false, busy: false }" @submit="busy = true" class="glass-light w-full max-w-md justify-self-center space-y-4 p-7 text-slate-800 md:p-9 lg:justify-self-end" style="background: rgb(247 242 234 / 0.94)">
        @csrf
        <div>
            <p class="kicker">Masuk</p>
            <h2 class="mt-1 !text-2xl text-ink">Selamat datang kembali</h2>
        </div>
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800">{{ $errors->first() }}</div>
        @endif
        <label class="field">Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input">
        </label>
        <label class="field">Password
            <input :type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" class="input">
        </label>
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
            <button type="button" class="link" @click="show = !show" x-text="show ? 'Sembunyikan' : 'Lihat password'">Lihat password</button>
        </div>
        <button class="btn btn-primary w-full !py-3" :disabled="busy"><span x-text="busy ? 'Memproses...' : 'Masuk'">Masuk</span><x-icon name="arrow" class="!size-4" /></button>
        <p class="text-center text-xs text-slate-500">Lupa password? Minta Owner menggantinya lewat menu Pengguna.</p>
    </form>
</main>
</body>
</html>
