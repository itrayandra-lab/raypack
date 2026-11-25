@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view kop-batch-record')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke <strong>{{ $page }}</strong>.</p>
                    <hr>
                    <p class="mb-0">
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                            <i class="fa fa-home"></i> Kembali ke Dashboard
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create kop-batch-record')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createKopModal">
                        <i class="fa fa-plus"></i> <span>Tambah Baru</span>
                    </button>
                    @endcan
                </div>

                <!-- Advanced Filters -->
                <div class="panel panel-default" style="margin-bottom: 15px;">
                    <div class="panel-heading">
                        <h4 class="panel-title">
                            <a data-toggle="collapse" href="#advancedFilters" aria-expanded="false" class="collapsed">
                                <i class="fa fa-filter"></i> Advanced Search
                                <span class="pull-right"><i class="fa fa-chevron-down"></i></span>
                            </a>
                        </h4>
                    </div>
                    <div id="advancedFilters" class="panel-collapse collapse">
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <label>Nomor Dokumen:</label>
                                    <input type="text" id="filter-number" class="form-control" placeholder="Cari Nomor...">
                                </div>
                                <div class="col-md-2">
                                    <label>Type:</label>
                                    <select id="filter-type" class="form-control">
                                        <option value="">Semua Type</option>
                                        <option value="packaging">Catatan Pengemasan Batch</option>
                                        <option value="raw_material">Catatan Pengolahan Batch</option>
                                        <option value="facility_readiness_checklist">Daftar Pemeriksaan Kesiapan Sarana</option>
                                        <option value="packaging_line_inspection">Catatan Inspeksi Jalur Pengemasan</option>
                                        <option value="batch_review_record">Catatan Pengkajian Batch</option>
                                        <option value="batch_weighing_record">Catatan Penimbangan Batch</option>
                                        <option value="ruahan_testing_record">Catatan Pengujian Produk Ruahan</option>
                                        <option value="finished_good_testing_record">Catatan Pengujian Produk Jadi</option>
                                        <option value="raw_material_testing_record">Catatan Pengujian Bahan Baku</option>
                                        <option value="packaging_material_testing_record">Catatan Pengujian Bahan Pengemas</option>
                                        <option value="ruahan_specification">Spesifikasi Produk Ruahan</option>
                                        <option value="finished_good_specification">Spesifikasi Produk Jadi</option>
                                        <option value="raw_material_specification">Spesifikasi Bahan Baku</option>
                                        <option value="packaging_material_specification">Spesifikasi Bahan Pengemas</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label>Status:</label>
                                    <select id="filter-status" class="form-control">
                                        <option value="">Semua</option>
                                        <option value="1">Active</option>
                                        <option value="0">Inactive</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label>Disusun Oleh:</label>
                                    <select id="filter-prepared-by" class="form-control select2" style="width:100%">
                                        <option value="">Semua</option>
                                        @foreach($users as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row" style="margin-top:10px">
                                <div class="col-md-2">
                                    <label>Tanggal Berlaku Dari:</label>
                                    <input type="date" id="filter-date-from" class="form-control">
                                </div>
                                <div class="col-md-2">
                                    <label>Tanggal Berlaku Sampai:</label>
                                    <input type="date" id="filter-date-to" class="form-control">
                                </div>
                                <div class="col-md-2">
                                    <label>Diperiksa Oleh:</label>
                                    <select id="filter-reviewed-by" class="form-control select2" style="width:100%">
                                        <option value="">Semua</option>
                                        @foreach($users as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label>Disetujui Oleh:</label>
                                    <select id="filter-approved-by" class="form-control select2" style="width:100%">
                                        <option value="">Semua</option>
                                        @foreach($users as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row" style="margin-top:10px">
                                <div class="col-md-2">
                                    <button type="button" id="apply-filters" class="btn btn-primary btn-block">
                                        <i class="fa fa-search"></i> Terapkan
                                    </button>
                                </div>
                                <div class="col-md-2">
                                    <button type="button" id="reset-filters" class="btn btn-default btn-block">
                                        <i class="fa fa-refresh"></i> Reset
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <table id="kop-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nomor Dokumen</th>
                            <th>Type</th>
                            <th>Tanggal Berlaku</th>
                            <th>Mengganti</th>
                            <th>Disusun Oleh</th>
                            <th>Diperiksa Oleh</th>
                            <th>Disetujui Oleh</th>
                            <th>Status</th>
                            @canany(['edit kop-batch-record', 'delete kop-batch-record'])
                            <th>Aksi</th>
                            @endcanany
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endcannot

@can('create kop-batch-record')
<div class="modal fade" id="createKopModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Tambah Kop Batch Record</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="create-kop-form" action="{{ route('qc.kop-batch-records.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nomor Dokumen <span class="text-danger">*</span></label>
                                <input type="text" name="number" class="form-control" placeholder="Contoh: Lamp.PD.144.1.R3" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal Berlaku <span class="text-danger">*</span></label>
                                <input type="date" name="effective_date" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Type <span class="text-danger">*</span></label>
                                <select name="type" class="form-control" required>
                                    <option value="packaging">Catatan Pengemasan Batch</option>
                                    <option value="raw_material">Catatan Pengolahan Batch</option>
                                    <option value="facility_readiness_checklist">Daftar Pemeriksaan Kesiapan Sarana</option>
                                    <option value="packaging_line_inspection">Catatan Inspeksi Jalur Pengemasan</option>
                                    <option value="batch_review_record">Catatan Pengkajian Batch</option>
                                    <option value="batch_weighing_record">Catatan Penimbangan Batch</option>
                                    <option value="ruahan_testing_record">Catatan Pengujian Produk Ruahan</option>
                                    <option value="finished_good_testing_record">Catatan Pengujian Produk Jadi</option>
                                    <option value="raw_material_testing_record">Catatan Pengujian Bahan Baku</option>
                                    <option value="packaging_material_testing_record">Catatan Pengujian Bahan Pengemas</option>
                                    <option value="ruahan_specification">Spesifikasi Produk Ruahan</option>
                                    <option value="finished_good_specification">Spesifikasi Produk Jadi</option>
                                    <option value="raw_material_specification">Spesifikasi Bahan Baku</option>
                                    <option value="packaging_material_specification">Spesifikasi Bahan Pengemas</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Mengganti (Nomor Sebelumnya)</label>
                                <select name="replaces_id" class="form-control">
                                    <option value="">-- Tidak Ada --</option>
                                    @foreach($replacesOptions as $opt)
                                    <option value="{{ $opt->id }}" data-type="{{ $opt->type }}">{{ $opt->number }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Aktif</label><br>
                                <input type="checkbox" name="is_active" value="1" checked>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h5>Penandatangan</h5>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Disusun Oleh <span class="text-danger">*</span></label>
                                <select name="prepared_by_id" class="form-control select2" required>
                                    <option value="">-- Pilih User --</option>
                                    @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tanggal Disusun <span class="text-danger">*</span></label>
                                <input type="date" name="prepared_at" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Diperiksa Oleh <span class="text-danger">*</span></label>
                                <select name="reviewed_by_id" class="form-control select2" required>
                                    <option value="">-- Pilih User --</option>
                                    @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tanggal Diperiksa <span class="text-danger">*</span></label>
                                <input type="date" name="reviewed_at" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Disetujui Oleh <span class="text-danger">*</span></label>
                                <select name="approved_by_id" class="form-control select2" required>
                                    <option value="">-- Pilih User --</option>
                                    @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tanggal Disetujui <span class="text-danger">*</span></label>
                                <input type="date" name="approved_at" class="form-control" required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="create-submit-btn">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('edit kop-batch-record')
<div class="modal fade" id="editKopModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Kop Batch Record</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit-kop-form" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nomor Dokumen <span class="text-danger">*</span></label>
                                <input type="text" name="number" id="edit_number" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal Berlaku <span class="text-danger">*</span></label>
                                <input type="date" name="effective_date" id="edit_effective_date" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Type <span class="text-danger">*</span></label>
                                <select name="type" id="edit_type" class="form-control" required>
                                    <option value="packaging">Catatan Pengemasan Batch</option>
                                    <option value="raw_material">Catatan Pengolahan Batch</option>
                                    <option value="facility_readiness_checklist">Daftar Pemeriksaan Kesiapan Sarana</option>
                                    <option value="packaging_line_inspection">Catatan Inspeksi Jalur Pengemasan</option>
                                    <option value="batch_review_record">Catatan Pengkajian Batch</option>
                                    <option value="batch_weighing_record">Catatan Penimbangan Batch</option>
                                    <option value="ruahan_testing_record">Catatan Pengujian Produk Ruahan</option>
                                    <option value="finished_good_testing_record">Catatan Pengujian Produk Jadi</option>
                                    <option value="raw_material_testing_record">Catatan Pengujian Bahan Baku</option>
                                    <option value="packaging_material_testing_record">Catatan Pengujian Bahan Pengemas</option>
                                    <option value="ruahan_specification">Spesifikasi Produk Ruahan</option>
                                    <option value="finished_good_specification">Spesifikasi Produk Jadi</option>
                                    <option value="raw_material_specification">Spesifikasi Bahan Baku</option>
                                    <option value="packaging_material_specification">Spesifikasi Bahan Pengemas</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Mengganti (Nomor Sebelumnya)</label>
                                <select name="replaces_id" id="edit_replaces_id" class="form-control">
                                    <option value="">-- Tidak Ada --</option>
                                    @foreach($replacesOptions as $opt)
                                    <option value="{{ $opt->id }}" data-type="{{ $opt->type }}">{{ $opt->number }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Aktif</label><br>
                                <input type="checkbox" name="is_active" id="edit_is_active" value="1">
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h5>Penandatangan</h5>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Disusun Oleh <span class="text-danger">*</span></label>
                                <select name="prepared_by_id" id="edit_prepared_by_id" class="form-control select2" required>
                                    <option value="">-- Pilih User --</option>
                                    @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tanggal Disusun <span class="text-danger">*</span></label>
                                <input type="date" name="prepared_at" id="edit_prepared_at" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Diperiksa Oleh <span class="text-danger">*</span></label>
                                <select name="reviewed_by_id" id="edit_reviewed_by_id" class="form-control select2" required>
                                    <option value="">-- Pilih User --</option>
                                    @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tanggal Diperiksa <span class="text-danger">*</span></label>
                                <input type="date" name="reviewed_at" id="edit_reviewed_at" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Disetujui Oleh <span class="text-danger">*</span></label>
                                <select name="approved_by_id" id="edit_approved_by_id" class="form-control select2" required>
                                    <option value="">-- Pilih User --</option>
                                    @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tanggal Disetujui <span class="text-danger">*</span></label>
                                <input type="date" name="approved_at" id="edit_approved_at" class="form-control" required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="edit-submit-btn">
                        <i class="fa fa-save"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    function initSelect2() {
        $('.select2').select2({ width: '100%' });
    }
    initSelect2();

    $('#createKopModal').on('shown.bs.modal', function () {
        $(this).find('.select2').select2({ width: '100%', dropdownParent: $(this) });
    });

    // Dropdown "Mengganti": tampilkan semua nomor dokumen (semua tipe).
    // Jika tipe sudah dipilih, hanya tampilkan dokumen dengan tipe yang sama.
    const createReplacesSource = $('#createKopModal [name=replaces_id] option[value!=""]').clone();
    const editReplacesSource = $('#edit_replaces_id option[value!=""]').clone();

    function rebuildReplacesOptions($select, source, type, excludeId, selectedValue) {
        const keep = selectedValue !== undefined ? String(selectedValue ?? '') : String($select.val() ?? '');
        $select.empty().append('<option value="">-- Tidak Ada --</option>');
        source.each(function () {
            const $opt = $(this);
            if (excludeId && String($opt.val()) === String(excludeId)) return;
            if (type && String($opt.data('type')) !== String(type)) return;
            $select.append($opt.clone());
        });
        $select.val(keep);
        if ($select.val() !== keep) $select.val('');
        $select.trigger('change');
    }

    $('#createKopModal [name=type]').on('change', function () {
        rebuildReplacesOptions($('#createKopModal [name=replaces_id]'), createReplacesSource, $(this).val(), null);
    });

    $('#edit_type').on('change', function () {
        rebuildReplacesOptions($('#edit_replaces_id'), editReplacesSource, $(this).val(), $('#edit-kop-form').data('kop-id'));
    });

    $('#createKopModal').on('show.bs.modal', function () {
        rebuildReplacesOptions($('#createKopModal [name=replaces_id]'), createReplacesSource, $('#createKopModal [name=type]').val(), null);
    });

    $('#editKopModal').on('shown.bs.modal', function () {
        $(this).find('.select2').select2({ width: '100%', dropdownParent: $(this) });
    });

    $('#editKopModal').on('hidden.bs.modal', function () {
        const replacesSelect = $('#edit_replaces_id');
        if (replacesSelect.data('original-html')) {
            replacesSelect.html(replacesSelect.data('original-html'));
            replacesSelect.val('').trigger('change');
        }
    });

    @can('create kop-batch-record')
    function getNextNumber(currentNumber) {
        const match = currentNumber.match(/^(.*?)(\d+)$/);
        if (match) {
            const prefix = match[1];
            const num = parseInt(match[2], 10);
            return prefix + (num + 1);
        }
        return currentNumber + ' (copy)';
    }

    $(document).on('click', '.duplicate-kop', function() {
        const d = $(this).data();
        const nextNumber = getNextNumber(d.number);
        $('#createKopModal').find('[name=number]').val(nextNumber);
        $('#createKopModal').find('[name=type]').val(d.type);
        $('#createKopModal').find('[name=effective_date]').val(d.effective_date);
        $('#createKopModal').find('[name=replaces_id]').val(d.id).trigger('change');
        $('#createKopModal').find('[name=prepared_by_id]').val(d.prepared_by_id).trigger('change');
        $('#createKopModal').find('[name=prepared_at]').val(d.prepared_at);
        $('#createKopModal').find('[name=reviewed_by_id]').val(d.reviewed_by_id).trigger('change');
        $('#createKopModal').find('[name=reviewed_at]').val(d.reviewed_at);
        $('#createKopModal').find('[name=approved_by_id]').val(d.approved_by_id).trigger('change');
        $('#createKopModal').find('[name=approved_at]').val(d.approved_at);
        $('#createKopModal').find('[name=is_active]').prop('checked', true);
        $('#createKopModal').modal('show');
    });
    @endcan

    @can('view kop-batch-record')
    let advFilters = {
        type: '',
        number: '',
        effective_date_from: '',
        effective_date_to: '',
        is_active: '',
        prepared_by_id: '',
        reviewed_by_id: '',
        approved_by_id: '',
    };

    const table = $('#kop-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('qc.kop-batch-records.index') }}',
            data: function(d) {
                $.extend(d, advFilters);
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'number', name: 'number' },
            { data: 'type_label', name: 'type', orderable: false },
            { data: 'effective_date', name: 'effective_date' },
            { data: 'replaces_number', name: 'replaces_number', orderable: false },
            { data: 'prepared_by', name: 'prepared_by', orderable: false },
            { data: 'reviewed_by', name: 'reviewed_by', orderable: false },
            { data: 'approved_by', name: 'approved_by', orderable: false },
            { data: 'is_active_label', name: 'is_active', orderable: false }
            @canany(['create kop-batch-record', 'edit kop-batch-record', 'delete kop-batch-record'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ]
    });

    // Apply filters
    $('#apply-filters').on('click', function() {
        advFilters = {
            type: $('#filter-type').val(),
            number: $('#filter-number').val(),
            effective_date_from: $('#filter-date-from').val(),
            effective_date_to: $('#filter-date-to').val(),
            is_active: $('#filter-status').val(),
            prepared_by_id: $('#filter-prepared-by').val(),
            reviewed_by_id: $('#filter-reviewed-by').val(),
            approved_by_id: $('#filter-approved-by').val(),
        };
        table.ajax.reload();
    });

    // Reset filters
    $('#reset-filters').on('click', function() {
        $('#filter-number').val('');
        $('#filter-type').val('').trigger('change');
        $('#filter-status').val('').trigger('change');
        $('#filter-date-from, #filter-date-to').val('');
        $('.select2').val('').trigger('change');
        advFilters = {
            type: '',
            number: '',
            effective_date_from: '',
            effective_date_to: '',
            is_active: '',
            prepared_by_id: '',
            reviewed_by_id: '',
            approved_by_id: '',
        };
        table.ajax.reload();
    });
    @endcan

    @can('create kop-batch-record')
    $('#create-kop-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#create-submit-btn').prop('disabled', true);

        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#createKopModal').modal('hide');
                $('#create-kop-form')[0].reset();
                table.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    timer: 2000
                });
            },
            error: function(xhr) {
                const errors = xhr.responseJSON?.errors;
                if (errors) {
                    let errorMsg = '';
                    Object.values(errors).forEach(error => {
                        errorMsg += error[0] + '<br>';
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        html: errorMsg
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan'
                    });
                }
            },
            complete: function() {
                btn.prop('disabled', false);
            }
        });
    });
    @endcan

    @can('edit kop-batch-record')
    $(document).on('click', '.edit-kop', function() {
        const d = $(this).data();
        $('#edit_number').val(d.number);
        $('#edit_type').val(d.type);
        $('#edit_effective_date').val(d.effective_date);
        $('#edit_replaces_id').val(d.replaces_id || '').trigger('change');
        $('#edit_prepared_by_id').val(d.prepared_by_id).trigger('change');
        $('#edit_prepared_at').val(d.prepared_at);
        $('#edit_reviewed_by_id').val(d.reviewed_by_id).trigger('change');
        $('#edit_reviewed_at').val(d.reviewed_at);
        $('#edit_approved_by_id').val(d.approved_by_id).trigger('change');
        $('#edit_approved_at').val(d.approved_at);
        $('#edit_is_active').prop('checked', d.is_active == '1');

        $('#edit-kop-form').data('kop-id', d.id);
        rebuildReplacesOptions($('#edit_replaces_id'), editReplacesSource, d.type, d.id, d.replaces_id || '');

        $('#edit-kop-form').attr('action', '{{ url('portal/qc/kop-batch-records') }}/' + d.id);
        $('#editKopModal').modal('show');
    });

    $('#edit-kop-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#edit-submit-btn').prop('disabled', true);

        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#editKopModal').modal('hide');
                table.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    timer: 2000
                });
            },
            error: function(xhr) {
                const errors = xhr.responseJSON?.errors;
                if (errors) {
                    let errorMsg = '';
                    Object.values(errors).forEach(error => {
                        errorMsg += error[0] + '<br>';
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        html: errorMsg
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan'
                    });
                }
            },
            complete: function() {
                btn.prop('disabled', false);
            }
        });
    });
    @endcan

    @can('delete kop-batch-record')
    $(document).on('click', '.delete-kop', function(e) {
        e.preventDefault();
        const form = $(this).closest('form');

        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: form.attr('action'),
                    method: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        table.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: response.message,
                            timer: 2000
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Gagal menghapus'
                        });
                    }
                });
            }
        });
    });
    @endcan
});
</script>
@endpush
