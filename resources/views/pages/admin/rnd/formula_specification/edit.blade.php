@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('edit formula specifications')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke modul <strong>{{ $page }}</strong>.</p>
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
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-edit"></i> {{ $page }}
                    <a href="{{ route('formula-specifications.index') }}" class="btn btn-default btn-sm pull-right">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </h3>
            </div>
            <div class="panel-body">
                @if(session('success'))
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <i class="fa fa-check"></i> {{ session('success') }}
                </div>
                @endif

                @if(session('error'))
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <i class="fa fa-exclamation-triangle"></i> {{ session('error') }}
                </div>
                @endif

                @if($errors->any())
                <div class="alert alert-danger">
                    <h4><i class="fa fa-exclamation-triangle"></i> Terdapat kesalahan:</h4>
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <form id="specification-form" method="POST" action="{{ route('formula-specifications.update', $specification->id) }}">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="formula_id">Formula <span class="text-danger">*</span></label>
                                <select class="form-control" id="formula_id" name="formula_id" required>
                                    <option value="">-- Pilih Formula --</option>
                                    @foreach($formulas as $formula)
                                    <option value="{{ $formula->id }}" {{ old('formula_id', $specification->formula_id) == $formula->id ? 'selected' : '' }}>
                                        {{ $formula->formula_no }} - {{ $formula->product_name }} ({{ $formula->customer ? $formula->customer->full_name : '-' }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="operator_id">Operator <span class="text-danger">*</span></label>
                                <select class="form-control select2-operator" id="operator_id" name="operator_id" required>
                                    <option value="">-- Pilih Operator --</option>
                                    @foreach($operators as $operator)
                                    <option value="{{ $operator->id }}" {{ old('operator_id', $specification->formula ? $specification->formula->operator_id : '') == $operator->id ? 'selected' : '' }}>
                                        {{ $operator->name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="dev_rnd_date">Tanggal Dev R&D <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="dev_rnd_date" name="dev_rnd_date" value="{{ old('dev_rnd_date', $specification->dev_rnd_date ? $specification->dev_rnd_date->format('Y-m-d') : '') }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="expired">Expired <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="expired" name="expired" value="{{ old('expired', $specification->expired ?? 2) }}" min="0" required>
                                    <span class="input-group-addon">Tahun</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-12">
                            <button type="button" class="btn btn-info" id="btn-import-spesifikasi-edit" style="margin-bottom:8px;">
                                <i class="fa fa-copy"></i> Import Spesifikasi
                            </button>
                        </div>
                    </div>

                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">Spesifikasi</h4>
                        </div>
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <tbody>
                                        <tr>
                                            <td width="20%" class="bg-light"><strong>Warna</strong></td>
                                            <td width="80%">
                                                <input type="text" class="form-control" name="color" id="color" placeholder="Contoh: Opact" value="{{ old('color', $specification->color) }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Bentuk</strong></td>
                                            <td>
                                                <select class="form-control select2" name="form_types" id="form_types" style="width: 100%;">
                                                    <option value="">-- Pilih Bentuk --</option>
                                                    @foreach($formTypes as $formType)
                                                        <option value="{{ $formType }}" {{ old('form_types', $specification->form_types) == $formType ? 'selected' : '' }}>
                                                            {{ $formType }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Bau</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="odor" id="odor" placeholder="Contoh: Khas Eo" value="{{ old('odor', $specification->odor) }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Kemasan</strong></td>
                                            <td>
                                                <select class="form-control select2" name="packaging_type_id" id="packaging_type_id" style="width: 100%;">
                                                    <option value="">-- Pilih Kemasan --</option>
                                                    @foreach($packagingTypes as $packaging)
                                                    <option value="{{ $packaging->id }}" {{ old('packaging_type_id', $specification->packaging_type_id) == $packaging->id ? 'selected' : '' }}>
                                                        {{ $packaging->package_name }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Homogenitas</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="homogeneity" id="homogeneity" placeholder="Contoh: Homogen" value="{{ old('homogeneity', $specification->homogeneity) }}">
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">Parameter Uji</h4>
                        </div>
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="bg-dark text-white">
                                        <tr>
                                            <th colspan="2">Parameter Uji</th>
                                            <th width="30%">Standar</th>
                                            <th width="30%">Hasil Pemeriksaan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="2" class="bg-light"><strong>pH</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="ph_standard" id="ph_standard" placeholder="Contoh: 5-8" value="{{ old('ph_standard', $specification->ph_standard) }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="ph_result" id="ph_result" placeholder="Contoh: 5.81" value="{{ old('ph_result', $specification->ph_result) }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td rowspan="5" class="bg-light" style="vertical-align: middle;"><strong>Viskositas</strong></td>
                                            <td class="bg-light"><strong>Rotor</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="viscosity_standard_rotor" id="viscosity_standard_rotor" placeholder="Contoh: R3" value="{{ old('viscosity_standard_rotor', $specification->viscosity_standard_rotor) }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="viscosity_result_rotor" id="viscosity_result_rotor" placeholder="Contoh: 3" value="{{ old('viscosity_result_rotor', $specification->viscosity_result_rotor) }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Revs</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="revs_standard" id="revs_standard" placeholder="Contoh: 6 rpm" value="{{ old('revs_standard', $specification->revs_standard) }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="revs_result" id="revs_result" placeholder="Contoh: 6" value="{{ old('revs_result', $specification->revs_result) }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Time</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="viscosity_time_standard" id="viscosity_time_standard" placeholder="e.g. 60 sec" value="{{ old('viscosity_time_standard', $specification->viscosity_time_standard) }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="viscosity_time_result" id="viscosity_time_result" placeholder="e.g. 58 sec" value="{{ old('viscosity_time_result', $specification->viscosity_time_result) }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Angle</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="angle_standard" id="angle_standard" placeholder="Contoh: 18.6 - 18.7 %" value="{{ old('angle_standard', $specification->angle_standard) }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="angle_result" id="angle_result" placeholder="Contoh: 40" value="{{ old('angle_result', $specification->angle_result) }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Range</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="range_standard" id="range_standard" placeholder="Contoh: 5000 - 9000 mPa s" value="{{ old('range_standard', $specification->range_standard) }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="range_result" id="range_result" placeholder="Contoh: 7803" value="{{ old('range_result', $specification->range_result) }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="2" class="bg-light"><strong>Berat Jenis</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="density_standard" id="density_standard" placeholder="Contoh: 1.0137-1.0537" value="{{ old('density_standard', $specification->density_standard) }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="density_result" id="density_result" placeholder="Contoh: 1.0337" value="{{ old('density_result', $specification->density_result) }}">
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="status">Status Pengerjaan</label>
                                <select class="form-control" id="status" name="status">
                                    @foreach($statusOptions as $data)
                                    <option value="{{ $data->code }}" {{ old('status', $specification->status) == $data->code ? 'selected' : '' }}>{{ $data->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="note">Keterangan</label>
                                <textarea class="form-control" id="note" name="note" rows="3" placeholder="Catatan tambahan...">{{ old('note', $specification->note) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-save"></i> Update Spesifikasi
                                </button>
                                <a href="{{ route('formula-specifications.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Import Spesifikasi -->
<div class="modal fade" id="modal-import-spesifikasi-edit" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-copy"></i> Import Spesifikasi</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Cari Formulasi Sumber (No. Formulasi / Nama Produk)</label>
                    <select id="select-formula-spec-import-edit" class="form-control" style="width:100%;"></select>
                </div>
                <div id="spec-import-preview-edit" style="display:none;margin-top:12px;">
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h5 class="panel-title">
                                Spesifikasi dari <strong id="import-spec-formula-no-label-edit">-</strong>
                                <span class="badge pull-right" id="import-spec-has-data-edit">Tidak ada spesifikasi</span>
                            </h5>
                        </div>
                        <div class="panel-body" style="padding:0;">
                            <div class="table-responsive">
                                <table class="table table-bordered" style="margin-bottom:0;">
                                    <thead>
                                        <tr>
                                            <th style="width:30%;">Parameter</th>
                                            <th style="width:35%">Standar</th>
                                            <th style="width:35%">Hasil</th>
                                        </tr>
                                    </thead>
                                    <tbody id="import-spec-tbody-edit">
                                        <tr><td colspan="3" class="text-center text-muted">Memuat...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btn-confirm-import-spec-edit" disabled>
                    <i class="fa fa-import"></i> Terapkan Spesifikasi
                </button>
            </div>
        </div>
    </div>
</div>

@endcannot

@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.select2-container--default .select2-selection--single {
    height: 34px;
    border: 1px solid #ccc;
    border-radius: 4px;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px;
    padding-left: 12px;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Select2 only for packaging and operator, NOT for formula
    $('.select2').select2({
        placeholder: "-- Pilih Kemasan --",
        allowClear: true,
        width: '100%'
    });

    $('.select2-operator').select2({
        placeholder: "-- Pilih Operator --",
        allowClear: true,
        width: '100%'
    });
    
    let hasUnsavedChanges = false;
    let originalFormData = {};
    
    function captureOriginalData() {
        originalFormData = {};
        $('#specification-form').find('input, select, textarea').each(function() {
            originalFormData[$(this).attr('name')] = $(this).val();
        });
    }
    
    function checkForChanges() {
        let currentData = {};
        $('#specification-form').find('input, select, textarea').each(function() {
            currentData[$(this).attr('name')] = $(this).val();
        });
        
        hasUnsavedChanges = JSON.stringify(originalFormData) !== JSON.stringify(currentData);
    }
    
    $('#specification-form input, #specification-form select, #specification-form textarea').on('input change', function() {
        checkForChanges();
    });
    
    $('#specification-form').on('submit', function() {
        hasUnsavedChanges = false;
    });
    
    $(window).on('beforeunload', function(e) {
        if (hasUnsavedChanges) {
            const message = 'Anda memiliki perubahan yang belum disimpan. Apakah Anda yakin ingin meninggalkan halaman ini?';
            e.returnValue = message;
            return message;
        }
    });
    
    $('a[href]').on('click', function(e) {
        if (hasUnsavedChanges && !$(this).hasClass('no-warning')) {
            if (!confirm('Anda memiliki perubahan yang belum disimpan. Apakah Anda yakin ingin meninggalkan halaman ini?')) {
                e.preventDefault();
                return false;
            }
        }
    });
    
    captureOriginalData();

    // === Import Spesifikasi Modal (Edit) ===
    $('#select-formula-spec-import-edit').select2({
        dropdownParent: $('#modal-import-spesifikasi-edit'),
        ajax: {
            url: '{{ route("formula-specifications.search-formulas") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return { q: params.term, page: params.page || 1 };
            },
            processResults: function(data) {
                return {
                    results: data.results || []
                };
            },
            cache: true
        },
        placeholder: 'Ketik no. formulasi atau nama produk...',
        minimumInputLength: 1,
        allowClear: true,
        width: '100%',
    });

    var importSpecDataEdit = null;

    $('#select-formula-spec-import-edit').on('change', function() {
        var data = $(this).select2('data');
        if (!data || !data[0] || !data[0].id) {
            $('#spec-import-preview-edit').hide();
            $('#btn-confirm-import-spec-edit').prop('disabled', true);
            importSpecDataEdit = null;
            return;
        }
        var id = data[0].id;
        $('#import-spec-tbody-edit').html('<tr><td colspan="3" class="text-center"><i class="fa fa-spinner fa-spin"></i> Memuat...</td></tr>');
        $('#spec-import-preview-edit').show();
        $('#btn-confirm-import-spec-edit').prop('disabled', true);

        $.get("{{ route('formula-specifications.get-by-formula') }}", { formula_id: id })
            .done(function(res) {
                importSpecDataEdit = res.specification || null;
                $('#import-spec-formula-no-label-edit').text(res.formula ? res.formula.formula_no : '-');

                var tbody = $('#import-spec-tbody-edit');
                tbody.empty();

                if (!importSpecDataEdit) {
                    tbody.append('<tr><td colspan="3" class="text-center text-muted">Formulasi ini belum memiliki spesifikasi</td></tr>');
                    $('#import-spec-has-data-edit').text('Tidak ada spesifikasi').removeClass('badge-success').addClass('badge-warning');
                    $('#btn-confirm-import-spec-edit').prop('disabled', true);
                    return;
                }

                $('#import-spec-has-data-edit').text('Tersedia').removeClass('badge-warning').addClass('badge-success');

                var spec = importSpecDataEdit;
                var formula = res.formula || {};

                function fmtDateISO(v) {
                    if (!v) return '-';
                    var d = new Date(v);
                    if (isNaN(d.getTime())) return '-';
                    var dd = String(d.getDate()).padStart(2, '0');
                    var mm = String(d.getMonth() + 1).padStart(2, '0');
                    var yyyy = d.getFullYear();
                    return dd + '/' + mm + '/' + yyyy;
                }

                var html = '';

                html += '<tr style="background:#f8f9fa;font-weight:bold;"><td colspan="3">Informasi Formulasi</td></tr>';
                html += '<tr><td>No. Formula</td><td colspan="2">' + (formula.formula_no || '-') + '</td></tr>';
                html += '<tr><td>Nama Produk</td><td colspan="2">' + (formula.product_name || '-') + '</td></tr>';
                html += '<tr><td>Customer</td><td colspan="2">' + (formula.customer ? formula.customer.nama_customer : '-') + '</td></tr>';
                html += '<tr><td>Operator</td><td colspan="2">' + (formula.operator ? formula.operator.name : '-') + '</td></tr>';
                html += '<tr><td>Tanggal Dev R&D</td><td colspan="2">' + fmtDateISO(spec.dev_rnd_date) + '</td></tr>';
                html += '<tr><td>Status</td><td colspan="2">' + (spec.status || '-') + '</td></tr>';

                html += '<tr style="background:#f8f9fa;font-weight:bold;"><td colspan="3">Spesifikasi Fisik</td></tr>';
                html += '<tr><td>Warna</td><td>' + (spec.color || '-') + '</td><td>-</td></tr>';
                html += '<tr><td>Bentuk</td><td>' + (spec.form_types || '-') + '</td><td>-</td></tr>';
                html += '<tr><td>Bau</td><td>' + (spec.odor || '-') + '</td><td>-</td></tr>';
                html += '<tr><td>Kemasan</td><td colspan="2">' + (spec.packaging_type_id ? '(terpilih)' : '-') + '</td></tr>';
                html += '<tr><td>Homogenitas</td><td>' + (spec.homogeneity || '-') + '</td><td>-</td></tr>';

                html += '<tr style="background:#f8f9fa;font-weight:bold;"><td colspan="3">Parameter Uji</td></tr>';
                var paramRows = [
                    { label: 'pH', std: spec.ph_standard, res: spec.ph_result },
                    { label: 'Viskositas Rotor', std: spec.viscosity_standard_rotor, res: spec.viscosity_result_rotor },
                    { label: 'Rev (Revs)', std: spec.revs_standard, res: spec.revs_result },
                    { label: 'Viskositas Time', std: spec.viscosity_time_standard, res: spec.viscosity_time_result },
                    { label: 'Angle', std: spec.angle_standard, res: spec.angle_result },
                    { label: 'Range', std: spec.range_standard, res: spec.range_result },
                    { label: 'Density', std: spec.density_standard, res: spec.density_result },
                ];
                paramRows.forEach(function(p) {
                    html += '<tr><td>' + p.label + '</td><td>' + (p.std !== null && p.std !== undefined && p.std !== '' ? p.std : '-') + '</td><td>' + (p.res !== null && p.res !== undefined && p.res !== '' ? p.res : '-') + '</td></tr>';
                });

                tbody.html(html);

                $('#btn-confirm-import-spec-edit').prop('disabled', false);
            })
            .fail(function() {
                $('#import-spec-tbody-edit').html('<tr><td colspan="3" class="text-center text-danger">Gagal memuat spesifikasi</td></tr>');
                importSpecDataEdit = null;
                $('#btn-confirm-import-spec-edit').prop('disabled', true);
            });
    });

    $('#btn-import-spesifikasi-edit').on('click', function() {
        importSpecDataEdit = null;
        $('#select-formula-spec-import-edit').val(null).trigger('change');
        $('#spec-import-preview-edit').hide();
        $('#btn-confirm-import-spec-edit').prop('disabled', true);
        $('#modal-import-spesifikasi-edit').modal('show');
    });

    $('#btn-confirm-import-spec-edit').on('click', function() {
        if (!importSpecDataEdit) return;

        var spec = importSpecDataEdit;

        $('#color').val(spec.color || '');
        $('#odor').val(spec.odor || '');
        $('#homogeneity').val(spec.homogeneity || '');
        $('#packaging_type_id').val(spec.packaging_type_id || '').trigger('change');
        $('#form_types').val(spec.form_types || '').trigger('change');

        $('[name="ph_standard"]').val(spec.ph_standard || '');
        $('[name="ph_result"]').val(spec.ph_result || '');
        $('[name="viscosity_standard_rotor"]').val(spec.viscosity_standard_rotor || '');
        $('[name="viscosity_result_rotor"]').val(spec.viscosity_result_rotor || '');
        $('[name="revs_standard"]').val(spec.revs_standard || '');
        $('[name="revs_result"]').val(spec.revs_result || '');
        $('[name="viscosity_time_standard"]').val(spec.viscosity_time_standard || '');
        $('[name="viscosity_time_result"]').val(spec.viscosity_time_result || '');
        $('[name="angle_standard"]').val(spec.angle_standard || '');
        $('[name="angle_result"]').val(spec.angle_result || '');
        $('[name="range_standard"]').val(spec.range_standard || '');
        $('[name="range_result"]').val(spec.range_result || '');
        $('[name="density_standard"]').val(spec.density_standard || '');
        $('[name="density_result"]').val(spec.density_result || '');
        $('#status').val(spec.status || 'PENDING');
        $('#note').val(spec.note || '');

        if (spec.dev_rnd_date) {
            $('#dev_rnd_date').val(spec.dev_rnd_date);
        }
        if (spec.expired !== null && spec.expired !== undefined) {
            $('#expired').val(spec.expired);
        }

        checkForChanges();

        $('#modal-import-spesifikasi-edit').modal('hide');
        Swal.fire('Sukses', 'Data spesifikasi berhasil diimpor dari formulasi sumber.', 'success');
    });

    $('#modal-import-spesifikasi-edit').on('hidden.bs.modal', function() {
        $('#select-formula-spec-import-edit').val(null).trigger('change');
        $('#spec-import-preview-edit').hide();
        $('#btn-confirm-import-spec-edit').prop('disabled', true);
        importSpecDataEdit = null;
    });
});
</script>
@endpush