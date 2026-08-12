@props(['poItem', 'po' => null])
@php
    $_brandN = $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : '-';
    $_prodN = $poItem->product ? $poItem->product->name : '-';
    $_poN = $po ? $po->po_number : '-';
    $_prodDisplayModal = $_brandN . ' ' . $_prodN;
@endphp
<div class="modal fade" id="modal-bulk-konfirmasi" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-comments text-info"></i> Konfirmasi Gudang Massal</h4>
            </div>
            <form id="form-bulk-konfirmasi">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        <i class="fa fa-info-circle"></i>
                        Semua item di bawah akan dikirimkan ke staff gudang yang sama. Setiap item akan menjadi satu pesan terpisah.
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kirim ke <span class="text-danger">*</span></label>
                                <select name="receiver_id" id="bulk-konfirmasi-receiver" class="form-control" required>
                                    <option value="">-- Pilih Penerima --</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Template Pesan</label>
                                <textarea id="bulk-konfirmasi-notes-template" class="form-control" rows="7">Mohon cek ketersediaan bahan berikut:

*Bahan:* {nama_bahan}
*Supplier:* {supplier}
*Kebutuhan:* {qty_kebutuhan} gr
*Kekurangan:* {qty} gr
*Stok tersedia saat ini:* {stok_tersedia} gr
*Produk:* {{ $_prodDisplayModal }}
*PO:* {{ $_poN }}

Tolong cek segera.</textarea>
                                <small class="text-muted">Gunakan <code>{nama_bahan}</code>, <code>{supplier}</code>, <code>{qty_kebutuhan}</code>, <code>{qty}</code>, dan <code>{stok_tersedia}</code> untuk placeholder.</small>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <h5><i class="fa fa-list"></i> Item yang Akan Dikonfirmasi:</h5>
                    <table class="table table-bordered table-condensed" id="bulk-konfirmasi-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Bahan Baku</th>
                                <th>Qty Kekurangan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="bulk-konfirmasi-tbody"></tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info" id="btn-submit-bulk-konfirmasi"><i class="fa fa-paper-plane"></i> Kirim Semua</button>
                </div>
            </form>
        </div>
    </div>
</div>
