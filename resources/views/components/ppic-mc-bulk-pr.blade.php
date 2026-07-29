@props(['poItem'])
<div class="modal fade" id="modal-bulk-pr" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-shopping-cart"></i> Ajukan Pembelian Massal</h4>
            </div>
            <form id="form-bulk-pr">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        <i class="fa fa-info-circle"></i>
                        Semua item di bawah akan diajukan sebagai <strong>Purchase Request</strong> terpisah dengan tanggal dibutuhkan yang sama.
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal Dibutuhkan <span class="text-danger">*</span></label>
                                <input type="date" name="required_date" class="form-control" value="{{ date('Y-m-d', strtotime('+7 days')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="notes" class="form-control" rows="2">Pengajuan massal dari PPIC untuk Brand {{ $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : '-' }} Produk {{ $poItem->product ? $poItem->product->name : '-' }}</textarea>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <h5><i class="fa fa-list"></i> Item yang Akan Diajukan:</h5>
                    <table class="table table-bordered table-condensed" id="bulk-pr-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Bahan Baku</th>
                                <th>Qty Kekurangan</th>
                                <th>Qty Diajukan</th>
                                <th>Supplier</th>
                            </tr>
                        </thead>
                        <tbody id="bulk-pr-tbody"></tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning"><i class="fa fa-paper-plane"></i> Ajukan Semua</button>
                </div>
            </form>
        </div>
    </div>
</div>
