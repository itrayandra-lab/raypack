@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
            <div class="panel-heading bg-white border-0 py-3">
                <h3 class="panel-title font-weight-bold" style="font-size: 1.25rem; color: #2c3e50;">
                    <i class="fa fa-flask text-primary mr-2"></i> {{ $page }}
                    <a href="{{ route('formula-specifications.index') }}" class="btn btn-light btn-sm pull-right rounded-pill px-3 shadow-sm">
                        <i class="fa fa-arrow-left mr-1"></i> Kembali
                    </a>
                </h3>
            </div>
            <div class="panel-body p-4">
                <form id="specification-form" method="POST" action="{{ route('formula-specifications.store') }}">
                    @csrf
                    <input type="hidden" id="specification_id" name="specification_id" value="{{ $existingSpecification ? $existingSpecification->id : '' }}">
                    
                    <!-- Section: Identification -->
                    <div class="mb-5">
                        <h5 class="mb-4 font-weight-bold" style="color: #34495e; border-left: 4px solid #3498db; padding-left: 15px;">
                            Identifikasi Formulasi
                        </h5>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group mb-4">
                                    <label class="text-secondary small font-weight-bold mb-2">No Formulasi <span class="text-danger">*</span></label>
                                    <select class="form-control select2-modern" id="formula_id" name="formula_id" required>
                                        <option value="">-- Pilih No Formulasi --</option>
                                        @foreach($formulas as $formula)
                                        <option value="{{ $formula->id }}" {{ (request('formula_id') == $formula->id || ($existingSpecification && $existingSpecification->formula_id == $formula->id)) ? 'selected' : '' }}>
                                            {{ $formula->formula_no }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group mb-4">
                                    <label class="text-secondary small font-weight-bold mb-2">Customer</label>
                                    <input type="text" class="form-control bg-light border-0 rounded-lg py-4" id="customer_name" readonly placeholder="-">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group mb-4">
                                    <label class="text-secondary small font-weight-bold mb-2">Nama Produk</label>
                                    <input type="text" class="form-control bg-light border-0 rounded-lg py-4" id="product_name_display" readonly placeholder="-">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group mb-4">
                                    <label class="text-secondary small font-weight-bold mb-2">Formulator</label>
                                    <input type="text" class="form-control bg-light border-0 rounded-lg py-3" id="formulator_name" readonly placeholder="-">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group mb-4">
                                    <label class="text-secondary small font-weight-bold mb-2">Sales</label>
                                    <input type="text" class="form-control bg-light border-0 rounded-lg py-3" id="sales_name" readonly placeholder="-">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group mb-4">
                                    <label class="text-secondary small font-weight-bold mb-2">Operator <span class="text-danger">*</span></label>
                                    <select class="form-control select2-modern" id="operator_id" name="operator_id" required>
                                        <option value="">-- Pilih Operator --</option>
                                        @foreach($operators as $operator)
                                        <option value="{{ $operator->id }}" {{ old('operator_id') == $operator->id ? 'selected' : '' }}>
                                            {{ $operator->name }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group mb-4">
                                    <label class="text-secondary small font-weight-bold mb-2">Tanggal Dev R&D <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control border-soft rounded-lg py-3" id="dev_rnd_date" name="dev_rnd_date" value="{{ old('dev_rnd_date', $existingSpecification ? $existingSpecification->dev_rnd_date : date('Y-m-d')) }}" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group mb-4">
                                    <label class="text-secondary small font-weight-bold mb-2">Expired <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="number" class="form-control border-soft rounded-lg py-3" id="expired" name="expired" value="{{ old('expired', $existingSpecification ? $existingSpecification->expired : 2) }}" min="0" required>
                                        <span class="input-group-addon">Tahun</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section: Physical & Chemical -->
                    <div class="row">
                        <div class="col-md-5">
                            <div class="mb-5">
                                <h5 class="mb-4 font-weight-bold" style="color: #34495e; border-left: 4px solid #2ecc71; padding-left: 15px;">
                                    Spesifikasi Fisik
                                </h5>
                                <div class="card border-0 bg-light rounded-xl overflow-hidden shadow-none">
                                    <div class="card-body p-0">
                                        <table class="table table-borderless mb-0">
                                            <tbody>
                                                <tr class="border-bottom">
                                                    <td class="font-weight-bold py-3 pl-4" width="35%">Warna</td>
                                                    <td class="pr-4 py-2">
                                                        <input type="text" class="form-control border-0 bg-white rounded-lg shadow-sm" name="color" id="color" placeholder="Contoh: Opact" value="{{ old('color', $existingSpecification ? $existingSpecification->color : '') }}">
                                                    </td>
                                                </tr>
                                                <tr class="border-bottom">
                                                    <td class="font-weight-bold py-3 pl-4">Bentuk</td>
                                                    <td class="pr-4 py-2">
                                                        <select class="form-control border-0 bg-white rounded-lg shadow-sm select2-modern" name="form_types" id="form_types">
                                                            <option value="">-- Pilih Bentuk --</option>
                                                            @foreach($formTypes as $formType)
                                                                <option value="{{ $formType }}" {{ old('form_types', $existingSpecification ? $existingSpecification->form_types : '') == $formType ? 'selected' : '' }}>
                                                                    {{ $formType }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                </tr>
                                                <tr class="border-bottom">
                                                    <td class="font-weight-bold py-3 pl-4">Bau</td>
                                                    <td class="pr-4 py-2">
                                                        <input type="text" class="form-control border-0 bg-white rounded-lg shadow-sm" name="odor" id="odor" placeholder="Contoh: Khas Eo" value="{{ old('odor', $existingSpecification ? $existingSpecification->odor : '') }}">
                                                    </td>
                                                </tr>
                                                <tr class="border-bottom">
                                                    <td class="font-weight-bold py-3 pl-4">Kemasan</td>
                                                    <td class="pr-4 py-2">
                                                        <select class="form-control select2-modern" name="packaging_type_id" id="packaging_type_id">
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
                                                    <td class="font-weight-bold py-3 pl-4">Homogenitas</td>
                                                    <td class="pr-4 py-2">
                                                        <input type="text" class="form-control border-0 bg-white rounded-lg shadow-sm" name="homogeneity" id="homogeneity" placeholder="Contoh: Homogen" value="{{ old('homogeneity', $existingSpecification ? $existingSpecification->homogeneity : '') }}">
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="mb-5">
                                <h5 class="mb-4 font-weight-bold" style="color: #34495e; border-left: 4px solid #9b59b6; padding-left: 15px;">
                                    Parameter Uji
                                </h5>
                                <div class="card border-0 shadow-none rounded-xl overflow-hidden border">
                                    <table class="table table-hover mb-0">
                                        <thead class="bg-dark text-white">
                                            <tr>
                                                <th class="py-3 pl-4">Parameter</th>
                                                <th>Standar</th>
                                                <th class="pr-4">Hasil</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="border-bottom bg-light-soft">
                                                <td class="font-weight-bold py-3 pl-4">pH</td>
                                                <td><input type="text" class="form-control form-control-sm rounded-lg" name="ph_standard" value="{{ old('ph_standard', $existingSpecification ? $existingSpecification->ph_standard : '') }}"></td>
                                                <td class="pr-4"><input type="text" class="form-control form-control-sm rounded-lg" name="ph_result" value="{{ old('ph_result', $existingSpecification ? $existingSpecification->ph_result : '') }}"></td>
                                            </tr>
                                            <tr class="border-bottom">
                                                <td class="font-weight-bold py-3 pl-4">Viskositas (Rotor)</td>
                                                <td><input type="text" class="form-control form-control-sm rounded-lg" name="viscosity_standard_rotor" value="{{ old('viscosity_standard_rotor', $existingSpecification ? $existingSpecification->viscosity_standard_rotor : '') }}"></td>
                                                <td class="pr-4"><input type="text" class="form-control form-control-sm rounded-lg" name="viscosity_result_rotor" value="{{ old('viscosity_result_rotor', $existingSpecification ? $existingSpecification->viscosity_result_rotor : '') }}"></td>
                                            </tr>
                                            <tr class="border-bottom">
                                                <td class="font-weight-bold py-3 pl-4">Viskositas (Revs)</td>
                                                <td><input type="text" class="form-control form-control-sm rounded-lg" name="revs_standard" value="{{ old('revs_standard', $existingSpecification ? $existingSpecification->revs_standard : '') }}"></td>
                                                <td class="pr-4"><input type="text" class="form-control form-control-sm rounded-lg" name="revs_result" value="{{ old('revs_result', $existingSpecification ? $existingSpecification->revs_result : '') }}"></td>
                                            </tr>
                                            <tr class="border-bottom">
                                                <td class="font-weight-bold py-3 pl-4">Viskositas (Time)</td>
                                                <td><input type="text" class="form-control form-control-sm rounded-lg" name="viscosity_time_standard" placeholder="e.g. 60 sec" value="{{ old('viscosity_time_standard', $existingSpecification ? $existingSpecification->viscosity_time_standard : '') }}"></td>
                                                <td class="pr-4"><input type="text" class="form-control form-control-sm rounded-lg" name="viscosity_time_result" placeholder="e.g. 58 sec" value="{{ old('viscosity_time_result', $existingSpecification ? $existingSpecification->viscosity_time_result : '') }}"></td>
                                            </tr>
                                             <tr class="border-bottom">
                                                <td class="font-weight-bold py-3 pl-4">Angle / Range</td>
                                                <td>
                                                    <div class="d-flex gap-2">
                                                        <input type="text" class="form-control form-control-sm rounded-lg mb-1" name="angle_standard" placeholder="Angle" value="{{ old('angle_standard', $existingSpecification ? $existingSpecification->angle_standard : '') }}">
                                                        <input type="text" class="form-control form-control-sm rounded-lg" name="range_standard" placeholder="Range" value="{{ old('range_standard', $existingSpecification ? $existingSpecification->range_standard : '') }}">
                                                    </div>
                                                </td>
                                                <td class="pr-4">
                                                    <div class="d-flex gap-2">
                                                        <input type="text" class="form-control form-control-sm rounded-lg mb-1" name="angle_result" placeholder="Angle" value="{{ old('angle_result', $existingSpecification ? $existingSpecification->angle_result : '') }}">
                                                        <input type="text" class="form-control form-control-sm rounded-lg" name="range_result" placeholder="Range" value="{{ old('range_result', $existingSpecification ? $existingSpecification->range_result : '') }}">
                                                    </div>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-weight-bold py-3 pl-4">Berat Jenis</td>
                                                <td><input type="text" class="form-control form-control-sm rounded-lg" name="density_standard" value="{{ old('density_standard', $existingSpecification ? $existingSpecification->density_standard : '') }}"></td>
                                                <td class="pr-4"><input type="text" class="form-control form-control-sm rounded-lg" name="density_result" value="{{ old('density_result', $existingSpecification ? $existingSpecification->density_result : '') }}"></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row pt-4 border-top">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="text-secondary small font-weight-bold mb-2">Status Pengerjaan</label>
                                <select class="form-control rounded-lg shadow-sm" id="status" name="status">
                                    @foreach($statusOptions as $data)
                                    <option value="{{ $data->code }}" {{ old('status', $existingSpecification ? $existingSpecification->status : 'PENDING') == $data->code ? 'selected' : '' }}>{{ $data->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label class="text-secondary small font-weight-bold mb-2">Keterangan Tambahan</label>
                                <textarea class="form-control rounded-lg shadow-sm" id="note" name="note" rows="2" placeholder="Catatan tambahan...">{{ old('note', $existingSpecification ? $existingSpecification->note : '') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 d-flex justify-content-between align-items-center">
                        <div>
                            <button type="submit" class="btn btn-primary btn-lg shadow rounded-pill px-5">
                                <i class="fa fa-save mr-2"></i> Simpan Spesifikasi
                            </button>
                        </div>
                        <span class="text-muted small italic" id="last-saved-info">
                            * Pastikan semua parameter telah diisi sesuai standar R&D.
                        </span>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .bg-light-soft { background-color: #f8f9fa; }
    .border-soft { border: 1px solid #dee2e6; }
    .rounded-xl { border-radius: 1rem; }
    .rounded-lg { border-radius: 0.5rem; }
    .select2-modern + .select2-container .select2-selection--single {
        height: 42px;
        border-radius: 8px;
        border: 1px solid #dee2e6;
        display: flex;
        align-items: center;
    }
    .select2-modern + .select2-container .select2-selection__arrow { height: 40px; }
    .card { transition: transform 0.2s; }
    .card:hover { transform: translateY(-2px); }
    .gap-2 { gap: 0.5rem; }
    .font-weight-bold { font-weight: 600; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('#formula_id').select2({
        width: '100%',
        allowClear: true,
        placeholder: '-- Pilih No Formulasi --',
        minimumInputLength: 0,
        ajax: {
            url: '{{ route("formula-specifications.search-formulas") }}',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    q: params.term || ''
                };
            },
            processResults: function (data) {
                return {
                    results: data.results
                };
            },
            cache: true
        }
    }).on('select2:open', function() {
        if (!$('#formula_id').val()) {
            $(this).data('select2').trigger('query', { term: '' });
        }
    });

    $('.select2-modern:not(#formula_id)').select2({ width: '100%', allowClear: true });

    function loadSpecificationData(formulaId) {
        if (!formulaId) {
            $('#customer_name, #product_name_display, #formulator_name, #sales_name').val('-');
            return;
        }
        
        $.ajax({
            url: '{{ route("formula-specifications.get-by-formula") }}',
            method: 'GET',
            data: { formula_id: formulaId },
            success: function(response) {
                const formula = response.formula;
                const spec = response.specification;
                
                if (formula) {
                    $('#customer_name').val(formula.customer ? formula.customer.nama_customer : '-');
                    $('#product_name_display').val(formula.product_name || '-');
                    $('#formulator_name').val(formula.formulator ? formula.formulator.name : '-');
                    $('#sales_name').val(formula.sales ? (formula.sales.nama || formula.sales.name) : '-');
                    $('#operator_id').val(formula.operator_id || '').trigger('change');
                }
                
                if (spec) {
                    $('#specification_id').val(spec.id);
                    $('#dev_rnd_date').val(spec.dev_rnd_date);
                    $('#expired').val(spec.expired !== null && spec.expired !== undefined ? spec.expired : 2);
                    $('#color').val(spec.color || '');
                    $('#odor').val(spec.odor || '');
                    $('#packaging_type_id').val(spec.packaging_type_id || '').trigger('change');
                    $('#homogeneity').val(spec.homogeneity || '');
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
                    
                    $('#specification-form').attr('action', `/portal/formula-specifications/${spec.id}`);
                    if (!$('#specification-form input[name="_method"]').length) {
                        $('#specification-form').append('<input type="hidden" name="_method" value="PUT">');
                    }
                } else {
                    $('#specification_id').val('');
                    $('#dev_rnd_date').val('{{ date('Y-m-d') }}');
                    $('#expired').val(2);
                    $('#specification-form textarea').val('');
                    
                    $('input[name="color"], input[name="odor"], input[name="homogeneity"]').val('');
                    $('input[name*="standard"], input[name*="result"]').val('');
                    
                    $('#packaging_type_id').val('').trigger('change');
                    $('#status').val('PENDING');
                    $('#specification-form').find('input[name="_method"]').remove();
                }
            }
        });
    }
    
    $('#formula_id').on('change', function() {
        loadSpecificationData($(this).val());
    });

    if ($('#formula_id').val()) {
        loadSpecificationData($('#formula_id').val());
    }
});
</script>
@endpush