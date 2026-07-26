@props(['poItem'])
<div class="modal fade" id="modal-bulk-booking" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-bookmark"></i> Booking Massal Bahan Baku</h4>
            </div>
            <form id="form-bulk-booking">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        <i class="fa fa-info-circle"></i>
                        Sistem akan otomatis memilih batch terbaik (FEFO) untuk setiap bahan baku. Periksa dan konfirmasi untuk booking massal.
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Keterangan untuk semua booking...">Booking massal dari PPIC untuk Brand {{ $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : '-' }} Produk {{ $poItem->product ? $poItem->product->name : '-' }}</textarea>
                    </div>
                    <hr>
                    <div id="bulk-booking-loading" class="text-center" style="padding:30px;display:none;">
                        <i class="fa fa-spinner fa-spin fa-2x text-muted"></i>
                        <p class="text-muted" style="margin-top:10px;">Mencari batch terbaik...</p>
                    </div>
                    <div id="bulk-booking-items">
                        <h5><i class="fa fa-list"></i> Bahan Baku yang Akan Dibooking:</h5>
                        <table class="table table-bordered table-condensed" id="bulk-booking-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Bahan Baku</th>
                                    <th>Kebutuhan</th>
                                    <th>Batch Terpilih</th>
                                    <th>Qty Diambil</th>
                                    <th>Sisa Stok</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="bulk-booking-tbody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btn-submit-bulk-booking" disabled><i class="fa fa-bookmark"></i> Konfirmasi Booking Semua</button>
                </div>
            </form>
        </div>
    </div>
</div>
