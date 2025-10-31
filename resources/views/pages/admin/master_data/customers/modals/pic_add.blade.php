<div class="modal fade" id="addPicModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Pilih PIC (Bisa Lebih dari Satu)</h4>
                <button type="button" class="close" data-dismiss="modal">×</button>
            </div>
            <form id="add-pic-form">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="customer_id" id="add_pic_customer_id">
                    <input type="hidden" name="pic_id" id="add_pic_input" value="">
                    <div class="form-group">
                        <label>Pilih PIC <span class="text-danger">*</span></label>
                        <div id="add_pic_container"></div>
                        <small class="text-muted">Ketik nama PIC, pilih dari dropdown, bisa pilih banyak.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>