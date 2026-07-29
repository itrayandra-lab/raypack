@props(['poItem'])
<div class="modal fade" id="modal-ajukan" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-shopping-cart"></i> Ajukan Pengadaan: <strong id="ajukan-nama-title"></strong></h4>
            </div>
            <form id="form-ajukan" method="POST">
                @csrf
                <input type="hidden" name="detail_id" id="ajukan-detail-id">
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        <i class="fa fa-info-circle"></i> Kekurangan: <strong id="ajukan-kekurangan-info"></strong>
                    </div>
                    <div class="form-group">
                        <label>Qty Pengajuan <span class="text-danger">*</span></label>
                        <input type="number" name="qty" id="ajukan-qty" class="form-control" step="0.001" min="0.001" required>
                    </div>
                    <div class="form-group">
                        <label>Supplier</label>
                        <select name="supplier_id" id="ajukan-supplier" class="form-control">
                            <option value="">-- Pilih Supplier (Opsional) --</option>
                        </select>
                        <small class="text-muted">Pilih supplier jika sudah tahu supplier yang diinginkan</small>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Dibutuhkan <span class="text-danger">*</span></label>
                        <input type="date" name="required_date" class="form-control" value="{{ date('Y-m-d', strtotime('+7 days')) }}" required>
                    </div>
                    <input type="hidden" name="submission_type" value="purchasing">
                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea name="notes" class="form-control" rows="2">Pengajuan dari PPIC untuk Brand {{ $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : '-' }} Produk {{ $poItem->product ? $poItem->product->name : '-' }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning"><i class="fa fa-paper-plane"></i> Ajukan Pembelian</button>
                </div>
            </form>
        </div>
    </div>
</div>
