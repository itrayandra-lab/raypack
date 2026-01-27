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
                <form id="specification-form">
                    @csrf
                    <input type="hidden" id="specification_id" name="specification_id" value="{{ $existingSpecification ? $existingSpecification->id : '' }}">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="formula_id">Pilih Formula <span class="text-danger">*</span></label>
                                <select class="form-control auto-save" id="formula_id" name="formula_id" required>
                                    <option value="">-- Pilih Formula --</option>
                                    @foreach($formulas as $formula)
                                    <option value="{{ $formula->id }}" {{ (request('formula_id') == $formula->id || ($existingSpecification && $existingSpecification->formula_id == $formula->id)) ? 'selected' : '' }}>
                                        {{ $formula->formula_no }} - {{ $formula->product_name }} ({{ $formula->customer ? $formula->customer->nama_customer : '-' }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="dev_rnd_date">Tanggal Dev R&D <span class="text-danger">*</span></label>
                                <input type="date" class="form-control auto-save" id="dev_rnd_date" name="dev_rnd_date" value="{{ $existingSpecification ? $existingSpecification->dev_rnd_date : date('Y-m-d') }}" required>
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
                                                <input type="text" class="form-control auto-save" name="color" id="color" placeholder="Contoh: Opact" value="{{ $existingSpecification ? $existingSpecification->color : '' }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Bau</strong></td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="odor" id="odor" placeholder="Contoh: Khas Eo" value="{{ $existingSpecification ? $existingSpecification->odor : '' }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Kemasan</strong></td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="packaging" id="packaging" placeholder="Contoh: Database kemasan" value="{{ $existingSpecification ? $existingSpecification->packaging : '' }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Homogenitas</strong></td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="homogeneity" id="homogeneity" placeholder="Contoh: Homogen" value="{{ $existingSpecification ? $existingSpecification->homogeneity : '' }}">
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
                                            <th width="20%">Parameter Uji</th>
                                            <th width="40%">Standar</th>
                                            <th width="40%">Hasil Pemeriksaan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="bg-light"><strong>pH</strong></td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="ph_standard" id="ph_standard" placeholder="Contoh: 5-8" value="{{ $existingSpecification ? $existingSpecification->ph_standard : '' }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="ph_result" id="ph_result" placeholder="Contoh: 5.81" value="{{ $existingSpecification ? $existingSpecification->ph_result : '' }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Rotor</strong></td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="viscosity_standard_rotor" id="viscosity_standard_rotor" placeholder="Contoh: R3" value="{{ $existingSpecification ? $existingSpecification->viscosity_standard_rotor : '' }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="viscosity_result_rotor" id="viscosity_result_rotor" placeholder="Contoh: 3" value="{{ $existingSpecification ? $existingSpecification->viscosity_result_rotor : '' }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Revs</strong></td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="revs_standard" id="revs_standard" placeholder="Contoh: 6 rpm" value="{{ $existingSpecification ? $existingSpecification->revs_standard : '' }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="revs_result" id="revs_result" placeholder="Contoh: 6" value="{{ $existingSpecification ? $existingSpecification->revs_result : '' }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Angel</strong></td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="angle_standard" id="angle_standard" placeholder="Contoh: 18.6 - 18.7 %" value="{{ $existingSpecification ? $existingSpecification->angle_standard : '' }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="angle_result" id="angle_result" placeholder="Contoh: 40" value="{{ $existingSpecification ? $existingSpecification->angle_result : '' }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Range</strong></td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="range_standard" id="range_standard" placeholder="Contoh: 5000 - 9000 mPa s" value="{{ $existingSpecification ? $existingSpecification->range_standard : '' }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="range_result" id="range_result" placeholder="Contoh: 7803" value="{{ $existingSpecification ? $existingSpecification->range_result : '' }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light"><strong>Berat Jenis</strong></td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="density_standard" id="density_standard" placeholder="Contoh: 1.0137-1.0537" value="{{ $existingSpecification ? $existingSpecification->density_standard : '' }}">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control auto-save" name="density_result" id="density_result" placeholder="Contoh: 1.0337" value="{{ $existingSpecification ? $existingSpecification->density_result : '' }}">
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
                                <select class="form-control auto-save" id="status" name="status">
                                    @foreach($statusOptions as $key => $label)
                                    <option value="{{ $key }}" {{ ($existingSpecification ? $existingSpecification->status : 'progress') == $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="note">Keterangan</label>
                                <textarea class="form-control auto-save" id="note" name="note" rows="3" placeholder="Catatan tambahan...">{{ $existingSpecification ? $existingSpecification->note : '' }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="alert alert-info">
                                <i class="fa fa-info-circle"></i> 
                                <strong>Auto Save:</strong> Data akan tersimpan otomatis setiap kali Anda mengubah nilai pada form ini.
                                <span id="save-status" class="pull-right"></span>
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
<style>
.bg-dark {
    background-color: #343a40 !important;
    color: white !important;
}
.bg-light {
    background-color: #f8f9fa !important;
}
.table-bordered > tbody > tr > td {
    border: 1px solid #ddd;
    vertical-align: middle;
}
.save-indicator {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
    padding: 10px 15px;
    border-radius: 4px;
    font-weight: bold;
}
.save-indicator.saving {
    background-color: #f0ad4e;
    color: white;
}
.save-indicator.saved {
    background-color: #5cb85c;
    color: white;
}
.save-indicator.error {
    background-color: #d9534f;
    color: white;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    let saveTimeout;
    let isFormReady = false;
    
    function showSaveStatus(status, message) {
        const statusElement = $('#save-status');
        statusElement.removeClass('text-warning text-success text-danger');
        
        switch(status) {
            case 'saving':
                statusElement.addClass('text-warning').html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
                break;
            case 'saved':
                statusElement.addClass('text-success').html('<i class="fa fa-check"></i> Tersimpan');
                setTimeout(() => statusElement.html(''), 3000);
                break;
            case 'error':
                statusElement.addClass('text-danger').html('<i class="fa fa-exclamation-triangle"></i> Error: ' + message);
                break;
        }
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
                    
                    // Populate form fields
                    $('#specification_id').val(spec.id);
                    $('#dev_rnd_date').val(spec.dev_rnd_date);
                    $('#color').val(spec.color || '');
                    $('#odor').val(spec.odor || '');
                    $('#packaging').val(spec.packaging || '');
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
                    $('#status').val(spec.status || 'progress');
                    $('#note').val(spec.note || '');
                } else {
                    // Clear form for new specification
                    $('#specification_id').val('');
                    $('#dev_rnd_date').val('{{ date('Y-m-d') }}');
                    $('.auto-save').not('#formula_id, #dev_rnd_date').val('');
                    $('#status').val('progress');
                }
            },
            error: function(xhr) {
                console.log('Error loading specification data:', xhr);
            }
        });
    }
    
    function autoSave() {
        if (!isFormReady) return;
        
        const formData = new FormData($('#specification-form')[0]);
        const specificationId = $('#specification_id').val();
        
        showSaveStatus('saving');
        
        const url = specificationId ? 
            `/portal/formula-specifications/${specificationId}` : 
            '{{ route("formula-specifications.store") }}';
        const method = specificationId ? 'PUT' : 'POST';
        
        if (method === 'PUT') {
            formData.append('_method', 'PUT');
        }
        
        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    if (!specificationId && response.specification_id) {
                        $('#specification_id').val(response.specification_id);
                    }
                    showSaveStatus('saved');
                } else {
                    showSaveStatus('error', response.message || 'Terjadi kesalahan');
                }
            },
            error: function(xhr) {
                let errorMessage = 'Terjadi kesalahan';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = Object.values(xhr.responseJSON.errors).flat();
                    errorMessage = errors[0] || errorMessage;
                }
                showSaveStatus('error', errorMessage);
            }
        });
    }
    
    $('.auto-save').on('input change', function() {
        clearTimeout(saveTimeout);
        saveTimeout = setTimeout(autoSave, 1000);
    });
    
    $('#formula_id').on('change', function() {
        const formulaId = $(this).val();
        if (formulaId) {
            isFormReady = true;
            loadSpecificationData(formulaId);
        } else {
            isFormReady = false;
            $('#specification_id').val('');
        }
    });
    
    // Initialize form if formula is already selected
    if ($('#formula_id').val()) {
        isFormReady = true;
    }
});
</script>
@endpush