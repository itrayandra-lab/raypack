<div class="modal fade" id="editPicModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Ubah PIC</h4>
                <button type="button" class="close" data-dismiss="modal">×</button>
            </div>
            <form id="edit-pic-form">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <input type="hidden" name="pic_id" id="edit_pic_input" value="">
                    <label>Pilih PIC</label>
                    <div class="form-group">
                        <div id="edit_pic_container"></div>
                        <small class="text-muted">Hapus yang tidak diinginkan, tambah yang baru.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>