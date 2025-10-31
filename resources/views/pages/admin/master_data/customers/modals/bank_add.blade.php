<div class="modal fade" id="addBankModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Tambah Rekening Bank</h4>
                <button type="button" class="close" data-dismiss="modal">×</button>
            </div>
            <form id="add-bank-form" method="POST">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="customer_id" id="add_bank_customer_id">
                    <div class="form-group">
                        <label>Nama Pemilik Rekening <span class="text-danger">*</span></label>
                        <input type="text" name="account_owner_name" class="form-control" placeholder="Nama sesuai buku tabungan" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Bank <span class="text-danger">*</span></label>
                        <input type="text" name="bank" class="form-control" placeholder="Contoh: BCA, BRI, Mandiri" required>
                    </div>
                    <div class="form-group">
                        <label>Nomor Rekening <span class="text-danger">*</span></label>
                        <input type="text" name="account_number" class="form-control" placeholder="1234567890" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-plus"></i> Tambah
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>