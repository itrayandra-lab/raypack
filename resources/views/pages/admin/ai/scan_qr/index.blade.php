@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-6 col-md-offset-3">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-qrcode"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body text-center">
                <div id="qr-reader" style="width: 100%; max-width: 500px; margin: 0 auto;"></div>
                <div id="qr-result" class="mt-3" style="display:none;">
                    <hr>
                    <h4>Hasil Scan:</h4>
                    <div class="alert alert-success" id="qr-result-text"></div>
                </div>
                <div class="mt-3">
                    <button id="btn-copy" class="btn btn-info btn-sm" style="display:none;">
                        <i class="fa fa-copy"></i> Salin
                    </button>
                    <button id="btn-reset" class="btn btn-default btn-sm" style="display:none;">
                        <i class="fa fa-refresh"></i> Scan Lagi
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script>
$(document).ready(function () {
    var html5QrCode = new Html5Qrcode("qr-reader");

    function onScanSuccess(decodedText, decodedResult) {
        html5QrCode.stop().then(function () {
            $('#qr-result').show();
            $('#qr-result-text').text(decodedText);
            $('#btn-copy').show();
            $('#btn-reset').show();
        }).catch(function (err) {
            console.error(err);
        });
    }

    html5QrCode.start(
        { facingMode: "environment" },
        { fps: 10, qrbox: { width: 250, height: 250 } },
        onScanSuccess
    ).catch(function (err) {
        $('#qr-reader').html('<div class="alert alert-danger">Gagal mengakses kamera: ' + err + '</div>');
    });

    $('#btn-copy').on('click', function () {
        var text = $('#qr-result-text').text();
        navigator.clipboard.writeText(text).then(function () {
            Swal.fire('Tersalin', 'Hasil scan berhasil disalin', 'success');
        }).catch(function () {
            prompt('Salin manual:', text);
        });
    });

    $('#btn-reset').on('click', function () {
        $('#qr-result').hide();
        $('#qr-result-text').text('');
        $('#btn-copy').hide();
        $('#btn-reset').hide();
        html5QrCode.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: { width: 250, height: 250 } },
            onScanSuccess
        ).catch(function (err) {
            $('#qr-reader').html('<div class="alert alert-danger">Gagal mengakses kamera: ' + err + '</div>');
        });
    });
});
</script>
@endpush