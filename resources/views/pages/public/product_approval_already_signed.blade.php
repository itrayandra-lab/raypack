<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approval Sudah Ditandatangani - PT Lunaray Beauty Factory</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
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
        .header-logo img {
            height: 50px;
        }
        .header-title {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
        }
        .header-subtitle {
            font-size: 12px;
            opacity: 0.9;
            margin: 0;
        }
        .main-content {
            padding: 60px 0;
        }
        .message-card {
            background: #f8f9fa;
            padding: 50px;
            border-radius: 8px;
            border: 2px solid;
            text-align: center;
        }
        .card-approved {
            border-color: #28a745;
            background: #f8fff9;
        }
        .card-rejected {
            border-color: #dc3545;
            background: #fff8f8;
        }
        .icon-container {
            font-size: 80px;
            margin-bottom: 20px;
        }
        .status-approved {
            color: #28a745;
        }
        .status-rejected {
            color: #dc3545;
        }
        .info-box {
            margin: 30px 0;
            padding: 25px;
            background: white;
            border-radius: 6px;
            border: 1px solid #dee2e6;
        }
        .footer {
            background: #f8f9fa;
            padding: 30px 0;
            margin-top: 60px;
            border-top: 1px solid #dee2e6;
        }
        .footer-content {
            text-align: center;
            color: #6c757d;
        }
        .footer-content p {
            margin: 5px 0;
        }
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }
            .header-logo {
                flex-direction: column;
                gap: 10px;
            }
            .message-card {
                padding: 30px 20px;
            }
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
                        <p class="header-subtitle">Sistem Tanda Tangan Digital Product Approval</p>
                    </div>
                </div>
                <div>
                    <i class="fa fa-info-circle" style="font-size: 32px;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="container">
            <div class="row">
                <div class="col-md-8 col-md-offset-2">
                    <div class="message-card {{ $signoff->sign_status === 'approved' ? 'card-approved' : 'card-rejected' }}">
                        <div class="icon-container">
                            @if($signoff->sign_status === 'approved')
                                <i class="fa fa-check-circle status-approved"></i>
                            @else
                                <i class="fa fa-times-circle status-rejected"></i>
                            @endif
                        </div>
                        
                        <h2 style="font-size: 28px; font-weight: 600; margin-bottom: 15px;">
                            @if($signoff->sign_status === 'approved')
                                Approval Sudah Ditandatangani
                            @else
                                Approval Sudah Ditolak
                            @endif
                        </h2>
                        
                        <p class="text-muted" style="font-size: 16px; margin-bottom: 30px;">
                            Dokumen <strong>{{ $approval->approval_no }}</strong> sudah diproses sebelumnya.
                        </p>
                        
                        <div class="info-box">
                            <table style="width: 100%; text-align: left;">
                                <tr>
                                    <td style="padding: 10px; width: 40%; color: #666;"><i class="fa fa-file-text"></i> No. Dokumen</td>
                                    <td style="padding: 10px;"><strong>{{ $approval->approval_no }}</strong></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px; color: #666;"><i class="fa fa-flask"></i> No. Formulasi</td>
                                    <td style="padding: 10px;">{{ $approval->formula->formula_no ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px; color: #666;"><i class="fa fa-cube"></i> Nama Produk</td>
                                    <td style="padding: 10px;"><strong>{{ $approval->formula->product_name ?? '-' }}</strong></td>
                                </tr>
                                @if($signoff->signed_name || $signoff->signedBy)
                                <tr>
                                    <td style="padding: 10px; color: #666;"><i class="fa fa-user"></i> Ditandatangani Oleh</td>
                                    <td style="padding: 10px;">
                                        <strong>{{ $signoff->signed_name ?? $signoff->signedBy->name ?? '-' }}</strong>
                                    </td>
                                </tr>
                                @endif
                                @if($signoff->signed_at)
                                <tr>
                                    <td style="padding: 10px; color: #666;"><i class="fa fa-clock-o"></i> Tanggal & Waktu</td>
                                    <td style="padding: 10px;">{{ $signoff->signed_at->format('d F Y, H:i') }} WIB</td>
                                </tr>
                                @endif
                                <tr>
                                    <td style="padding: 10px; color: #666;"><i class="fa fa-check-square"></i> Status</td>
                                    <td style="padding: 10px;">
                                        @if($signoff->sign_status === 'approved')
                                            <span class="label label-success" style="font-size: 13px; padding: 6px 12px;">
                                                <i class="fa fa-check"></i> Approved
                                            </span>
                                        @else
                                            <span class="label label-danger" style="font-size: 13px; padding: 6px 12px;">
                                                <i class="fa fa-times"></i> Rejected
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        @if($signoff->note)
                        <div style="margin: 20px 0; padding: 20px; background: white; border-radius: 6px; border-left: 4px solid #ffc107; text-align: left;">
                            <p style="margin: 0; font-weight: 600; color: #856404;"><i class="fa fa-comment"></i> Catatan:</p>
                            <p style="margin: 10px 0 0 0; color: #333;">{{ $signoff->note }}</p>
                        </div>
                        @endif
                        
                        @if($signoff->sign_status === 'approved' && $signoff->verification_code)
                        <div style="margin-top: 30px;">
                            <a href="/verify?code={{ $signoff->verification_code }}" class="btn btn-primary btn-lg">
                                <i class="fa fa-certificate"></i> Lihat Verifikasi Digital
                            </a>
                        </div>
                        @endif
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
                <p style="font-size: 12px; margin-top: 10px;">
                    Sistem ini digunakan untuk tanda tangan digital pada dokumen resmi perusahaan
                </p>
            </div>
        </div>
    </div>
</body>
</html>
