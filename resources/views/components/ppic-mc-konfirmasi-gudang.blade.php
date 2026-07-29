@props(['poItem', 'po' => null])
@php
    $_brandN = $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : '-';
    $_prodN = $poItem->product ? $poItem->product->name : '-';
    $_poN = $po ? $po->po_number : '-';
    $_prodDisplayModal = $_brandN . ' ' . $_prodN;
@endphp
<div class="modal fade" id="modal-konfirmasi-gudang" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-comments text-info"></i> Konfirmasi ke Gudang</h4>
            </div>
            <form id="form-konfirmasi-gudang" method="POST">
                @csrf
                <input type="hidden" name="detail_id" id="konfirmasi-detail-id">
                <input type="hidden" name="qty_kebutuhan" id="konfirmasi-qty-hidden">
                <input type="hidden" name="prod_display" id="konfirmasi-prod-display" value="{{ $_prodDisplayModal }}">
                <input type="hidden" name="po_number" id="konfirmasi-po" value="{{ $_poN }}">
                <div class="modal-body">
                    <table class="table table-bordered table-condensed" style="margin-bottom:8px;">
                        <tr><th style="width:30%;">Produk</th><td>{{ $_prodDisplayModal }}</td></tr>
                        <tr><th>PO Produksi</th><td>{{ $_poN }}</td></tr>
                        <tr><th>Bahan</th><td><strong id="konfirmasi-nama-bahan"></strong></td></tr>
                        <tr><th>Kebutuhan</th><td id="konfirmasi-qty"></td></tr>
                    </table>
                    <div id="konfirmasi-status" style="display:none;margin-bottom:8px;"></div>
                    <div class="form-group">
                        <label>Kirim ke <span class="text-danger">*</span></label>
                        <select name="receiver_id" id="konfirmasi-receiver" class="form-control" required>
                            <option value="">-- Pilih Penerima --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Pesan <span class="text-danger">*</span></label>
                        <textarea name="notes" class="form-control" rows="3" required placeholder="Tanyakan ketersediaan bahan..." id="konfirmasi-notes"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info"><i class="fa fa-paper-plane"></i> Kirim</button>
                </div>
            </form>
        </div>
    </div>
</div>
