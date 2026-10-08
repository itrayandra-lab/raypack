<div class="modal fade" id="addAddressModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Tambah Alamat Pengiriman</h4>
            </div>
            <form id="addAddressForm">
                <div class="modal-body">
                    <div class="alert alert-info" style="margin-bottom:15px;">
                        <i class="fa fa-info-circle"></i>
                        Alamat akan disimpan ke customer: <strong id="addAddressCustomerName">-</strong>
                        dan tampil di CRM &gt; Customers &gt; tab Alamat Pengiriman.
                    </div>
                    <div class="form-group">
                        <label>Nama Alamat <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="addr_name" name="name"
                               placeholder="Contoh: Alamat Kantor, Gudang, Rumah" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Penerima</label>
                        <input type="text" class="form-control" id="addr_receiver_name" name="receiver_name"
                               placeholder="Nama penerima / contact person (otomatis terisi di surat jalan)">
                    </div>
                    <div class="form-group">
                        <label>No. Telepon</label>
                        <input type="text" class="form-control" id="addr_phone_number" name="phone_number"
                               placeholder="No. telepon penerima" maxlength="20">
                    </div>
                    <div class="form-group">
                        <label>Alamat <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="addr_address" name="address" rows="3"
                                  placeholder="Alamat lengkap pengiriman" required></textarea>
                    </div>
                    <div class="checkbox checkbox-success">
                        <input type="checkbox" id="addr_is_primary" name="is_primary" value="1">
                        <label for="addr_is_primary">Jadikan alamat utama</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-save"></i> Simpan Alamat
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
