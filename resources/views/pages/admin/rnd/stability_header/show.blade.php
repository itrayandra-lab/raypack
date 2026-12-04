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
                <div class="panel-action" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin:0 0 18px;padding-bottom:12px;border-bottom:1px solid #e7eaef;">
                    <a href="{{ route('stability-headers.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali ke Daftar
                    </a>
                    <div style="display:flex;align-items:center;flex-wrap:wrap;gap:8px;">
                        @can('view stability')
                        <div class="btn-group">
                            <button type="button" class="btn btn-danger btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fa fa-print"></i> Print <span class="caret"></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-right">
                                <li><a href="{{ route('stability-headers.print', ['stabilityHeader' => $header->id, 'kop' => 'lca']) }}" target="_blank">KOP Surat LCA</a></li>
                                <li><a href="{{ route('stability-headers.print', ['stabilityHeader' => $header->id, 'kop' => 'dia']) }}" target="_blank">KOP Surat DIA</a></li>
                            </ul>
                        </div>
                        @endcan
                        @can('edit stability')
                        <a href="{{ route('stability-headers.edit', $header->id) }}" class="btn btn-warning btn-sm">
                            <i class="fa fa-pencil"></i> Edit Info
                        </a>
                        @endcan
                    </div>
                </div>

                <div class="table-responsive">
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
                                <th>Ringkasan Stabtest</th>
                                <td colspan="3" style="white-space: pre-line;">{{ $header->test_summary ?: '-' }}</td>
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

                @php $spec = $header->formula ? $header->formula->specification : null; @endphp
                @if($spec)
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;margin-top:30px;">
                    <h4 class="panel-title" style="margin:0;">
                        <i class="fa fa-flask"></i> Spesifikasi
                    </h4>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered table-condensed" style="margin-bottom:15px;">
                            <thead>
                                <tr><th colspan="2" style="background:#f8f9fa;">Spesifikasi Fisik</th></tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td width="40%" style="background:#f8f9fa;"><strong>Warna</strong></td>
                                    <td>{{ $spec->color ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Bentuk</strong></td>
                                    <td>{{ $spec->form_types ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Bau</strong></td>
                                    <td>{{ $spec->odor ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Kemasan</strong></td>
                                    <td>{{ $spec->packagingType ? $spec->packagingType->package_name : '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Homogenitas</strong></td>
                                    <td>{{ $spec->homogeneity ?: '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered table-condensed" style="margin-bottom:15px;">
                            <thead>
                                <tr>
                                    <th>Parameter Uji</th>
                                    <th width="30%">Standar</th>
                                    <th width="30%">Hasil</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>pH</strong></td>
                                    <td>{{ $spec->ph_standard ?: '-' }}</td>
                                    <td>{{ $spec->ph_result ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Viskositas - Rotor</strong></td>
                                    <td>{{ $spec->viscosity_standard_rotor ?: '-' }}</td>
                                    <td>{{ $spec->viscosity_result_rotor ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Viskositas - Revs</strong></td>
                                    <td>{{ $spec->revs_standard ?: '-' }}</td>
                                    <td>{{ $spec->revs_result ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Viskositas - Time</strong></td>
                                    <td>{{ $spec->viscosity_time_standard ?: '-' }}</td>
                                    <td>{{ $spec->viscosity_time_result ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Viskositas - Angel</strong></td>
                                    <td>{{ $spec->angle_standard ?: '-' }}</td>
                                    <td>{{ $spec->angle_result ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Viskositas - Range</strong></td>
                                    <td>{{ $spec->range_standard ?: '-' }}</td>
                                    <td>{{ $spec->range_result ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Berat Jenis</strong></td>
                                    <td>{{ $spec->density_standard ?: '-' }}</td>
                                    <td>{{ $spec->density_result ?: '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($spec->note)
                <div class="well well-sm" style="margin-bottom:15px;">
                    <strong>Catatan Spesifikasi:</strong> {{ $spec->note }}
                </div>
                @endif
                @endif

                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px; margin-top: 30px;">
                    <h4 class="panel-title" style="margin:0;">
                        <i class="fa fa-calendar-check-o"></i> Progress Mingguan
                        <small class="text-muted">(urutan dari Minggu 1)</small>
                    </h4>
                    <div style="display:flex;align-items:center;gap:8px;">
                        @can('edit stability')
                        <button type="button" class="btn btn-info btn-sm" onclick="sesuaikanTanggal({{ $header->id }})">
                            <i class="fa fa-calendar"></i> Sesuaikan Tanggal
                        </button>
                        @endcan
                        @can('import stability')
                        <button type="button" class="btn btn-warning btn-sm" data-toggle="modal" data-target="#importStabtestModal">
                            <i class="fa fa-download"></i> Import Stabtest
                        </button>
                        @endcan
                        @can('edit stability')
                        <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#addDetailModal">
                            <i class="fa fa-plus"></i> Tambah Proses
                        </button>
                        @endcan
                        <button type="button" class="btn btn-primary btn-sm" id="btnDuplicateDetail" style="display:none;">
                            <i class="fa fa-copy"></i> Duplicate (<span id="duplicateCount">0</span>)
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" id="btnDeleteDetail" style="display:none;">
                            <i class="fa fa-trash"></i> Hapus (<span id="deleteCount">0</span>)
                        </button>
                    </div>
                </div>
                <div class="well well-sm" style="margin-bottom:15px;">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-condensed detail-table" style="margin:0;">
                            <thead>
                                <tr>
                                    <th width="40" style="text-align:center;">
                                        <label class="stab-print-check" title="Pilih semua">
                                            <input type="checkbox" id="checkAllDetails" class="detail-check">
                                            <span class="stab-print-box"><i class="fa fa-check"></i></span>
                                        </label>
                                    </th>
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
                                    <td style="text-align:center;vertical-align:middle;">
                                        <label class="stab-print-check" title="Pilih">
                                            <input type="checkbox" class="detail-row-check detail-check" data-id="{{ $d->id }}">
                                            <span class="stab-print-box"><i class="fa fa-check"></i></span>
                                        </label>
                                    </td>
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
                                            <button type="button" class="btn btn-danger btn-xs btn-delete-detail" title="Hapus"
                                                data-id="{{ $d->id }}">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="14" class="text-center">Belum ada data observasi.</td>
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

                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;margin-top:30px;">
                        <h4 class="panel-title" style="margin:0;">
                            <i class="fa fa-image"></i> Lampiran Gambar
                        </h4>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            @can('import stability')
                            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal" data-target="#importLampiranModal">
                                <i class="fa fa-download"></i> Import Lampiran
                            </button>
                            @endcan
                            @can('edit stability')
                            <button type="button" class="btn btn-success btn-sm" id="btnTambahLampiranBaru">
                                <i class="fa fa-plus"></i> Tambah Lampiran Baru
                            </button>
                            @endcan
                        </div>
                    </div>
                    <div class="well well-sm" style="margin-bottom:0;">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-condensed" id="lampiranTable" style="margin:0;">
                                <thead>
                                    <tr>
                                        <th style="width:80px;text-align:center;">Tampil Diprint?</th>
                                        <th style="width:150px;">Minggu</th>
                                        <th style="width:120px;">Tanggal</th>
                                        <th style="width:80px;text-align:center;">Gambar</th>
                                        <th>Nama File</th>
                                        <th style="width:100px;">Ukuran</th>
                                        <th style="width:230px;">Diunggah oleh</th>
                                        <th style="width:70px;text-align:center;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($detailFiles as $weekKey => $files)
                                        @foreach($files as $f)
                                        <tr>
                                            <td style="text-align:center;vertical-align:middle;">
                                                @if($f->file_path && $f->is_image)
                                                    <label class="stab-print-check{{ $f->print_visible ? ' is-checked' : '' }}" title="Tampilkan di print">
                                                        <input type="checkbox" class="chk-print-visible" data-id="{{ $f->id }}" {{ $f->print_visible ? 'checked' : '' }}>
                                                        <span class="stab-print-box"><i class="fa fa-check"></i></span>
                                                    </label>
                                                @elseif($f->file_path)
                                                    <span class="stab-print-lock" title="Hanya file gambar yang dapat ditampilkan di print">
                                                        <i class="fa fa-lock"></i>
                                                    </span>
                                                @else
                                                    <span class="stab-print-lock" title="Belum ada file">
                                                        <i class="fa fa-lock"></i>
                                                    </span>
                                                @endif
                                            </td>
                                            @if($loop->first)
                                            <td rowspan="{{ $files->count() }}" style="vertical-align:middle;"><span class="badge badge-primary">{{ $f->point_type ?: '-' }}</span></td>
                                            <td rowspan="{{ $files->count() }}" style="vertical-align:middle;">{{ $f->actual_date ? $f->actual_date->translatedFormat('d M Y') : '-' }}</td>
                                            @endif
                                            <td style="text-align:center;">
                                                @if(!$f->file_path)
                                                    <div class="stab-file-thumb stab-file-thumb-icon" style="width:46px;height:46px;margin:0 auto;opacity:.55;">
                                                        <i class="fa fa-hourglass-half"></i>
                                                        <span class="stab-type-badge">WAIT</span>
                                                    </div>
                                                @elseif($f->is_image)
                                                    <div class="stab-file-thumb" style="width:46px;height:46px;margin:0 auto;">
                                                        <img class="stab-file-img lampiran-img" loading="lazy" alt="{{ $f->file_name }}"
                                                            src="{{ $f->url }}" data-url="{{ $f->url }}" data-name="{{ $f->file_name }}">
                                                    </div>
                                                @else
                                                    <div class="stab-file-thumb stab-file-thumb-icon" style="width:46px;height:46px;margin:0 auto;">
                                                        <i class="fa fa-file-o"></i>
                                                        <span class="stab-type-badge">{{ $f->ext }}</span>
                                                    </div>
                                                @endif
                                            </td>
                                            @if(!$f->file_path)
                                                <td class="text-muted"><i class="fa fa-link"></i> Menunggu diunggah</td>
                                                <td class="text-muted">-</td>
                                                <td class="text-muted"><small>Dibagikan via link</small><br><small class="text-muted">{{ $f->created_at ? $f->created_at->translatedFormat('d M Y H:i') : '' }}</small></td>
                                            <td style="text-align:center;">
                                                <div style="display:flex;gap:4px;justify-content:center;">
                                                    @can('edit stability')
                                                    <button type="button" class="btn btn-xs btn-warning btn-edit-lampiran"
                                                        data-id="{{ $f->id }}"
                                                        data-point="{{ $f->point_type }}"
                                                        data-week="{{ $f->point_type_weeks }}"
                                                        data-date="{{ $f->actual_date ? $f->actual_date->format('Y-m-d') : '' }}"
                                                        data-token="{{ $f->share_token ? 1 : 0 }}"
                                                        title="Edit">
                                                        <i class="fa fa-pencil"></i>
                                                    </button>
                                                    @endcan
                                                    @can('delete stability')
                                                    <button type="button" class="btn btn-xs btn-danger btn-delete-lampiran" data-id="{{ $f->id }}" title="Hapus">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                    @endcan
                                                </div>
                                            </td>
                                        @else
                                            <td><a href="#" class="file-preview-link" data-name="{{ $f->file_name }}" data-url="{{ $f->url }}">{{ $f->file_name }}</a></td>
                                            <td>{{ $f->ext }} &middot; {{ $f->size_human }}</td>
                                            <td>{{ $f->uploaded_display_name ?: '-' }}<br><small class="text-muted">{{ $f->created_at ? $f->created_at->translatedFormat('d M Y H:i') : '' }}</small></td>
                                            <td style="text-align:center;">
                                                <div style="display:flex;gap:4px;justify-content:center;">
                                                    @can('edit stability')
                                                    <button type="button" class="btn btn-xs btn-warning btn-edit-lampiran"
                                                        data-id="{{ $f->id }}"
                                                        data-point="{{ $f->point_type }}"
                                                        data-week="{{ $f->point_type_weeks }}"
                                                        data-date="{{ $f->actual_date ? $f->actual_date->format('Y-m-d') : '' }}"
                                                        data-token="{{ $f->share_token ? 1 : 0 }}"
                                                        title="Edit">
                                                        <i class="fa fa-pencil"></i>
                                                    </button>
                                                    @endcan
                                                    @can('delete stability')
                                                    <button type="button" class="btn btn-xs btn-danger btn-delete-lampiran" data-id="{{ $f->id }}" title="Hapus lampiran">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                    @endcan
                                                </div>
                                            </td>
                                            @endif
                                        </tr>
                                        @endforeach
                                    @empty
                                        <tr><td colspan="8" class="text-center text-muted" style="padding:24px;">Belum ada lampiran gambar untuk data ini.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                   
                </div>
        </div>
    </div>
</div>

@include('pages.admin.rnd.stability_header.partials.modals.edit')
@include('pages.admin.rnd.stability_header.partials.modals.add')
@include('pages.admin.rnd.stability_header.partials.modals.import')
@include('pages.admin.rnd.stability_header.partials.modals.import_lampiran')
@include('pages.admin.rnd.stability_header.partials.modals.pick_week')
@include('pages.admin.rnd.stability_header.partials.modals.upload')
@include('pages.admin.rnd.stability_header.partials.modals.preview')
@include('pages.admin.rnd.stability_header.partials.modals.share')

<div class="modal fade" id="sesuaikanTanggalModal" tabindex="-1" role="dialog" aria-labelledby="sesuaikanTanggalModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="sesuaikanTanggalModalLabel">Peringatan Sesuaikan Tanggal</h4>
            </div>
            <div class="modal-body">
                <p>Tanggal setelah minggu ke-1 akan di-reset dan diurutkan ulang.</p>
                <p>Patokan perhitungan tanggal adalah <b>minggu ke-1</b> (tanggal awal pengembangan). Semua minggu berikutnya akan disesuaikan berdasarkan jarak 7 hari dari minggu 1.</p>
                <p>
                    <b>Total detail:</b> <span id="st_total">0</span> &nbsp;|&nbsp;
                    <b>Data proses yang akan diubah:</b> <span id="st_toUpdate">0</span> &nbsp;|&nbsp;
                    <b>Sudah sesuai:</b> <span id="st_unchanged">0</span>
                </p>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-condensed" id="st_changeTable">
                        <thead>
                            <tr>
                                <th style="width:40px;">No</th>
                                <th>Proses</th>
                                <th style="width:80px;">Minggu</th>
                                <th>Tanggal Saat Ini</th>
                                <th>Tanggal Baru</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="st_confirmBtn">Oke, Atur Sekarang</button>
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
        background: transparent;
        color: inherit;
    }
    .detail-table td {
        font-size: 12px;
        vertical-align: middle !important;
    }
    .detail-table tbody tr.row-duplicated > td {
        background-color: #fff3cd !important;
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
    .stab-print-check {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin: 0;
        cursor: pointer;
        position: relative;
    }
    .stab-print-check input.chk-print-visible,
    .stab-print-check input.detail-check {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
        margin: 0;
    }
    .stab-print-check .stab-print-box {
        width: 22px;
        height: 22px;
        border: 2px solid #c2ccd6;
        border-radius: 6px;
        background: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: transparent;
        font-size: 11px;
        line-height: 1;
        transition: all .16s ease;
        box-shadow: inset 0 1px 2px rgba(0,0,0,.04);
    }
    .stab-print-check:hover .stab-print-box {
        border-color: #3c8dbc;
        box-shadow: 0 0 0 3px rgba(60,141,188,.12);
    }
    .stab-print-check .stab-print-box .fa { transform: scale(.4); transition: transform .16s ease; }
    .stab-print-check input.chk-print-visible:checked + .stab-print-box,
    .stab-print-check input.detail-check:checked + .stab-print-box,
    .stab-print-check.is-checked .stab-print-box {
        background: linear-gradient(135deg, #34c759, #1f9d55);
        border-color: #1f9d55;
        color: #fff;
        box-shadow: 0 0 0 3px rgba(40,167,69,.18);
    }
    .stab-print-check input.chk-print-visible:checked + .stab-print-box .fa,
    .stab-print-check input.detail-check:checked + .stab-print-box .fa,
    .stab-print-check.is-checked .stab-print-box .fa { transform: scale(1); }
    .stab-print-check.is-partial .stab-print-box {
        background: linear-gradient(135deg, #f7b733, #f0a21b);
        border-color: #e09a12;
        color: #fff;
        box-shadow: 0 0 0 3px rgba(240,162,27,.18);
    }
    .stab-print-check.is-partial .stab-print-box .fa { transform: scale(1); }
    .stab-print-check.is-partial .stab-print-box .fa:before { content: "\f068"; }
    .stab-print-check input.chk-print-visible:focus + .stab-print-box,
    .stab-print-check input.detail-check:focus + .stab-print-box {
        box-shadow: 0 0 0 3px rgba(60,141,188,.3);
    }
    .stab-print-check input.chk-print-visible:disabled + .stab-print-box {
        background: #f2f4f7;
        border-color: #e3e7eb;
        box-shadow: none;
        color: transparent;
        cursor: not-allowed;
    }
    .stab-print-check:has(input.chk-print-visible:disabled) { cursor: not-allowed; }
    .stab-print-lock {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border: 1px solid #e3e7eb;
        border-radius: 6px;
        background: #f2f4f7;
        color: #9aa7b3;
        font-size: 11px;
        line-height: 1;
        cursor: not-allowed;
    }
    .stab-print-check.is-loading { cursor: progress; }
    .stab-print-check.is-loading .stab-print-box {
        border-color: #3c8dbc;
        color: #3c8dbc;
        box-shadow: 0 0 0 3px rgba(60,141,188,.15);
    }
    .stab-print-check.is-loading .stab-print-box .fa { transform: scale(1) !important; }
    @keyframes stab-chk-shake {
        0%, 100% { transform: translateX(0); }
        20% { transform: translateX(-3px); }
        40% { transform: translateX(3px); }
        60% { transform: translateX(-2px); }
        80% { transform: translateX(2px); }
    }
    .stab-print-check.is-error .stab-print-box {
        background: #fdeaea;
        border-color: #e04b4b;
        color: #e04b4b;
        box-shadow: 0 0 0 3px rgba(224,75,75,.18);
        animation: stab-chk-shake .4s ease;
    }
    .stab-print-check.is-error .stab-print-box .fa { transform: scale(1) !important; }
    @keyframes stab-chk-pop {
        0% { transform: scale(1); }
        50% { transform: scale(1.25); }
        100% { transform: scale(1); }
    }
    .stab-print-check.is-success .stab-print-box { animation: stab-chk-pop .35s ease; }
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
</style>
@endpush

@push('scripts')
@php
    $detailFilesJson = $detailFiles->map(function ($files) {
        return $files->map(function ($f) {
            return [
                'id'        => $f->id,
                'file_name' => $f->file_name,
                'url'       => $f->url,
                'has_file'  => (bool) $f->file_path,
                'has_token' => (bool) $f->share_token,
                'print_visible' => (bool) $f->print_visible,
                'size'      => $f->size,
                'size_human'    => $f->size_human,
                'ext'           => $f->ext,
                'is_image'      => $f->is_image,
                'point_type'    => $f->point_type,
                'point_type_weeks' => $f->point_type_weeks,
                'actual_date'   => $f->actual_date ? $f->actual_date->translatedFormat('d M Y') : null,
                'actual_date_raw' => $f->actual_date ? $f->actual_date->format('Y-m-d') : null,
                'uploaded_name' => $f->uploaded_display_name,
                'uploaded_at' => $f->created_at ? $f->created_at->translatedFormat('d M Y H:i') : null,
            ];
        })->values();
    })->all();
    $pointDateMap = $fileWeeks->mapWithKeys(function ($w) {
        return $w['point_type'] && $w['actual_date']
            ? [$w['point_type'] => $w['actual_date']->format('Y-m-d')]
            : [];
    })->all();
@endphp
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js"></script>
<script>
$(document).ready(function() {
    const csrfToken = '{{ csrf_token() }}';
    const stabilityHeaderId = {{ $header->id }};
    
    // Route URLs - generated server-side
    const routes = {
        stabilityDetailsIndex: '{{ route("stability-details.store") }}',
        stabilityDetailsDuplicate: '{{ route("stability-details.duplicate") }}',
        stabilityDetailsDestroySelected: '{{ route("stability-details.destroy-selected") }}',
        stabilityDetailsImportSources: '{{ route("stability-details.import-sources") }}',
        stabilityDetailsImportSource: (id) => '{{ route("stability-details.import-source", ["stabilityHeader" => ":id"]) }}'.replace(':id', id),
        stabilityDetailsImport: '{{ route("stability-details.import") }}',
        stabilityDetailsShow: (id) => '{{ route("stability-details.show", ["stabilityDetail" => ":id"]) }}'.replace(':id', id),
        stabilityDetailsUpdate: (id) => '{{ route("stability-details.update-ajax", ["stabilityDetail" => ":id"]) }}'.replace(':id', id),
        stabilityDetailsDestroy: (id) => '{{ route("stability-details.destroy-ajax", ["stabilityDetail" => ":id"]) }}'.replace(':id', id),
    };

    function selectedDetailIds() {
        return $('.detail-row-check:checked').map(function() {
            return $(this).data('id');
        }).get();
    }

    function refreshDuplicateButton() {
        const selected = selectedDetailIds().length;
        const total = $('.detail-row-check').length;

        const partial = selected > 0 && selected < total;

        $('#duplicateCount').text(selected);
        $('#deleteCount').text(selected);
        $('#btnDuplicateDetail').toggle(selected > 0);
        $('#btnDeleteDetail').toggle(selected > 0);
        $('#checkAllDetails')
            .prop('checked', total > 0 && selected === total)
            .prop('indeterminate', partial)
            .closest('.stab-print-check')
            .toggleClass('is-partial', partial);
    }

    $(document).on('change', '.detail-row-check', refreshDuplicateButton);

    $('#checkAllDetails').on('change', function() {
        $('.detail-row-check').prop('checked', this.checked);
        refreshDuplicateButton();
    });

    $('#btnDuplicateDetail').on('click', function() {
        const ids = selectedDetailIds();
        if (!ids.length) return;

        const $btn = $(this);
        const originalHtml = $btn.html();

        Swal.fire({
            title: 'Duplicate Observasi?',
            text: ids.length + ' observasi terpilih akan diduplikasi. Hasil duplicate bisa diedit manual setelahnya.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Duplicate',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menduplikasi...');

            $.ajax({
                url: routes.stabilityDetailsDuplicate,
                method: 'POST',
                data: {
                    _token: csrfToken,
                    ids: ids
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        (response.data || []).forEach(function(d) {
                            upsertDetailRow(d);
                            $('.detail-table tbody tr[data-id="' + d.id + '"]').addClass('row-duplicated');
                        });

                        updateFinalConclusion(response.final_conclusion);

                        $('.detail-row-check').prop('checked', false);
                        refreshDuplicateButton();

                        Swal.fire({
                            title: 'Berhasil',
                            text: response.message,
                            icon: 'success',
                            timer: 1500,
                            showConfirmButton: false,
                        });
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menduplikasi observasi', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        });
    });

    $('#btnDeleteDetail').on('click', function() {
        const ids = selectedDetailIds();
        if (!ids.length) return;

        const $btn = $(this);
        const originalHtml = $btn.html();

        Swal.fire({
            title: 'Hapus Observasi Terpilih?',
            text: ids.length + ' observasi terpilih akan dihapus dan tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menghapus...');

            $.ajax({
                url: routes.stabilityDetailsDestroySelected,
                method: 'POST',
                data: {
                    _token: csrfToken,
                    ids: ids
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        (response.deleted_ids || []).forEach(function(id) {
                            $('.detail-table tbody tr[data-id="' + id + '"]').remove();
                        });

                        updateFinalConclusion(response.final_conclusion);

                        const $tbody = $('.detail-table tbody');
                        if ($tbody.find('tr').length === 0) {
                            $tbody.append('<tr><td colspan="14" class="text-center">Belum ada data observasi.</td></tr>');
                        }

                        $('.detail-row-check').prop('checked', false);
                        refreshDuplicateButton();

                        Swal.fire({
                            title: 'Terhapus!',
                            text: response.message,
                            icon: 'success',
                            timer: 1500,
                            showConfirmButton: false,
                        });
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menghapus observasi', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        });
    });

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
                    $('.detail-table tbody tr[data-id="' + response.data.id + '"]').removeClass('row-duplicated');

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
                        refreshDuplicateButton();

                        updateFinalConclusion(response.final_conclusion);

                        // Kalau tidak ada row lagi, tampilkan pesan kosong
                        const $tbody = $('.detail-table tbody');
                        if ($tbody.find('tr').length === 0) {
                            $tbody.append('<tr><td colspan="14" class="text-center">Belum ada data observasi.</td></tr>');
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

    const firstDetailDate = '{{ $firstDetailDate }}';
    const devDate = '{{ $header->dev_date ? $header->dev_date->format("Y-m-d") : "" }}';
    const pointTypeDays = {
        '0 minggu': 0, '1 minggu': 0, '2 minggu': 7, '3 minggu': 14, '4 minggu': 21, '5 minggu': 28, '6 minggu': 35, '7 minggu': 42, '8 minggu': 49,
        '3 bulan': 77, '6 bulan': 161, '9 bulan': 245, '12 bulan': 329, '18 bulan': 497, '24 bulan': 665, '36 bulan': 993
    };
    const pointTypeWeeksMap = {
        '0 minggu': 0, '1 minggu': 1, '2 minggu': 2, '4 minggu': 4, '6 minggu': 6, '8 minggu': 8,
        '3 bulan': 12, '6 bulan': 24, '9 bulan': 36, '12 bulan': 48, '18 bulan': 72, '24 bulan': 96, '36 bulan': 144
    };
    const pointDateMap = @json($pointDateMap);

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

    // Auto hitung tanggal observasi dari tanggal minggu awal + point_type (form Tambah)
    $('#add_point_type').on('change', function() {
        var pointType = $(this).val();
        $('#add_actual_date').val('');
        if (!pointType || !firstDetailDate) return;

        var days = pointTypeDays[pointType] || 0;
        var nextDate = addDays(firstDetailDate, days);
        $('#add_actual_date').val(nextDate);
    });

    // Auto hitung tanggal observasi saat point_type berubah di form Edit
    $('#edit_point_type').on('change', function() {
        var pointType = $(this).val();
        if (!pointType || !firstDetailDate) return;

        var days = pointTypeDays[pointType] || 0;
        var nextDate = addDays(firstDetailDate, days);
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

    // ===== Import stabtest dari stabtest lain =====
    let importSourceDetails = [];

    function importSelectedIds() {
        return $('#importPointsBody .import-point-check:checked').map(function() {
            return $(this).data('id');
        }).get();
    }

    function refreshImportSelection() {
        const total = $('#importPointsBody .import-point-check:not(:disabled)').length;
        const selected = importSelectedIds().length;
        const partial = selected > 0 && selected < total;

        $('#importSelectedCount').text(selected);
        $('#btnSubmitImportStabtest').prop('disabled', selected === 0);
        $('#importCheckAll')
            .prop('checked', total > 0 && selected === total)
            .prop('indeterminate', partial);
    }

    function resetImportModal() {
        importSourceDetails = [];
        $('#importPointsBody').empty();
        $('#importPointsWrapper').hide();
        $('#importSourceInfo').hide().text('');
        $('#importEmpty').show().text('Pilih stabtest sumber untuk melihat titik stabtest.');
        $('#importCheckAll').prop('checked', false).prop('indeterminate', false);
        refreshImportSelection();
    }

    $('#importStabtestModal').on('shown.bs.modal', function() {
        if (!$('#importSourceHeader').hasClass('select2-hidden-accessible')) {
            $('#importSourceHeader').select2({
                dropdownParent: $('#importStabtestModal'),
                placeholder: 'Cari No Stabtest / Formulasi / Produk...',
                allowClear: true,
                width: '100%',
                minimumInputLength: 0,
                ajax: {
                    url: routes.stabilityDetailsImportSources,
                    dataType: 'json',
                    delay: 300,
                    data: function(params) {
                        return {
                            q: params.term || '',
                            exclude_id: stabilityHeaderId
                        };
                    },
                    processResults: function(data) {
                        return data;
                    },
                    cache: true
                }
            });
        }
    });

    $('#importStabtestModal').on('hidden.bs.modal', function() {
        $('#importSourceHeader').val(null).trigger('change.select2');
        resetImportModal();
    });

    $('#importSourceHeader').on('change', function() {
        const sourceId = $(this).val();
        resetImportModal();

        if (!sourceId) return;

        $('#importEmpty').show().text('Memuat titik stabtest...');

        $.ajax({
            url: routes.stabilityDetailsImportSource(sourceId),
            data: {
                target_id: stabilityHeaderId
            },
            dataType: 'json',
            success: function(response) {
                importSourceDetails = response.details || [];

                if (!importSourceDetails.length) {
                    $('#importEmpty').show().text('Stabtest sumber belum memiliki titik stabtest.');
                    return;
                }

                const rows = importSourceDetails.map(function(d) {
                    const status = d.already_exists
                        ? '<span class="label label-default">Sudah ada</span>'
                        : '<span class="label label-success">Baru</span>';

                    return '<tr class="' + (d.already_exists ? 'text-muted' : '') + '">' +
                        '<td style="text-align:center;vertical-align:middle;">' +
                            '<input type="checkbox" class="import-point-check" data-id="' + d.id + '">' +
                        '</td>' +
                        '<td><span class="badge badge-primary">' + escapeHtml(d.point_type || '-') + '</span></td>' +
                        '<td>' + escapeHtml(formatDate(d.actual_date)) + '</td>' +
                        '<td>' + escapeHtml(d.color || '-') + '</td>' +
                        '<td>' + escapeHtml(d.odor || '-') + '</td>' +
                        '<td>' + escapeHtml(d.visual_observation_status || '-') + '</td>' +
                        '<td style="text-align:center;">' + status + '</td>' +
                    '</tr>';
                }).join('');

                $('#importPointsBody').html(rows);

                const existingCount = importSourceDetails.filter(function(d) {
                    return d.already_exists;
                }).length;

                $('#importSourceInfo').show().text(
                    importSourceDetails.length + ' titik ditemukan' +
                    (existingCount ? ', ' + existingCount + ' sudah ada (tetap bisa diimport).' : '.')
                );
                $('#importEmpty').hide();
                $('#importPointsWrapper').show();
                refreshImportSelection();
            },
            error: function(xhr) {
                $('#importEmpty').show().text(
                    xhr.responseJSON?.message || 'Gagal memuat titik stabtest sumber.'
                );
            }
        });
    });

    $('#importCheckAll').on('change', function() {
        $('#importPointsBody .import-point-check:not(:disabled)').prop('checked', this.checked);
        refreshImportSelection();
    });

    $(document).on('change', '.import-point-check', refreshImportSelection);

    $('#btnSubmitImportStabtest').on('click', function() {
        const ids = importSelectedIds();
        if (!ids.length) return;

        const $btn = $(this);
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengimport...');

        $.ajax({
            url: routes.stabilityDetailsImport,
            method: 'POST',
            data: {
                _token: csrfToken,
                stability_id: stabilityHeaderId,
                source_stability_id: $('#importSourceHeader').val(),
                detail_ids: ids
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#importStabtestModal').modal('hide');
                    Swal.fire({
                        title: 'Berhasil',
                        text: response.message,
                        icon: 'success',
                        timer: 1800,
                        showConfirmButton: false
                    }).then(function() {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Error', response.message || 'Gagal mengimport stabtest', 'error');
                    $btn.prop('disabled', false).html(originalHtml);
                }
            },
            error: function(xhr) {
                let message = 'Terjadi kesalahan, silakan coba lagi';
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    message = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                Swal.fire('Gagal', message, 'error');
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
    });

    // ===== Import lampiran dari stabtest lain =====
    let lampiranImportFiles = [];

    function lampiranImportSelectedIds() {
        return $('#importLampiranBody .import-file-check:checked').map(function() {
            return $(this).data('id');
        }).get();
    }

    function refreshLampiranImportSelection() {
        const total = $('#importLampiranBody .import-file-check').length;
        const selected = lampiranImportSelectedIds().length;
        const partial = selected > 0 && selected < total;

        $('#importLampiranSelectedCount').text(selected);
        $('#btnSubmitImportLampiran').prop('disabled', selected === 0);
        $('#importLampiranCheckAll')
            .prop('checked', total > 0 && selected === total)
            .prop('indeterminate', partial);
    }

    function resetLampiranImportModal() {
        lampiranImportFiles = [];
        $('#importLampiranBody').empty();
        $('#importLampiranWrapper').hide();
        $('#importLampiranInfo').hide().text('');
        $('#importLampiranEmpty').show().text('Pilih stabtest sumber untuk melihat lampiran.');
        $('#importLampiranCheckAll').prop('checked', false).prop('indeterminate', false);
        refreshLampiranImportSelection();
    }

    $('#importLampiranModal').on('shown.bs.modal', function() {
        if (!$('#importLampiranSourceHeader').hasClass('select2-hidden-accessible')) {
            $('#importLampiranSourceHeader').select2({
                dropdownParent: $('#importLampiranModal'),
                placeholder: 'Cari No Stabtest / Formulasi / Produk...',
                allowClear: true,
                width: '100%',
                minimumInputLength: 0,
                ajax: {
                    url: fileRoutes.importSources,
                    dataType: 'json',
                    delay: 300,
                    data: function(params) {
                        return {
                            q: params.term || '',
                            exclude_id: stabilityHeaderId
                        };
                    },
                    processResults: function(data) {
                        return data;
                    },
                    cache: true
                }
            });
        }
    });

    $('#importLampiranModal').on('hidden.bs.modal', function() {
        $('#importLampiranSourceHeader').val(null).trigger('change.select2');
        resetLampiranImportModal();
    });

    $('#importLampiranSourceHeader').on('change', function() {
        const sourceId = $(this).val();
        resetLampiranImportModal();

        if (!sourceId) return;

        $('#importLampiranEmpty').show().text('Memuat lampiran...');

        $.ajax({
            url: fileRoutes.importSource(sourceId),
            dataType: 'json',
            success: function(response) {
                lampiranImportFiles = response.files || [];

                if (!lampiranImportFiles.length) {
                    $('#importLampiranEmpty').show().text('Stabtest sumber belum memiliki lampiran.');
                    return;
                }

                const rows = lampiranImportFiles.map(function(f) {
                    const typeBadge = f.is_image
                        ? '<span class="label label-success">Gambar</span>'
                        : '<span class="label label-default">' + escapeHtml(f.ext || 'FILE') + '</span>';

                    const thumb = f.is_image
                        ? '<div class="stab-file-thumb" style="width:46px;height:46px;margin:0 auto;">' +
                              '<img class="stab-file-img" loading="lazy" alt="' + escapeHtml(f.file_name) + '" src="' + f.url + '">' +
                          '</div>'
                        : '<div class="stab-file-thumb stab-file-thumb-icon" style="width:46px;height:46px;margin:0 auto;">' +
                              '<i class="fa fa-file-o"></i><span class="stab-type-badge">' + escapeHtml(f.ext || 'FILE') + '</span>' +
                          '</div>';

                    return '<tr>' +
                        '<td style="text-align:center;vertical-align:middle;">' +
                            '<input type="checkbox" class="import-file-check" data-id="' + f.id + '">' +
                        '</td>' +
                        '<td><span class="badge badge-primary">' + escapeHtml(f.point_type || '-') + '</span></td>' +
                        '<td>' + escapeHtml(f.actual_date || '-') + '</td>' +
                        '<td style="text-align:center;vertical-align:middle;">' +
                            '<a href="#" class="file-preview-link" data-name="' + escapeHtml(f.file_name) + '" data-url="' + f.url + '">' + thumb + '</a>' +
                        '</td>' +
                        '<td>' + escapeHtml(f.file_name || '-') + '</td>' +
                        '<td>' + typeBadge + '</td>' +
                        '<td>' + escapeHtml(f.size_human || fmtSize(f.size)) + '</td>' +
                    '</tr>';
                }).join('');

                $('#importLampiranBody').html(rows);
                revealLampiranImages($('#importLampiranBody'));
                $('#importLampiranInfo').show().text(lampiranImportFiles.length + ' lampiran ditemukan.');
                $('#importLampiranEmpty').hide();
                $('#importLampiranWrapper').show();
                refreshLampiranImportSelection();
            },
            error: function(xhr) {
                $('#importLampiranEmpty').show().text(
                    xhr.responseJSON?.message || 'Gagal memuat lampiran sumber.'
                );
            }
        });
    });

    $('#importLampiranCheckAll').on('change', function() {
        $('#importLampiranBody .import-file-check').prop('checked', this.checked);
        refreshLampiranImportSelection();
    });

    $(document).on('change', '.import-file-check', refreshLampiranImportSelection);

    $('#btnSubmitImportLampiran').on('click', function() {
        const ids = lampiranImportSelectedIds();
        if (!ids.length) return;

        const $btn = $(this);
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengimport...');

        $.ajax({
            url: fileRoutes.importFiles,
            method: 'POST',
            data: {
                _token: csrfToken,
                stability_id: stabilityHeaderId,
                source_stability_id: $('#importLampiranSourceHeader').val(),
                file_ids: ids
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#importLampiranModal').modal('hide');
                    Swal.fire({
                        title: 'Berhasil',
                        text: response.message,
                        icon: 'success',
                        timer: 1800,
                        showConfirmButton: false
                    }).then(function() {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Error', response.message || 'Gagal mengimport lampiran', 'error');
                    $btn.prop('disabled', false).html(originalHtml);
                }
            },
            error: function(xhr) {
                let message = 'Terjadi kesalahan, silakan coba lagi';
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    message = Object.values(xhr.responseJSON.errors).flat().join('<br>');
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
                <td style="text-align:center;vertical-align:middle;">
                    <label class="stab-print-check" title="Pilih">
                        <input type="checkbox" class="detail-row-check detail-check" data-id="${d.id}">
                        <span class="stab-print-box"><i class="fa fa-check"></i></span>
                    </label>
                </td>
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
        const $emptyRow = $tbody.find('td[colspan="14"]').closest('tr');
        if ($emptyRow.length) $emptyRow.remove();

        const $existing = $tbody.find(`tr[data-id="${d.id}"]`);
        const wasChecked = $existing.find('.detail-row-check').prop('checked');
        const rowHtml = renderDetailRow(d);

        if ($existing.length) {
            const $newRow = $(rowHtml);
            $newRow.find('.detail-row-check').prop('checked', !!wasChecked);
            $existing.replaceWith($newRow);
        } else {
            $tbody.append(rowHtml);
        }

        refreshDuplicateButton();
    }

    // ===== Upload file stabtest =====
    const fileRoutes = {
        compress: '{{ route("stability-files.compress-image") }}',
        upload: '{{ route("stability-files.upload") }}',
        destroy: (id) => '{{ route("stability-files.destroy", ["stabilityFile" => ":id"]) }}'.replace(':id', id),
        update: (id) => '{{ route("stability-files.update", ["stabilityFile" => ":id"]) }}'.replace(':id', id),
        printVisible: (id) => '{{ route("stability-files.print-visible", ["stabilityFile" => ":id"]) }}'.replace(':id', id),
        rotate: (id) => '{{ route("stability-files.rotate", ["stabilityFile" => ":id"]) }}'.replace(':id', id),
        share: '{{ route("stability-files.share") }}',
        revoke: '{{ route("stability-files.share-revoke") }}',
        importSources: '{{ route("stability-files.import-sources") }}',
        importSource: (id) => '{{ route("stability-files.import-source", ["stabilityHeader" => ":id"]) }}'.replace(':id', id),
        importFiles: '{{ route("stability-files.import") }}',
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

    function weekSelected() {
        return uploadDetailId !== null && uploadDetailId !== undefined && uploadDetailId !== '';
    }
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
            if (!f.url) return;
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
                    (isImg ? '<button type="button" class="btn btn-xs btn-info btn-rotate-saved" data-id="' + f.id + '" data-week="' + detailId + '" title="Putar 90 derajat & simpan ulang"><i class="fa fa-rotate-right"></i></button> ' : '') +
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

    function updateFileBadge(weekKey) {
        const count = (detailFiles[weekKey] || []).length;
        const $badge = $('.btn-pick-week[data-week-key="' + weekKey + '"] .stab-week-count');
        if ($badge.length) {
            $badge.text(count);
        }
    }

    function refreshUploadButton() {
        const hasReady = uploadItems.some(function(it) { return it.status === 'ready'; });
        const $btn = $('#btnUploadFile');
        const editMode = !!uploadEditFileId;
        if (uploading) {
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> ' + (editMode ? 'Menyimpan...' : 'Mengunggah...'));
        } else if (compressingCount > 0) {
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses (' + compressingCount + ')...');
        } else {
            $btn.prop('disabled', (!hasReady && !editMode) || !weekSelected()).html(
                editMode ? '<i class="fa fa-save"></i> Simpan Perubahan' : '<i class="fa fa-upload"></i> Upload'
            );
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
            if (item.isImage && item.final) {
                actions += '<button type="button" class="btn btn-xs btn-info stab-rotate" data-seq="' + item.seq + '" title="Putar 90° & kompres ulang"><i class="fa fa-rotate-right"></i></button> ';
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

    function rotateItem(item) {
        if (!item || !item.isImage || !item.final) return;
        item.status = 'compressing';
        item.retryable = false;
        item.errorText = '';
        renderSelected();
        refreshUploadButton();

        const srcUrl = item.finalUrl || item.originalUrl;
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = function() {
            try {
                const canvas = document.createElement('canvas');
                canvas.width = img.naturalHeight;
                canvas.height = img.naturalWidth;
                const ctx = canvas.getContext('2d');
                ctx.translate(canvas.width / 2, canvas.height / 2);
                ctx.rotate(Math.PI / 2);
                ctx.drawImage(img, -img.naturalWidth / 2, -img.naturalHeight / 2);

                canvas.toBlob(function(blob) {
                    if (!blob) {
                        item.status = 'error';
                        item.errorText = 'Gagal putar';
                        item.retryable = true;
                        renderSelected();
                        refreshUploadButton();
                        return;
                    }
                    const type = blob.type || 'image/webp';
                    const ext = type.indexOf('webp') >= 0 ? 'webp' : (type.indexOf('png') >= 0 ? 'png' : 'jpg');
                    const base = (item.final ? item.final.name : item.original.name).replace(/\.[^.]+$/, '');
                    const rotated = new File([blob], base + '_rot.' + ext, { type: type });
                    if (item.finalUrl && item.finalUrl !== item.originalUrl) {
                        URL.revokeObjectURL(item.finalUrl);
                    }
                    item.final = rotated;
                    item.finalUrl = URL.createObjectURL(rotated);
                    item.status = 'ready';
                    item.errorText = '';
                    renderSelected();
                    refreshUploadButton();
                }, 'image/webp', 0.85);
            } catch (e) {
                item.status = 'error';
                item.errorText = 'Gagal putar';
                item.retryable = true;
                renderSelected();
                refreshUploadButton();
            }
        };
        img.onerror = function() {
            item.status = 'error';
            item.errorText = 'Gagal baca gambar';
            item.retryable = true;
            renderSelected();
            refreshUploadButton();
        };
        img.src = srcUrl;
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

    function revealLampiranImages($scope) {
        $scope.find('img.stab-file-img').each(function() {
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
    revealLampiranImages($(document));

    function removeLampiranFromState(fileId) {
        Object.keys(detailFiles).forEach(function(k) {
            detailFiles[k] = (detailFiles[k] || []).filter(function(f) { return f.id !== fileId; });
            if (!detailFiles[k].length) delete detailFiles[k];
        });
    }

    function rebuildLampiranTable() {
        const $tbody = $('#lampiranTable tbody');
        if (!$tbody.length) return;

        const groups = [];
        Object.keys(detailFiles).forEach(function(k) {
            const list = detailFiles[k] || [];
            if (list.length) groups.push({ key: parseInt(k, 10), list: list });
        });
        groups.sort(function(a, b) { return a.key - b.key; });

        if (!groups.length) {
            $tbody.html('<tr><td colspan="8" class="text-center text-muted" style="padding:24px;">Belum ada lampiran gambar untuk data ini.</td></tr>');
            return;
        }

        let html = '';
        groups.forEach(function(g) {
            g.list.forEach(function(f, idx) {
                html += '<tr>';
                const chk = !f.has_file
                    ? '<span class="stab-print-lock" title="Belum ada file"><i class="fa fa-lock"></i></span>'
                    : (f.is_image
                        ? '<label class="stab-print-check' + (f.print_visible ? ' is-checked' : '') + '" title="Tampilkan di print"><input type="checkbox" class="chk-print-visible" data-id="' + f.id + '"' + (f.print_visible ? ' checked' : '') + '><span class="stab-print-box"><i class="fa fa-check"></i></span></label>'
                        : '<span class="stab-print-lock" title="Hanya file gambar yang dapat ditampilkan di print"><i class="fa fa-lock"></i></span>');
                html += '<td style="text-align:center;vertical-align:middle;">' + chk + '</td>';
                if (idx === 0) {
                    html += '<td rowspan="' + g.list.length + '" style="vertical-align:middle;"><span class="badge badge-primary">' + escapeHtml(f.point_type || '-') + '</span></td>';
                    html += '<td rowspan="' + g.list.length + '" style="vertical-align:middle;">' + escapeHtml(f.actual_date || '-') + '</td>';
                }
                const thumb = !f.has_file
                    ? '<div class="stab-file-thumb stab-file-thumb-icon" style="width:46px;height:46px;margin:0 auto;opacity:.55;">' +
                          '<i class="fa fa-hourglass-half"></i><span class="stab-type-badge">WAIT</span>' +
                      '</div>'
                    : f.is_image
                    ? '<div class="stab-file-thumb" style="width:46px;height:46px;margin:0 auto;">' +
                          '<img class="stab-file-img lampiran-img" loading="lazy" alt="' + escapeHtml(f.file_name) + '" src="' + f.url + '" data-url="' + f.url + '" data-name="' + escapeHtml(f.file_name) + '">' +
                      '</div>'
                    : '<div class="stab-file-thumb stab-file-thumb-icon" style="width:46px;height:46px;margin:0 auto;">' +
                          '<i class="fa fa-file-o"></i><span class="stab-type-badge">' + escapeHtml(f.ext) + '</span>' +
                      '</div>';
                html += '<td style="text-align:center;">' + thumb + '</td>';
                const editBtn = '<button type="button" class="btn btn-xs btn-warning btn-edit-lampiran" data-id="' + f.id + '" data-point="' + escapeHtml(f.point_type || '') + '" data-week="' + (f.point_type_weeks != null ? f.point_type_weeks : '') + '" data-date="' + (f.actual_date_raw || '') + '" data-token="' + (f.has_token ? 1 : 0) + '" title="Edit"><i class="fa fa-pencil"></i></button>';
                const deleteBtn = '<button type="button" class="btn btn-xs btn-danger btn-delete-lampiran" data-id="' + f.id + '" title="Hapus"><i class="fa fa-trash"></i></button>';
                const aksiTd = '<td style="text-align:center;"><div style="display:flex;gap:4px;justify-content:center;">' + editBtn + deleteBtn + '</div></td>';
                if (!f.has_file) {
                    html += '<td class="text-muted"><i class="fa fa-link"></i> Menunggu diunggah</td>';
                    html += '<td class="text-muted">-</td>';
                    html += '<td class="text-muted"><small>Dibagikan via link</small>' + (f.uploaded_at ? '<br><small class="text-muted">' + escapeHtml(f.uploaded_at) + '</small>' : '') + '</td>';
                    html += aksiTd;
                } else {
                    html += '<td><a href="#" class="file-preview-link" data-name="' + escapeHtml(f.file_name) + '" data-url="' + f.url + '">' + escapeHtml(f.file_name) + '</a></td>';
                    html += '<td>' + escapeHtml(f.ext) + ' &middot; ' + escapeHtml(f.size_human || fmtSize(f.size)) + '</td>';
                    html += '<td>' + escapeHtml(f.uploaded_name || '-') + (f.uploaded_at ? '<br><small class="text-muted">' + escapeHtml(f.uploaded_at) + '</small>' : '') + '</td>';
                    html += aksiTd;
                }
                html += '</tr>';
            });
        });
        $tbody.html(html);
        revealLampiranImages($tbody);
    }

    $(document).on('click', '#btnTambahLampiranBaru', function() {
        uploadEditFileId = null;
        uploadDetailId = null;
        uploading = false;
        resetUploadSelection();
        $('#upload_stability_header_id').val(stabilityHeaderId);
        $('#upload_file_id').val('');
        $('#upload_point_type_weeks').val('');
        $('#upload_point_type').val('');
        $('#upload_actual_date').val('');
        $('#upload_alert').hide().empty();
        $('#uploadModalTitle').text('Lampiran Gambar');
        $('#uploadModalSubtitle').text('');
        $('#upload_file_required').show();
        $('#btnUnlinkLampiran').hide();
        renderExistingFiles(null);
        refreshUploadButton();
        $('#uploadFileModal').modal('show');
    });

    $('#upload_point_type').on('change', function() {
        const label = $(this).val();
        if (!label) {
            uploadDetailId = null;
            $('#upload_point_type_weeks').val('');
            $('#upload_actual_date').val('');
            $('#uploadModalSubtitle').text('');
            renderExistingFiles(null);
            refreshUploadButton();
            return;
        }
        uploadDetailId = Object.prototype.hasOwnProperty.call(pointTypeWeeksMap, label) ? pointTypeWeeksMap[label] : null;
        $('#upload_point_type_weeks').val(uploadDetailId);
        $('#upload_actual_date').val(pointDateMap[label] || addDays(firstDetailDate, pointTypeDays[label] || 0));
        $('#uploadModalSubtitle').text('(' + label + ')');
        renderExistingFiles(uploadDetailId);
        refreshUploadButton();
    });

    function openUploadModal(weekKey, point, week) {
        uploadEditFileId = null;
        uploadDetailId = weekKey;
        uploading = false;
        resetUploadSelection();

        $('#upload_stability_header_id').val(stabilityHeaderId);
        $('#upload_file_id').val('');
        $('#upload_point_type').val(point || '');
        $('#upload_point_type_weeks').val(weekKey);
        $('#upload_alert').hide().empty();
        $('#uploadModalTitle').text('Lampiran Gambar');
        $('#uploadModalSubtitle').text('(Minggu ' + (week || '-') + ' - ' + (point || '-') + ')');
        $('#upload_file_required').show();
        $('#btnUnlinkLampiran').hide();

        renderExistingFiles(weekKey);
        refreshUploadButton();
        $('#uploadFileModal').modal('show');
    }

    $('#uploadFileModal').on('hidden.bs.modal', function() {
        uploadEditFileId = null;
        $('#upload_file_id').val('');
        $('#uploadModalTitle').text('Lampiran Gambar');
        $('#upload_file_required').show();
        $('#btnUnlinkLampiran').hide();
    });

    let pendingWeekChoice = null;

    $(document).on('click', '.btn-pick-week', function() {
        const $b = $(this);
        pendingWeekChoice = {
            key: $b.data('week-key'),
            point: $b.data('point'),
            week: $b.data('week')
        };
        $('#pickWeekModal').modal('hide');
    });

    $('#pickWeekModal').on('hidden.bs.modal', function() {
        if (pendingWeekChoice) {
            const choice = pendingWeekChoice;
            pendingWeekChoice = null;
            openUploadModal(choice.key, choice.point, choice.week);
        }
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

    // Putar gambar hasil kompres 90° dan kompres ulang
    $(document).on('click', '.stab-rotate', function() {
        const seq = $(this).data('seq');
        const item = uploadItems.find(function(it) { return it.seq === seq; });
        if (item) rotateItem(item);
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

    $(document).on('click', '.btn-delete-lampiran', function() {
        const fileId = $(this).data('id');

        Swal.fire({
            title: 'Hapus lampiran ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dd4b39'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            fetch(fileRoutes.destroy(fileId), {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            }).then(function(r) {
                return r.json().then(function(j) { return { ok: r.ok, body: j }; });
            }).then(function(res) {
                if (!res.ok || !res.body.success) {
                    throw new Error(res.body.message || 'Gagal menghapus lampiran.');
                }
                removeLampiranFromState(fileId);
                rebuildLampiranTable();
                Swal.fire({ icon: 'success', title: 'Terhapus', timer: 1200, showConfirmButton: false });
            }).catch(function(err) {
                Swal.fire('Gagal', err.message || 'Terjadi kesalahan saat menghapus.', 'error');
            });
        });
    });

    // Putar gambar tersimpan 90° searah jarum jam dan simpan ulang sebagai WebP
    $(document).on('click', '.btn-rotate-saved', function() {
        const $btn = $(this);
        const $icon = $btn.find('i');
        const fileId = $btn.data('id');
        const week = $btn.data('week');

        $icon.addClass('fa-spin');
        $btn.prop('disabled', true);

        fetch(fileRoutes.rotate(fileId), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(function(resp) {
            return resp.json().then(function(j) { return { ok: resp.ok, body: j }; });
        }).then(function(res) {
            const ok = res.ok && res.body && res.body.success;
            const list = detailFiles[week] || [];
            if (ok) {
                list.forEach(function(f) {
                    if (f.id == fileId) {
                        f.url = res.body.url + '?t=' + Date.now();
                        f.size = res.body.size;
                        f.size_human = res.body.size_human;
                    }
                });
                renderExistingFiles(week);
                rebuildLampiranTable();
                updateFileBadge(week);
            }
        }).catch(function(err) {
            // diam saja, tidak ada alert
        }).finally(function() {
            $icon.removeClass('fa-spin');
            $btn.prop('disabled', false);
        });
    });

    function removeShareTokenFromState(weeks) {
        Object.keys(detailFiles).forEach(function(k) {
            if (String(k) !== String(weeks)) return;
            detailFiles[k] = (detailFiles[k] || []).map(function(f) {
                return f.has_file ? f : Object.assign({}, f, { has_token: false });
            }).filter(function(f) { return f.has_file || f.has_token; });
            if (!detailFiles[k].length) delete detailFiles[k];
        });
    }

    let uploadEditFileId = null;

    function openEditLampiranModal(id, point, dateRaw, hasToken, weekValue) {
        uploadEditFileId = id;
        uploading = false;
        resetUploadSelection();

        const weeks = (weekValue !== '' && weekValue !== undefined && weekValue !== null)
            ? parseInt(weekValue, 10)
            : (Object.prototype.hasOwnProperty.call(pointTypeWeeksMap, point) ? pointTypeWeeksMap[point] : null);
        uploadDetailId = weeks;

        $('#upload_stability_header_id').val(stabilityHeaderId);
        $('#upload_file_id').val(id);
        $('#upload_point_type').val(point || '');
        $('#upload_point_type_weeks').val(weeks);
        $('#upload_actual_date').val(dateRaw || '');
        $('#upload_alert').hide().empty();
        $('#uploadModalTitle').text('Edit Lampiran Gambar');
        $('#uploadModalSubtitle').text(point ? '(' + point + ')' : '');
        $('#upload_file_required').hide();
        $('#btnUnlinkLampiran').toggle(!!hasToken);

        renderExistingFiles(weeks);
        refreshUploadButton();
        $('#uploadFileModal').modal('show');
    }

    $(document).on('click', '.btn-edit-lampiran', function() {
        const $b = $(this);
        openEditLampiranModal($b.data('id'), $b.data('point') || '', $b.data('date') || '', parseInt($b.data('token'), 10) === 1, $b.data('week'));
    });

    $('#btnUnlinkLampiran').on('click', function() {
        const wk = uploadDetailId;
        if (wk == null) return;

        Swal.fire({
            title: 'Unlink link ini?',
            text: 'Link yang sudah dibagikan tidak akan bisa diakses lagi.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Unlink',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dd4b39'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(fileRoutes.revoke, { _token: csrfToken, stability_header_id: stabilityHeaderId, point_type_weeks: wk })
                .done(function(res) {
                    if (!res || !res.success) {
                        Swal.fire('Gagal', (res && res.message) || 'Gagal unlink.', 'error');
                        return;
                    }
                    removeShareTokenFromState(wk);
                    rebuildLampiranTable();
                    $('#btnUnlinkLampiran').hide();
                    Swal.fire({ icon: 'success', title: 'Link di-unlink', timer: 1400, showConfirmButton: false });
                })
                .fail(function() {
                    Swal.fire('Gagal', 'Gagal unlink link.', 'error');
                });
        });
    });

    function findLampiranFile(id) {
        let found = null;
        Object.keys(detailFiles).forEach(function(k) {
            (detailFiles[k] || []).forEach(function(f) { if (f.id === id) found = f; });
        });
        return found;
    }

    $(document).on('click', '.chk-print-visible', function(e) {
        const $chk = $(this);
        if ($chk.prop('disabled') || $chk.data('busy')) {
            e.preventDefault();
            return;
        }
        e.preventDefault();

        const $label = $chk.closest('.stab-print-check');
        const $box = $label.find('.stab-print-box');
        const id = $chk.data('id');
        const newVal = !$label.hasClass('is-checked');
        const entry = findLampiranFile(id);

        $chk.data('busy', true);
        $label.removeClass('is-error is-success').addClass('is-loading');
        $box.html('<i class="fa fa-spinner fa-spin"></i>');

        $.post(fileRoutes.printVisible(id), { _token: csrfToken, print_visible: newVal ? 1 : 0 })
            .done(function(res) {
                if (!res || !res.success) {
                    onPrintToggleFail($label, $box);
                    return;
                }
                const on = !!res.print_visible;
                $chk.prop('checked', on);
                $label.toggleClass('is-checked', on);
                if (entry) entry.print_visible = on;
                $label.removeClass('is-loading').addClass('is-success');
                $box.html('<i class="fa fa-check"></i>');
                setTimeout(function() { $label.removeClass('is-success'); }, 500);
            })
            .fail(function() {
                onPrintToggleFail($label, $box);
            })
            .always(function() {
                $chk.data('busy', false);
            });
    });

    function onPrintToggleFail($label, $box) {
        $label.removeClass('is-loading is-success').addClass('is-error');
        $box.html('<i class="fa fa-times"></i>');
        Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal menyimpan pengaturan print.', timer: 1700, showConfirmButton: false });
        setTimeout(function() {
            $label.removeClass('is-error');
            if (!$label.hasClass('is-loading')) {
                $box.html('<i class="fa fa-check"></i>');
            }
        }, 1400);
    }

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
            if (uploadEditFileId == fileId) {
                uploadEditFileId = null;
                refreshUploadButton();
            }
            renderExistingFiles(detailId);
            updateFileBadge(detailId);
            rebuildLampiranTable();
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
        if (!weekSelected()) {
            Swal.fire({
                icon: 'warning',
                title: 'Pilih Minggu dulu',
                text: 'Silakan pilih Minggu pada kolom "Pilih Minggu" sebelum membagikan link.',
                confirmButtonText: 'OK',
                confirmButtonColor: '#3c8dbc'
            }).then(function() {
                $('#upload_point_type').focus();
            });
            return;
        }
        openShareModal();
        const $btn = $(this).prop('disabled', true);

        $.post(fileRoutes.share, { _token: csrfToken, stability_header_id: stabilityHeaderId, point_type_weeks: uploadDetailId, point_type: $('#upload_point_type').val() || '', actual_date: $('#upload_actual_date').val() || '' })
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
        if (!weekSelected()) return;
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
            $.post(fileRoutes.revoke, { _token: csrfToken, stability_header_id: stabilityHeaderId, point_type_weeks: uploadDetailId })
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

        if (!weekSelected()) {
            Swal.fire('Pilih minggu', 'Silakan pilih minggu terlebih dahulu.', 'warning');
            return;
        }

        if (compressingCount > 0) {
            Swal.fire('Tunggu', 'Sedang memproses file, tunggu sebentar.', 'info');
            return;
        }

        const readyItems = uploadItems.filter(function(it) { return it.status === 'ready' && it.final; });
        if (!uploadEditFileId && !readyItems.length) {
            Swal.fire('Pilih file', 'Silakan pilih minimal satu file untuk diunggah.', 'warning');
            return;
        }

        doUpload(readyItems);
    });

    function doUpload(readyItems) {
        uploading = true;
        refreshUploadButton();
        $('#upload_alert').hide().empty();

        if (uploadEditFileId) {
            doEditUpload(readyItems);
            return;
        }

        const fd = new FormData();
        fd.append('stability_header_id', stabilityHeaderId);
        fd.append('point_type_weeks', uploadDetailId);
        fd.append('point_type', $('#upload_point_type').val() || '');
        fd.append('actual_date', $('#upload_actual_date').val() || '');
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
            $('#uploadFileModal').modal('hide');
            rebuildLampiranTable();

            Swal.fire({ icon: 'success', title: 'Berhasil', text: res.body.message, timer: 1800, showConfirmButton: false });
        }).catch(function(err) {
            uploading = false;
            refreshUploadButton();
            showUploadRetry(err.message || 'Terjadi kesalahan saat mengunggah.');
        });
    }

    function doEditUpload(readyItems) {
        const editId = uploadEditFileId;
        const key = uploadDetailId;

        const fd = new FormData();
        fd.append('_token', csrfToken);
        fd.append('point_type', $('#upload_point_type').val() || '');
        fd.append('point_type_weeks', key);
        fd.append('actual_date', $('#upload_actual_date').val() || '');
        readyItems.forEach(function(it) { fd.append('files[]', it.final); });

        fetch(fileRoutes.update(editId), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: fd
        }).then(function(r) {
            return r.json().then(function(j) { return { ok: r.ok, body: j }; });
        }).then(function(res) {
            if (!res.ok || !res.body.success) {
                throw new Error(res.body.message || 'Gagal menyimpan perubahan.');
            }

            const removedId = res.body.removed_id;
            if (removedId) {
                Object.keys(detailFiles).forEach(function(k) {
                    detailFiles[k] = (detailFiles[k] || []).filter(function(f) { return f.id !== removedId; });
                    if (!detailFiles[k].length) delete detailFiles[k];
                });
            }
            if (res.body.data) {
                const d = res.body.data;
                if (!detailFiles[d.point_type_weeks]) detailFiles[d.point_type_weeks] = [];
                detailFiles[d.point_type_weeks].push(d);
            }
            (res.body.files || []).forEach(function(f) {
                if (!detailFiles[f.point_type_weeks]) detailFiles[f.point_type_weeks] = [];
                detailFiles[f.point_type_weeks].push(f);
            });

            uploading = false;
            uploadEditFileId = null;
            resetUploadSelection();
            $('#uploadFileModal').modal('hide');
            updateFileBadge(key);
            rebuildLampiranTable();
            Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.body.message, timer: 1600, showConfirmButton: false });
        }).catch(function(err) {
            uploading = false;
            refreshUploadButton();
            showUploadRetry(err.message || 'Terjadi kesalahan saat menyimpan.');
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

    window.sesuaikanTanggal = function(headerId) {
        Swal.fire({
            title: 'Memeriksa data...',
            text: 'Mohon tunggu, sedang mengecek data proses yang perlu diubah.',
            allowOutsideClick: false,
            showConfirmButton: false,
            willOpen: () => { Swal.showLoading(); }
        });

        $.ajax({
            url: '{{ route('stability-headers.cek-sesuaikan-tanggal', ':id') }}'.replace(':id', headerId),
            method: 'GET',
            success: function(preview) {
                Swal.close();
                if (!preview.success) {
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: preview.message || 'Gagal mengecek data.' });
                    return;
                }

                const total = preview.total || 0;
                const toUpdate = preview.to_update || 0;
                const unchanged = preview.unchanged || 0;
                const changes = preview.changes || [];

                if (total === 0) {
                    Swal.fire({ icon: 'info', title: 'Tidak ada data', text: 'Tidak ada detail stability untuk diatur ulang tanggal.' });
                    return;
                }
                if (toUpdate === 0) {
                    Swal.fire({ icon: 'info', title: 'Tidak ada perubahan', text: 'Semua tanggal sudah sesuai. Tidak ada data proses yang perlu diubah.' });
                    return;
                }

                $('#st_total').text(total);
                $('#st_toUpdate').text(toUpdate);
                $('#st_unchanged').text(unchanged);

                const tbody = $('#st_changeTable tbody');
                tbody.empty();
                changes.forEach(function(ch, idx) {
                    tbody.append(
                        '<tr>' +
                            '<td>' + (idx + 1) + '</td>' +
                            '<td>' + (ch.point_type || '-') + '</td>' +
                            '<td>' + (ch.point_type_weeks || '-') + '</td>' +
                            '<td>' + (ch.current || '-') + '</td>' +
                            '<td>' + (ch.new || '-') + '</td>' +
                        '</tr>'
                    );
                });

                $('#st_confirmBtn').off('click.st').on('click.st', function() {
                    $('#sesuaikanTanggalModal').modal('hide');
                    Swal.fire({
                        title: 'Memproses...',
                        text: 'Mohon tunggu, tanggal sedang diatur ulang.',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        willOpen: () => { Swal.showLoading(); }
                    });

                    $.ajax({
                        url: '{{ route('stability-headers.sesuaikan-tanggal', ':id') }}'.replace(':id', headerId),
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            Swal.close();
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: response.message || 'Tanggal telah diatur ulang berdasarkan minggu ke-1.',
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: response.message || 'Terjadi kesalahan saat mengatur ulang tanggal.',
                                    confirmButtonText: 'OK'
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.close();
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Gagal terhubung ke server. Coba lagi.',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                });

                $('#sesuaikanTanggalModal').modal('show');
            },
            error: function(xhr) {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal mengecek data. Coba lagi.',
                    confirmButtonText: 'OK'
                });
            }
        });
    };
});
</script>
@endpush
