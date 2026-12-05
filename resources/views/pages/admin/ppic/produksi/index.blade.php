@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="panel panel-default" style="margin-bottom:12px;">
    <div class="panel-heading">
        <h3 class="panel-title"><i class="fa fa-filter"></i> Filter &amp; Cetak Produksi</h3>
    </div>
    <div class="panel-body" style="padding:12px 15px;">
        <div class="row">
            <div class="col-md-3">
                <label style="font-size:11px;font-weight:600;margin-bottom:2px;">Tgl Produksi</label>
                <div class="input-group input-group-sm">
                    <input type="date" id="print_date_start" class="form-control">
                    <span class="input-group-addon" style="font-size:11px;font-weight:600;">s/d</span>
                    <input type="date" id="print_date_end" class="form-control">
                </div>
            </div>
            <div class="col-md-2">
                <label style="font-size:11px;font-weight:600;margin-bottom:2px;">Status</label>
                <select id="print_status" class="form-control input-sm">
                    <option value="">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="planned">Direncanakan</option>
                    <option value="in_progress">Diproses</option>
                    <option value="completed">Selesai</option>
                    <option value="rejected">Ditolak</option>
                </select>
            </div>
            <div class="col-md-3">
                <label style="font-size:11px;font-weight:600;margin-bottom:2px;">Batch</label>
                <select id="print_batch" class="form-control input-sm" style="width:100%;">
                    <option value=""></option>
                </select>
            </div>
            <div class="col-md-4" style="display:flex;align-items:flex-end;padding-bottom:1px;padding-top:15px;">
                <button type="button" id="btn-print-filter" class="btn btn-primary btn-sm" style="height:30px;"><i class="fa fa-search"></i> Filter</button>
                <button type="button" id="btn-print-reset" class="btn btn-default btn-sm" style="height:30px;margin-left:6px;"><i class="fa fa-refresh"></i> Reset</button>
                <div class="print-popup-wrap" style="margin-left:6px;">
                    <button type="button" id="btn-print-pdf" class="btn btn-danger btn-sm" style="height:30px;" disabled><i class="fa fa-file-pdf-o"></i> Print PDF <span class="caret"></span></button>
                    <div id="print-popup">
                        <div class="popup-arrow"></div>
                        <div class="print-popup-header">
                            <span><i class="fa fa-file-pdf-o"></i> Cetak Dokumen</span>
                            <button type="button" id="print-popup-close" class="print-popup-close">&times;</button>
                        </div>
                        <div class="print-popup-body">
                            <div class="print-popup-row print-row-produksi">
                                <div class="mega-col-title-full"><i class="fa fa-cogs"></i> Produksi</div>
                                <div class="print-row-items">
                                    <button type="button" class="print-item" id="print-rencana"><i class="fa fa-print"></i> Rencana Produksi</button>
                                    <button type="button" class="print-item" id="print-batch"><i class="fa fa-print"></i> Penimbangan Batch</button>
                                    <button type="button" class="print-item" id="print-catatan-pengolahan-batch"><i class="fa fa-file-text-o"></i> Catatan Pengolahan Batch</button>
                                    <button type="button" class="print-item" id="print-catatan-pengolahan-sample"><i class="fa fa-file-text-o"></i> Catatan Pengolahan Sample</button>
                                    <button type="button" class="print-item" id="print-catatan-pengemasan-batch"><i class="fa fa-file-text-o"></i> Catatan Pengemasan Batch</button>
                                    <button type="button" class="print-item" id="btn-guidance"><i class="fa fa-book"></i> Guidance</button>
                                </div>
                            </div>
                            <div class="print-popup-row print-row-inspeksi">
                                <div class="mega-col-title-full"><i class="fa fa-search"></i> Inspeksi</div>
                                <div class="print-row-items">
                                    <button type="button" class="print-item" id="print-pemeriksaan-kesiapan-sarana"><i class="fa fa-file-text-o"></i> Pemeriksaan Kesiapan Sarana</button>
                                    <button type="button" class="print-item" id="print-catatan-pengkajian-batch"><i class="fa fa-file-text-o"></i> Catatan Pengkajian Batch</button>
                                    <button type="button" class="print-item" id="print-catatan-inspeksi-jalur-pengemasan"><i class="fa fa-file-text-o"></i> Catatan Inspeksi Jalur Pengemasan</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('error') }}
                    </div>
                @endif

                <div style="margin-bottom:15px;">
                    <a href="{{ route('ppic.produksi.create') }}" class="btn btn-primary" style="margin-bottom:10px;"><i class="fa fa-plus"></i> Tambah Produksi</a>
                    <a href="{{ route('ppic.produksi.sample-create') }}" class="btn btn-success" style="margin-bottom:10px;"><i class="fa fa-plus"></i> Tambah Produksi Sample</a>
                    <div class="status-nav-wrapper">
                        <ul class="status-nav">
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                    <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                    <div class="status-info"><span class="status-label">Semua</span><span class="status-count" id="count-all">{{ $totalCount }}</span></div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="pending">
                                    <span class="status-icon bg-gray-dark"><i class="fa fa-clock-o"></i></span>
                                    <div class="status-info"><span class="status-label">Pending</span><span class="status-count" id="count-pending">{{ $statusCounts['pending'] }}</span></div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="planned">
                                    <span class="status-icon bg-info"><i class="fa fa-calendar"></i></span>
                                    <div class="status-info"><span class="status-label">Direncanakan</span><span class="status-count" id="count-planned">{{ $statusCounts['planned'] }}</span></div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="in_progress">
                                    <span class="status-icon bg-warning"><i class="fa fa-spinner"></i></span>
                                    <div class="status-info"><span class="status-label">Diproses</span><span class="status-count" id="count-in_progress">{{ $statusCounts['in_progress'] }}</span></div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="completed">
                                    <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                    <div class="status-info"><span class="status-label">Selesai</span><span class="status-count" id="count-completed">{{ $statusCounts['completed'] }}</span></div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="rejected">
                                    <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                    <div class="status-info"><span class="status-label">Ditolak</span><span class="status-count" id="count-rejected">{{ $statusCounts['rejected'] }}</span></div>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>


                <div class="table-responsive">
                    <table id="produksi-table" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 30px;">No</th>
                                <th style="width: 180px;">Informasi PO</th>
                                <th>Informasi Produk</th>
                                <th>Setup Produksi</th>
                                <th style="width: 130px;">Informasi Produksi</th>
                                <th style="width: 80px;">Status Produksi</th>
                                <th style="width: 80px;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Item --}}
<div class="modal fade" id="modalEditItem" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formEditItem" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Edit Item Produksi</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>No. Batch</label>
                    <input type="text" id="edit_batch_no" class="form-control" readonly>
                </div>
                <div class="form-group">
                    <label>Netto</label>
                    <input type="text" id="edit_netto" class="form-control" readonly>
                </div>
                <div class="form-group">
                    <label>Qty <span id="edit_qty_label">(kg)</span></label>
                    <div class="input-group">
                        <input type="number" step="0.001" min="0" name="qty" id="edit_qty" class="form-control">
                        <span class="input-group-addon" id="edit_qty_uom">gr</span>
                    </div>
                </div>
                <div class="form-group">
                    <label>Tanggal Produksi</label>
                    <input type="date" name="production_date" id="edit_production_date" class="form-control">
                </div>
                <div class="form-group" style="display:none;">
                    <label>Expired Date</label>
                    <input type="date" name="expired_date" id="edit_expired_date" class="form-control">
                </div>
                <div class="form-group">
                    <label>Mesin</label>
                    <select name="machine_id" id="edit_machine_id" class="form-control">
                        <option value="">-- Pilih Mesin --</option>
                        @foreach($machines as $mc)
                            <option value="{{ $mc->id }}">{{ $mc->machine_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="pending">Pending</option>
                        <option value="planned">Direncanakan</option>
                        <option value="in_progress">Diproses</option>
                        <option value="completed">Selesai</option>
                        <option value="rejected">Ditolak</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Keterangan --}}
<div class="modal fade" id="modalKeterangan" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formKeterangan" class="modal-content">
            @csrf
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Keterangan Produksi</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea name="notes" id="keterangan_notes" class="form-control" rows="5" maxlength="1000" placeholder="Masukkan keterangan..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Guidance List --}}
<div class="modal fade" id="modalGuidanceList" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-book"></i> Guidance Kemasan</h4>
            </div>
            <div class="modal-body">
                <div id="guidance-loading" style="text-align:center;padding:40px;">
                    <i class="fa fa-spinner fa-spin" style="font-size:32px;color:#ccc;"></i>
                    <p style="margin-top:15px;color:#999;">Memuat data guidance...</p>
                </div>
                <div id="guidance-content" style="display:none;">
                    <div id="guidance-list"></div>
                    <div id="guidance-empty" style="display:none;text-align:center;padding:40px;">
                        <i class="fa fa-inbox" style="font-size:48px;color:#ddd;"></i>
                        <p style="margin-top:15px;color:#999;">Tidak ada guidance untuk produk ini</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.tgl-produksi-input, .status-select { min-width: 100px; }
.tgl-kosong { border-color: #dc3545 !important; background: #fff5f5 !important; }
td.td-status-pending { background: #f0f0f0 !important; }
td.td-status-planned { background: #d9edf7 !important; }
td.td-status-in_progress { background: #fcf8e3 !important; }
td.td-status-completed { background: #dff0d8 !important; }
td.td-status-rejected { background: #f2dede !important; }
.status-pending { background: #f0f0f0; color: #666 !important; font-weight: 700 !important; }
.status-planned { background: #d9edf7; color: #31708f !important; font-weight: 700 !important; }
.status-in_progress { background: #fcf8e3; color: #8a6d3b !important; font-weight: 700 !important; }
.status-completed { background: #dff0d8; color: #3c763d !important; font-weight: 700 !important; }
.status-rejected { background: #f2dede; color: #a94442 !important; font-weight: 700 !important; }

.status-nav-wrapper { overflow-x: auto; padding-bottom: 8px; }
.status-nav-wrapper::-webkit-scrollbar { display: none; }
.status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 10px; min-width: max-content; }
.status-item { flex: 1; }
.status-link { display: flex; align-items: center; padding: 10px 14px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important; transition: all 0.2s; min-width: 110px; }
.status-link:hover { background: #f9f9f9; border-color: #ccc; }
.status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
.status-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-right: 10px; color: #fff; font-size: 14px; flex-shrink: 0; }
.status-info { display: flex; flex-direction: column; }
.status-label { font-size: 10px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
.status-count { font-size: 18px; font-weight: 700; color: #333; line-height: 1; }
.status-link.active .status-label { color: #337ab7; }
.bg-gray { background-color: #808b96; }
.bg-gray-dark { background-color: #aaa; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-danger { background-color: #e74c3c; }
.bg-info { background-color: #3498db; }

.select2-results__option .batch-subtext { font-size: 11px; color: #777; }
.select2-results__option--highlighted .batch-subtext { color: #fff; }

/* Custom print popup (mega menu) */
.print-popup-wrap { position: relative; display: inline-block; }
#print-popup {
    display: none;
    position: absolute;
    right: 0;
    top: calc(100% + 8px);
    z-index: 1060;
    min-width: 640px;
    max-width: calc(100vw - 24px);
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 10px;
    box-shadow: 0 8px 28px rgba(0, 0, 0, 0.2);
    overflow: hidden;
}
#print-popup.show { display: block; }
#print-popup .popup-arrow {
    position: absolute;
    top: -6px;
    right: 22px;
    width: 12px;
    height: 12px;
    background: #fff;
    border-left: 1px solid #ddd;
    border-top: 1px solid #ddd;
    transform: rotate(45deg);
}
.print-popup-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    background: #d9534f;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.3px;
}
.print-popup-close {
    background: none;
    border: none;
    color: #fff;
    font-size: 20px;
    line-height: 1;
    cursor: pointer;
    padding: 0 4px;
    opacity: 0.85;
}
.print-popup-close:hover { opacity: 1; }
.print-popup-body {
    padding: 12px 14px;
}
.print-popup-row {
    margin-bottom: 8px;
}
.print-popup-row:last-child { margin-bottom: 0; }
.print-popup-row + .print-popup-row {
    padding-top: 8px;
    border-top: 1px solid #f0f0f0;
}
.mega-col-title-full {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #999;
    margin-bottom: 6px;
    padding-bottom: 4px;
    border-bottom: 1px solid #eee;
}
.print-row-produksi .mega-col-title-full { border-bottom-color: #d9534f; color: #d9534f; }
.print-row-inspeksi .mega-col-title-full { border-bottom-color: #5bc0de; color: #5bc0de; }
.print-row-items {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 6px;
}
@media (max-width: 480px) {
    .print-row-items { grid-template-columns: 1fr; }
}
.mega-col { flex: 1; min-width: 0; }
.mega-col-title {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #999;
    margin-bottom: 6px;
    padding-bottom: 4px;
    border-bottom: 1px solid #eee;
}
.print-item {
    display: flex;
    align-items: center;
    width: 100%;
    text-align: left;
    padding: 7px 10px;
    margin: 2px 0;
    border: none;
    border-radius: 6px;
    background: #fff;
    color: #333;
    font-size: 12px;
    cursor: pointer;
    white-space: normal;
    line-height: 1.35;
}
.print-item:hover:not(.disabled) { background: #f5f5f5; }
.print-item .fa {
    width: 18px;
    color: #d9534f;
    margin-right: 8px;
    text-align: center;
    flex-shrink: 0;
}
.print-item.disabled { color: #b3b3b3; cursor: not-allowed; }
.print-item.disabled .fa { color: #ccc; }

/* Guidance Card Styles */
.guidance-card { border: 2px solid #e0e0e0; border-radius: 8px; padding: 15px; margin-bottom: 15px; transition: all 0.2s; background: #fff; }
.guidance-card:hover { border-color: #337ab7; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.guidance-card-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #f0f0f0; }
.guidance-card-title { font-size: 14px; font-weight: 700; color: #333; margin: 0; flex: 1; }
.guidance-card-badge { background: #337ab7; color: #fff; padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: 600; text-transform: uppercase; margin-left: 10px; }
.guidance-card-badge.badge-upload { background: #5cb85c; }
.guidance-card-info { font-size: 12px; color: #666; line-height: 1.6; margin-bottom: 10px; }
.guidance-card-info strong { color: #333; }
.guidance-card-variants { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
.variant-tag { background: #f5f5f5; border: 1px solid #ddd; padding: 4px 10px; border-radius: 4px; font-size: 11px; color: #555; }
.guidance-card-actions { display: flex; gap: 8px; margin-top: 12px; }
.modal-xl { max-width: 1200px; }
#preview-content iframe { width: 100%; height: 80vh; border: none; }
#preview-content img { max-width: 100%; height: auto; display: block; margin: 0 auto; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    let currentStatus = 'all';
    let filteredSampleOnly = false;

    $('#print_batch').select2({
        placeholder: 'Cari batch...',
        allowClear: true,
        minimumInputLength: 0,
        ajax: {
            url: '{{ route("ppic.produksi.api.batch-options") }}',
            dataType: 'json',
            delay: 300,
            data: function (params) {
                return { q: params.term || '', page: params.page || 1 };
            },
            processResults: function (data) {
                return { results: data.results, pagination: data.pagination };
            },
            cache: true
        },
        templateResult: function (d) {
            if (!d.text) return d.text;
            var parts = d.text.split(' — ');
            var batch = parts[0] || '';
            var name = parts.slice(1).join(' — ') || '';
            return '<div>' + batch + (name ? '<div class="batch-subtext">' + name + '</div>' : '') + '</div>';
        },
        escapeMarkup: function (markup) { return markup; },
        width: '100%'
    });

    const table = $('#produksi-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ppic.produksi.index') }}",
            data: function (d) {
                d.status = currentStatus;
                d.print_date_start = $('#print_date_start').val();
                d.print_date_end = $('#print_date_end').val();
                d.print_status = $('#print_status').val();
                d.print_batch = $('#print_batch').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'info_po', name: 'info_po', orderable: false, searchable: true },
            { data: 'product_info', name: 'product_info', searchable: true },
            { data: 'setup_produksi', name: 'setup_produksi', orderable: false, searchable: true },
            { data: 'informasi_produksi', orderable: false, searchable: false,
              createdCell: function (td, cellData) {
                  var $input = $(td).find('input');
                  if ($input.length && !$input.val()) {
                      $(td).css({ background: '#ffe0e0' });
                      $input.css({ borderColor: '#dc3545', borderWidth: '2px', background: '#ffe0e0' });
                  }
              }
            },
            { data: 'status_produksi', orderable: false,
              createdCell: function (td, cellData) {
                  if (cellData) {
                      var m = cellData.match(/status-(pending|planned|in_progress|completed|rejected)/);
                      if (m) $(td).addClass('td-status-' + m[1]);
                  }
              }
            },
            { data: 'action', orderable: false, searchable: false },
        ],
        order: [],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data produksi",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        },
        xhr: function () {
            var rows = (table.ajax.json() && table.ajax.json().data) || [];
            var cats = [];
            $.each(rows, function (i, r) {
                var c = r.category || 'finished_goods';
                if (cats.indexOf(c) === -1) cats.push(c);
            });
            filteredSampleOnly = cats.length === 1 && cats[0] === 'sample';
            enablePrintBtn();
        }
    });

    function updateRencana(el, id, data) {
        var $parent = el.parent();
        var $icon = $parent.find('.update-icon');
        if (!$icon.length) {
            $icon = $('<span class="update-icon" style="margin-left:5px;font-size:13px;"></span>');
            $parent.append($icon);
        }
        $icon.html('<i class="fa fa-spinner fa-spin" style="color:#999;"></i>');

        $.ajax({
            url: '{{ route("ppic.produksi.update-rencana", ":id") }}'.replace(':id', id),
            method: 'POST',
            data: $.extend({ _token: '{{ csrf_token() }}' }, data),
            success: function () {
                var $td = el.closest('td');
                $td.css({ background: '' });
                el.css({ borderColor: '', borderWidth: '', background: '' });
                $icon.html('<i class="fa fa-check" style="color:#27ae60;"></i>');
                setTimeout(function () { $icon.fadeOut(300, function () { $(this).remove(); }); }, 1500);
            },
            error: function (xhr) {
                $icon.remove();
                const msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
            }
        });
    }

    $('.status-filter').on('click', function () {
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    $(document).on('change', '.tgl-produksi-input', function () {
        const id = $(this).data('id');
        const val = $(this).val();
        updateRencana($(this), id, { production_date: val });
    });

    $(document).on('change', '.status-select', function () {
        const id = $(this).data('id');
        const val = $(this).val();
        $(this).removeClass('status-pending status-planned status-in_progress status-completed status-rejected').addClass('status-' + val);
        $(this).closest('td').removeClass('td-status-pending td-status-planned td-status-in_progress td-status-completed td-status-rejected').addClass('td-status-' + val);
        updateRencana($(this), id, { status: val });
    });

    // ── Dropdown Kemasan (formula specification) ──
    var kemasanOptions = null;
    function renderKemasanSelect($sel) {
        var current = $sel.find('option:selected').val();
        if ($sel.data('select2')) $sel.select2('destroy');
        $sel.empty();
        $sel.append($('<option/>', { value: '', text: '-- Pilih Kemasan --' }));
        $.each(kemasanOptions || [], function (i, o) {
            $sel.append($('<option/>', { value: o.id, text: o.text, selected: String(o.id) === String(current) }));
        });
        $sel.select2({
            placeholder: '-- Pilih Kemasan --',
            allowClear: true,
            width: '100%'
        });
    }
    $.get('{{ route("ppic.produksi.api.packaging-options") }}', function (res) {
        kemasanOptions = res.results || [];
        $('.kemasan-select').each(function () { renderKemasanSelect($(this)); });
    });
    table.on('draw', function () {
        if (kemasanOptions) {
            $('.kemasan-select').each(function () { renderKemasanSelect($(this)); });
        }
    });
    $(document).on('change', '.kemasan-select', function () {
        const $sel = $(this);
        const id = $sel.data('id');
        if ($sel.data('busy')) return;
        $sel.data('busy', true).prop('disabled', true);
        $.ajax({
            url: '{{ route("ppic.produksi.update-packaging", ":id") }}'.replace(':id', id),
            method: 'POST',
            data: { _token: '{{ csrf_token() }}', packaging_type_id: $sel.val() },
            success: function (res) {
                $sel.data('busy', false).prop('disabled', false);
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1200, showConfirmButton: false });
            },
            error: function (xhr) {
                $sel.data('busy', false).prop('disabled', false);
                const msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
                table.ajax.reload(null, false);
            }
        });
    });

    // Edit Item Modal
    var editItemId = null;
    $(document).on('click', '.btn-edit-item', function () {
        var btn = $(this);
        editItemId = btn.data('id');
        $('#edit_batch_no').val(btn.data('batch'));
        var uom = btn.data('uom') || 'gr';
        $('#edit_netto').val(btn.data('netto') ? btn.data('netto') + ' ' + uom : '-');
        $('#edit_qty_label').text('(' + uom + ')');
        $('#edit_qty_uom').text(uom);
        $('#edit_qty').val(btn.data('qty'));
        $('#edit_production_date').val(btn.data('production_date'));
        $('#edit_expired_date').val(btn.data('expired_date'));
        $('#edit_machine_id').val(btn.data('machine_id') || '');
        $('#edit_status').val(btn.data('status'));
        $('#modalEditItem').modal('show');
    });

    $('#formEditItem').on('submit', function (e) {
        e.preventDefault();
        var btn = $(this).find('[type="submit"]');
        btn.prop('disabled', true).text('Menyimpan...');

        $.ajax({
            url: '{{ route("ppic.produksi.update-item", ":id") }}'.replace(':id', editItemId),
            method: 'POST',
            data: $(this).serialize(),
            success: function (res) {
                if (res.success) {
                    $('#modalEditItem').modal('hide');
                    table.ajax.reload();
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Item produksi berhasil diperbarui.', timer: 1500, showConfirmButton: false });
                }
            },
            error: function (xhr) {
                var msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                }
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
            },
            complete: function () {
                btn.prop('disabled', false).text('Simpan');
            }
        });
    });

    // Keterangan: Read more / Read less
    $(document).on('click', '.toggle-keterangan', function () {
        var $wrap = $(this).closest('.keterangan-wrap');
        var $short = $wrap.find('.keterangan-short');
        var $full = $wrap.find('.keterangan-full');
        if ($full.is(':hidden')) {
            $short.hide();
            $full.show();
            $(this).text('Read less');
        } else {
            $full.hide();
            $short.show();
            $(this).text('Read more');
        }
    });

    // Keterangan: Modal Add/Edit
    var keteranganItemId = null;
    $(document).on('click', '.btn-add-keterangan, .btn-edit-keterangan', function () {
        keteranganItemId = $(this).data('id');
        var notes = $(this).data('notes') || '';
        $('#keterangan_notes').val(notes);
        $('#modalKeterangan').modal('show');
    });

    $('#formKeterangan').on('submit', function (e) {
        e.preventDefault();
        var btn = $(this).find('[type="submit"]');
        btn.prop('disabled', true).text('Menyimpan...');

        $.ajax({
            url: '{{ route("ppic.produksi.update-notes", ":id") }}'.replace(':id', keteranganItemId),
            method: 'POST',
            data: $(this).serialize(),
            success: function (res) {
                if (res.success) {
                    $('#modalKeterangan').modal('hide');
                    table.ajax.reload();
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false });
                }
            },
            error: function (xhr) {
                var msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
            },
            complete: function () { btn.prop('disabled', false).text('Simpan'); }
        });
    });

    // Print Filter
    function enablePrintBtn() {
        var batchVal = $('#print_batch').val() || '';
        var hasFilter = $('#print_date_start').val() || $('#print_date_end').val() || $('#print_status').val() || batchVal;
        var hasBatch  = batchVal.trim() !== '';
        var block = filteredSampleOnly;
        $('#btn-print-pdf').prop('disabled', !hasFilter);
        $('#print-batch').toggleClass('disabled', !hasBatch || block);
        $('#print-catatan-pengolahan-batch').toggleClass('disabled', !hasBatch || block);
        $('#print-pemeriksaan-kesiapan-sarana').toggleClass('disabled', !hasBatch || block);
        $('#print-catatan-pengkajian-batch').toggleClass('disabled', !hasBatch || block);
        $('#print-catatan-inspeksi-jalur-pengemasan').toggleClass('disabled', !hasBatch || block);
        $('#print-catatan-pengemasan-batch').toggleClass('disabled', !hasBatch || block);
        $('#print-rencana').toggleClass('disabled', !hasFilter);
        $('#print-catatan-pengolahan-sample').toggleClass('disabled', !hasFilter);
    }
    $('#print_date_start, #print_date_end, #print_status, #print_batch').on('change', enablePrintBtn);
    $('#print_batch').on('select2:select select2:clear', enablePrintBtn);

    // Custom print popup
    function closePrintPopup() {
        $('#print-popup').removeClass('show');
    }
    $('#btn-print-pdf').on('click', function (e) {
        e.stopPropagation();
        $('#print-popup').toggleClass('show');
    });
    $('#print-popup-close').on('click', function (e) {
        e.stopPropagation();
        closePrintPopup();
    });
    $('.print-item').on('click', function () {
        closePrintPopup();
    });
    $(document).on('click', function (e) {
        if (!$(e.target).closest('.print-popup-wrap').length) {
            closePrintPopup();
        }
    });
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape') closePrintPopup();
    });
    document.addEventListener('click', function (e) {
        var $item = $(e.target).closest('.print-item');
        if ($item.length && $item.hasClass('disabled')) {
            e.preventDefault();
            e.stopPropagation();
        }
    }, true);

    $('#btn-print-filter').on('click', function () {
        table.ajax.reload();
    });

    $('#btn-print-reset').on('click', function () {
        $('#print_date_start').val('');
        $('#print_date_end').val('');
        $('#print_status').val('');
        $('#print_batch').val('').trigger('change');
        enablePrintBtn();
        table.ajax.reload();
    });

    $(document).on('click', '.btn-delete-item', function() {
        var deleteUrl = $(this).data('delete-url');
        Swal.fire({
            icon: 'question',
            title: 'Hapus item ini?',
            text: 'Data item produksi ini akan dihapus permanen.',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonText: 'Batal',
            confirmButtonText: 'Ya, Hapus'
        }).then(function(result) {
            if (result.isConfirmed) {
                var $form = $('#form-delete-produksi-item');
                $form.attr('action', deleteUrl);
                $.ajax({
                    url: deleteUrl,
                    type: 'POST',
                    data: $form.serialize(),
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    success: function(res) {
                        if (res.success) {
                            Swal.fire('Berhasil', res.message, 'success');
                            table.ajax.reload();
                        }
                    },
                    error: function(xhr) {
                        var msg = 'Gagal menghapus item.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });

    $('#print-rencana').on('click', function () {
        var url = '{{ route("ppic.produksi.print-rencana") }}'
            + '?date_start=' + encodeURIComponent($('#print_date_start').val())
            + '&date_end=' + encodeURIComponent($('#print_date_end').val())
            + '&status=' + encodeURIComponent($('#print_status').val())
            + '&batch=' + encodeURIComponent($('#print_batch').val());
        window.open(url, '_blank');
    });

    $('#print-batch').on('click', function () {
        if (!$('#print_batch').val().trim()) { alert('Batch harus diisi untuk mencetak Penimbangan Batch.'); return; }
        var url = '{{ route("ppic.produksi.print-batch") }}'
            + '?date_start=' + encodeURIComponent($('#print_date_start').val())
            + '&date_end=' + encodeURIComponent($('#print_date_end').val())
            + '&status=' + encodeURIComponent($('#print_status').val())
            + '&batch=' + encodeURIComponent($('#print_batch').val());
        window.open(url, '_blank');
    });

    $('#print-catatan-pengolahan-batch').on('click', function () {
        if (!$('#print_batch').val().trim()) { alert('Batch harus diisi untuk mencetak Catatan Pengolahan Batch.'); return; }
        var url = '{{ route("ppic.produksi.print-catatan-pengolahan-batch-v2") }}'
            + '?date_start=' + encodeURIComponent($('#print_date_start').val())
            + '&date_end=' + encodeURIComponent($('#print_date_end').val())
            + '&status=' + encodeURIComponent($('#print_status').val())
            + '&batch=' + encodeURIComponent($('#print_batch').val());
        window.open(url, '_blank');
    });

    $('#print-catatan-pengolahan-sample').on('click', function () {
        var url = '{{ route("ppic.produksi.print-catatan-pengolahan-sample") }}'
            + '?date_start=' + encodeURIComponent($('#print_date_start').val())
            + '&date_end=' + encodeURIComponent($('#print_date_end').val())
            + '&status=' + encodeURIComponent($('#print_status').val())
            + '&batch=' + encodeURIComponent($('#print_batch').val());
        window.open(url, '_blank');
    });

    $('#print-catatan-pengemasan-batch').on('click', function () {
        if (!$('#print_batch').val().trim()) { alert('Batch harus diisi untuk mencetak Catatan Pengemasan Batch.'); return; }
        var url = '{{ route("ppic.produksi.print-catatan-pengemasan-batch") }}'
            + '?date_start=' + encodeURIComponent($('#print_date_start').val())
            + '&date_end=' + encodeURIComponent($('#print_date_end').val())
            + '&status=' + encodeURIComponent($('#print_status').val())
            + '&batch=' + encodeURIComponent($('#print_batch').val());
        window.open(url, '_blank');
    });

    $('#print-pemeriksaan-kesiapan-sarana').on('click', function () {
        if (!$('#print_batch').val().trim()) { alert('Batch harus diisi untuk mencetak Pemeriksaan Kesiapan Sarana.'); return; }
        var url = '{{ route("ppic.produksi.print-pemeriksaan-kesiapan-sarana") }}'
            + '?date_start=' + encodeURIComponent($('#print_date_start').val())
            + '&date_end=' + encodeURIComponent($('#print_date_end').val())
            + '&status=' + encodeURIComponent($('#print_status').val())
            + '&batch=' + encodeURIComponent($('#print_batch').val());
        window.open(url, '_blank');
    });

    $('#print-catatan-pengkajian-batch').on('click', function () {
        if (!$('#print_batch').val().trim()) { alert('Batch harus diisi untuk mencetak Catatan Pengkajian Batch.'); return; }
        var url = '{{ route("ppic.produksi.print-catatan-pengkajian-batch") }}'
            + '?date_start=' + encodeURIComponent($('#print_date_start').val())
            + '&date_end=' + encodeURIComponent($('#print_date_end').val())
            + '&status=' + encodeURIComponent($('#print_status').val())
            + '&batch=' + encodeURIComponent($('#print_batch').val());
        window.open(url, '_blank');
    });

    $('#print-catatan-inspeksi-jalur-pengemasan').on('click', function () {
        if (!$('#print_batch').val().trim()) { alert('Batch harus diisi untuk mencetak Catatan Inspeksi Jalur Pengemasan.'); return; }
        var url = '{{ route("ppic.produksi.print-catatan-inspeksi-jalur-pengemasan") }}'
            + '?date_start=' + encodeURIComponent($('#print_date_start').val())
            + '&date_end=' + encodeURIComponent($('#print_date_end').val())
            + '&status=' + encodeURIComponent($('#print_status').val())
            + '&batch=' + encodeURIComponent($('#print_batch').val());
        window.open(url, '_blank');
    });

    // ====== GUIDANCE ======
    $('#btn-guidance').on('click', function () {
        if (!$('#print_batch').val().trim()) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Batch harus dipilih terlebih dahulu.' });
            return;
        }

        // Fetch guidance list
        $('#guidance-loading').show();
        $('#guidance-content').hide();
        $('#modalGuidanceList').modal('show');

        $.ajax({
            url: '{{ route("ppic.produksi.api.guidance-list") }}',
            method: 'GET',
            data: { batch: $('#print_batch').val() },
            success: function (response) {
                $('#guidance-loading').hide();
                $('#guidance-content').show();

                if (response.success && response.data && response.data.length > 0) {
                    renderGuidanceList(response.data);
                    $('#guidance-list').show();
                    $('#guidance-empty').hide();
                } else {
                    $('#guidance-list').hide();
                    $('#guidance-empty').show();
                }
            },
            error: function (xhr) {
                $('#guidance-loading').hide();
                $('#modalGuidanceList').modal('hide');
                Swal.fire({ 
                    icon: 'error', 
                    title: 'Gagal', 
                    text: xhr.responseJSON?.message || 'Terjadi kesalahan saat memuat guidance.' 
                });
            }
        });
    });

    function renderGuidanceList(guidances) {
        var html = '';
        guidances.forEach(function (g) {
            var badgeClass = g.is_template ? '' : 'badge-upload';
            var badgeText = g.is_template ? 'Template' : 'Upload';
            
            html += '<div class="guidance-card">';
            html += '  <div class="guidance-card-header">';
            html += '    <h5 class="guidance-card-title">' + escapeHtml(g.doc_number) + '</h5>';
            html += '    <span class="guidance-card-badge ' + badgeClass + '">' + badgeText + '</span>';
            html += '  </div>';
            html += '  <div class="guidance-card-info">';
            html += '    <div><strong>Produk:</strong> ' + escapeHtml(g.product_name) + '</div>';
            html += '    <div><strong>Merk:</strong> ' + escapeHtml(g.brand_name) + '</div>';
            html += '    <div><strong>No BPOM:</strong> ' + escapeHtml(g.no_bpom || '-') + '</div>';
            html += '    <div><strong>Tgl Berlaku:</strong> ' + (g.effective_date || '-') + '</div>';
            if (g.variants && g.variants.length > 0) {
                html += '    <div style="margin-top:8px;"><strong>Varian:</strong></div>';
                html += '    <div class="guidance-card-variants">';
                g.variants.forEach(function (v) {
                    html += '<span class="variant-tag">' + escapeHtml(v) + '</span>';
                });
                html += '    </div>';
            }
            html += '  </div>';
            html += '  <div class="guidance-card-actions">';
            html += '    <a href="' + g.preview_url + '" class="btn btn-sm btn-primary" target="_blank">';
            html += '      <i class="fa fa-file-pdf-o"></i> Preview PDF';
            html += '    </a>';
            html += '  </div>';
            html += '</div>';
        });
        $('#guidance-list').html(html);
    }

    function escapeHtml(text) {
        if (!text) return '';
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }
});
</script>
<form id="form-delete-produksi-item" method="POST" style="display:none;">
    @csrf
    @method('DELETE')
</form>
@endpush
