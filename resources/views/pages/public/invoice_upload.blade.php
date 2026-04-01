<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Upload Bukti Pembayaran - {{ $invoice->invoice_no }}</title>

    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #ffffff;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            min-height: 100vh;
        }
        .header-bar {
            background: #2c3e50;
            color: white;
            padding: 15px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header-logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .header-logo img { height: 50px; }
        .header-title { font-size: 18px; font-weight: 600; margin: 0; }
        .header-subtitle { font-size: 12px; opacity: 0.9; margin: 0; }
        .main-content { padding: 40px 0; }
        .page-title {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e9ecef;
        }
        .page-title h1 { font-size: 32px; color: #2c3e50; margin-bottom: 10px; font-weight: 600; }
        .page-title p { font-size: 16px; color: #6c757d; }
        .approval-card {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            margin-bottom: 30px;
        }
        .info-table { width: 100%; margin-bottom: 20px; background: white; border-radius: 6px; overflow: hidden; }
        .info-table th {
            width: 35%;
            background: #f8f9fa;
            padding: 15px;
            font-weight: 600;
            color: #2c3e50;
            border: 1px solid #dee2e6;
            vertical-align: middle;
        }
        .info-table td { padding: 15px; border: 1px solid #dee2e6; vertical-align: middle; }
        .amount-highlight {
            font-size: 22px;
            font-weight: 700;
            color: #c0392b;
        }
        .bank-highlight {
            font-size: 17px;
            font-weight: 700;
            letter-spacing: 1px;
            color: #2c3e50;
        }
        .form-section {
            background: white;
            padding: 30px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            margin-top: 30px;
        }
        .form-section h3 { font-size: 20px; margin-bottom: 20px; color: #2c3e50; }
        .btn-upload {
            background: #0054a6;
            border: none;
            color: white;
            padding: 15px 30px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 4px;
            transition: all 0.3s;
            width: 100%;
        }
        .btn-upload:hover { background: #003d7a; color: white; }
        .btn-upload:disabled { background: #aaa; cursor: not-allowed; }
        .footer {
            background: #f8f9fa;
            padding: 30px 0;
            margin-top: 60px;
            border-top: 1px solid #dee2e6;
        }
        .footer-content { text-align: center; color: #6c757d; }
        .footer-content p { margin: 5px 0; }
        #success-section { display: none; text-align: center; padding: 30px 0; }
        #success-section i { font-size: 64px; color: #28a745; }
        #success-section h3 { margin: 16px 0 8px; color: #2c3e50; font-size: 24px; }
        #success-section p { color: #6c757d; font-size: 15px; }
        @media (max-width: 768px) {
            .header-content { flex-direction: column; text-align: center; }
            .header-logo { flex-direction: column; gap: 10px; }
            .page-title h1 { font-size: 24px; }
        }
    </style>
</head>
<body>

    {{-- NAVBAR --}}
    <div class="header-bar">
        <div class="container">
            <div class="header-content">
                <div class="header-logo">
                    <img src="/assets/logo.png" alt="PT Lunaray Beauty Factory">
                    <div>
                        <p class="header-title">PT Lunaray Beauty Factory</p>
                        <p class="header-subtitle">Sistem Upload Bukti Pembayaran Invoice</p>
                    </div>
                </div>
                <div>
                    <i class="fa fa-upload" style="font-size: 32px;"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- CONTENT --}}
    <div class="main-content">
        <div class="container">
            <div class="page-title">
                <h1><i class="fa fa-file-text"></i> Upload Bukti Pembayaran</h1>
                <p>Silakan upload bukti transfer untuk invoice <strong>{{ $invoice->invoice_no }}</strong></p>
            </div>

            <div class="row">
                <div class="col-md-8 col-md-offset-2">

                    {{-- Info Invoice --}}
                    <div class="approval-card">
                        <div class="alert alert-info" style="margin-bottom: 25px;">
                            <i class="fa fa-info-circle"></i> Tinjau informasi invoice di bawah sebelum melakukan upload
                        </div>

                        <table class="info-table">
                            <tr>
                                <th><i class="fa fa-file-text"></i> No. Invoice</th>
                                <td><strong>{{ $invoice->invoice_no }}</strong></td>
                            </tr>
                            <tr>
                                <th><i class="fa fa-calendar"></i> Tanggal Invoice</th>
                                <td>{{ $invoice->created_at->format('d F Y') }}</td>
                            </tr>
                            @if($invoice->due_date)
                            <tr>
                                <th><i class="fa fa-clock-o"></i> Jatuh Tempo</th>
                                <td>
                                    {{ $invoice->due_date->format('d F Y') }}
                                    @if($invoice->due_date->isPast())
                                        <span class="label label-danger">Lewat Jatuh Tempo</span>
                                    @endif
                                </td>
                            </tr>
                            @endif
                            <tr>
                                <th><i class="fa fa-truck"></i> Supplier</th>
                                <td>{{ $invoice->po->supplier->supplier_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th><i class="fa fa-money"></i> Sisa Tagihan</th>
                                <td><span class="amount-highlight">Rp {{ number_format($invoice->unpaid_balance, 0, ',', '.') }}</span></td>
                            </tr>
                            @if($invoice->bankAccount)
                            <tr>
                                <th><i class="fa fa-university"></i> Transfer ke Bank</th>
                                <td>
                                    <div>{{ $invoice->bankAccount->bank->bank_name ?? '-' }}</div>
                                    <div class="bank-highlight">{{ $invoice->bankAccount->account_number }}</div>
                                    <div style="color:#666;font-size:13px;">a.n. {{ $invoice->bankAccount->account_name }}</div>
                                </td>
                            </tr>
                            @endif
                        </table>
                    </div>

                    {{-- Form Upload --}}
                    <div class="form-section" id="form-section">
                        <h3><i class="fa fa-upload"></i> Form Upload Bukti</h3>

                        <form id="form-upload" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label style="font-size:14px;font-weight:600;">Nominal Pembayaran <span class="text-danger">*</span></label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-addon">Rp</span>
                                    <input type="text" id="amount_display" class="form-control"
                                        value="{{ number_format($invoice->unpaid_balance, 0, ',', '.') }}"
                                        placeholder="0" autocomplete="off"
                                        style="height:50px;font-size:15px;">
                                </div>
                                <input type="hidden" name="amount_paid" id="amount_paid" value="{{ $invoice->unpaid_balance }}">
                            </div>

                            <div class="form-group">
                                <label style="font-size:14px;font-weight:600;">File Bukti Transfer <span class="text-danger">*</span></label>
                                <input type="file" name="evidence_file" class="form-control"
                                    accept=".jpg,.jpeg,.png,.pdf" required style="height:auto;padding:10px;">
                                <small class="text-muted"><i class="fa fa-info-circle"></i> Format: JPG, PNG, atau PDF. Maks 5MB.</small>
                            </div>

                            <div style="margin-top:24px;">
                                <button type="submit" class="btn-upload" id="btn-submit">
                                    <i class="fa fa-upload"></i> Kirim Bukti Pembayaran
                                </button>
                            </div>
                        </form>

                        {{-- Success State --}}
                        <div id="success-section">
                            <i class="fa fa-check-circle"></i>
                            <h3>Bukti Berhasil Dikirim</h3>
                            <p>Tim kami akan memverifikasi pembayaran Anda segera.<br>Terima kasih telah melakukan pembayaran.</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    {{-- FOOTER --}}
    <div class="footer">
        <div class="container">
            <div class="footer-content">
                <p><i class="fa fa-lock"></i> <strong>Sistem Upload Bukti Pembayaran</strong></p>
                <p>&copy; {{ date('Y') }} PT Lunaray Beauty Factory. All Rights Reserved.</p>
                <p style="font-size: 12px; margin-top: 10px;">
                    Sistem ini digunakan untuk pengiriman bukti pembayaran invoice secara digital
                </p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script>
    // Format angka ke rupiah saat mengetik
    $('#amount_display').on('input', function() {
        var raw = $(this).val().replace(/\./g, '').replace(/[^0-9]/g, '');
        var num = parseInt(raw) || 0;
        // Update display dengan titik ribuan
        $(this).val(num > 0 ? num.toLocaleString('id-ID') : '');
        // Simpan nilai asli ke hidden input
        $('#amount_paid').val(num > 0 ? num : '');
    });

    $('#form-upload').on('submit', function(e) {
        e.preventDefault();

        // Validasi nominal
        if (!$('#amount_paid').val() || parseInt($('#amount_paid').val()) < 1) {
            alert('Nominal pembayaran harus diisi.');
            $('#amount_display').focus();
            return;
        }

        var btn = $('#btn-submit');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengirim...');

        var formData = new FormData(this);
        $.ajax({
            url: "{{ route('public.invoice.upload.submit', ['invoiceId' => $invoice->id, 'token' => $token]) }}",
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                $('form#form-upload').hide();
                $('#success-section').fadeIn();
            },
            error: function(xhr) {
                var msg = xhr.responseJSON?.message || 'Upload gagal, silakan coba lagi.';
                alert(msg);
                btn.prop('disabled', false).html('<i class="fa fa-upload"></i> Kirim Bukti Pembayaran');
            }
        });
    });
    </script>
</body>
</html>
