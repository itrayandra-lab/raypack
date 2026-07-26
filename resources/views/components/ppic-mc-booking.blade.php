@props(['poItem'])
<div class="modal fade" id="modal-booking" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-bookmark"></i> Booking: <strong id="booking-nama-title"></strong></h4>
            </div>
            <form id="form-booking" method="POST" class="form-alokasi" data-qty-kebutuhan="" data-uom=""
@php
    $brandNd = $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : null;
    $prodNd = $poItem->product ? $poItem->product->name : '-';
    $prodDisplayBooking = $brandNd ? $brandNd . ' ' . $prodNd : $prodNd;
@endphp
            data-produk="{{ $prodDisplayBooking }}">
                @csrf
                <input type="hidden" name="formula_detail_id" id="booking-detail-id">
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        Kebutuhan: <strong id="booking-kebutuhan-info"></strong>
                        &nbsp;·&nbsp; Sisa Stok: <strong id="booking-sisa-stok-info"></strong>
                        &nbsp;·&nbsp; Total Dialokasi: <strong id="booking-total-alokasi">0</strong>
                        &nbsp;·&nbsp; <span id="booking-status" style="display:none;"></span>
                    </div>
                    <div id="booking-batch-rows">
                        <div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">
                            <div class="row">
                                <div class="col-md-7">
                                    <div class="form-group" style="margin-bottom:6px;">
                                        <label style="font-size:12px;">Batch <span class="text-danger">*</span></label>
                                        <select class="form-control batch-select-ajax" name="batches[0][stock_id]" data-row-idx="0" required>
                                            <option value="">-- Pilih Batch --</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group" style="margin-bottom:6px;">
                                        <label style="font-size:12px;">Qty <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="number" class="form-control batch-qty" name="batches[0][qty]" step="0.001" min="0.001" required placeholder="0">
                                            <span class="input-group-addon uom-label"></span>
                                        </div>
                                        <small class="batch-qty-hint" style="font-size:11px;"></small>
                                    </div>
                                </div>
                                <div class="col-md-1" style="padding-top:22px;">
                                    <button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" disabled><i class="fa fa-times"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-info btn-xs btn-add-batch-row"><i class="fa fa-plus"></i> Tambah Batch</button>
                    <div class="form-group" style="margin-top:10px;">
                        <label>Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Keterangan (opsional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fa fa-bookmark"></i> Konfirmasi Booking</button>
                </div>
            </form>
        </div>
    </div>
</div>
