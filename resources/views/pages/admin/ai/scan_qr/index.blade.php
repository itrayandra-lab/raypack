@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-6 col-md-offset-3">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title" style="margin:0;"><i class="fa fa-qrcode"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">

                {{-- Scanner --}}
                <div id="scan-wrap" class="text-center">
                    <p class="text-muted" style="margin-bottom:12px;">
                        <i class="fa fa-camera"></i> Arahkan kamera ke <strong>QR code</strong> pada label dus.
                    </p>
                    <div id="qr-reader" style="width:100%; max-width:500px; margin:0 auto; border-radius:10px; overflow:hidden;"></div>
                    <div class="scan-hint">
                        <span class="dot-pulse"></span> Kamera aktif — menunggu QR terdeteksi...
                    </div>
                </div>

                {{-- Error kamera --}}
                <div id="qr-error" style="display:none;"></div>

                {{-- Hasil Scan --}}
                <div id="qr-result" style="display:none;">
                    <div class="scan-result-card">
                        <div class="scan-result-head">
                            <div class="scan-result-icon"><i class="fa fa-check"></i></div>
                            <div>
                                <h4 style="margin:0;">QR Berhasil Dipindai</h4>
                                <div class="text-muted" style="font-size:12px;" id="qr-result-type"></div>
                            </div>
                        </div>
                        <div class="scan-result-url" id="qr-result-text"></div>
                        <div class="scan-result-actions">
                            <a href="#" id="btn-open" class="btn btn-success" target="_blank" rel="noopener">
                                <i class="fa fa-external-link"></i> Buka Link
                            </a>
                            <a href="#" id="btn-open-same" class="btn btn-primary" style="display:none;">
                                <i class="fa fa-sign-in"></i> Buka di Tab Ini
                            </a>
                            <button type="button" id="btn-copy" class="btn btn-info">
                                <i class="fa fa-copy"></i> Salin
                            </button>
                            <button type="button" id="btn-reset" class="btn btn-default">
                                <i class="fa fa-refresh"></i> Scan Lagi
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
    #qr-reader { border: 2px dashed #cbd2d9; border-radius: 10px; min-height: 240px; }
    #qr-reader video { border-radius: 8px; }
    .scan-hint { margin-top: 12px; font-size: 12px; color: #8896a4; }
    .dot-pulse { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #01ba9a; margin-right: 6px; animation: dotPulse 1.2s infinite; }
    @keyframes dotPulse {
        0% { opacity: 1; transform: scale(1); }
        50% { opacity: .35; transform: scale(.75); }
        100% { opacity: 1; transform: scale(1); }
    }
    .scan-result-card { border: 1px solid #e3e9ef; border-radius: 10px; padding: 18px; background: #fbfdff; text-align: left; }
    .scan-result-head { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
    .scan-result-icon { width: 46px; height: 46px; border-radius: 50%; background: #01ba9a; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; box-shadow: 0 4px 10px rgba(1, 186, 154, .35); }
    .scan-result-url { font-family: Menlo, Consolas, monospace; font-size: 13px; background: #fff; border: 1px solid #e3e9ef; border-radius: 8px; padding: 10px 12px; word-break: break-all; color: #2b3a4a; margin-bottom: 14px; }
    .scan-result-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .scan-result-actions .btn { border-radius: 6px; }
</style>
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function () {
    var scanner = null;
    var currentText = '';

    function normalizeUrl(text) {
        text = (text || '').trim();
        if (/^https?:\/\//i.test(text)) return text;
        if (/^\/(?!\/)\S*$/.test(text)) return window.location.origin + text;
        if (/^[\w.-]+\.[a-z]{2,}(\/\S*)?$/i.test(text)) return 'https://' + text;
        return null;
    }

    function stopScanner() {
        if (!scanner) return Promise.resolve();
        return scanner.stop().then(function () {
            return scanner.clear();
        }).catch(function () {
        });
    }

    function startScanner() {
        $('#qr-error').hide().html('');
        $('#qr-result').hide();
        $('#scan-wrap').show();
        $('#qr-result-text').text('');
        currentText = '';

        scanner = new Html5Qrcode("qr-reader");
        scanner.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: { width: 250, height: 250 } },
            onScanSuccess
        ).catch(function (err) {
            $('#scan-wrap').hide();
            $('#qr-error').show().html(
                '<div class="alert alert-danger" style="text-align:left;">' +
                '<i class="fa fa-video-camera"></i> <strong>Gagal mengakses kamera.</strong><br>' +
                '<span style="font-size:12px;">' + err + '</span><br>' +
                '<button type="button" class="btn btn-default btn-xs" id="btn-retry" style="margin-top:8px;">' +
                '<i class="fa fa-refresh"></i> Coba Lagi</button>' +
                '</div>'
            );
        });
    }

    function onScanSuccess(decodedText) {
        currentText = decodedText;
        stopScanner();

        var url = normalizeUrl(decodedText);

        $('#qr-result-text').text(decodedText);
        $('#scan-wrap').hide();
        $('#qr-result').show();

        if (url) {
            $('#qr-result-type').html('<i class="fa fa-link"></i> Link terdeteksi');
            $('#btn-open').attr('href', url).show();

            if (url.indexOf(window.location.origin) === 0) {
                $('#btn-open-same').attr('href', url).show();
            } else {
                $('#btn-open-same').hide();
            }
        } else {
            $('#qr-result-type').html('<i class="fa fa-font"></i> Teks biasa (bukan link)');
            $('#btn-open, #btn-open-same').hide();
        }
    }

    $('#btn-copy').on('click', function () {
        if (!currentText) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(currentText).then(function () {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Hasil scan disalin',
                    showConfirmButton: false,
                    timer: 1600
                });
            }).catch(function () {
                prompt('Salin manual:', currentText);
            });
        } else {
            prompt('Salin manual:', currentText);
        }
    });

    $('#btn-reset').on('click', function () {
        startScanner();
    });

    $(document).on('click', '#btn-retry', function () {
        startScanner();
    });

    startScanner();
});
</script>
@endpush
