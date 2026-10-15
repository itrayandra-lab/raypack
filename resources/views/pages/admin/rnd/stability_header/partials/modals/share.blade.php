{{-- Modal Bagikan Link (Copy / Scan QR) --}}
<div class="modal fade" id="shareLinkModal" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-share-alt"></i> Bagikan File Stabtest</h4>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs" role="tablist" style="margin-bottom:14px;">
                    <li role="presentation" class="active">
                        <a href="#shareTabCopy" role="tab" data-toggle="tab"><i class="fa fa-link"></i> Copy Link</a>
                    </li>
                    <li role="presentation">
                        <a href="#shareTabQr" role="tab" data-toggle="tab"><i class="fa fa-qrcode"></i> Scan QR</a>
                    </li>
                </ul>
                <div class="tab-content">
                    <div role="tabpanel" class="tab-pane active" id="shareTabCopy">
                        <div class="input-group">
                            <input type="text" class="form-control" id="shareLinkInput" readonly>
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-primary" id="btnCopyShareLink">
                                    <i class="fa fa-copy"></i> Copy
                                </button>
                            </span>
                        </div>
                        <small class="text-muted" style="display:block;margin-top:8px;">
                            Siapa pun dengan link ini bisa melihat &amp; mengunggah file (tidak bisa menghapus).
                        </small>
                    </div>
                    <div role="tabpanel" class="tab-pane" id="shareTabQr">
                        <div id="shareQrLoading" class="text-center" style="padding:35px 0;color:#6b7c8b;display:none;">
                            <i class="fa fa-spinner fa-spin" style="font-size:34px;"></i>
                            <p style="margin-top:10px;margin-bottom:0;">Membuat QR...</p>
                        </div>
                        <div class="text-center" id="shareQrWrap" style="display:none;">
                            <img id="shareQrImg" alt="QR Code" style="width:260px;height:260px;border:1px solid #e5e9ee;border-radius:8px;padding:8px;background:#fff;">
                            <small class="text-muted" style="display:block;margin-top:10px;">
                                Pindai QR untuk membuka halaman upload file.
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="display:flex;justify-content:space-between;align-items:center;">
                <button type="button" class="btn btn-danger btn-xs" id="btnRevokeShareLink">
                    <i class="fa fa-ban"></i> Cabut Link
                </button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
