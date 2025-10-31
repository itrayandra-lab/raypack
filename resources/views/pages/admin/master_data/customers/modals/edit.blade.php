<div class="modal fade" id="editCustomerModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Customer</h4>
                <button type="button" class="close" data-dismiss="modal">×</button>
            </div>
            <form id="edit-customer-form" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row">
                        <!-- Kolom Julukan Perusahaan -->
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Prefix</label>
                                <select name="prefix" id="edit_prefix" class="form-control">
                                    <option value="">-- Pilih --</option>
                                    @foreach (greeting_prefixes() as $prefix)
                                        <option value="{{ $prefix }}">{{ $prefix }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>


                        <!-- Kolom Nama -->
                        <div class="col-md-9">
                            <div class="form-group">
                                <label>Nama <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="edit_name" class="form-control" required oninput="this.value = this.value.toUpperCase()" autocomplete="off">
                                <small id="edit-name-status" class="form-text"></small>
                            </div>
                        </div>

                        <!-- Kolom Telepon -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Telepon</label>
                                <input type="text" name="phone_number" id="edit_phone_number" class="form-control">
                            </div>
                        </div>

                        <!-- Kolom Email -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" id="edit_email" class="form-control">
                            </div>
                        </div>

                        <!-- Kolom Kota -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kota</label>
                                <input type="text" name="city" id="edit_city" class="form-control">
                            </div>
                        </div>

                        <!-- Kolom Alamat -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Alamat</label>
                                <textarea name="address" id="edit_address" class="form-control" rows="2"></textarea>
                            </div>
                        </div>

                        <!-- Kolom Catatan -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="note" id="edit_note" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tombol -->
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="edit-submit-btn">
                        <i class="fa fa-save"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
