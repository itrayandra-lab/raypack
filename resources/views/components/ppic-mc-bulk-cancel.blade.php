@props([])
<div class="modal fade" id="modal-bulk-cancel" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="bulk-cancel-title"><i class="fa fa-times"></i> Konfirmasi Pembatalan Massal</h4>
            </div>
            <form id="form-bulk-cancel">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-warning" style="font-size:12px;" id="bulk-cancel-info"></div>
                    <div id="bulk-cancel-items"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger" id="btn-submit-bulk-cancel"><i class="fa fa-times"></i> Ya, Batalkan Semua</button>
                </div>
            </form>
        </div>
    </div>
</div>
