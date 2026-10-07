<style>
    /* Modal Tambah Stok: body scroll bila tinggi melebihi layar */
    #stockModal .modal-body {
        max-height: calc(100vh - 200px);
        overflow-y: auto;
    }
</style>
<div class="modal fade" id="stockModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Tambah Stok <span id="stockModalCategory"></span> <span id="stockModalProduct"></span></h4>
            </div>
            <form id="addStockForm">
                <div class="modal-body">
                    <div class="alert alert-success" style="margin-bottom:15px;">
                        <i class="fa fa-check-circle"></i>
                        Stok dibuat dengan status <strong>Release</strong> dan dus langsung
                        <strong>diterima</strong> — detik itu juga bisa dipilih di surat jalan.
                    </div>
                    <input type="hidden" id="stk_category" name="category">
                    <input type="hidden" id="stk_product_id" name="product_id">
                    <input type="hidden" id="stk_ingredient_id" name="ingredient_id">
                    <input type="hidden" id="stk_packaging_id" name="packaging_id">

                    {{-- Khusus Finish Good: pilih batch produksi --}}
                    <div class="form-group" id="stk-production-wrap">
                        <label>Batch Produksi <span class="text-danger">*</span></label>
                        <select class="form-control" id="stk_production_item_id" name="production_item_id">
                            <option value="">-- Pilih Batch Produksi --</option>
                        </select>
                        <small class="text-muted">Stok finish good wajib menempel ke batch produksi yang sudah ada</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No. Batch <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="stk_batch_number" name="batch_number" required placeholder="Nomor batch stok">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Total Qty <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="stk_qty_total" name="qty_total" required min="0.001" step="any" placeholder="0">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Satuan (UOM) <span class="text-danger">*</span></label>
                                <select class="form-control" id="stk_uom_id" name="uom_id" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    @foreach($uoms ?? [] as $uom)
                                        <option value="{{ $uom->id }}">{{ $uom->name }}{{ $uom->symbol ? ' (' . $uom->symbol . ')' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6" id="stk-expiry-wrap">
                            <div class="form-group">
                                <label>Tanggal Expired</label>
                                <input type="date" class="form-control" id="stk_expiry_date" name="expiry_date">
                            </div>
                        </div>
                    </div>

                    {{-- Rincian dus (wajib untuk Finish Good) --}}
                    <div id="stk-dus-wrap">
                        <label>Daftar Dus <span class="text-danger">*</span> <small class="text-muted">(total qty dus harus = total qty)</small></label>
                        <table class="table table-bordered table-condensed" id="stk-dus-table">
                            <thead>
                                <tr>
                                    <th style="width:80px;">No. Dus</th>
                                    <th>Qty per Dus</th>
                                    <th style="width:40px;"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot>
                                <tr>
                                    <th class="text-right">Total</th>
                                    <th id="stk-dus-total">0</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                        <button type="button" class="btn btn-default btn-sm" id="btn-add-dus-row">
                            <i class="fa fa-plus"></i> Tambah Dus
                        </button>
                    </div>

                    <div class="form-group" style="margin-top:15px;">
                        <label>Catatan</label>
                        <input type="text" class="form-control" id="stk_note" name="note" placeholder="Catatan stok (opsional)">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-save"></i> Simpan Stok
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
