@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-6 col-md-offset-3">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-qrcode"></i> {{ $pageTitle }}</h3>
            </div>
            <div class="panel-body">
                <div class="form-group">
                    <label>Scan / Masukkan Kode QR</label>
                    <div class="input-group">
                        <input type="text" id="scan-input" class="form-control" placeholder="Scan QR atau masukkan UUID..." autofocus>
                        <span class="input-group-btn">
                            <button type="button" id="btn-scan-go" class="btn btn-primary"><i class="fa fa-search"></i> Cari</button>
                        </span>
                    </div>
                    <p class="help-block">Scan QR code pada label dus atau masukkan UUID secara manual.</p>
                </div>
                <div id="scan-result" style="display:none;"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    function lookup(uuid) {
        uuid = uuid.trim();
        if (!uuid) return;
        window.location.href = '{{ url("scan") }}/' + encodeURIComponent(uuid);
    }

    $('#btn-scan-go').on('click', function () {
        lookup($('#scan-input').val());
    });

    $('#scan-input').on('keypress', function (e) {
        if (e.which === 13) {
            lookup($(this).val());
        }
    });

    $('#scan-input').focus();
});
</script>
@endpush