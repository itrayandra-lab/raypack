<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f766e">
    <meta name="robots" content="noindex, nofollow">
    <title>Inventaris Karyawan</title>
    <style>
        :root {
            --brand: #0f766e;
            --brand-dark: #115e59;
            --brand-soft: #ecfdf5;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #dbe3ea;
            --surface: #ffffff;
            --bg: #f3f6f8;
            --danger: #dc2626;
            --radius: 18px;
            --shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 10px 28px rgba(15, 23, 42, .06);
        }

        * { box-sizing: border-box; }

        html { -webkit-text-size-adjust: 100%; }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 15px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        button, input, select, textarea { font: inherit; }
        button { -webkit-tap-highlight-color: transparent; }
        img { max-width: 100%; }

        .hidden { display: none !important; }

        .hero {
            position: relative;
            overflow: hidden;
            background: linear-gradient(140deg, #0f766e 0%, #0e7490 62%, #155e75 100%);
            color: #fff;
            padding: 24px 16px 28px;
        }

        .hero::before,
        .hero::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, .08);
            pointer-events: none;
        }

        .hero::before { width: 220px; height: 220px; right: -80px; top: -110px; }
        .hero::after { width: 160px; height: 160px; left: -70px; bottom: -90px; }

        .hero-inner { position: relative; z-index: 1; width: 100%; max-width: 760px; margin: 0 auto; }

        .hero h1 { margin: 0; font-size: 25px; line-height: 1.2; letter-spacing: -.02em; font-weight: 800; }
        .hero p { margin: 8px 0 0; max-width: 520px; color: rgba(255, 255, 255, .82); font-size: 13.5px; }

        .hero-steps { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; margin-top: 18px; font-size: 11.5px; color: rgba(255, 255, 255, .9); }
        .hero-steps span { display: inline-flex; align-items: center; gap: 6px; }
        .hero-steps b {
            display: inline-grid;
            place-items: center;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .16);
            font-size: 10px;
        }
        .hero-steps .dot { width: 4px; height: 4px; border-radius: 50%; background: rgba(255, 255, 255, .35); }

        .page { width: 100%; max-width: 760px; margin: 0 auto; padding: 16px 16px 150px; }

        .alert-error {
            margin-bottom: 14px;
            padding: 14px 16px;
            border: 1px solid #fecaca;
            border-radius: 14px;
            background: #fef2f2;
            color: #991b1b;
            font-size: 13.5px;
            box-shadow: 0 6px 18px rgba(220, 38, 38, .06);
        }

        .alert-error ul { margin: 8px 0 0; padding-left: 18px; }
        .alert-error li + li { margin-top: 4px; }

        .card {
            background: var(--surface);
            border: 1px solid #e7edf2;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 20px;
        }

        .step-card + .section-head { margin-top: 26px; }

        .step-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: var(--brand);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .step-label span {
            display: inline-grid;
            place-items: center;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--brand-soft);
            font-size: 11px;
            letter-spacing: 0;
        }

        .step-card h2,
        .section-head h2 { margin: 8px 0 0; font-size: 19px; line-height: 1.3; letter-spacing: -.01em; }

        .hint { margin: 6px 0 0; color: var(--muted); font-size: 12.5px; }

        .employee-select {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            margin-top: 16px;
            padding: 13px;
            border: 1.5px dashed #c9d5df;
            border-radius: 16px;
            background: #f8fafb;
            color: var(--ink);
            text-align: left;
            cursor: pointer;
            transition: border-color .15s, background .15s, box-shadow .15s;
        }

        .employee-select:active { transform: scale(.995); }
        .employee-select.invalid { border-color: var(--danger); background: #fff7f7; }
        .employee-select.has-selection { border-style: solid; border-color: var(--brand); background: var(--brand-soft); }

        .employee-avatar {
            display: grid;
            place-items: center;
            flex: 0 0 44px;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #e2e8f0;
            color: var(--muted);
            font-size: 14px;
            font-weight: 800;
            letter-spacing: .02em;
        }

        .employee-select.has-selection .employee-avatar { color: #fff; }
        .employee-select-text { min-width: 0; flex: 1; }
        .employee-select-text strong { display: block; font-size: 14.5px; line-height: 1.35; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .employee-select-text small { display: block; margin-top: 2px; color: var(--muted); font-size: 12px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .employee-select .chev { flex: 0 0 auto; color: #94a3b8; }

        .field-error { margin-top: 7px; color: var(--danger); font-size: 12px; font-weight: 600; }

        .section-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 12px; padding: 0 4px; }

        .pill {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            height: 28px;
            padding: 0 11px;
            border-radius: 999px;
            background: var(--brand-soft);
            color: var(--brand-dark);
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .items { display: grid; gap: 14px; }

        .item-card {
            background: var(--surface);
            border: 1px solid #e7edf2;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 18px;
        }

        .item-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 14px; border-bottom: 1px solid #eef2f6; }

        .item-heading { display: flex; align-items: center; gap: 9px; min-width: 0; }
        .item-heading h3 { margin: 0; font-size: 15.5px; font-weight: 800; letter-spacing: -.01em; }

        .item-number {
            display: inline-grid;
            place-items: center;
            width: 26px;
            height: 26px;
            border-radius: 9px;
            background: var(--brand-soft);
            color: var(--brand);
            font-size: 12px;
            font-weight: 800;
        }

        .remove-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 7px 9px;
            border: 0;
            border-radius: 9px;
            background: #fef2f2;
            color: #b91c1c;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
        }

        .field { margin-top: 15px; }
        .field label { display: block; margin-bottom: 6px; color: #334155; font-size: 12.5px; font-weight: 700; }
        .req { color: var(--danger); }
        .optional { color: #94a3b8; font-weight: 500; }

        .field input,
        .field select,
        .field textarea {
            width: 100%;
            min-height: 48px;
            padding: 12px 13px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background-color: #f8fafb;
            color: var(--ink);
            font-size: 16px;
            line-height: 1.35;
            outline: none;
            transition: border-color .15s, box-shadow .15s, background-color .15s;
        }

        .field textarea { min-height: 82px; resize: vertical; }

        .field input::placeholder,
        .field textarea::placeholder { color: #94a3b8; }

        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            border-color: var(--brand);
            background-color: #fff;
            box-shadow: 0 0 0 4px rgba(15, 118, 110, .1);
        }

        .field input.invalid,
        .field select.invalid,
        .field textarea.invalid {
            border-color: var(--danger);
            background-color: #fff7f7;
            box-shadow: 0 0 0 4px rgba(220, 38, 38, .06);
        }

        .field select {
            appearance: none;
            -webkit-appearance: none;
            padding-right: 42px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 13px center;
        }

        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .grid-2 .field { margin-top: 15px; }

        .photo-upload {
            position: relative;
            display: block;
            overflow: hidden;
            padding: 18px;
            border: 1.5px dashed #c9d5df;
            border-radius: 14px;
            background: #f8fafb;
            text-align: center;
            cursor: pointer;
            transition: border-color .15s, background .15s;
        }

        .photo-upload:active { background-color: #f1f5f9; }
        .photo-upload.is-loading { opacity: .7; pointer-events: none; }
        .photo-upload.has-photo { padding: 0; border-style: solid; border-color: var(--line); background-color: #fff; }
        .photo-upload.invalid { border-color: var(--danger); background-color: #fff7f7; }

        .photo-placeholder { display: block; color: var(--muted); }
        .photo-placeholder svg { display: block; margin: 0 auto 8px; color: var(--brand); }
        .photo-placeholder strong { display: block; color: #334155; font-size: 13.5px; }
        .photo-placeholder small { display: block; margin-top: 3px; font-size: 11.5px; }

        .photo-preview { position: relative; display: block; }
        .photo-preview img { display: block; width: 100%; max-height: 230px; object-fit: cover; }
        .photo-change {
            position: absolute;
            right: 9px;
            bottom: 9px;
            padding: 6px 10px;
            border-radius: 8px;
            background: rgba(15, 23, 42, .76);
            color: #fff;
            font-size: 11.5px;
            font-weight: 600;
        }

        .photo-status { margin-top: 7px; color: #0f766e; font-size: 11.5px; font-weight: 600; }
        .btn-remove-photo { margin-top: 8px; padding: 0; border: 0; background: none; color: var(--danger); font-size: 12px; font-weight: 700; cursor: pointer; }

        .add-item {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 54px;
            margin-top: 14px;
            border: 1.5px dashed var(--brand);
            border-radius: 14px;
            background: var(--brand-soft);
            color: var(--brand-dark);
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
        }

        .add-item:active { background: #d1fae5; }

        .tips {
            margin-top: 22px;
            padding: 16px;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            background: rgba(255, 255, 255, .65);
            color: #475569;
            font-size: 12.5px;
        }

        .tips strong { display: block; margin-bottom: 6px; color: #334155; font-size: 12.5px; }
        .tips ul { margin: 0; padding-left: 17px; }
        .tips li + li { margin-top: 4px; }

        .submit-bar {
            position: fixed;
            left: 50%;
            bottom: 0;
            z-index: 60;
            width: 100%;
            max-width: 760px;
            padding: 11px 16px calc(11px + env(safe-area-inset-bottom));
            border-top: 1px solid #e2e8f0;
            background: rgba(255, 255, 255, .97);
            box-shadow: 0 -8px 30px rgba(15, 23, 42, .08);
            transform: translateX(-50%);
        }

        .submit-bar-inner { display: flex; align-items: center; gap: 12px; }
        .submit-summary { flex: 1; min-width: 0; }
        .submit-summary span { display: block; font-size: 13.5px; font-weight: 800; }
        .submit-summary small { display: block; max-width: 200px; overflow: hidden; color: var(--muted); font-size: 11.5px; text-overflow: ellipsis; white-space: nowrap; }

        .btn-primary,
        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 50px;
            padding: 0 20px;
            border-radius: 13px;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            transition: transform .12s, opacity .15s;
        }

        .btn-primary {
            flex: 0 0 auto;
            min-width: 148px;
            border: 0;
            background: linear-gradient(135deg, var(--brand) 0%, #0e7490 100%);
            color: #fff;
            box-shadow: 0 8px 20px rgba(15, 118, 110, .24);
        }

        .btn-primary:active { transform: translateY(1px); }
        .btn-primary:disabled { opacity: .65; cursor: wait; }

        .btn-secondary {
            width: 100%;
            border: 1px solid var(--line);
            background: #fff;
            color: #334155;
        }

        .sheet-backdrop {
            position: fixed;
            inset: 0;
            z-index: 100;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            background: rgba(15, 23, 42, .55);
            opacity: 0;
            visibility: hidden;
            transition: opacity .2s, visibility .2s;
        }

        .sheet-backdrop.open { opacity: 1; visibility: visible; }

        .sheet-panel {
            display: flex;
            flex-direction: column;
            width: 100%;
            max-width: 760px;
            max-height: 88vh;
            max-height: 88dvh;
            padding: 0 16px env(safe-area-inset-bottom);
            border-radius: 22px 22px 0 0;
            background: #fff;
            box-shadow: 0 -20px 60px rgba(15, 23, 42, .2);
            transform: translateY(100%);
            transition: transform .25s ease;
        }

        .sheet-backdrop.open .sheet-panel { transform: translateY(0); }

        .sheet-handle { flex: 0 0 auto; width: 42px; height: 4px; margin: 9px auto 2px; border-radius: 999px; background: #e2e8f0; }
        .sheet-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 14px 0 12px; }
        .sheet-head h3 { margin: 0; font-size: 17px; letter-spacing: -.01em; }
        .sheet-head p { margin: 3px 0 0; color: var(--muted); font-size: 12px; }

        .icon-btn {
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            border: 0;
            border-radius: 10px;
            background: #f1f5f9;
            color: #475569;
            cursor: pointer;
        }

        .search-field { position: relative; flex: 0 0 auto; }
        .search-field svg { position: absolute; left: 13px; top: 50%; color: #94a3b8; transform: translateY(-50%); pointer-events: none; }
        .search-field input {
            width: 100%;
            min-height: 48px;
            padding: 12px 14px 12px 42px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #f8fafb;
            color: var(--ink);
            font-size: 16px;
            outline: none;
        }
        .search-field input:focus { border-color: var(--brand); background: #fff; box-shadow: 0 0 0 4px rgba(15, 118, 110, .1); }

        .employee-list { flex: 1 1 auto; overflow-y: auto; overscroll-behavior: contain; margin-top: 10px; padding-bottom: 10px; }
        .employee-row {
            display: flex;
            align-items: center;
            gap: 11px;
            width: 100%;
            padding: 11px 8px;
            border: 0;
            border-radius: 12px;
            background: transparent;
            color: var(--ink);
            text-align: left;
            cursor: pointer;
        }
        .employee-row + .employee-row { border-top: 1px solid #f1f5f9; }
        .employee-row:active { background: #f8fafb; }
        .employee-row.is-selected { background: var(--brand-soft); }

        .employee-row .avatar {
            display: grid;
            place-items: center;
            flex: 0 0 40px;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #0f766e;
            color: #fff;
            font-size: 12.5px;
            font-weight: 800;
        }

        .employee-row-text { min-width: 0; flex: 1; }
        .employee-row-text strong { display: block; overflow: hidden; font-size: 14px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
        .employee-row-text small { display: block; overflow: hidden; color: var(--muted); font-size: 11.5px; text-overflow: ellipsis; white-space: nowrap; }
        .employee-row .row-check { flex: 0 0 auto; color: var(--brand); }

        .empty-state { padding: 28px 16px 36px; color: var(--muted); font-size: 13px; text-align: center; }

        .overlay {
            position: fixed;
            inset: 0;
            z-index: 200;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: rgba(15, 23, 42, .62);
            backdrop-filter: blur(2px);
        }

        .overlay-card {
            width: 100%;
            max-width: 320px;
            padding: 26px 22px 22px;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 24px 70px rgba(15, 23, 42, .3);
            text-align: center;
        }

        .overlay-card strong { display: block; font-size: 15px; }
        .overlay-card small { display: block; margin-top: 4px; color: var(--muted); font-size: 11.5px; }

        .spinner {
            width: 30px;
            height: 30px;
            margin: 0 auto 14px;
            border: 3px solid #d1fae5;
            border-top-color: var(--brand);
            border-radius: 50%;
            animation: spin .75s linear infinite;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .progress { height: 8px; margin: 14px 0 0; overflow: hidden; border-radius: 999px; background: #e2e8f0; }
        .progress span { display: block; width: 0; height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--brand), #14b8a6); transition: width .2s; }

        .success-view { padding: 10px 0 30px; }
        .success-card {
            padding: 30px 22px;
            border: 1px solid #d1fae5;
            border-radius: 22px;
            background: #fff;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .success-icon {
            display: grid;
            place-items: center;
            width: 72px;
            height: 72px;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: var(--brand-soft);
            color: var(--brand);
        }

        .success-card h2 { margin: 0; font-size: 21px; line-height: 1.3; letter-spacing: -.01em; }
        .success-card p { margin: 8px auto 0; max-width: 320px; color: var(--muted); font-size: 13.5px; }

        .success-summary {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin: 16px 0 22px;
            padding: 9px 14px;
            border-radius: 999px;
            background: var(--brand-soft);
            color: var(--brand-dark);
            font-size: 12.5px;
            font-weight: 800;
        }

        .success-card .btn-primary { width: 100%; }
        .success-card .btn-secondary { margin-top: 10px; }

        .no-scroll { overflow: hidden; }

        @media (min-width: 768px) {
            body { padding-top: 24px; }
            .hero { max-width: 760px; margin: 0 auto; border-radius: 26px; padding: 28px 26px 30px; }
            .hero h1 { font-size: 30px; }
            .page { padding-top: 20px; }
            .sheet-backdrop { align-items: center; padding: 24px; }
            .sheet-panel { max-height: 80vh; border-radius: 22px; padding: 0 20px 12px; }
            .sheet-backdrop.open .sheet-panel { transform: translateY(0); }
            .submit-bar { border-radius: 20px 20px 0 0; }
        }

        @media (max-width: 359px) {
            .grid-2 { grid-template-columns: 1fr; }
            .btn-primary { min-width: 128px; padding: 0 14px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition: none !important; animation-duration: .01ms !important; }
        }
    </style>
</head>
<body>

<header class="hero">
    <div class="hero-inner">
        <h1>Inventaris Karyawan</h1>
        <p>Isi data barang inventaris yang Anda gunakan. Bisa untuk beberapa barang sekaligus dalam satu pengiriman.</p>
        <div class="hero-steps">
            <span><b>1</b> Pilih nama</span>
            <span class="dot"></span>
            <span><b>2</b> Isi barang</span>
            <span class="dot"></span>
            <span><b>3</b> Kirim</span>
        </div>
    </div>
</header>

<main class="page">
    <form id="inventoryForm" method="POST" action="{{ route('public.employee-inventory.store') }}">
    @csrf
    <div id="formAlert" class="alert-error hidden" role="alert"></div>

    <div id="formWrap">
        <section class="card step-card">
            <div class="step-label"><span>1</span> Data Karyawan</div>
            <h2>Pilih nama Anda</h2>
            <p class="hint">Nama harus sesuai dengan data karyawan perusahaan.</p>

            <button type="button" id="employeePickerBtn" class="employee-select" aria-haspopup="dialog">
                <span class="employee-avatar" id="employeeAvatar">?</span>
                <span class="employee-select-text">
                    <strong id="employeeNameLabel">Cari dan pilih nama</strong>
                    <small id="employeeMetaLabel">Ketik nama atau NIK Anda</small>
                </span>
                <svg class="chev" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div id="employeeError" class="field-error hidden">Silakan pilih nama Anda terlebih dahulu.</div>
        </section>

        <section id="itemsSection" style="margin-top: 26px;">
            <div class="section-head">
                <div>
                    <div class="step-label"><span>2</span> Data Barang</div>
                    <h2>Barang inventaris Anda</h2>
                </div>
                <span class="pill" id="itemCountBadge">1 barang</span>
            </div>
            <p class="hint" style="margin: -4px 4px 14px;">Tambahkan semua barang yang Anda pegang. Foto membantu proses verifikasi.</p>

            <div id="itemsContainer" class="items"></div>

            <button type="button" id="addItemBtn" class="add-item">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                Tambah Barang Lain
            </button>
        </section>

        <div class="tips">
            <strong>Tips pengisian</strong>
            <ul>
                <li>Isi satu kartu untuk satu barang. Gunakan tombol <b>Tambah Barang Lain</b> jika lebih dari satu.</li>
                <li>Foto barang bersifat opsional, tetapi sangat membantu proses verifikasi.</li>
                <li>Pastikan nama, merek, dan nomor seri terisi dengan benar sebelum mengirim.</li>
            </ul>
        </div>
    </div>
    </form>

    <div id="successView" class="success-view hidden">
        <div class="success-card">
            <div class="success-icon">
                <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            </div>
            <h2 id="successTitle">Terima kasih!</h2>
            <p id="successMessage">Data inventaris berhasil dikirim.</p>
            <div class="success-summary" id="successSummary"></div>
            <button type="button" id="addMoreBtn" class="btn-primary">Tambah Barang Lagi</button>
            <button type="button" id="newEmployeeBtn" class="btn-secondary">Ganti Karyawan</button>
        </div>
    </div>
</main>

<div class="submit-bar" id="submitBar">
    <div class="submit-bar-inner">
        <div class="submit-summary">
            <span id="footerItemCount">1 barang</span>
            <small id="footerEmployee">Karyawan belum dipilih</small>
        </div>
        <button type="submit" form="inventoryForm" id="submitBtn" class="btn-primary">Kirim Data</button>
    </div>
</div>

<div class="sheet-backdrop" id="employeeModal" role="dialog" aria-modal="true" aria-labelledby="employeeModalTitle" aria-hidden="true">
    <div class="sheet-panel">
        <div class="sheet-handle"></div>
        <div class="sheet-head">
            <div>
                <h3 id="employeeModalTitle">Pilih Nama Karyawan</h3>
                <p>Cari berdasarkan nama, NIK, atau divisi.</p>
            </div>
            <button type="button" id="closeEmployeeModal" class="icon-btn" aria-label="Tutup">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="search-field">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" id="employeeSearch" placeholder="Ketik nama atau NIK..." autocomplete="off" enterkeyhint="search">
        </div>
        <div class="employee-list" id="employeeList"></div>
        <div class="empty-state hidden" id="employeeEmpty">Nama tidak ditemukan. Coba kata kunci lain.</div>
    </div>
</div>

<div class="overlay hidden" id="submitOverlay" aria-live="polite">
    <div class="overlay-card">
        <div class="spinner"></div>
        <strong id="overlayText">Mengirim data...</strong>
        <div class="progress"><span id="overlayProgress"></span></div>
        <small>Jangan tutup halaman ini sampai proses selesai.</small>
    </div>
</div>

<template id="itemTemplate">
    <div class="item-card">
        <div class="item-head">
            <div class="item-heading">
                <span class="item-number">1</span>
                <h3>Barang <span class="item-title-number">1</span></h3>
            </div>
            <button type="button" class="remove-item hidden" aria-label="Hapus barang">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                Hapus
            </button>
        </div>

        <div class="field">
            <label>Nama Barang <span class="req">*</span></label>
            <input type="text" data-field="item_name" maxlength="255" placeholder="Contoh: Laptop Lenovo ThinkPad" autocomplete="off" required>
        </div>

        <div class="field">
            <label>Kategori <span class="req">*</span></label>
            <select data-field="category" required>
                <option value="">Pilih kategori barang</option>
                @foreach($categories as $category)
                    <option value="{{ $category }}">{{ $category }}</option>
                @endforeach
            </select>
        </div>

        <div class="field hidden" data-other-category>
            <label>Nama Kategori Lainnya <span class="req">*</span></label>
            <input type="text" data-field="category_other" maxlength="100" placeholder="Contoh: Kipas Angin" autocomplete="off" disabled>
        </div>

        <div class="grid-2">
            <div class="field">
                <label>Merek <span class="optional">(opsional)</span></label>
                <input type="text" data-field="brand" maxlength="255" placeholder="Contoh: Lenovo" autocomplete="off">
            </div>
            <div class="field">
                <label>Model <span class="optional">(opsional)</span></label>
                <input type="text" data-field="model" maxlength="255" placeholder="Contoh: ThinkPad T14" autocomplete="off">
            </div>
        </div>

        <div class="field">
            <label>Spesifikasi <span class="optional">(opsional)</span></label>
            <textarea data-field="specifications" maxlength="2000" rows="2" placeholder="Contoh: Intel Core i5, RAM 16GB, SSD 512GB"></textarea>
        </div>

        <div class="field">
            <label>Nomor Seri <span class="optional">(opsional)</span></label>
            <input type="text" data-field="serial_number" maxlength="255" placeholder="Nomor seri / kode aset barang" autocomplete="off">
        </div>

        <div class="grid-2">
            <div class="field">
                <label>Kondisi <span class="req">*</span></label>
                <select data-field="condition" required>
                    <option value="">Pilih kondisi</option>
                    @foreach($conditions as $condition)
                        <option value="{{ $condition }}">{{ $condition }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Tanggal Diterima <span class="optional">(opsional)</span></label>
                <input type="date" data-field="received_date" max="{{ now()->format('Y-m-d') }}">
            </div>
        </div>

        <div class="field">
            <label>Foto Barang <span class="optional">(opsional)</span></label>
            <label class="photo-upload" data-photo-upload>
                <input type="file" accept="image/jpeg,image/png,image/webp" data-field="photo" hidden>
                <span class="photo-placeholder" data-photo-placeholder>
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3Z"/><circle cx="12" cy="13" r="3.2"/></svg>
                    <strong>Ambil / pilih foto</strong>
                    <small>JPG, PNG, atau WEBP. Foto otomatis dikompres.</small>
                </span>
                <span class="photo-preview hidden" data-photo-preview>
                    <img alt="Pratinjau foto barang">
                    <span class="photo-change">Ganti foto</span>
                </span>
            </label>
            <div class="photo-status hidden" data-photo-status></div>
            <button type="button" class="btn-remove-photo hidden" data-remove-photo>Hapus foto</button>
        </div>

        <div class="field">
            <label>Catatan <span class="optional">(opsional)</span></label>
            <textarea data-field="notes" maxlength="2000" rows="2" placeholder="Contoh: Ditempatkan di ruang finance"></textarea>
        </div>
    </div>
</template>

<script>
(function () {
    'use strict';

    const employees = @json($employees);
    const STORE_URL = @json(route('public.employee-inventory.store'));
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const CATEGORY_OTHER = 'Lainnya';
    const MAX_PHOTO_SIZE = 10 * 1024 * 1024;
    const MAX_SOURCE_PHOTO_SIZE = 30 * 1024 * 1024;
    const AVATAR_COLORS = ['#0f766e', '#0e7490', '#6d28d9', '#b45309', '#be123c', '#1d4ed8'];

    const form = document.getElementById('inventoryForm');
    const formWrap = document.getElementById('formWrap');
    const formAlert = document.getElementById('formAlert');
    const itemsContainer = document.getElementById('itemsContainer');
    const itemTemplate = document.getElementById('itemTemplate');
    const itemCountBadge = document.getElementById('itemCountBadge');
    const addItemBtn = document.getElementById('addItemBtn');
    const submitBtn = document.getElementById('submitBtn');
    const submitBar = document.getElementById('submitBar');
    const footerItemCount = document.getElementById('footerItemCount');
    const footerEmployee = document.getElementById('footerEmployee');
    const employeePickerBtn = document.getElementById('employeePickerBtn');
    const employeeAvatar = document.getElementById('employeeAvatar');
    const employeeNameLabel = document.getElementById('employeeNameLabel');
    const employeeMetaLabel = document.getElementById('employeeMetaLabel');
    const employeeError = document.getElementById('employeeError');
    const employeeModal = document.getElementById('employeeModal');
    const employeeSearch = document.getElementById('employeeSearch');
    const employeeList = document.getElementById('employeeList');
    const employeeEmpty = document.getElementById('employeeEmpty');
    const closeEmployeeModal = document.getElementById('closeEmployeeModal');
    const successView = document.getElementById('successView');
    const successTitle = document.getElementById('successTitle');
    const successMessage = document.getElementById('successMessage');
    const successSummary = document.getElementById('successSummary');
    const addMoreBtn = document.getElementById('addMoreBtn');
    const newEmployeeBtn = document.getElementById('newEmployeeBtn');
    const submitOverlay = document.getElementById('submitOverlay');
    const overlayText = document.getElementById('overlayText');
    const overlayProgress = document.getElementById('overlayProgress');

    let selectedEmployee = null;
    let isSubmitting = false;

    function itemCards() {
        return Array.from(itemsContainer.children).filter(function (element) {
            return element.classList.contains('item-card');
        });
    }

    function initials(name) {
        const parts = String(name || '?').trim().split(/\s+/).filter(Boolean);
        if (!parts.length) return '?';
        return ((parts[0][0] || '') + (parts[1] ? parts[1][0] : '')).toUpperCase();
    }

    function avatarColor(id) {
        return AVATAR_COLORS[Math.abs(Number(id) || 0) % AVATAR_COLORS.length];
    }

    function refreshCounts() {
        const count = itemCards().length;
        const label = count + ' barang';
        itemCountBadge.textContent = label;
        footerItemCount.textContent = label;
        footerEmployee.textContent = selectedEmployee ? selectedEmployee.name : 'Karyawan belum dipilih';
    }

    function updateItemNumbers() {
        const cards = itemCards();
        cards.forEach(function (card, index) {
            card.querySelector('.item-number').textContent = index + 1;
            card.querySelector('.item-title-number').textContent = index + 1;
            card.querySelector('.remove-item').classList.toggle('hidden', cards.length === 1);
        });
        refreshCounts();
    }

    function hideEmployeeError() {
        employeeError.classList.add('hidden');
        employeePickerBtn.classList.remove('invalid');
    }

    function showEmployeeError() {
        employeeError.classList.remove('hidden');
        employeePickerBtn.classList.add('invalid');
    }

    function applyEmployee(employee) {
        selectedEmployee = employee;
        employeePickerBtn.classList.add('has-selection');
        employeePickerBtn.classList.remove('invalid');
        employeeAvatar.textContent = initials(employee.name);
        employeeAvatar.style.background = avatarColor(employee.id);
        employeeNameLabel.textContent = employee.name;
        employeeMetaLabel.textContent = [employee.employee_number, employee.division]
            .filter(Boolean)
            .join(' • ');
        hideEmployeeError();
        refreshCounts();
        closeModal();
    }

    function clearEmployeeSelection() {
        selectedEmployee = null;
        employeePickerBtn.classList.remove('has-selection');
        employeeAvatar.textContent = '?';
        employeeAvatar.style.background = '';
        employeeNameLabel.textContent = 'Cari dan pilih nama';
        employeeMetaLabel.textContent = 'Ketik nama atau NIK Anda';
        hideEmployeeError();
        refreshCounts();
    }

    function renderEmployeeList(query) {
        const keyword = String(query || '').trim().toLowerCase();
        const filtered = employees.filter(function (employee) {
            if (!keyword) return true;
            return [employee.name, employee.employee_number, employee.division, employee.company]
                .filter(Boolean)
                .some(function (value) {
                    return String(value).toLowerCase().includes(keyword);
                });
        });

        employeeList.replaceChildren();
        employeeEmpty.classList.toggle('hidden', filtered.length > 0);

        if (!filtered.length) return;

        const fragment = document.createDocumentFragment();

        filtered.forEach(function (employee) {
            const row = document.createElement('button');
            row.type = 'button';
            row.className = 'employee-row' + (selectedEmployee && selectedEmployee.id === employee.id ? ' is-selected' : '');

            const avatar = document.createElement('span');
            avatar.className = 'avatar';
            avatar.textContent = initials(employee.name);
            avatar.style.background = avatarColor(employee.id);

            const text = document.createElement('span');
            text.className = 'employee-row-text';
            const name = document.createElement('strong');
            name.textContent = employee.name;
            const meta = document.createElement('small');
            meta.textContent = [employee.employee_number, employee.division, employee.company]
                .filter(Boolean)
                .join(' • ');
            text.append(name, meta);

            row.append(avatar, text);

            if (selectedEmployee && selectedEmployee.id === employee.id) {
                const check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                check.setAttribute('class', 'row-check');
                check.setAttribute('width', '20');
                check.setAttribute('height', '20');
                check.setAttribute('viewBox', '0 0 24 24');
                check.setAttribute('fill', 'none');
                check.setAttribute('stroke', 'currentColor');
                check.setAttribute('stroke-width', '2.4');
                check.setAttribute('stroke-linecap', 'round');
                check.setAttribute('stroke-linejoin', 'round');
                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('d', 'M20 6 9 17l-5-5');
                check.appendChild(path);
                row.appendChild(check);
            }

            row.addEventListener('click', function () {
                applyEmployee(employee);
                window.setTimeout(function () {
                    document.getElementById('itemsSection').scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 260);
            });

            fragment.appendChild(row);
        });

        employeeList.appendChild(fragment);
    }

    function openModal() {
        employeeModal.classList.add('open');
        employeeModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('no-scroll');
        renderEmployeeList('');
        employeeSearch.value = '';
        window.setTimeout(function () {
            employeeSearch.focus();
        }, 260);
    }

    function closeModal() {
        employeeModal.classList.remove('open');
        employeeModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('no-scroll');
    }

    function showAlert(messages) {
        const list = Array.isArray(messages) ? messages : [messages];
        const unique = Array.from(new Set(list.filter(Boolean)));

        formAlert.replaceChildren();

        const title = document.createElement('strong');
        title.textContent = unique.length > 1 ? 'Periksa kembali data berikut:' : 'Terjadi kesalahan:';
        formAlert.appendChild(title);

        if (unique.length) {
            const ul = document.createElement('ul');
            unique.forEach(function (message) {
                const li = document.createElement('li');
                li.textContent = message;
                ul.appendChild(li);
            });
            formAlert.appendChild(ul);
        }

        formAlert.classList.remove('hidden');
        formAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function hideAlert() {
        formAlert.classList.add('hidden');
        formAlert.replaceChildren();
    }

    function addItem(shouldFocus) {
        if (itemCards().length >= 20) {
            showAlert('Maksimal 20 barang dalam satu pengiriman. Silakan kirim terlebih dahulu, lalu tambah lagi.');
            return;
        }

        const fragment = itemTemplate.content.cloneNode(true);
        itemsContainer.appendChild(fragment);

        const card = itemsContainer.lastElementChild;
        wireItemCard(card);
        updateItemNumbers();

        if (shouldFocus) {
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
            window.setTimeout(function () {
                const input = card.querySelector('[data-field="item_name"]');
                if (input) input.focus({ preventScroll: true });
            }, 280);
        }
    }

    function wireItemCard(card) {
        const category = card.querySelector('[data-field="category"]');
        const otherWrap = card.querySelector('[data-other-category]');
        const otherInput = card.querySelector('[data-field="category_other"]');
        const removeItemBtn = card.querySelector('.remove-item');
        const photoInput = card.querySelector('[data-field="photo"]');
        const removePhotoBtn = card.querySelector('[data-remove-photo]');

        category.addEventListener('change', function () {
            const isOther = category.value === CATEGORY_OTHER;
            otherWrap.classList.toggle('hidden', !isOther);
            otherInput.disabled = !isOther;
            otherInput.required = isOther;

            if (isOther) {
                otherInput.focus();
            } else {
                otherInput.value = '';
            }

            category.classList.remove('invalid');
        });

        otherInput.addEventListener('input', function () {
            otherInput.classList.remove('invalid');
        });

        removeItemBtn.addEventListener('click', function () {
            if (itemCards().length <= 1) return;
            clearPhoto(card);
            card.remove();
            updateItemNumbers();
        });

        photoInput.addEventListener('change', function () {
            card.querySelector('[data-photo-upload]').classList.remove('invalid');
            const file = photoInput.files && photoInput.files[0];
            if (file) handlePhoto(card, file);
        });

        removePhotoBtn.addEventListener('click', function () {
            clearPhoto(card);
        });

        card.querySelectorAll('input, select, textarea').forEach(function (field) {
            field.addEventListener('input', function () {
                field.classList.remove('invalid');
            });
            field.addEventListener('change', function () {
                field.classList.remove('invalid');
            });
        });
    }

    function clearPhoto(card) {
        if (card._previewUrl) {
            URL.revokeObjectURL(card._previewUrl);
            card._previewUrl = null;
        }

        card._photoBlob = null;
        card._photoName = null;
        card._photoPromise = null;

        const input = card.querySelector('[data-field="photo"]');
        const upload = card.querySelector('[data-photo-upload]');
        const placeholder = card.querySelector('[data-photo-placeholder]');
        const preview = card.querySelector('[data-photo-preview]');
        const previewImg = preview.querySelector('img');
        const status = card.querySelector('[data-photo-status]');
        const removeBtn = card.querySelector('[data-remove-photo]');

        if (input) input.value = '';
        upload.classList.remove('has-photo', 'is-loading', 'invalid');
        placeholder.classList.remove('hidden');
        preview.classList.add('hidden');
        previewImg.removeAttribute('src');
        status.classList.add('hidden');
        status.textContent = '';
        removeBtn.classList.add('hidden');
    }

    function handlePhoto(card, file) {
        const upload = card.querySelector('[data-photo-upload]');
        const placeholder = card.querySelector('[data-photo-placeholder]');
        const preview = card.querySelector('[data-photo-preview]');
        const previewImg = preview.querySelector('img');
        const status = card.querySelector('[data-photo-status]');
        const removeBtn = card.querySelector('[data-remove-photo]');

        if (!/^image\/(jpeg|png|webp)$/i.test(file.type)) {
            showAlert('Foto harus berformat JPG, PNG, atau WEBP.');
            card.querySelector('[data-field="photo"]').value = '';
            return;
        }

        if (file.size > MAX_SOURCE_PHOTO_SIZE) {
            showAlert('Ukuran foto terlalu besar. Maksimal 30 MB sebelum dikompres.');
            card.querySelector('[data-field="photo"]').value = '';
            return;
        }

        hideAlert();
        upload.classList.add('is-loading');
        status.classList.remove('hidden');
        status.textContent = 'Memproses foto...';

        card._photoPromise = compressImage(file).then(function (processed) {
            if (processed.size > MAX_PHOTO_SIZE) {
                clearPhoto(card);
                showAlert('Ukuran foto setelah dikompres masih lebih dari 10 MB. Silakan pilih foto lain.');
                return;
            }

            card._photoBlob = processed;
            card._photoName = processed === file ? file.name : renameToJpg(file.name);

            if (card._previewUrl) URL.revokeObjectURL(card._previewUrl);
            card._previewUrl = URL.createObjectURL(processed);

            previewImg.src = card._previewUrl;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
            upload.classList.add('has-photo');
            removeBtn.classList.remove('hidden');
            status.textContent = 'Siap diunggah • ' + formatBytes(processed.size)
                + (processed === file ? '' : ' (dikompres)');
        }).catch(function () {
            card._photoBlob = file;
            card._photoName = file.name;
            card._previewUrl = URL.createObjectURL(file);
            previewImg.src = card._previewUrl;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
            upload.classList.add('has-photo');
            removeBtn.classList.remove('hidden');
            status.textContent = 'Siap diunggah • ' + formatBytes(file.size);
        }).finally(function () {
            upload.classList.remove('is-loading');
        });
    }

    function compressImage(file, maxDimension, quality) {
        maxDimension = maxDimension || 1600;
        quality = quality || 0.82;

        return loadImage(file).then(function (image) {
            const width = image.naturalWidth || image.width;
            const height = image.naturalHeight || image.height;
            const needsResize = width > maxDimension || height > maxDimension;
            const needsCompress = file.size > 600 * 1024;

            if (!needsResize && !needsCompress) return file;

            const ratio = Math.min(1, maxDimension / Math.max(width, height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(width * ratio);
            canvas.height = Math.round(height * ratio);

            const context = canvas.getContext('2d');
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(image, 0, 0, canvas.width, canvas.height);

            return new Promise(function (resolve) {
                canvas.toBlob(function (blob) {
                    if (!blob || blob.size >= file.size) {
                        resolve(file);
                        return;
                    }
                    resolve(new File([blob], renameToJpg(file.name), {
                        type: 'image/jpeg',
                        lastModified: Date.now()
                    }));
                }, 'image/jpeg', quality);
            });
        }).catch(function () {
            return file;
        });
    }

    function loadImage(file) {
        return new Promise(function (resolve, reject) {
            const url = URL.createObjectURL(file);
            const image = new Image();
            image.onload = function () {
                URL.revokeObjectURL(url);
                resolve(image);
            };
            image.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new Error('Gagal membaca gambar.'));
            };
            image.src = url;
        });
    }

    function renameToJpg(name) {
        const base = String(name || 'foto').replace(/\.[^.]+$/, '');
        return (base || 'foto') + '.jpg';
    }

    function formatBytes(bytes) {
        if (!bytes) return '0 KB';
        if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        return (bytes / 1024 / 1024).toFixed(1) + ' MB';
    }

    function setOverlay(visible, message, progress) {
        submitOverlay.classList.toggle('hidden', !visible);
        overlayText.textContent = message || 'Mengirim data...';
        overlayProgress.style.width = (typeof progress === 'number' ? progress : 0) + '%';
    }

    function setBusy(busy, message) {
        isSubmitting = busy;
        submitBtn.disabled = busy;
        submitBtn.textContent = busy ? 'Mengirim...' : 'Kirim Data';
        setOverlay(busy, message, 0);
    }

    function buildFormData(cards) {
        const data = new FormData();
        data.append('_token', CSRF);
        data.append('employee_id', String(selectedEmployee.id));

        const textFields = [
            'item_name', 'category', 'category_other', 'brand', 'model',
            'specifications', 'serial_number', 'condition', 'received_date', 'notes'
        ];

        cards.forEach(function (card, index) {
            const categoryValue = card.querySelector('[data-field="category"]').value;

            textFields.forEach(function (fieldName) {
                const field = card.querySelector('[data-field="' + fieldName + '"]');
                let value = field ? field.value : '';

                if (fieldName === 'category_other' && categoryValue !== CATEGORY_OTHER) {
                    value = '';
                }

                data.append('items[' + index + '][' + fieldName + ']', value);
            });

            if (card._photoBlob) {
                data.append('items[' + index + '][photo]', card._photoBlob, card._photoName || 'foto.jpg');
            }
        });

        return data;
    }

    function sendData(data) {
        return new Promise(function (resolve) {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', STORE_URL, true);
            xhr.timeout = 180000;
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-CSRF-TOKEN', CSRF);

            xhr.upload.addEventListener('progress', function (event) {
                if (event.lengthComputable) {
                    const percent = Math.min(99, Math.round((event.loaded / event.total) * 100));
                    setOverlay(true, 'Mengirim data...', percent);
                }
            });

            xhr.upload.addEventListener('load', function () {
                setOverlay(true, 'Menyimpan data...', 100);
            });

            xhr.addEventListener('load', function () {
                let response = {};
                try {
                    response = JSON.parse(xhr.responseText || '{}');
                } catch (error) {
                    response = {};
                }

                setBusy(false);

                if (xhr.status >= 200 && xhr.status < 300 && response.success) {
                    showSuccess(response);
                } else if (xhr.status === 422 && response.errors) {
                    showServerErrors(response.errors);
                } else if (xhr.status === 419) {
                    showAlert('Sesi formulir sudah kedaluwarsa. Silakan muat ulang halaman lalu isi kembali.');
                } else if (xhr.status === 429) {
                    showAlert('Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.');
                } else {
                    showAlert(response.message || 'Data gagal dikirim. Silakan coba lagi.');
                }

                resolve();
            });

            xhr.addEventListener('error', function () {
                setBusy(false);
                showAlert('Koneksi bermasalah. Periksa jaringan internet Anda lalu coba lagi.');
                resolve();
            });

            xhr.addEventListener('timeout', function () {
                setBusy(false);
                showAlert('Pengiriman terlalu lama. Periksa koneksi internet lalu coba lagi.');
                resolve();
            });

            xhr.send(data);
        });
    }

    function showServerErrors(errors) {
        const messages = [];
        let firstField = null;

        Object.keys(errors).forEach(function (key) {
            const value = errors[key];
            const message = Array.isArray(value) ? value[0] : String(value);
            messages.push(message);

            const match = key.match(/^items\.(\d+)\.([a-z_]+)$/);
            if (match) {
                const card = itemCards()[parseInt(match[1], 10)];
                if (!card) return;

                if (match[2] === 'category_other') {
                    const wrap = card.querySelector('[data-other-category]');
                    const input = card.querySelector('[data-field="category_other"]');
                    wrap.classList.remove('hidden');
                    input.disabled = false;
                    input.required = true;
                }

                if (match[2] === 'photo') {
                    card.querySelector('[data-photo-upload]').classList.add('invalid');
                }

                const field = card.querySelector('[data-field="' + match[2] + '"]');
                if (field) {
                    field.classList.add('invalid');
                    if (!firstField) firstField = field;
                }
            } else if (key === 'employee_id') {
                showEmployeeError();
                if (!firstField) firstField = employeePickerBtn;
            }
        });

        showAlert(messages.length ? messages : ['Data yang dikirim belum valid. Periksa kembali isian Anda.']);

        if (firstField) {
            firstField.scrollIntoView({ behavior: 'smooth', block: 'center' });
            window.setTimeout(function () {
                if (typeof firstField.focus === 'function') {
                    firstField.focus({ preventScroll: true });
                }
            }, 350);
        }
    }

    function showSuccess(response) {
        const count = response.count || 0;

        successTitle.textContent = 'Terima kasih, ' + (response.employee || 'Karyawan') + '!';
        successMessage.textContent = count + ' barang inventaris berhasil dikirim dan tersimpan di sistem.';
        successSummary.replaceChildren();

        const summaryIcon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        summaryIcon.setAttribute('width', '16');
        summaryIcon.setAttribute('height', '16');
        summaryIcon.setAttribute('viewBox', '0 0 24 24');
        summaryIcon.setAttribute('fill', 'none');
        summaryIcon.setAttribute('stroke', 'currentColor');
        summaryIcon.setAttribute('stroke-width', '2.4');
        summaryIcon.setAttribute('stroke-linecap', 'round');
        summaryIcon.setAttribute('stroke-linejoin', 'round');
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', 'M20 6 9 17l-5-5');
        summaryIcon.appendChild(path);

        const summaryText = document.createElement('span');
        summaryText.textContent = count + ' barang tersimpan';
        successSummary.append(summaryIcon, summaryText);

        formWrap.classList.add('hidden');
        submitBar.classList.add('hidden');
        successView.classList.remove('hidden');
        hideAlert();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function resetItems() {
        itemCards().forEach(function (card) {
            clearPhoto(card);
            card.remove();
        });
        addItem(false);
    }

    function showFormAgain(keepEmployee) {
        if (!keepEmployee) {
            clearEmployeeSelection();
        }

        resetItems();
        hideAlert();
        successView.classList.add('hidden');
        formWrap.classList.remove('hidden');
        submitBar.classList.remove('hidden');
        window.scrollTo({ top: 0, behavior: 'smooth' });

        if (keepEmployee) {
            window.setTimeout(function () {
                document.getElementById('itemsSection').scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 320);
        }
    }

    employeePickerBtn.addEventListener('click', openModal);
    closeEmployeeModal.addEventListener('click', closeModal);

    employeeModal.addEventListener('click', function (event) {
        if (event.target === employeeModal) closeModal();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && employeeModal.classList.contains('open')) {
            closeModal();
        }
    });

    employeeSearch.addEventListener('input', function () {
        renderEmployeeList(employeeSearch.value);
    });

    addItemBtn.addEventListener('click', function () {
        addItem(true);
    });

    addMoreBtn.addEventListener('click', function () {
        showFormAgain(true);
    });

    newEmployeeBtn.addEventListener('click', function () {
        showFormAgain(false);
    });

    submitBtn.addEventListener('click', function (event) {
        if (!selectedEmployee) {
            event.preventDefault();
            showEmployeeError();
            openModal();
        }
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();

        if (isSubmitting) return;

        if (!selectedEmployee) {
            showEmployeeError();
            openModal();
            return;
        }

        hideAlert();

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const cards = itemCards();
        const pendingPhotos = cards
            .map(function (card) { return card._photoPromise; })
            .filter(Boolean);

        setBusy(true, pendingPhotos.length ? 'Menyiapkan foto...' : 'Mengirim data...');

        Promise.allSettled(pendingPhotos).then(function () {
            const data = buildFormData(cards);
            return sendData(data);
        });
    });

    addItem(false);
    refreshCounts();
})();
</script>
</body>
</html>
