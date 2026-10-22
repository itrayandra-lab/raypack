<!-- Modal Import Stabtest dari stabtest lain -->
<div class="modal fade" id="importStabtestModal" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-download"></i> Import Proses dari Stabtest Lain</h4>
            </div>
            <div class="modal-body">
                <div class="alert alert-info" style="margin-bottom:15px;">
                    <i class="fa fa-info-circle"></i>
                    Pilih stabtest sumber, lalu centang titik yang ingin diimport.
                    Tanggal observasi dihitung otomatis dari tanggal observasi minggu awal stabtest ini.
                    Titik yang sudah ada tetap bisa dicentang dan diimport.
                </div>

                <div class="form-group">
                    <label for="importSourceHeader">Stabtest Sumber <span class="text-danger">*</span></label>
                    <select id="importSourceHeader" class="form-control" style="width:100%;"></select>
                </div>

                <div id="importSourceInfo" class="text-muted" style="display:none;margin-bottom:8px;"></div>

                <div id="importPointsWrapper" style="display:none;">
                    <div class="table-responsive" style="max-height:340px;overflow-y:auto;">
                        <table class="table table-bordered table-striped table-condensed" style="margin:0;">
                            <thead>
                                <tr>
                                    <th width="40" style="text-align:center;">
                                        <input type="checkbox" id="importCheckAll" title="Pilih semua">
                                    </th>
                                    <th>Titik Stabtest</th>
                                    <th>Tanggal Sumber</th>
                                    <th>Warna</th>
                                    <th>Bau/Bocor</th>
                                    <th>Hasil</th>
                                    <th width="90" style="text-align:center;">Status</th>
                                </tr>
                            </thead>
                            <tbody id="importPointsBody"></tbody>
                        </table>
                    </div>
                </div>

                <div id="importEmpty" class="text-center text-muted" style="padding:15px 0;">
                    Pilih stabtest sumber untuk melihat titik stabtest.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-warning" id="btnSubmitImportStabtest" disabled>
                    <i class="fa fa-download"></i> Import (<span id="importSelectedCount">0</span>)
                </button>
            </div>
        </div>
    </div>
</div>
