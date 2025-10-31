<div class="modal fade" id="createCustomerModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Tambah Customer</h4>
                <button type="button" class="close" data-dismiss="modal">×</button>
            </div>
            <form id="create-customer-form" action="{{ route('customer.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Prefix</label>
                                <select name="prefix" class="form-control">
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
                                <input type="text" name="name" id="create_name" class="form-control" placeholder="Nama Customer" required oninput="this.value = this.value.toUpperCase()" autocomplete="off">
                                <small id="name-status" class="form-text"></small>
                            </div>
                        </div>

                        <!-- Kolom Telepon -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Telepon</label>
                                <input type="text" name="phone_number" class="form-control" placeholder="Nomor Telepon">
                            </div>
                        </div>

                        <!-- Kolom Email -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" placeholder="email@contoh.com">
                            </div>
                        </div>

                        <!-- Kolom Kota -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kota</label>
                                <input type="text" name="city" class="form-control" placeholder="Kota">
                            </div>
                        </div>

                        <!-- Kolom Alamat -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Alamat</label>
                                <textarea name="address" class="form-control" rows="2" placeholder="Alamat Lengkap"></textarea>
                            </div>
                        </div>

                        <!-- Kolom Catatan -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="note" class="form-control" rows="2" placeholder="Catatan tambahan"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tombol -->
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="create-submit-btn">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
