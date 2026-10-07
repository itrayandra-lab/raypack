<div class="modal fade" id="batchModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Pilih Batch Produksi <span id="batchModalProduct"></span></h4>
            </div>
            <div class="modal-body">
                <div id="batchModalAlert"></div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="batchModalTable">
                        <thead>
                            <tr>
                                <th style="width:30px;">Pilih</th>
                                <th>No Batch</th>
                                <th>Nama Produk</th>
                                <th>Qty Tersedia</th>
                                <th>Informasi Dus</th>
                                <th style="width:110px;">Qty Kirim</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-default" id="btn-add-without-batch">Tambah Tanpa Batch</button>
                <button type="button" class="btn btn-primary" id="btn-apply-batch"><i class="fa fa-check"></i> Terapkan</button>
            </div>
        </div>
    </div>
</div>
