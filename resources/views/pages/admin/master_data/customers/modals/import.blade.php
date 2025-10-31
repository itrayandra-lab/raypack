<div class="modal fade" id="importCustomerModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Impor Customer dari Excel</h4>
                <button type="button" class="close" data-dismiss="modal">×</button>
            </div>
            <form id="import-customer-form" action="{{ route('customer.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Pilih File Excel (.xlsx / .xls)</label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
                        <small class="form-text text-muted mt-2">
                            <strong>Format Kolom:</strong><br>
                            B: Nama, C: Email, D: Telepon, E: Alamat, F: Kota, G: Catatan
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="import-submit-btn">
                        <i class="fa fa-upload"></i> Impor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>