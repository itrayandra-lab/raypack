<div class="modal fade" id="editBankModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Rekening Bank</h4>
                <button type="button" class="close" data-dismiss="modal">×</button>
            </div>
            <form id="edit-bank-form" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Pemilik</label>
                        <input type="text" name="account_owner_name" id="edit_account_owner_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Bank</label>
                        <input type="text" name="bank" id="edit_bank" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Nomor Rekening</label>
                        <input type="text" name="account_number" id="edit_account_number" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>