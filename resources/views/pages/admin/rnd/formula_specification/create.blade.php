@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('create formula specifications')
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
                    <i class="fa fa-flask"></i> {{ $page }}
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

                <form id="specification-form" method="POST" action="{{ route('formula-specifications.store') }}">
                    @csrf
                    <input type="hidden" id="specification_id" name="specification_id" value="{{ $existingSpecification ? $existingSpecification->id : '' }}">
                    
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="formula_id">Pilih Formula <span class="text-danger">*</span></label>
                                <select class="form-control" id="formula_id" name="formula_id" required>
                                    <option value="">-- Pilih Formula --</option>
                                    @foreach($formulas as $formula)
                                    <option value="{{ $formula->id }}" {{ (request('formula_id') == $formula->id || ($existingSpecification && $existingSpecification->formula_id == $formula->id)) ? 'selected' : '' }}>
                                        {{ $formula->formula_no }} - {{ $formula->product_name }} ({{ $formula->customer ? $formula->customer->nama_customer : '-' }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="formulator_name">Formulator</label>
                                <input type="text" class="form-control" id="formulator_name" readonly placeholder="-">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="sales_name">Sales</label>
                                <input type="text" class="form-control" id="sales_name" readonly placeholder="-">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="operator_id">Operator <span class="text-danger">*</span></label>
                                <select class="form-control select2-operator" id="operator_id" name="operator_id" required>
                                    <option value="">-- Pilih Operator --</option>
                                    @foreach($operators as $operator)
                                    <option value="{{ $operator->id }}" {{ old('operator_id') == $operator->id ? 'selected' : '' }}>
                                        {{ $operator->name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="dev_rnd_date">Tanggal Dev R&D <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="dev_rnd_date" name="dev_rnd_date" value="{{ old('dev_rnd_date', $existingSpecification ? $existingSpecification->dev_rnd_date : date('Y-m-d')) }}" required>
                            </div>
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
                                                <input type="text" class="form-control" name="color" id="color" placeholder="Contoh: Opact" value="{{ old('color', $existingSpecification ? $existingSpecification->color : '') }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Bau</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="odor" id="odor" placeholder="Contoh: Khas Eo" value="{{ old('odor', $existingSpecification ? $existingSpecification->odor : '') }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Kemasan</strong></td>
                                            <td>
                                                <select class="form-control select2" name="packaging_type_id" id="packaging_type_id" style="width: 100%;">
                                                    <option value="">-- Pilih Kemasan --</option>
                                                    @foreach($packagingTypes as $packaging)
                                                    <option value="{{ $packaging->id }}" {{ old('packaging_type_id', $existingSpecification ? $existingSpecification->packaging_type_id : '') == $packaging->id ? 'selected' : '' }}>
                                                        {{ $packaging->package_name }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Homogenitas</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="homogeneity" id="homogeneity" placeholder="Contoh: Homogen" value="{{ old('homogeneity', $existingSpecification ? $existingSpecification->homogeneity : '') }}">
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
                                                <input type="text" class="form-control" name="ph_standard" id="ph_standard" placeholder="Contoh: 5-8" value="{{ old('ph_standard', $existingSpecification ? $existingSpecification->ph_standard : '') }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="ph_result" id="ph_result" placeholder="Contoh: 5.81" value="{{ old('ph_result', $existingSpecification ? $existingSpecification->ph_result : '') }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td rowspan="4" class="bg-light" style="vertical-align: middle;"><strong>Viskositas</strong></td>
                                            <td class="bg-light"><strong>Rotor</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="viscosity_standard_rotor" id="viscosity_standard_rotor" placeholder="Contoh: R3" value="{{ old('viscosity_standard_rotor', $existingSpecification ? $existingSpecification->viscosity_standard_rotor : '') }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="viscosity_result_rotor" id="viscosity_result_rotor" placeholder="Contoh: 3" value="{{ old('viscosity_result_rotor', $existingSpecification ? $existingSpecification->viscosity_result_rotor : '') }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Revs</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="revs_standard" id="revs_standard" placeholder="Contoh: 6 rpm" value="{{ old('revs_standard', $existingSpecification ? $existingSpecification->revs_standard : '') }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="revs_result" id="revs_result" placeholder="Contoh: 6" value="{{ old('revs_result', $existingSpecification ? $existingSpecification->revs_result : '') }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Angel</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="angle_standard" id="angle_standard" placeholder="Contoh: 18.6 - 18.7 %" value="{{ old('angle_standard', $existingSpecification ? $existingSpecification->angle_standard : '') }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="angle_result" id="angle_result" placeholder="Contoh: 40" value="{{ old('angle_result', $existingSpecification ? $existingSpecification->angle_result : '') }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Range</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="range_standard" id="range_standard" placeholder="Contoh: 5000 - 9000 mPa s" value="{{ old('range_standard', $existingSpecification ? $existingSpecification->range_standard : '') }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="range_result" id="range_result" placeholder="Contoh: 7803" value="{{ old('range_result', $existingSpecification ? $existingSpecification->range_result : '') }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="2" class="bg-light"><strong>Berat Jenis</strong></td>
                                            <td>
                                                <input type="text" class="form-control" name="density_standard" id="density_standard" placeholder="Contoh: 1.0137-1.0537" value="{{ old('density_standard', $existingSpecification ? $existingSpecification->density_standard : '') }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="density_result" id="density_result" placeholder="Contoh: 1.0337" value="{{ old('density_result', $existingSpecification ? $existingSpecification->density_result : '') }}">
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
                                    @foreach($statusOptions as $key => $label)
                                    <option value="{{ $key }}" {{ old('status', $existingSpecification ? $existingSpecification->status : 'PENDING') == $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="note">Keterangan</label>
                                <textarea class="form-control" id="note" name="note" rows="3" placeholder="Catatan tambahan...">{{ old('note', $existingSpecification ? $existingSpecification->note : '') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-save"></i> Simpan Spesifikasi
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
    // Initialize Select2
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
    
    function loadSpecificationData(formulaId) {
        if (!formulaId) return;
        
        $.ajax({
            url: '{{ route("formula-specifications.get-by-formula") }}',
            method: 'GET',
            data: { formula_id: formulaId },
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success && response.specification) {
                    const spec = response.specification;
                    const formula = response.formula;
                    
                    $('#specification_id').val(spec.id);
                    $('#operator_id').val(formula.operator_id || '').trigger('change');
                    $('#dev_rnd_date').val(spec.dev_rnd_date);
                    $('#color').val(spec.color || '');
                    $('#odor').val(spec.odor || '');
                    $('#packaging_type_id').val(spec.packaging_type_id || '').trigger('change');
                    $('#homogeneity').val(spec.homogeneity || '');
                    $('#ph_standard').val(spec.ph_standard || '');
                    $('#ph_result').val(spec.ph_result || '');
                    $('#viscosity_standard_rotor').val(spec.viscosity_standard_rotor || '');
                    $('#viscosity_result_rotor').val(spec.viscosity_result_rotor || '');
                    $('#revs_standard').val(spec.revs_standard || '');
                    $('#revs_result').val(spec.revs_result || '');
                    $('#angle_standard').val(spec.angle_standard || '');
                    $('#angle_result').val(spec.angle_result || '');
                    $('#range_standard').val(spec.range_standard || '');
                    $('#range_result').val(spec.range_result || '');
                    $('#density_standard').val(spec.density_standard || '');
                    $('#density_result').val(spec.density_result || '');
                    $('#status').val(spec.status || 'pending');
                    $('#note').val(spec.note || '');
                    
                    $('#specification-form').attr('action', `/portal/formula-specifications/${spec.id}`);
                    $('#specification-form').append('<input type="hidden" name="_method" value="PUT">');
                } else {
                    $('#specification_id').val('');
                    $('#dev_rnd_date').val('{{ date('Y-m-d') }}');
                    $('#specification-form input, #specification-form textarea').not('#formula_id, #dev_rnd_date, #specification_id, [name="_token"], [name="_method"]').val('');
                    $('#packaging_type_id').val('').trigger('change');
                    $('#status').val('pending');
                    
                    $('#specification-form').find('input[name="_method"]').remove();

                    if (response.formula) {
                        $('#operator_id').val(response.formula.operator_id || '').trigger('change');
                        $('#formulator_name').val(response.formula.formulator ? response.formula.formulator.name : '-');
                        $('#sales_name').val(response.formula.sales ? response.formula.sales.name : '-');
                    }
                }
                
                captureOriginalData();
            },
            error: function(xhr) {
                console.log('Error loading specification data:', xhr);
            }
        });
    }
    
    $('#formula_id').on('change', function() {
        const formulaId = $(this).val();
        if (formulaId) {
            loadSpecificationData(formulaId);
        } else {
            $('#specification_id').val('');
        }
    });
    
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
});
</script>
@endpush