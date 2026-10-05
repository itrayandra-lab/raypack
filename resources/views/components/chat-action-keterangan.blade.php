<div class="modal fade" id="modal-keterangan-konfirmasi" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-comments"></i> Konfirmasi Ketersediaan</h4>
            </div>
            <form id="form-keterangan-konfirmasi" data-url="{{ route('discussion.action-request.resolve') }}">
                <div class="modal-body">
                    <input type="hidden" id="keterangan-action-id">
                    <input type="hidden" id="keterangan-response">
                    <input type="hidden" id="keterangan-action-type">
                    <div class="alert alert-info" style="font-size:13px;margin-bottom:12px;">
                        Anda menjawab: <strong id="keterangan-response-label">-</strong>
                    </div>
                    <div class="form-group">
                        <label>Keterangan <small class="text-muted">(opsional)</small></label>
                        <textarea id="keterangan-textarea" class="form-control" rows="3" maxlength="1000" placeholder="Tulis keterangan untuk pengirim..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btn-submit-keterangan">
                        <i class="fa fa-paper-plane"></i> Kirim Konfirmasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>