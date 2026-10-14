@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Detail Stability Test (1 panel) -->
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-thermometer-half"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="panel-action mb-4">
                    <div style="display:flex;gap:6px;justify-content:space-between;align-items:center;">
                        <a href="{{ route('stability-headers.index') }}" class="btn btn-default btn-sm">
                            <i class="fa fa-arrow-left"></i> Kembali ke Daftar
                        </a>
                        <div style="display:flex;gap:6px;">
                            <div class="btn-group">
                                <button type="button" class="btn btn-danger btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa fa-print"></i> Print <span class="caret"></span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-right">
                                    <li><a href="{{ route('stability-headers.print', ['stabilityHeader' => $header->id, 'kop' => 'lca']) }}" target="_blank">KOP Surat LCA</a></li>
                                    <li><a href="{{ route('stability-headers.print', ['stabilityHeader' => $header->id, 'kop' => 'dia']) }}" target="_blank">KOP Surat DIA</a></li>
                                </ul>
                            </div>
                            <a href="{{ route('stability-headers.edit', $header->id) }}" class="btn btn-warning btn-sm">
                                <i class="fa fa-pencil"></i> Edit Info
                            </a>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    @php
                        $badges = [
                            'Stabil' => 'badge-success',
                            'Stabil dg Catatan' => 'badge-info',
                            'Tidak Stabil' => 'badge-danger',
                            'Proses' => 'badge-warning',
                            'Masih Doc Aja' => 'badge-secondary',
                            'Tidak Lanjut' => 'badge-dark',
                        ];
                    @endphp
                    <table class="table table-striped table-bordered">
                        <tbody>
                            <tr>
                                <th width="15%">No. Formulasi</th>
                                <td width="35%">{{ $header->formula ? $header->formula->formula_no : '-' }}</td>
                                <th width="15%">Nama Produk / Customer</th>
                                <td width="35%">
                                    @php
                                        $brandName = $header->formula && $header->formula->product && $header->formula->product->brand
                                            ? $header->formula->product->brand->brand_name
                                            : null;
                                    @endphp
                                    {{ $header->formula ? ($brandName ? $brandName . ' ' : '') . $header->formula->product_name : '-' }}<br>
                                    <small class="text-muted"><i class="fa fa-user"></i> {{ $header->formula && $header->formula->customer ? $header->formula->customer->full_name : '-' }}</small>
                                </td>
                            </tr>
                            <tr>
                                <th>No. Request</th>
                                <td>{{ $header->request ? $header->request->no_request : '-' }}</td>
                                <th>Status Formulasi</th>
                                <td>{{ $header->formula ? $header->formula->status_label : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Data No</th>
                                <td>{{ $header->data_no ?: '-' }}</td>
                                <th>Tanggal Develop</th>
                                <td>{{ $header->dev_date ? $header->dev_date->translatedFormat('d M Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Hari</th>
                                <td>{{ $header->day ?: '-' }}</td>
                                <th>Status Keseluruhan</th>
                                <td>
                                    <span class="badge {{ $badges[$header->overall_status] ?? 'badge-secondary' }}">{{ $header->overall_status }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>Kesimpulan Akhir</th>
                                <td id="cellFinalConclusion">{{ $header->final_conclusion ?: '-' }}</td>
                                <th>Catatan RND</th>
                                <td>{{ $header->rnd_note ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Selesai</th>
                                <td>{{ $header->completion_date ? $header->completion_date->translatedFormat('d M Y') : '-' }}</td>
                                <th>Dibuat Pada</th>
                                <td>{{ $header->created_at ? $header->created_at->translatedFormat('d M Y H:i') : '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px; margin-top: 30px;">
                    <h4 class="panel-title" style="margin:0;">
                        <i class="fa fa-calendar-check-o"></i> Progress Mingguan
                        <small class="text-muted">(urutan dari Minggu 1)</small>
                    </h4>
                    <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#addDetailModal">
                        <i class="fa fa-plus"></i> Tambah Proses
                    </button>
                </div>
                <div class="well well-sm" style="margin-bottom:15px;">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-condensed detail-table" style="margin:0;">
                            <thead>
                                <tr>
                                    <th>Titik Stabtest</th>
                                    <th>Tanggal</th>
                                    <th>Warna</th>
                                    <th>Bau/Bocor (Kemasan)</th>
                                    <th>Bentuk</th>
                                    <th>Suhu</th>
                                    <th>PH/Fungsi (Kemasan)</th>
                                    <th>Viscositas</th>
                                    <th>Hasil yang Terlihat</th>
                                    <th>Homogenitas</th>
                                    <th>Kesimpulan</th>
                                    <th>Keterangan</th>
                                    <th width="8%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($header->details as $d)
                                <tr data-id="{{ $d->id }}">
                                    <td><span class="badge badge-primary">{{ $d->point_type ?: '-' }}</span></td>
                                    <td>{{ $d->actual_date ? $d->actual_date->translatedFormat('d M Y') : '-' }}</td>
                                    <td>{{ $d->color ?: '-' }}</td>
                                    <td>{{ $d->odor ?: '-' }}</td>
                                    <td>{{ $d->texture ?: '-' }}</td>
                                    <td>{{ $d->temperature ?: '-' }}</td>
                                    <td>{{ $d->ph_result ?: '-' }}</td>
                                    <td>{{ $d->physical_test_result ?: '-' }}</td>
                                    <td>{{ $d->visual_observation_status ?: '-' }}</td>
                                    <td>{{ $d->homogeneity ?: '-' }}</td>
                                    <td>{{ $d->remarks_status ?: '-' }}</td>
                                    <td>{{ $d->remarks ?: '-' }}</td>
                                    <td>
                                        <div style="display:flex;gap:4px;">
                                            <button type="button" class="btn btn-warning btn-xs btn-edit-detail" title="Edit"
                                                data-id="{{ $d->id }}">
                                                <i class="fa fa-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-primary btn-xs btn-upload-file" title="Upload file stabtest"
                                                data-id="{{ $d->id }}" data-point="{{ $d->point_type }}" data-week="{{ $d->week }}"
                                                data-toggle="modal" data-target="#uploadFileModal">
                                                <span class="upload-icon-wrap">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-image-plus preview-icon" style="vertical-align:-2px;"><path d="M16 5h6"/><path d="M19 2v6"/><path d="M21 11.5V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7.5"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/><circle cx="9" cy="9" r="2"/></svg>
                                                    <span class="file-count" data-id="{{ $d->id }}" style="{{ $d->files->count() ? '' : 'display:none;' }}">{{ $d->files->count() }}</span>
                                                </span>
                                            </button>
                                            <button type="button" class="btn btn-danger btn-xs btn-delete-detail" title="Hapus"
                                                data-id="{{ $d->id }}">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="13" class="text-center">Belum ada data observasi.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    </div>

                    <div class="text-muted" style="margin-top:25px;padding-top:12px;border-top:1px solid #e7eaef;font-size:12px;display:flex;justify-content:flex-end;gap:24px;flex-wrap:wrap;">
                        <div>
                            <i class="fa fa-user-plus"></i> Dibuat oleh
                            <strong>{{ $header->creator ? $header->creator->name : '-' }}</strong>
                            <span>&middot; {{ $header->created_at ? $header->created_at->translatedFormat('d M Y H:i') : '-' }}</span>
                        </div>
                        <div>
                            <i class="fa fa-user-edit"></i> Diubah oleh
                            <strong>{{ $header->updater ? $header->updater->name : '-' }}</strong>
                            <span>&middot; {{ $header->updated_at ? $header->updated_at->translatedFormat('d M Y H:i') : '-' }}</span>
                        </div>
                    </div>
                   
                </div>
        </div>
    </div>
</div>

<!-- Modal Edit Observasi (static) -->
<div class="modal fade" id="editDetailModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-pencil"></i> Edit Observasi Minggu <span id="editDetailMinggu"></span></h4>
            </div>
            <form id="editDetailForm" method="POST">
                @csrf
                <input type="hidden" name="point_type" id="edit_point_type_hidden">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_actual_date">Tanggal Observasi</label>
                                <input type="date" id="edit_actual_date" name="actual_date" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_point_type">Titik Stabtest</label>
                                <select id="edit_point_type" name="point_type" class="form-control">
                                    <option value="">-- Pilih Titik Stabtest --</option>
                                    @foreach(['1 minggu','2 minggu','3 minggu','4 minggu','5 minggu','6 minggu','7 minggu','8 minggu','3 bulan','6 bulan','9 bulan','12 bulan','18 bulan','24 bulan','36 bulan'] as $tp)
                                    <option value="{{ $tp }}">{{ $tp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4" style="display:none;">
                            <div class="form-group">
                                <label>Minggu (otomatis)</label>
                                <input type="text" class="form-control" id="edit_week" disabled>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_color">Warna</label>
                                <input type="text" id="edit_color" name="color" class="form-control" placeholder="Contoh: Putih susu">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_odor">Bau/Bocor (Kemasan)</label>
                                <input type="text" id="edit_odor" name="odor" class="form-control" placeholder="Contoh: Khas">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_texture">Bentuk</label>
                                <input type="text" id="edit_texture" name="texture" class="form-control" placeholder="Contoh: Lembut">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_temperature">Suhu</label>
                                <select id="edit_temperature" name="temperature" class="form-control">
                                    <option value="">-- Pilih Suhu --</option>
                                    @foreach(['Suhu Ruangan','Climatic Chamber','Suhu Matahari','Suhu Kulkas'] as $temp)
                                    <option value="{{ $temp }}">{{ $temp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_ph_result">PH/Fungsi (Kemasan)</label>
                                <input type="text" id="edit_ph_result" name="ph_result" class="form-control" placeholder="Contoh: 5.81">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_physical_test_result">Viscositas</label>
                                <input type="text" id="edit_physical_test_result" name="physical_test_result" class="form-control" placeholder="Contoh: Memenuhi syarat">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_visual_observation_status">Hasil yang Terlihat</label>
                                <select id="edit_visual_observation_status" name="visual_observation_status" class="form-control">
                                    <option value="">-- Pilih Hasil --</option>
                                    @foreach(['Tidak Stabil','Stabil'] as $hasil)
                                    <option value="{{ $hasil }}">{{ $hasil }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_homogeneity">Homogenitas</label>
                                <input type="text" id="edit_homogeneity" name="homogeneity" class="form-control" placeholder="Contoh: Homogen">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_remarks_status">Kesimpulan</label>
                                <textarea id="edit_remarks_status" name="remarks_status" class="form-control" rows="3" placeholder="Contoh: Hasil stabilitas yaitu tidak stabil dengan 3 suhu pengujian, dikarenakan adanya perubahan warna di minggu ke-6. Maka dari itu, perlu dilakukan reformulasi."></textarea>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="edit_remarks">Keterangan</label>
                                <textarea id="edit_remarks" name="remarks" class="form-control" rows="3" placeholder="Keterangan observasi..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" id="btnUpdateDetail" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Proses (static) -->
<div class="modal fade" id="addDetailModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-plus"></i> Tambah Proses Observasi</h4>
            </div>
            <form id="addDetailForm" method="POST">
                @csrf
                <input type="hidden" name="stability_id" value="{{ $header->id }}">
                <div class="modal-body">
                    <div class="well well-sm" style="margin-bottom:15px;">
                        <small class="text-muted"><i class="fa fa-info-circle"></i> Tanggal observasi dihitung otomatis berdasarkan tanggal data terakhir (<strong>{{ $lastDetailDate ? \Carbon\Carbon::parse($lastDetailDate)->translatedFormat('d M Y') : '-' }}</strong>) + jumlah hari dari titik stabtest yang dipilih.</small>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="add_point_type">Titik Stabtest <span class="text-danger">*</span></label>
                                <select id="add_point_type" name="point_type" class="form-control" required>
                                    <option value="">-- Pilih Titik Stabtest --</option>
                                    @foreach(['1 minggu','2 minggu','3 minggu','4 minggu','5 minggu','6 minggu','7 minggu','8 minggu','3 bulan','6 bulan','9 bulan','12 bulan','18 bulan','24 bulan','36 bulan'] as $tp)
                                    <option value="{{ $tp }}">{{ $tp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="add_actual_date">Tanggal Observasi</label>
                                <input type="date" id="add_actual_date" name="actual_date" class="form-control">
                                <small class="text-muted">Otomatis terisi berdasarkan Titik Stabtest, bisa diubah manual</small>
                            </div>
                        </div>
                        <div class="col-md-4" style="display:none;">
                            <div class="form-group">
                                <label>Minggu (otomatis)</label>
                                <input type="text" class="form-control" id="add_week" disabled placeholder="Menghitung otomatis...">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_color">Warna</label>
                                <input type="text" id="add_color" name="color" class="form-control" placeholder="Contoh: Putih susu">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_odor">Bau/Bocor (Kemasan)</label>
                                <input type="text" id="add_odor" name="odor" class="form-control" placeholder="Contoh: Khas">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_texture">Bentuk</label>
                                <input type="text" id="add_texture" name="texture" class="form-control" placeholder="Contoh: Lembut">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_temperature">Suhu</label>
                                <select id="add_temperature" name="temperature" class="form-control">
                                    <option value="">-- Pilih Suhu --</option>
                                    @foreach(['Suhu Ruangan','Climatic Chamber','Suhu Matahari','Suhu Kulkas'] as $temp)
                                    <option value="{{ $temp }}">{{ $temp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_ph_result">PH/Fungsi (Kemasan)</label>
                                <input type="text" id="add_ph_result" name="ph_result" class="form-control" placeholder="Contoh: 5.81">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_physical_test_result">Viscositas</label>
                                <input type="text" id="add_physical_test_result" name="physical_test_result" class="form-control" placeholder="Contoh: Memenuhi syarat">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_visual_observation_status">Hasil yang Terlihat</label>
                                <select id="add_visual_observation_status" name="visual_observation_status" class="form-control">
                                    <option value="">-- Pilih Hasil --</option>
                                    @foreach(['Tidak Stabil','Stabil'] as $hasil)
                                    <option value="{{ $hasil }}">{{ $hasil }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_homogeneity">Homogenitas</label>
                                <input type="text" id="add_homogeneity" name="homogeneity" class="form-control" placeholder="Contoh: Homogen">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="add_remarks_status">Kesimpulan</label>
                                <textarea id="add_remarks_status" name="remarks_status" class="form-control" rows="3" placeholder="Contoh: Hasil stabilitas yaitu tidak stabil dengan 3 suhu pengujian, dikarenakan adanya perubahan warna di minggu ke-6. Maka dari itu, perlu dilakukan reformulasi."></textarea>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="add_remarks">Keterangan</label>
                                <textarea id="add_remarks" name="remarks" class="form-control" rows="3" placeholder="Keterangan observasi..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" id="btnAddDetail" class="btn btn-success">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Upload File Stabtest (static) -->
<div class="modal fade" id="uploadFileModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-file"></i> Upload File Stabtest <span id="uploadModalSubtitle" class="text-muted"></span></h4>
            </div>
            <form id="uploadFileForm" method="POST" action="{{ route('stability-files.upload') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="stability_detail_id" id="upload_stability_detail_id">
                <div class="modal-body">
                    <div class="form-group" style="margin-bottom:10px;">
                        <label>Pilih File <span class="text-danger">*</span></label>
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
                        <button type="button" class="btn btn-xs btn-info" id="btnShareLink" title="Buat link publik untuk lihat &amp; upload file">
                            <i class="fa fa-share-alt"></i> Bagikan
                        </button>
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

{{-- Preview file --}}
<div class="modal fade" id="previewFileModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-eye"></i> <span id="previewFileName">Preview</span></h4>
            </div>
            <div class="modal-body text-center" id="previewFileBody" style="min-height:200px;"></div>
            <div class="modal-footer">
                <a href="#" id="previewFileDownload" class="btn btn-default" download><i class="fa fa-download"></i> Download</a>
                <button type="button" class="btn btn-primary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Bagikan Link (Copy / Scan QR) --}}
<div class="modal fade" id="shareLinkModal" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-share-alt"></i> Bagikan File Stabtest</h4>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs" role="tablist" style="margin-bottom:14px;">
                    <li role="presentation" class="active">
                        <a href="#shareTabCopy" role="tab" data-toggle="tab"><i class="fa fa-link"></i> Copy Link</a>
                    </li>
                    <li role="presentation">
                        <a href="#shareTabQr" role="tab" data-toggle="tab"><i class="fa fa-qrcode"></i> Scan QR</a>
                    </li>
                </ul>
                <div class="tab-content">
                    <div role="tabpanel" class="tab-pane active" id="shareTabCopy">
                        <div class="input-group">
                            <input type="text" class="form-control" id="shareLinkInput" readonly>
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-primary" id="btnCopyShareLink">
                                    <i class="fa fa-copy"></i> Copy
                                </button>
                            </span>
                        </div>
                        <small class="text-muted" style="display:block;margin-top:8px;">
                            Siapa pun dengan link ini bisa melihat &amp; mengunggah file (tidak bisa menghapus).
                        </small>
                    </div>
                    <div role="tabpanel" class="tab-pane" id="shareTabQr">
                        <div id="shareQrLoading" class="text-center" style="padding:35px 0;color:#6b7c8b;display:none;">
                            <i class="fa fa-spinner fa-spin" style="font-size:34px;"></i>
                            <p style="margin-top:10px;margin-bottom:0;">Membuat QR...</p>
                        </div>
                        <div class="text-center" id="shareQrWrap" style="display:none;">
                            <img id="shareQrImg" alt="QR Code" style="width:260px;height:260px;border:1px solid #e5e9ee;border-radius:8px;padding:8px;background:#fff;">
                            <small class="text-muted" style="display:block;margin-top:10px;">
                                Pindai QR untuk membuka halaman upload file.
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="display:flex;justify-content:space-between;align-items:center;">
                <button type="button" class="btn btn-danger btn-xs" id="btnRevokeShareLink">
                    <i class="fa fa-ban"></i> Cabut Link
                </button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
    .table-borderless td, .table-borderless th {
        border: none !important;
        padding: 5px 8px !important;
    }
    .detail-table th {
        white-space: nowrap;
        font-size: 12px;
        vertical-align: middle !important;
        text-align: center;
        background: #3c8dbc;
        color: #fff;
    }
    .detail-table td {
        font-size: 12px;
        vertical-align: middle !important;
    }
    .stab-dropzone {
        border: 2px dashed #c3d4e0;
        border-radius: 8px;
        padding: 18px;
        text-align: center;
        color: #6b7c8b;
        cursor: pointer;
        transition: all .15s ease;
        background: #fbfdff;
    }
    .stab-dropzone:hover, .stab-dropzone.dragover {
        border-color: #3c8dbc;
        background: #eef6fb;
    }
    .stab-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px;
        border: 1px solid #e5e9ee;
        border-radius: 6px;
        margin-bottom: 8px;
        background: #fff;
    }
    .stab-item-side {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 1;
        min-width: 0;
    }
    .stab-thumb {
        width: 46px;
        height: 46px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid #e5e9ee;
        background: #f5f7f9;
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        color: #8a9aa8;
    }
    .stab-thumb-file {
        font-size: 18px;
    }
    .stab-item-info {
        min-width: 0;
    }
    .stab-item-name {
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .stab-item-size {
        font-size: 11px;
        color: #7b8a97;
    }
    .stab-item-arrow {
        color: #b3c1cd;
        flex: 0 0 auto;
    }
    .stab-item-action {
        flex: 0 0 auto;
    }
    .stab-preview-trigger {
        cursor: pointer;
    }
    .stab-preview-trigger:hover {
        opacity: .85;
    }
    .stab-file-card {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px;
        border: 1px solid #e5e9ee;
        border-radius: 8px;
        margin-bottom: 8px;
        background: #fff;
    }
    .stab-file-thumb {
        position: relative;
        width: 56px;
        height: 56px;
        flex: 0 0 auto;
        border-radius: 8px;
        border: 1px solid #e5e9ee;
        background: #f5f7f9;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #8a9aa8;
    }
    .stab-file-thumb img.stab-file-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: 0;
        transition: opacity .25s ease;
    }
    .stab-file-thumb.is-loaded img.stab-file-img { opacity: 1; }
    .stab-file-thumb.is-loaded .stab-thumb-skeleton { display: none; }
    .stab-file-thumb.is-error img.stab-file-img { display: none; }
    .stab-file-thumb-icon {
        flex-direction: column;
        gap: 2px;
        font-size: 16px;
    }
    .stab-type-badge {
        font-size: 8px;
        font-weight: 700;
        letter-spacing: .3px;
        color: #7b8a97;
    }
    .stab-thumb-skeleton {
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #9fb0bf;
        background: linear-gradient(90deg, #eef1f5 25%, #e2e7ee 37%, #eef1f5 63%);
        background-size: 400% 100%;
        animation: stab-shimmer 1.4s ease infinite;
    }
    @keyframes stab-shimmer {
        0% { background-position: 100% 50%; }
        100% { background-position: 0 50%; }
    }
    .stab-file-body {
        flex: 1;
        min-width: 0;
    }
    .stab-file-body .stab-item-name {
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        color: #2c3e50;
    }
    .stab-file-body .stab-item-name:hover {
        text-decoration: none;
        color: #3c8dbc;
    }
    .btn-upload-file {
        position: relative;
    }
    .upload-icon-wrap {
        position: relative;
        display: inline-block;
        line-height: 1;
    }
    .upload-icon-wrap .file-count {
        position: absolute;
        top: -7px;
        left: -9px;
        min-width: 15px;
        height: 15px;
        line-height: 15px;
        padding: 0 3px;
        border-radius: 8px;
        background: #00c0ef;
        color: #fff;
        font-size: 9px;
        font-weight: 700;
        text-align: center;
        display: inline-block;
    }
</style>
@endpush

@push('scripts')
@php
    $detailFilesJson = $header->details->mapWithKeys(function ($d) {
        return [$d->id => $d->files->map(function ($f) {
            return [
                'id'        => $f->id,
                'file_name' => $f->file_name,
                'url'       => $f->url,
                'size'      => $f->size,
                'uploaded_name' => $f->uploaded_name
                    ?: ($f->uploadedBy ? $f->uploadedBy->name : null),
                'uploaded_at' => $f->created_at ? $f->created_at->translatedFormat('d M Y H:i') : null,
            ];
        })->values()];
    })->all();
@endphp
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js"></script>
<script>
$(document).ready(function() {
    const csrfToken = '{{ csrf_token() }}';
    
    // Route URLs - generated server-side
    const routes = {
        stabilityDetailsIndex: '{{ route("stability-details.store") }}',
        stabilityDetailsShow: (id) => '{{ route("stability-details.show", ["stabilityDetail" => ":id"]) }}'.replace(':id', id),
        stabilityDetailsUpdate: (id) => '{{ route("stability-details.update-ajax", ["stabilityDetail" => ":id"]) }}'.replace(':id', id),
        stabilityDetailsDestroy: (id) => '{{ route("stability-details.destroy-ajax", ["stabilityDetail" => ":id"]) }}'.replace(':id', id),
    };

    // Edit detail → fetch data dari server, lalu isi modal static
    $(document).on('click', '.btn-edit-detail', function() {
        const $btn = $(this);
        const id = $btn.data('id');
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

        const showUrl = routes.stabilityDetailsShow(id);
        const updateUrl = routes.stabilityDetailsUpdate(id);

        $.get(showUrl)
            .always(function() {
                $btn.prop('disabled', false).html(originalHtml);
            })
            .done(function(d) {
                $('#editDetailMinggu').text(d.week);
                $('#edit_actual_date').val((d.actual_date || '').slice(0, 10));
                $('#edit_point_type').val(d.point_type || '');
                $('#edit_point_type_hidden').val(d.point_type || '');
                $('#edit_week').val('Minggu ' + d.week);
                $('#edit_color').val(d.color || '');
                $('#edit_odor').val(d.odor || '');
                $('#edit_texture').val(d.texture || '');
                $('#edit_temperature').val(d.temperature || '');
                $('#edit_ph_result').val(d.ph_result || '');
                $('#edit_physical_test_result').val(d.physical_test_result || '');
                $('#edit_visual_observation_status').val(d.visual_observation_status || '');
                $('#edit_homogeneity').val(d.homogeneity || '');
                $('#edit_remarks_status').val(d.remarks_status || '');
                $('#edit_remarks').val(d.remarks || '');

                // Set form action directly
                $('#editDetailForm').attr('action', updateUrl);

                $('#editDetailModal').modal('show');
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal mengambil data observasi', 'error');
            });
    });

    // Simpan perubahan via AJAX
    $('#editDetailForm').on('submit', function(e) {
        e.preventDefault();

        const actionUrl = $(this).attr('action');
        const $btn = $('#btnUpdateDetail');
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        // Build form data manually to ensure all fields are included
        const pointTypeVal = $('#edit_point_type').val() || $('#edit_point_type_hidden').val();

        const formData = {
            _token: $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}',
            actual_date: $('#edit_actual_date').val(),
            point_type: pointTypeVal,
            color: $('#edit_color').val(),
            odor: $('#edit_odor').val(),
            texture: $('#edit_texture').val(),
            temperature: $('#edit_temperature').val(),
            ph_result: $('#edit_ph_result').val(),
            physical_test_result: $('#edit_physical_test_result').val(),
            visual_observation_status: $('#edit_visual_observation_status').val(),
            homogeneity: $('#edit_homogeneity').val(),
            remarks_status: $('#edit_remarks_status').val(),
            remarks: $('#edit_remarks').val(),
        };

        $.ajax({
            url: actionUrl,
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#editDetailModal').modal('hide');

                    // Update row with returned data
                    if (response.data) {
                    upsertDetailRow(response.data);

                    updateFinalConclusion(response.final_conclusion);

                    }

                    updateFinalConclusion(response.final_conclusion);

                    Swal.fire({
                        title: 'Berhasil',
                        text: response.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false,
                    });

                    $btn.prop('disabled', false).html(originalHtml);
                } else {
                    Swal.fire('Error', response.message, 'error');
                    $btn.prop('disabled', false).html(originalHtml);
                }
            },
            error: function(xhr) {
                let message = 'Terjadi kesalahan, silakan coba lagi';
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = Object.values(xhr.responseJSON.errors).flat();
                    message = errors.join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                Swal.fire('Gagal', message, 'error');
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
    });

    // Hapus detail via AJAX
    $(document).on('click', '.btn-delete-detail', function() {
        const $btn = $(this);
        const id = $btn.data('id');
        const $row = $btn.closest('tr');

        Swal.fire({
            title: 'Hapus Observasi?',
            text: 'Data observasi ini akan dihapus dan tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: routes.stabilityDetailsDestroy(id),
                    method: 'POST',
                    data: { _token: csrfToken },
                    success: function(response) {
                        $row.remove();

                        updateFinalConclusion(response.final_conclusion);

                        // Kalau tidak ada row lagi, tampilkan pesan kosong
                        const $tbody = $('.detail-table tbody');
                        if ($tbody.find('tr').length === 0) {
                            $tbody.append('<tr><td colspan="13" class="text-center">Belum ada data observasi.</td></tr>');
                        }

                        Swal.fire({
                            title: 'Terhapus!',
                            text: response.message,
                            icon: 'success',
                            timer: 1500,
                            showConfirmButton: false,
                        });
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menghapus observasi', 'error');
                    }
                });
            }
        });
    });

    const lastDetailDate = '{{ $lastDetailDate }}';
    const devDate = '{{ $header->dev_date ? $header->dev_date->format("Y-m-d") : "" }}';
    const pointTypeDays = {
        '1 minggu': 0, '2 minggu': 7, '3 minggu': 14, '4 minggu': 21, '5 minggu': 28, '6 minggu': 35, '7 minggu': 42, '8 minggu': 49,
        '3 bulan': 77, '6 bulan': 161, '9 bulan': 245, '12 bulan': 329, '18 bulan': 497, '24 bulan': 665, '36 bulan': 993
    };

    function updateFinalConclusion(val) {
        $('#cellFinalConclusion').text(val || '-');
    }

    function addDays(dateStr, days) {
        var d = new Date(dateStr);
        d.setDate(d.getDate() + days);
        return d.toISOString().split('T')[0];
    }
    function diffInDays(a, b) {
        return Math.floor((new Date(a) - new Date(b)) / 86400000);
    }

    // Auto hitung tanggal observasi berdasarkan tanggal terakhir + point_type (form Tambah)
    $('#add_point_type').on('change', function() {
        var pointType = $(this).val();
        $('#add_actual_date').val('');
        if (!pointType || !lastDetailDate) return;

        var days = pointTypeDays[pointType] || 0;
        var nextDate = addDays(lastDetailDate, days);
        $('#add_actual_date').val(nextDate);
    });

    // Auto hitung tanggal observasi saat point_type berubah di form Edit
    $('#edit_point_type').on('change', function() {
        var pointType = $(this).val();
        if (!pointType || !lastDetailDate) return;

        var days = pointTypeDays[pointType] || 0;
        var nextDate = addDays(lastDetailDate, days);
        $('#edit_actual_date').val(nextDate);
    });

    // Reset form saat modal ditutup
    $('#addDetailModal').on('hidden.bs.modal', function () {
        $('#addDetailForm')[0].reset();
                    $('#add_week').val('');
    });

// Simpan data baru via AJAX
    $('#addDetailForm').on('submit', function(e) {
        e.preventDefault();

        const $btn = $('#btnAddDetail');
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: routes.stabilityDetailsIndex,
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#addDetailModal').modal('hide');
                    $('#addDetailForm')[0].reset();
        $('#add_week').val('');

                    upsertDetailRow(response.data);

                    Swal.fire({
                        title: 'Berhasil',
                        text: response.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false,
                    });

                    $btn.prop('disabled', false).html(originalHtml);
                } else {
                    Swal.fire('Error', response.message, 'error');
                    $btn.prop('disabled', false).html(originalHtml);
                }
            },
            error: function(xhr) {
                let message = 'Terjadi kesalahan, silakan coba lagi';
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = Object.values(xhr.responseJSON.errors).flat();
                    message = errors.join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                Swal.fire('Gagal', message, 'error');
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
    });

    // Helper: format date Y-m-d -> d M Y (Indonesia)
    function formatDate(dateStr) {
        if (!dateStr || dateStr === '-') return '-';
        const raw = String(dateStr).slice(0, 10);
        const parts = raw.split('-');
        if (parts.length === 3) {
            const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const m = parseInt(parts[1], 10);
            return `${parts[2]} ${bulan[m - 1] || parts[1]} ${parts[0]}`;
        }
        return dateStr;
    }

    // Helper: render row HTML dari data detail
    function renderDetailRow(d) {
        const badgeClass = {
            '1 minggu': 'badge-primary', '2 minggu': 'badge-primary', '3 minggu': 'badge-primary',
            '4 minggu': 'badge-primary', '5 minggu': 'badge-primary', '6 minggu': 'badge-primary',
            '7 minggu': 'badge-primary', '8 minggu': 'badge-primary',
            '3 bulan': 'badge-info', '6 bulan': 'badge-info', '9 bulan': 'badge-info',
            '12 bulan': 'badge-warning', '18 bulan': 'badge-warning',
            '24 bulan': 'badge-danger', '36 bulan': 'badge-danger'
        }[d.point_type] || 'badge-primary';

        const obsStatus = d.visual_observation_status || '-';
        const obsBadge = obsStatus === 'Stabil' ? 'badge-success' : (obsStatus === 'Tidak Stabil' ? 'badge-danger' : 'badge-secondary');

        return `
            <tr data-id="${d.id}">
                <td><span class="badge ${badgeClass}">${d.point_type || '-'}</span></td>
                <td>${formatDate(d.actual_date)}</td>
                <td>${d.color || '-'}</td>
                <td>${d.odor || '-'}</td>
                <td>${d.texture || '-'}</td>
                <td>${d.temperature || '-'}</td>
                <td>${d.ph_result || '-'}</td>
                <td>${d.physical_test_result || '-'}</td>
                <td><span class="badge ${obsBadge}">${obsStatus}</span></td>
                <td>${d.homogeneity || '-'}</td>
                <td>${d.remarks_status || '-'}</td>
                <td>${d.remarks || '-'}</td>
                <td>
                    <div style="display:flex;gap:4px;">
                        <button type="button" class="btn btn-warning btn-xs btn-edit-detail" title="Edit"
                            data-id="${d.id}">
                            <i class="fa fa-pencil"></i>
                        </button>
                        <button type="button" class="btn btn-primary btn-xs btn-upload-file" title="Upload file stabtest"
                            data-id="${d.id}" data-point="${d.point_type || ''}" data-week="${d.week || ''}"
                            data-toggle="modal" data-target="#uploadFileModal">
                            <span class="upload-icon-wrap">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-image-plus preview-icon" style="vertical-align:-2px;"><path d="M16 5h6"/><path d="M19 2v6"/><path d="M21 11.5V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7.5"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/><circle cx="9" cy="9" r="2"/></svg>
                                <span class="file-count" data-id="${d.id}" style="display:none;">0</span>
                            </span>
                        </button>
                        <button type="button" class="btn btn-danger btn-xs btn-delete-detail" title="Hapus"
                            data-id="${d.id}">
                            <i class="fa fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    // Update tabel: hapus row "Belum ada data observasi" kalau ada, lalu tambah/update row
    function upsertDetailRow(d) {
        const $tbody = $('.detail-table tbody');
        const $emptyRow = $tbody.find('td[colspan="13"]').closest('tr');
        if ($emptyRow.length) $emptyRow.remove();

        const $existing = $tbody.find(`tr[data-id="${d.id}"]`);
        const rowHtml = renderDetailRow(d);

        if ($existing.length) {
            $existing.replaceWith(rowHtml);
        } else {
            $tbody.append(rowHtml);
        }
    }

    // ===== Upload file stabtest =====
    const fileRoutes = {
        compress: '{{ route("stability-files.compress-image") }}',
        upload: '{{ route("stability-files.upload") }}',
        destroy: (id) => '{{ route("stability-files.destroy", ["stabilityFile" => ":id"]) }}'.replace(':id', id),
        share: '{{ route("stability-files.share") }}',
        revoke: '{{ route("stability-files.share-revoke") }}',
    };

    const ALLOWED_EXT = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
    const VIDEO_EXT = ['mp4', 'mov', 'avi', 'mkv', 'webm', 'wmv', 'flv', 'm4v', '3gp', 'mpeg', 'mpg'];
    const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'heic', 'heif'];

    function fileExt(name) {
        return ((name || '').split('.').pop() || '').toLowerCase();
    }

    const detailFiles = @json($detailFilesJson);

    const MAX_UPLOAD_SIZE = 10 * 1024 * 1024;

    let uploadDetailId = null;
    let uploadItems = [];
    let compressingCount = 0;
    let uploading = false;
    let itemSeq = 0;

    function fmtSize(bytes) {
        bytes = bytes || 0;
        if (!bytes) return '0 B';
        const units = ['B', 'KB', 'MB', 'GB'];
        let i = Math.floor(Math.log(bytes) / Math.log(1024));
        if (i > 3) i = 3;
        return (bytes / Math.pow(1024, i)).toFixed(i ? 1 : 0) + ' ' + units[i];
    }

    function escapeHtml(str) {
        return $('<div>').text(str == null ? '' : str).html();
    }

    function renderExistingFiles(detailId) {
        const $ul = $('#upload_existing_files').empty();
        const list = detailFiles[detailId] || [];
        if (!list.length) {
            $ul.append('<li class="text-muted">Belum ada file.</li>');
            return;
        }
        list.forEach(function(f) {
            const size = f.size_human || fmtSize(f.size);
            const ext = fileExt(f.file_name);
            const isImg = IMAGE_EXT.indexOf(ext) !== -1;
            const typeLabel = (ext || 'FILE').toUpperCase();

            const thumb = isImg
                ? '<div class="stab-file-thumb">' +
                      '<div class="stab-thumb-skeleton"><i class="fa fa-spinner fa-spin"></i></div>' +
                      '<img class="stab-file-img" loading="lazy" alt="" src="' + f.url + '">' +
                  '</div>'
                : '<div class="stab-file-thumb stab-file-thumb-icon">' +
                      '<i class="fa fa-file-o"></i>' +
                      '<span class="stab-type-badge">' + escapeHtml(typeLabel) + '</span>' +
                  '</div>';

            const meta = (f.uploaded_name || f.uploaded_at)
                ? '<div class="stab-item-size">Diunggah oleh <strong>' + escapeHtml(f.uploaded_name || '-') + '</strong>' +
                    (f.uploaded_at ? ' &middot; ' + escapeHtml(f.uploaded_at) : '') + '</div>'
                : '';

            $ul.append(
                '<li class="stab-file-card">' +
                    thumb +
                    '<div class="stab-file-body">' +
                        '<a href="#" class="file-preview-link stab-item-name" ' +
                            'data-name="' + escapeHtml(f.file_name) + '" data-url="' + f.url + '">' +
                            escapeHtml(f.file_name) +
                        '</a>' +
                        '<div class="stab-item-size">' + escapeHtml(typeLabel) + ' &middot; ' + size + '</div>' +
                        meta +
                    '</div>' +
                    '<button type="button" class="btn btn-xs btn-danger btn-delete-file" data-id="' + f.id + '" title="Hapus file">' +
                        '<i class="fa fa-times"></i>' +
                    '</button>' +
                '</li>'
            );
        });

        $ul.find('img.stab-file-img').each(function() {
            const img = this;
            const $thumb = $(img).closest('.stab-file-thumb');
            const done = function() { $thumb.addClass('is-loaded'); };
            if (img.complete && img.naturalWidth > 0) {
                done();
            } else {
                img.addEventListener('load', done);
                img.addEventListener('error', function() { $thumb.addClass('is-error'); });
            }
        });
    }

    function updateFileBadge(detailId) {
        const count = (detailFiles[detailId] || []).length;
        const $badge = $('.btn-upload-file[data-id="' + detailId + '"] .file-count');
        $badge.text(count);
        if (count > 0) {
            $badge.show();
        } else {
            $badge.hide();
        }
    }

    function refreshUploadButton() {
        const hasReady = uploadItems.some(function(it) { return it.status === 'ready'; });
        const $btn = $('#btnUploadFile');
        if (uploading) {
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengunggah...');
        } else if (compressingCount > 0) {
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses (' + compressingCount + ')...');
        } else {
            $btn.prop('disabled', !hasReady).html('<i class="fa fa-upload"></i> Upload');
        }
    }

    function renderSelected() {
        const $box = $('#upload_selected');
        if (!uploadItems.length) {
            $box.hide().empty();
            return;
        }
        $box.show().empty();

        uploadItems.forEach(function(item) {
            const origThumb = item.isImage
                ? '<img src="' + item.originalUrl + '" class="stab-thumb stab-preview-trigger" data-seq="' + item.seq + '" title="Klik untuk preview">'
                : '<div class="stab-thumb stab-thumb-file stab-preview-trigger" data-seq="' + item.seq + '" title="Klik untuk preview"><i class="fa fa-file-o"></i></div>';

            let errorLine = '';
            if (item.status === 'error' && !item.isImage) {
                errorLine = '<div class="stab-item-size text-danger">' + escapeHtml(item.errorText || 'Gagal') + '</div>';
            }

            const left = '<div class="stab-item-side">' + origThumb +
                '<div class="stab-item-info">' +
                    '<div class="stab-item-name stab-preview-trigger" data-seq="' + item.seq + '" title="Klik untuk preview">' + escapeHtml(item.original.name) + '</div>' +
                    '<div class="stab-item-size">' + fmtSize(item.original.size) + '</div>' +
                    errorLine +
                '</div>' +
            '</div>';

            let middle = '';
            if (item.isImage) {
                middle = '<div class="stab-item-arrow"><i class="fa fa-arrow-right"></i></div>';
                if (item.status === 'ready') {
                    middle += '<div class="stab-item-side">' +
                        '<img src="' + item.finalUrl + '" class="stab-thumb stab-preview-trigger" data-seq="' + item.seq + '" title="Klik untuk preview">' +
                        '<div class="stab-item-info">' +
                            '<div class="stab-item-name text-success"><i class="fa fa-check"></i> Hasil kompres</div>' +
                            '<div class="stab-item-size">' + fmtSize(item.final ? item.final.size : 0) + '</div>' +
                        '</div>' +
                    '</div>';
                } else if (item.status === 'error') {
                    middle += '<div class="stab-item-side">' +
                        '<div class="stab-thumb stab-thumb-file text-warning"><i class="fa fa-exclamation-triangle"></i></div>' +
                        '<div class="stab-item-info">' +
                            '<div class="stab-item-name text-warning">' + escapeHtml(item.errorText || 'Gagal kompres') + '</div>' +
                        '</div>' +
                    '</div>';
                } else {
                    middle += '<div class="stab-item-side">' +
                        '<div class="stab-thumb stab-thumb-file"><i class="fa fa-spinner fa-spin"></i></div>' +
                        '<div class="stab-item-info"><div class="stab-item-name text-muted">' + escapeHtml(item.errorText || 'Mengompres...') + '</div></div>' +
                    '</div>';
                }
            }

            let actions = '';
            if (item.retryable) {
                actions += '<button type="button" class="btn btn-xs btn-warning stab-retry" data-seq="' + item.seq + '" title="Coba lagi"><i class="fa fa-refresh"></i></button> ';
                actions += '<button type="button" class="btn btn-xs btn-default stab-use-original" data-seq="' + item.seq + '" title="Pakai file asli (tanpa kompres)"><i class="fa fa-file-o"></i></button> ';
            }
            actions += '<button type="button" class="btn btn-xs btn-danger stab-remove" data-seq="' + item.seq + '" title="Hapus dari daftar"><i class="fa fa-times"></i></button>';

            $box.append('<div class="stab-item">' + left + middle + '<div class="stab-item-action">' + actions + '</div></div>');
        });
    }

    function isHeicFile(file) {
        const e = fileExt(file ? file.name : '');
        return e === 'heic' || e === 'heif' || /^image\/hei[cf]$/i.test(file && file.type || '');
    }

    // Konversi foto HEIC/HEIF (iPhone) ke JPEG di browser, agar bisa dikompres & dipratinjau.
    function convertHeicToJpeg(file) {
        if (typeof heic2any === 'undefined') {
            return Promise.reject(new Error('heic2any tidak tersedia'));
        }
        return heic2any({ blob: file, toType: 'image/jpeg', quality: 0.92 }).then(function(out) {
            const blob = Array.isArray(out) ? out[0] : out;
            const base = file.name.replace(/\.[^.]+$/, '');
            return new File([blob], base + '.jpg', { type: 'image/jpeg' });
        });
    }

    function makeItem(file) {
        const e = fileExt(file.name);
        const isImage = /^image\//.test(file.type) || IMAGE_EXT.indexOf(e) !== -1;
        const item = {
            seq: ++itemSeq,
            original: file,
            isImage: isImage,
            final: null,
            finalUrl: null,
            originalUrl: URL.createObjectURL(file),
            status: 'pending',
            errorText: '',
            retryable: false,
        };
        uploadItems.push(item);
        return item;
    }

    function compressImageFile(file) {
        const fd = new FormData();
        fd.append('file', file);
        return fetch(fileRoutes.compress, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: fd
        }).then(function(r) {
            if (!r.ok) throw new Error('compress failed');
            return r.blob();
        }).then(function(blob) {
            const type = blob.type || 'image/webp';
            const ext = type.indexOf('webp') >= 0 ? 'webp' : (type.indexOf('png') >= 0 ? 'png' : 'jpg');
            const base = file.name.replace(/\.[^.]+$/, '');
            return new File([blob], base + '.' + ext, { type: type });
        });
    }

    function compressItem(item) {
        item.status = 'compressing';
        item.retryable = false;
        item.errorText = '';
        compressingCount++;
        renderSelected();
        refreshUploadButton();

        return compressImageFile(item.original).then(function(compressed) {
            item.final = compressed;
            item.finalUrl = URL.createObjectURL(compressed);
            item.status = 'ready';
        }).catch(function() {
            item.final = null;
            item.finalUrl = null;
            item.status = 'error';
            item.errorText = 'Gagal kompres';
            item.retryable = true;
        }).then(function() {
            compressingCount--;
            if (uploadItems.indexOf(item) === -1 && item.finalUrl) {
                URL.revokeObjectURL(item.finalUrl);
                item.finalUrl = null;
            }
            renderSelected();
            refreshUploadButton();
        });
    }

    function removeItem(seq) {
        const idx = uploadItems.findIndex(function(it) { return it.seq === seq; });
        if (idx === -1) return;
        const it = uploadItems[idx];
        if (it.originalUrl) URL.revokeObjectURL(it.originalUrl);
        if (it.finalUrl && it.finalUrl !== it.originalUrl) URL.revokeObjectURL(it.finalUrl);
        uploadItems.splice(idx, 1);
        renderSelected();
        refreshUploadButton();
    }

    function resetUploadSelection() {
        uploadItems.forEach(function(it) {
            if (it.originalUrl) URL.revokeObjectURL(it.originalUrl);
            if (it.finalUrl && it.finalUrl !== it.originalUrl) URL.revokeObjectURL(it.finalUrl);
        });
        uploadItems = [];
        compressingCount = 0;
        $('#upload_files').val('');
        $('#upload_selected').hide().empty();
        refreshUploadButton();
    }

    function isVideoFile(file, ext) {
        return (file.type && file.type.indexOf('video/') === 0) || VIDEO_EXT.indexOf(ext) !== -1;
    }

    function processReadyImage(item) {
        if (item.isImage && item.original.type !== 'image/webp') {
            compressItem(item);
        } else {
            item.final = item.original;
            if (item.isImage) item.finalUrl = item.originalUrl;
            item.status = 'ready';
        }
    }

    function addFiles(fileList) {
        const files = Array.from(fileList || []);
        if (!files.length) return;

        files.forEach(function(file) {
            const item = makeItem(file);
            const ext = fileExt(file.name);

            if (isVideoFile(file, ext)) {
                item.status = 'error';
                item.errorText = 'File video tidak diizinkan';
                return;
            }
            if (ALLOWED_EXT.indexOf(ext) === -1) {
                item.status = 'error';
                item.errorText = 'Tipe file tidak diizinkan';
                return;
            }
            if (file.size > MAX_UPLOAD_SIZE) {
                item.status = 'error';
                item.errorText = 'Melebihi 10 MB';
                return;
            }

            if (isHeicFile(file)) {
                item.status = 'compressing';
                item.errorText = 'Mengonversi foto HEIC...';
                compressingCount++;
                renderSelected();
                refreshUploadButton();
                convertHeicToJpeg(file).then(function(jpeg) {
                    item.original = jpeg;
                    item.isImage = true;
                    if (item.originalUrl) URL.revokeObjectURL(item.originalUrl);
                    item.originalUrl = URL.createObjectURL(jpeg);
                    item.errorText = '';
                    compressingCount--;
                    processReadyImage(item);
                }).catch(function() {
                    compressingCount--;
                    item.status = 'error';
                    item.errorText = 'Gagal membaca foto HEIC';
                    renderSelected();
                    refreshUploadButton();
                });
                return;
            }

            processReadyImage(item);
        });

        renderSelected();
        refreshUploadButton();
    }

    $('#uploadFileModal').on('show.bs.modal', function(e) {
        const $btn = $(e.relatedTarget);
        uploadDetailId = $btn.data('id');
        uploading = false;
        resetUploadSelection();

        $('#upload_stability_detail_id').val(uploadDetailId);
        $('#upload_alert').hide().empty();
        $('#uploadModalSubtitle').text('(Minggu ' + ($btn.data('week') || '-') + ' - ' + ($btn.data('point') || '-') + ')');

        renderExistingFiles(uploadDetailId);
    });

    // Custom drag & drop input
    const $dropzone = $('#upload_dropzone');
    const $fileInput = $('#upload_files');

    $dropzone.on('click', function() {
        $fileInput.trigger('click');
    });

    $fileInput.on('change', function() {
        addFiles(this.files);
        $(this).val('');
    });

    $dropzone.on('dragover dragenter', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $dropzone.addClass('dragover');
    });

    $dropzone.on('dragleave dragend drop', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $dropzone.removeClass('dragover');
    });

    $dropzone.on('drop', function(e) {
        const dt = e.originalEvent.dataTransfer;
        if (dt && dt.files && dt.files.length) {
            addFiles(dt.files);
        }
    });

    // Coba lagi kompres untuk satu file
    $(document).on('click', '.stab-retry', function() {
        const seq = $(this).data('seq');
        const item = uploadItems.find(function(it) { return it.seq === seq; });
        if (item && item.retryable) {
            compressItem(item);
        }
    });

    // Pakai file asli tanpa kompres
    $(document).on('click', '.stab-use-original', function() {
        const seq = $(this).data('seq');
        const item = uploadItems.find(function(it) { return it.seq === seq; });
        if (!item) return;
        item.final = item.original;
        item.finalUrl = item.originalUrl;
        item.status = 'ready';
        item.retryable = false;
        item.errorText = '';
        renderSelected();
        refreshUploadButton();
    });

    // Hapus file dari daftar (sebelum upload)
    $(document).on('click', '.stab-remove', function() {
        removeItem($(this).data('seq'));
    });

    // Preview file (sebelum upload) → tampilkan hasil kompres bila ada
    $(document).on('click', '.stab-preview-trigger', function() {
        const seq = $(this).data('seq');
        const item = uploadItems.find(function(it) { return it.seq === seq; });
        if (!item) return;
        const url = item.finalUrl || item.originalUrl;
        if (!url) return;
        const name = (item.final || item.original).name;
        openFilePreview(name, url);
    });

    function previewLoaderHtml() {
        return '<div class="stab-preview-loading" style="padding:40px 0;color:#6b7c8b;">' +
            '<i class="fa fa-spinner fa-spin" style="font-size:36px;"></i>' +
            '<p style="margin-top:12px;margin-bottom:0;">Memuat preview...</p>' +
            '</div>';
    }

    function previewUnavailableHtml(msg) {
        return '<div class="text-muted" style="padding:30px 0;">' +
            '<i class="fa fa-file-o" style="font-size:48px;"></i>' +
            '<p style="margin-top:12px;">' + msg + '</p>' +
            '</div>';
    }

    // Preview file tersimpan
    function openFilePreview(name, url) {
        const ext = fileExt(name);
        const imageExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'];
        const $body = $('#previewFileBody');

        $('#previewFileName').text(name);
        $('#previewFileDownload').attr('href', url);

        $body.html(previewLoaderHtml());
        $('#previewFileModal').modal('show');

        if (imageExt.indexOf(ext) !== -1) {
            const img = new Image();
            img.onload = function() {
                $body.html('<img src="' + url + '" alt="" style="max-width:100%;max-height:70vh;">');
            };
            img.onerror = function() {
                $body.html(previewUnavailableHtml('Gagal memuat gambar. Silakan download file.'));
            };
            img.src = url;
        } else if (ext === 'pdf') {
            const $iframe = $('<iframe src="' + url + '" style="width:100%;height:70vh;border:0;display:none;"></iframe>');
            $body.append($iframe);
            $iframe.on('load', function() {
                $body.find('.stab-preview-loading').remove();
                $iframe.show();
            });
        } else {
            $body.html(previewUnavailableHtml('Preview tidak tersedia. Silakan download file.'));
        }
    }

    $(document).on('click', '.file-preview-link', function(e) {
        e.preventDefault();
        openFilePreview($(this).data('name'), $(this).data('url'));
    });

    // Hapus file tersimpan
    $(document).on('click', '.btn-delete-file', function() {
        const fileId = $(this).data('id');
        const detailId = uploadDetailId;

        Swal.fire({
            title: 'Hapus file ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dd4b39'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            doDeleteFile(fileId, detailId);
        });
    });

    function doDeleteFile(fileId, detailId) {
        fetch(fileRoutes.destroy(fileId), {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(function(r) {
            return r.json().then(function(j) { return { ok: r.ok, body: j }; });
        }).then(function(res) {
            if (!res.ok || !res.body.success) {
                throw new Error(res.body.message || 'Gagal menghapus file.');
            }
            if (detailFiles[detailId]) {
                detailFiles[detailId] = detailFiles[detailId].filter(function(f) { return f.id !== fileId; });
            }
            renderExistingFiles(detailId);
            updateFileBadge(detailId);
            Swal.fire({ icon: 'success', title: 'Terhapus', timer: 1400, showConfirmButton: false });
        }).catch(function(err) {
            Swal.fire('Gagal', err.message || 'Terjadi kesalahan saat menghapus.', 'error');
        });
    }

    // ===== Bagikan link publik (Copy Link / Scan QR) =====
    let currentShareUrl = '';

    function openShareModal() {
        currentShareUrl = '';
        $('#shareLinkInput').val('');
        $('#shareQrImg').attr('src', '');
        $('#shareQrWrap').hide();
        $('#shareQrLoading').show();
        $('#shareLinkModal .nav-tabs a[href="#shareTabCopy"]').tab('show');
        $('#shareLinkModal').modal('show');
    }

    function copyText(text) {
        let copied = false;
        try {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text);
                copied = true;
            }
        } catch (e) {}
        if (!copied) {
            const el = document.createElement('textarea');
            el.value = text;
            el.style.position = 'fixed';
            el.style.opacity = '0';
            document.body.appendChild(el);
            el.select();
            try { copied = document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(el);
        }
        return copied;
    }

    $('#btnShareLink').on('click', function() {
        if (!uploadDetailId) return;
        openShareModal();
        const $btn = $(this).prop('disabled', true);

        $.post(fileRoutes.share, { _token: csrfToken, stability_detail_id: uploadDetailId })
            .done(function(res) {
                $btn.prop('disabled', false);
                if (!res || !res.success) {
                    $('#shareLinkModal').modal('hide');
                    Swal.fire('Gagal', (res && res.message) || 'Gagal membuat link.', 'error');
                    return;
                }
                currentShareUrl = res.url;
                $('#shareLinkInput').val(res.url);
                $('#shareQrLoading').hide();
                if (res.qr) {
                    $('#shareQrImg').attr('src', res.qr);
                    $('#shareQrWrap').show();
                } else {
                    $('#shareQrWrap').hide();
                }
            })
            .fail(function(xhr) {
                $btn.prop('disabled', false);
                $('#shareLinkModal').modal('hide');
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal membuat link.';
                Swal.fire('Gagal', msg, 'error');
            });
    });

    $('#btnCopyShareLink').on('click', function() {
        const input = document.getElementById('shareLinkInput');
        if (input && currentShareUrl) { input.select(); input.setSelectionRange(0, 99999); }
        if (currentShareUrl && copyText(currentShareUrl)) {
            Swal.fire({ icon: 'success', title: 'Link tersalin', timer: 1200, showConfirmButton: false });
        } else if (currentShareUrl) {
            Swal.fire('Info', 'Tekan Ctrl+C untuk menyalin link.', 'info');
        }
    });

    $('#btnRevokeShareLink').on('click', function() {
        if (!uploadDetailId) return;
        Swal.fire({
            title: 'Cabut link ini?',
            text: 'Link yang sudah dibagikan tidak akan bisa diakses lagi.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Cabut',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dd4b39'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(fileRoutes.revoke, { _token: csrfToken, stability_detail_id: uploadDetailId })
                .done(function(res) {
                    $('#shareLinkModal').modal('hide');
                    Swal.fire({ icon: 'success', title: 'Tercabut', text: (res && res.message) || 'Link berhasil dicabut.', timer: 1600, showConfirmButton: false });
                })
                .fail(function() {
                    Swal.fire('Gagal', 'Gagal mencabut link.', 'error');
                });
        });
    });

    $('#uploadFileForm').on('submit', function(e) {
        e.preventDefault();

        if (!uploadDetailId) return;

        if (compressingCount > 0) {
            Swal.fire('Tunggu', 'Sedang memproses file, tunggu sebentar.', 'info');
            return;
        }

        const readyItems = uploadItems.filter(function(it) { return it.status === 'ready' && it.final; });
        if (!readyItems.length) {
            Swal.fire('Pilih file', 'Silakan pilih minimal satu file untuk diunggah.', 'warning');
            return;
        }

        doUpload(readyItems);
    });

    function doUpload(readyItems) {
        uploading = true;
        refreshUploadButton();
        $('#upload_alert').hide().empty();

        const fd = new FormData();
        fd.append('stability_detail_id', uploadDetailId);
        readyItems.forEach(function(it) { fd.append('files[]', it.final); });

        fetch(fileRoutes.upload, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: fd
        }).then(function(r) {
            return r.json().then(function(j) { return { ok: r.ok, body: j }; });
        }).then(function(res) {
            if (!res.ok || !res.body.success) {
                throw new Error(res.body.message || 'Gagal mengunggah file.');
            }

            if (!detailFiles[uploadDetailId]) detailFiles[uploadDetailId] = [];
            (res.body.files || []).forEach(function(f) {
                detailFiles[uploadDetailId].push(f);
            });

            renderExistingFiles(uploadDetailId);
            updateFileBadge(uploadDetailId);

            uploading = false;
            resetUploadSelection();

            Swal.fire({ icon: 'success', title: 'Berhasil', text: res.body.message, timer: 1800, showConfirmButton: false });
        }).catch(function(err) {
            uploading = false;
            refreshUploadButton();
            showUploadRetry(err.message || 'Terjadi kesalahan saat mengunggah.');
        });
    }

    function showUploadRetry(message) {
        $('#upload_alert').show().html(
            '<div class="alert alert-danger" style="margin-bottom:0;">' +
                '<i class="fa fa-exclamation-circle"></i> ' + escapeHtml(message) + ' ' +
                '<button type="button" class="btn btn-xs btn-danger" id="btnUploadRetry"><i class="fa fa-refresh"></i> Coba lagi</button>' +
            '</div>'
        );
    }

    $(document).on('click', '#btnUploadRetry', function() {
        const readyItems = uploadItems.filter(function(it) { return it.status === 'ready' && it.final; });
        if (!readyItems.length) return;
        doUpload(readyItems);
    });
});
</script>
@endpush
