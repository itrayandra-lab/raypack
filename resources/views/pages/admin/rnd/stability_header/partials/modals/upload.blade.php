<!-- Modal Upload File Stabtest (static) -->
<div class="modal fade" id="uploadFileModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-image"></i> <span id="uploadModalTitle">Lampiran Gambar</span> <span id="uploadModalSubtitle" class="text-muted"></span></h4>
            </div>
            <form id="uploadFileForm" method="POST" action="{{ route('stability-files.upload') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="stability_header_id" id="upload_stability_header_id" value="{{ $header->id }}">
                <input type="hidden" name="point_type_weeks" id="upload_point_type_weeks">
                <input type="hidden" id="upload_file_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group" style="margin-bottom:10px;">
                                <label for="upload_point_type">Pilih Minggu <span class="text-danger">*</span></label>
                                <select id="upload_point_type" name="point_type" class="form-control">
                                    <option value="">-- Pilih Minggu --</option>
                                    @foreach(['0 minggu','1 minggu','2 minggu','4 minggu','6 minggu','8 minggu','3 bulan','6 bulan','9 bulan','12 bulan','18 bulan','24 bulan','36 bulan'] as $tp)
                                    <option value="{{ $tp }}">{{ $tp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group" style="margin-bottom:10px;">
                                <label for="upload_actual_date">Tanggal Observasi</label>
                                <input type="date" id="upload_actual_date" class="form-control">
                                <small class="text-muted">Otomatis terisi, bisa diubah manual</small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom:10px;">
                        <label>Pilih File <span id="upload_file_required" class="text-danger">*</span></label>
                        <div id="upload_dropzone" class="stab-dropzone">
                            <i class="fa fa-cloud-upload" style="font-size:26px;color:#3c8dbc;"></i>
                            <div style="margin-top:6px;">Klik atau seret file ke sini</div>
                            <small class="text-muted">Maksimal 10 MB per file</small>
                        </div>
                        <input type="file" id="upload_files" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.heic,.heif,.doc,.docx,.xls,.xlsx,.ppt,.pptx" style="display:none;">
                    </div>
                    <div id="upload_selected" style="display:none;max-height:260px;overflow:auto;"></div>
                    <div id="upload_alert" style="display:none;margin-top:10px;"></div>
                    <hr style="margin-top:10px;margin-bottom:10px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                        <label style="margin:0;">File Tersimpan</label>
                        <div style="display:flex;gap:4px;">
                            <button type="button" class="btn btn-xs btn-warning" id="btnUnlinkLampiran" style="display:none;" title="Cabut link publik">
                                <i class="fa fa-chain-broken"></i> Unlink
                            </button>
                            <button type="button" class="btn btn-xs btn-info" id="btnShareLink" title="Buat link publik untuk lihat &amp; upload file">
                                <i class="fa fa-share-alt"></i> Bagikan
                            </button>
                        </div>
                    </div>
                    <ul id="upload_existing_files" class="list-unstyled" style="margin:0;max-height:180px;overflow:auto;">
                        <li class="text-muted">Belum ada file.</li>
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" id="btnUploadFile" class="btn btn-primary">
                        <i class="fa fa-upload"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
