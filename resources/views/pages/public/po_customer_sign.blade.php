<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tanda Tangan Purchase Order - {{ $po->po_number }}</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #ffffff; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #333; min-height: 100vh; }
        .header-bar { background: #2c3e50; color: white; padding: 15px 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .header-content { display: flex; align-items: center; justify-content: space-between; }
        .header-logo { display: flex; align-items: center; gap: 15px; }
        .header-logo img { height: 50px; }
        .header-title { font-size: 18px; font-weight: 600; margin: 0; }
        .header-subtitle { font-size: 12px; opacity: 0.9; margin: 0; }
        .main-content { padding: 40px 0; }
        .page-title { text-align: center; margin-bottom: 40px; padding-bottom: 20px; border-bottom: 2px solid #e9ecef; }
        .page-title h1 { font-size: 32px; color: #2c3e50; margin-bottom: 10px; font-weight: 600; }
        .page-title p { font-size: 16px; color: #6c757d; }
        .approval-card { background: #f8f9fa; padding: 30px; border-radius: 8px; border: 1px solid #dee2e6; margin-bottom: 30px; }
        .info-table { width: 100%; margin-bottom: 20px; background: white; border-radius: 6px; overflow: hidden; }
        .info-table th { width: 35%; background: #f8f9fa; padding: 15px; font-weight: 600; color: #2c3e50; border: 1px solid #dee2e6; vertical-align: middle; }
        .info-table td { padding: 15px; border: 1px solid #dee2e6; vertical-align: middle; }
        .items-table { width: 100%; background: white; border-radius: 6px; overflow: hidden; margin-top: 20px; }
        .items-table th { background: #2c3e50; color: white; padding: 12px 15px; font-weight: 600; border: 1px solid #dee2e6; white-space: nowrap; }
        .items-table td { padding: 12px 15px; border: 1px solid #dee2e6; vertical-align: middle; white-space: nowrap; }
        .items-table td:nth-child(2) { white-space: normal; min-width: 150px; }
        .items-table tr:nth-child(even) td { background: #f8f9fa; }
        /* Responsive table */
        .table-responsive-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; width: 100%; }
        @media (max-width: 600px) {
            .items-table th, .items-table td { padding: 8px 10px; font-size: 12px; }
            .info-table th, .info-table td { padding: 10px; font-size: 13px; }
            .btn-approve, .btn-reject { width: 100%; margin-bottom: 10px; padding: 12px; }
        }
        .form-section { background: white; padding: 30px; border-radius: 8px; border: 1px solid #dee2e6; margin-top: 30px; }
        .form-section h3 { font-size: 20px; margin-bottom: 20px; color: #2c3e50; }
        .btn-approve { background: #28a745; border: none; color: white; padding: 15px 30px; font-size: 16px; font-weight: 600; border-radius: 4px; transition: all 0.3s; }
        .btn-approve:hover { background: #218838; color: white; }
        .btn-reject { background: #dc3545; border: none; color: white; padding: 15px 30px; font-size: 16px; font-weight: 600; border-radius: 4px; transition: all 0.3s; }
        .btn-reject:hover { background: #c82333; color: white; }
        .footer { background: #f8f9fa; padding: 30px 0; margin-top: 60px; border-top: 1px solid #dee2e6; }
        .footer-content { text-align: center; color: #6c757d; }
        .footer-content p { margin: 5px 0; }
        @media (max-width: 768px) {
            .header-content { flex-direction: column; text-align: center; }
            .header-logo { flex-direction: column; gap: 10px; }
            .page-title h1 { font-size: 24px; }
        }
    </style>
</head>
<body>

<div class="header-bar">
    <div class="container">
        <div class="header-content">
            <div class="header-logo">
                <img src="/assets/logo.png" alt="PT Lunaray Beauty Factory">
                <div>
                    <p class="header-title">PT Lunaray Beauty Factory</p>
                    <p class="header-subtitle">Sistem Tanda Tangan Digital Purchase Order</p>
                </div>
            </div>
            <div>
                <i class="fa fa-file-text-o" style="font-size: 32px;"></i>
            </div>
        </div>
    </div>
</div>

<div class="main-content">
    <div class="container">
        <div class="page-title">
            <h1><i class="fa fa-file-text"></i> Purchase Order</h1>
            <p>Anda diminta untuk memberikan persetujuan pada dokumen ini</p>
        </div>

        <div class="row">
            <div class="col-md-8 col-md-offset-2">

                <div class="approval-card">
                    <div class="alert alert-info" style="margin-bottom: 25px;">
                        <i class="fa fa-info-circle"></i> Silakan tinjau informasi dokumen di bawah ini sebelum memberikan persetujuan
                    </div>

                    <table class="info-table">
                        <tr>
                            <th><i class="fa fa-file-text"></i> No. PO</th>
                            <td><strong>{{ $po->po_number }}</strong></td>
                        </tr>
                        <tr>
                            <th><i class="fa fa-calendar"></i> Tanggal PO</th>
                            <td>{{ $po->po_date->format('d F Y') }}</td>
                        </tr>
                        <tr>
                            <th><i class="fa fa-building"></i> Customer</th>
                            <td>{{ trim(($po->customer?->greeting ? $po->customer->greeting . ' ' : '') . ($po->customer?->nama_customer ?? '-')) }}</td>
                        </tr>
                        @if($po->category)
                        <tr>
                            <th><i class="fa fa-tag"></i> Kategori</th>
                            <td>{{ $po->category->name }}</td>
                        </tr>
                        @endif
                        <tr>
                            <th><i class="fa fa-money"></i> Grand Total</th>
                            <td><strong>Rp. {{ number_format($po->grand_total, 0, ',', '.') }}</strong></td>
                        </tr>
                    </table>

                    @if($po->items->count())
                    <div class="table-responsive-wrap">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Produk / Deskripsi</th>
                                <th width="10%">Qty</th>
                                <th width="20%">Harga</th>
                                <th width="20%">Sub Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($po->items as $i => $item)
                            @php
                                $prodName = $item->product?->name ?? $item->description ?? '-';
                                if ($item->product?->brand) {
                                    $prodName = strtoupper($item->product->brand->brand_name) . ' ' . $prodName;
                                }
                            @endphp
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>{{ $prodName }}</td>
                                <td class="text-center">{{ number_format($item->qty, 0, ',', '.') }} {{ $item->uom?->symbol }}</td>
                                <td class="text-right">Rp. {{ number_format($item->price_per_qty, 0, ',', '.') }}</td>
                                <td class="text-right">Rp. {{ number_format($item->qty * $item->price_per_qty, 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                    @endif
                </div>

                <div class="form-section">
                    <h3><i class="fa fa-pencil"></i> Form Persetujuan</h3>

                    <div class="form-group">
                        <label>Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control input-lg" id="customer_name"
                               placeholder="Masukkan nama lengkap Anda" required
                               style="height: 50px; font-size: 15px;">
                        <small class="text-muted"><i class="fa fa-info-circle"></i> Nama ini akan digunakan sebagai tanda tangan digital</small>
                    </div>

                    <div class="form-group">
                        <label>Catatan (Opsional)</label>
                        <textarea class="form-control" id="note" rows="4"
                                  placeholder="Tambahkan catatan jika diperlukan" style="font-size: 15px;"></textarea>
                    </div>

                    <div class="text-center" style="margin-top: 30px;">
                        <button type="button" class="btn btn-approve" id="btnApprove">
                            <i class="fa fa-check-circle"></i> Setuju & Tanda Tangan
                        </button>
                        &nbsp;
                        <button type="button" class="btn btn-reject" id="btnReject">
                            <i class="fa fa-times-circle"></i> Tolak
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<div class="footer">
    <div class="container">
        <div class="footer-content">
            <p><i class="fa fa-lock"></i> <strong>Sistem Tanda Tangan Digital</strong></p>
            <p>&copy; {{ date('Y') }} PT Lunaray Beauty Factory. All Rights Reserved.</p>
            <p style="font-size: 12px; margin-top: 10px;">Sistem ini digunakan untuk tanda tangan digital pada dokumen resmi perusahaan</p>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
<script>
const submitUrl = "{{ route('public.po.customer-sign.submit', ['po' => $po->id, 'token' => $token]) }}";

$('#btnApprove').on('click', function() {
    const name = $('#customer_name').val().trim();
    if (!name) { alert('Nama lengkap harus diisi'); $('#customer_name').focus(); return; }

    $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
    $('#btnReject').prop('disabled', true);

    $.post(submitUrl, {
        _token: '{{ csrf_token() }}',
        action: 'approve',
        customer_name: name,
        note: $('#note').val()
    }).done(function(res) {
        if (res.success) {
            window.location.href = '/verify?code=' + res.verification_code;
        } else {
            alert(res.message);
            $('#btnApprove').prop('disabled', false).html('<i class="fa fa-check-circle"></i> Setuju & Tanda Tangan');
            $('#btnReject').prop('disabled', false);
        }
    }).fail(function(xhr) {
        alert(xhr.responseJSON?.message || 'Terjadi kesalahan');
        $('#btnApprove').prop('disabled', false).html('<i class="fa fa-check-circle"></i> Setuju & Tanda Tangan');
        $('#btnReject').prop('disabled', false);
    });
});

$('#btnReject').on('click', function() {
    const note = $('#note').val().trim();
    if (!note) { alert('Catatan penolakan harus diisi'); $('#note').focus(); return; }
    if (!confirm('Apakah Anda yakin ingin menolak dokumen ini?')) return;

    $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
    $('#btnApprove').prop('disabled', true);

    $.post(submitUrl, {
        _token: '{{ csrf_token() }}',
        action: 'reject',
        note: note
    }).done(function(res) {
        if (res.success) {
            alert('PO berhasil ditolak. Terima kasih atas feedback Anda.');
            window.close();
        } else {
            alert(res.message);
            $('#btnReject').prop('disabled', false).html('<i class="fa fa-times-circle"></i> Tolak');
            $('#btnApprove').prop('disabled', false);
        }
    });
});
</script>
</body>
</html>
