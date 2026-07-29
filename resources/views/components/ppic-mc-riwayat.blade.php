@props([])
<div class="modal fade" id="modal-riwayat" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">
                    <i class="fa fa-history"></i> Riwayat Perubahan
                    <small class="text-muted">Cek Bahan Baku</small>
                </h4>
            </div>
            <div class="modal-body" id="riwayat-body">
                <div class="text-center" style="padding:30px;">
                    <i class="fa fa-spinner fa-spin fa-2x text-muted"></i>
                    <p class="text-muted" style="margin-top:10px;">Memuat data...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
