<div class="modal fade" id="chat-action-modal-pr" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-shopping-cart"></i> Ajukan Pengadaan: <strong id="chat-pr-name"></strong></h4>
            </div>
            <form>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Qty Pengajuan <span class="text-danger">*</span></label>
                        <input type="number" id="chat-pr-qty" class="form-control" step="0.001" min="0.001" required>
                    </div>
                    <div class="form-group">
                        <label>Supplier</label>
                        <select id="chat-pr-supplier" class="form-control">
                            <option value="">-- Pilih Supplier (Opsional) --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Dibutuhkan <span class="text-danger">*</span></label>
                        <input type="date" id="chat-pr-required-date" class="form-control" required>
                    </div>
                    <input type="hidden" name="submission_type" value="purchasing">
                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea id="chat-pr-notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-warning" id="chat-pr-submit"><i class="fa fa-paper-plane"></i> Ajukan Pembelian</button>
                </div>
            </form>
        </div>
    </div>
</div>
