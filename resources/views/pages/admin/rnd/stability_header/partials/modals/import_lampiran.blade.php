<!-- Modal Import Lampiran dari stabtest lain -->
<div class="modal fade" id="importLampiranModal" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-download"></i> Import Lampiran dari Stabtest Lain</h4>
            </div>
            <div class="modal-body">
                <div class="alert alert-info" style="margin-bottom:15px;">
                    <i class="fa fa-info-circle"></i>
                    Pilih stabtest sumber, lalu centang lampiran yang ingin diimport.
                    Tanggal mengikuti titik stabtest ini. Lampiran non-gambar tidak akan tampil di print.
                </div>

                <div class="form-group">
                    <label for="importLampiranSourceHeader">Stabtest Sumber <span class="text-danger">*</span></label>
                    <select id="importLampiranSourceHeader" class="form-control" style="width:100%;"></select>
                </div>

                <div id="importLampiranInfo" class="text-muted" style="display:none;margin-bottom:8px;"></div>

                <div id="importLampiranWrapper" style="display:none;">
                    <div class="table-responsive" style="max-height:340px;overflow-y:auto;">
                        <table class="table table-bordered table-striped table-condensed" style="margin:0;">
                            <thead>
                                <tr>
                                    <th width="40" style="text-align:center;">
                                        <input type="checkbox" id="importLampiranCheckAll" title="Pilih semua">
                                    </th>
                                    <th>Minggu</th>
                                    <th>Tanggal Sumber</th>
                                    <th style="text-align:center;">Gambar</th>
                                    <th>Nama File</th>
                                    <th>Tipe</th>
                                    <th>Ukuran</th>
                                </tr>
                            </thead>
                            <tbody id="importLampiranBody"></tbody>
                        </table>
                    </div>
                </div>

                <div id="importLampiranEmpty" class="text-center text-muted" style="padding:15px 0;">
                    Pilih stabtest sumber untuk melihat lampiran.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-warning" id="btnSubmitImportLampiran" disabled>
                    <i class="fa fa-download"></i> Import (<span id="importLampiranSelectedCount">0</span>)
                </button>
            </div>
        </div>
    </div>
</div>
