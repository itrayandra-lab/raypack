<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuitansi {{ $receipt->receipt_no }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Parisienne&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "Plus Jakarta Sans", Arial, Helvetica, sans-serif;
            background: #525659;
            color: #1a1a1a;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .parisienne-regular {
            font-family: "Parisienne", cursive;
            font-weight: 400;
            font-style: normal;
        }
        .toolbar {
            max-width: 1000px; margin: 16px auto 0; padding: 0 16px;
            display: flex; gap: 10px; align-items: center;
            font-family: "Plus Jakarta Sans", sans-serif;
        }
        .toolbar a, .toolbar button {
            display: inline-block; padding: 9px 18px; border-radius: 6px;
            border: none; cursor: pointer; font-size: 14px; text-decoration: none;
            font-family: "Plus Jakarta Sans", sans-serif;
        }
        .btn-print { background: #1b62a8; color: #fff; }
        .btn-back { background: #fff; color: #333; border: 1px solid #ccc !important; }
        .sheet-wrap { max-width: 1000px; margin: 16px auto 40px; padding: 0 16px; }
        .sheet {
            position: relative;
            width: 100%;
            min-height: 520px;
            background-color: #f4f6f8;
            background-image: url("{{ $bgUrl }}");
            background-size: cover;
            background-position: bottom center;
            background-repeat: no-repeat;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0,0,0,.35);
            padding: 34px 36px 90px;
        }
        .sheet-head { display: flex; }
        .head-left { width: 78%; padding-right: 24px; }
        .head-right { width: 22%; min-width: 170px; padding-left: 16px; padding-top: 6px; }
        .sheet-body { display: flex; }
        .body-left { width: 78%; padding-right: 24px; }
        .body-right {
            width: 22%; min-width: 170px;
            border-left: 1.5px solid #bbb;
            padding-left: 16px;
            display: flex; flex-direction: column; justify-content: flex-end;
        }
        .supplier-logo img { max-height: 62px; max-width: 260px; object-fit: contain; }
        .kw-title {
            font-size: 30px; font-weight: 600; letter-spacing: 4px;
            color: #222; margin: 24px 0 16px; line-height: 1;
        }
        .kw-row { display: flex; font-size: 13.5px; margin-bottom: 10px; line-height: 1.5; }
        .kw-label { flex-shrink: 0; width: 148px; color: #333; }
        .kw-sep { flex-shrink: 0; width: 12px; }
        .kw-val { flex: 1; border-bottom: 1px dotted #9a9a9a; padding-bottom: 2px; min-height: 20px; white-space: normal; overflow-wrap: anywhere; word-break: break-word; }
        .kw-val strong { font-size: 15px; }
        .amount-box {
            display: inline-block; background: #f4f4f4; border: 1px solid #555;
            padding: 6px 18px; font-size: 17px; font-weight: 800; color: #111;
            border-radius: 4px; margin-top: 2px;
        }
        .terbilang-box {
            margin-top: 8px; background: #f5f5f5; border-left: 4px solid #555;
            padding: 8px 12px; font-size: 24px; line-height: 1.4; color: #333;
            overflow-wrap: anywhere;
        }
        .receipt-note {
            margin-top: 16px; font-size: 12px; line-height: 1.7; color: #555;
        }
        .r-row { display: flex; font-size: 11.5px; margin-bottom: 7px; line-height: 1.5; }
        .r-label { flex-shrink: 0; color: #666; }
        .r-sep { flex-shrink: 0; width: 8px; text-align: center; color: #666; }
        .r-value { flex: 1; font-weight: 700; color: #111; overflow-wrap: anywhere; word-break: break-word; }
        .sign-block { text-align: center; margin-top: 18px; font-size: 12.5px; color: #333; }
        .sign-block .supplier-name { font-weight: 800; color: #111; margin: 2px 0 8px; font-size: 13px; }
        .qr-wrap { position: relative; width: 112px; height: 112px; margin: 0 auto; }
        .qr-wrap img.qr { width: 112px; height: 112px; display: block; border: 1px solid #ccc; background: #fff; }
        .qr-wrap img.qr-logo {
            position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%);
            max-width: 42px; max-height: 42px; width: auto; height: auto;
            background: #fff; padding: 3px; border-radius: 4px;
        }
        .sign-name { margin-top: 6px; font-weight: 400; text-decoration: underline; font-size: 13px; }
        .verify-code { margin-top: 4px; font-size: 10px; color: #6b7d8f; word-break: break-all; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet-wrap { max-width: none; margin: 0; padding: 0; }
            .sheet { box-shadow: none; border-radius: 0; min-height: 92vh; }
            @page { size: A4 landscape; margin: 8mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button class="btn-print" onclick="window.print()">&#128438; Cetak / Simpan PDF</button>
        <a class="btn-back" href="{{ route('invoices.show', $invoice->id) }}">&larr; Kembali ke Invoice</a>
        <span style="color:#ddd;font-size:12px;">No: <strong style="color:#fff;">{{ $receipt->receipt_no }}</strong> &nbsp;|&nbsp; Verifikasi: <strong style="color:#fff;">{{ url('/verify/' . $receipt->verify_code) }}</strong></span>
    </div>

    <div class="sheet-wrap">
        <div class="sheet">
            {{-- BARIS ATAS: logo kiri, no + tanggal kanan --}}
            <div class="sheet-head">
                <div class="head-left">
                    <div class="supplier-logo">
                        <img src="{{ $headerLogoUrl ?? $supplierLogoUrl }}" alt="Logo Supplier">
                    </div>
                </div>
                <div class="head-right">
                    <div class="r-row">
                        <span class="r-label">No Kuitansi</span><span class="r-sep">:</span><span class="r-value">{{ $receipt->receipt_no }}</span>
                    </div>
                    <div class="r-row">
                        <span class="r-label">Tanggal</span><span class="r-sep">:</span><span class="r-value">{{ $receipt->issued_date->format('d-m-Y') }}</span>
                    </div>
                </div>
            </div>

            {{-- BADAN: data kiri, tanda tangan kanan (garis solid dari sejajar "Telah diterima dari" sampai bawah) --}}
            <div class="sheet-body">
                <div class="body-left">
                    <div class="kw-title">Kuitansi</div>

                    <div class="kw-row">
                        <div class="kw-label">Telah diterima dari</div>
                        <div class="kw-sep">:</div>
                        <div class="kw-val"><strong>{{ $receipt->received_from }}</strong></div>
                    </div>
                    <div class="kw-row">
                        <div class="kw-label">No. Invoice / PO</div>
                        <div class="kw-sep">:</div>
                        <div class="kw-val">{{ $invoice->invoice_no ?? '-' }} / {{ $invoice->po->po_number ?? '-' }}</div>
                    </div>
                    <div class="kw-row">
                        <div class="kw-label">Untuk Pembayaran</div>
                        <div class="kw-sep">:</div>
                        <div class="kw-val">{{ $receipt->for_payment ?: '-' }}</div>
                    </div>
                    <div class="kw-row">
                        <div class="kw-label">Jumlah</div>
                        <div class="kw-sep">:</div>
                        <div class="kw-val" style="border-bottom:none;">
                            <span class="amount-box">Rp {{ number_format($receipt->amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="kw-row">
                        <div class="kw-label">Terbilang</div>
                        <div class="kw-sep">:</div>
                        <div class="kw-val" style="border-bottom:none;">
                            <div class="terbilang-box parisienne-regular">{{ $receipt->terbilang }}</div>
                        </div>
                    </div>
                    <div class="receipt-note">
                        Terima kasih atas pembayaran Anda.<br>
                        Mohon simpan kuitansi ini sebagai bukti pembayaran.
                    </div>
                </div>

                <div class="body-right">
                    <div class="sign-block">
                        <div>Hormat Kami,</div>
                        <div class="supplier-name">{{ $supplier ? $supplier->full_name : 'Supplier' }}</div>
                        <div class="qr-wrap">
                            <img class="qr" src="{{ $qrApiUrl }}" alt="QR Verifikasi">
                            <img class="qr-logo" src="{{ $qrLogoUrl }}" alt="logo">
                        </div>
                        <div class="verify-code">{{ $receipt->verify_code }}</div>
                        <div class="sign-name">{{ $receipt->signed_by ?? '-' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
