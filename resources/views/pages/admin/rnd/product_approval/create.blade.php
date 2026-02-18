@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .section-box {
        border: 1px solid #ddd;
        padding: 15px;
        border-radius: 4px;
        background: #f9f9f9;
        height: 100%;
    }
    .section-title {
        font-weight: bold;
        font-size: 16px;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 2px solid #337ab7;
        color: #337ab7;
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('product-approvals.store') }}" method="POST">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No. Dokumen</label>
                                <input type="text" name="approval_no_preview" class="form-control" value="PA/{{ date('Y') }}/{{ date('m') }}/XXXX" readonly style="background: #e9ecef; font-weight: bold;">
                                <small class="text-muted">Nomor akan digenerate otomatis saat disimpan</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal <span class="text-danger">*</span></label>
                                <input type="date" name="approval_date" class="form-control" value="{{ old('approval_date', date('Y-m-d')) }}" required>
                                @error('approval_date')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="section-box">
                                <div class="section-title">Produk Informasi</div>

                                <div class="form-group">
                                    <label>Customer <span class="text-danger">*</span></label>
                                    <select name="customer_id" id="customer_id" class="form-control" required>
                                        <option value="">Pilih Customer</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Brand <span class="text-danger">*</span></label>
                                    <select name="brand_id" id="brand_id" class="form-control" required disabled>
                                        <option value="">Pilih Customer terlebih dahulu</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>No. Permintaan Sampel <span class="text-danger">*</span></label>
                                    <select name="sample_request_id" id="sample_request_id" class="form-control" required disabled>
                                        <option value="">Pilih Brand terlebih dahulu</option>
                                    </select>
                                    @error('sample_request_id')
                                        <span class="text-danger">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label>No. Formulasi <span class="text-danger">*</span></label>
                                    <select name="formula_id" id="formula_id" class="form-control" required disabled>
                                        <option value="">Pilih Sample Request terlebih dahulu</option>
                                    </select>
                                    @error('formula_id')
                                        <span class="text-danger">{{ $message }}</span>
                                    @enderror
                                </div>

                                <table class="table table-borderless" style="margin-bottom: 0;">
                                    <tr>
                                        <td style="width: 40%; padding: 8px 0; color: #666;">Nama Produk</td>
                                        <td style="padding: 8px 0;">: <span id="product_name_display" style="font-weight: 500;">-</span></td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 8px 0; color: #666; vertical-align: top;">Nama Produk Notifikasi</td>
                                        <td style="padding: 8px 0;">
                                            : <span id="product_notif_name_display" style="font-weight: 500;">-</span>
                                            <div id="bpom_status_info" style="display: none; margin-top: 5px;">
                                                <small class="text-warning">
                                                    <i class="fa fa-info-circle"></i> Masih dalam proses pendaftaran BPOM
                                                </small>
                                            </div>
                                        </td>
                                    </tr>
                                </table>

                                <div class="form-group" style="margin-top: 15px;">
                                    <label>Pabrik Manufacture</label>
                                    <select name="manufacture_id" id="manufacture_id" class="form-control">
                                        <option value="">Pilih Manufacture</option>
                                        @foreach($companies as $company)
                                            <option value="{{ $company->id }}" {{ old('manufacture_id') == $company->id ? 'selected' : '' }}>
                                                {{ $company->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('manufacture_id')
                                        <span class="text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="section-box">
                                <div class="section-title">Spesifikasi Analisis Produk</div>

                                <table class="table table-borderless" style="margin-bottom: 0;">
                                    <tr>
                                        <td style="width: 35%; padding: 8px 0; color: #666;">Bentuk</td>
                                        <td style="padding: 8px 0;">: <span id="spec_form_display" style="font-weight: 500;">-</span></td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 8px 0; color: #666;">Warna</td>
                                        <td style="padding: 8px 0;">: <span id="spec_color_display" style="font-weight: 500;">-</span></td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 8px 0; color: #666;">Aroma</td>
                                        <td style="padding: 8px 0;">: <span id="spec_odor_display" style="font-weight: 500;">-</span></td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 8px 0; color: #666;">pH</td>
                                        <td style="padding: 8px 0;">: <span id="spec_ph_display" style="font-weight: 500;">-</span></td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 8px 0; color: #666;">Viskositas</td>
                                        <td style="padding: 8px 0;">: <span id="spec_viscosity_display" style="font-weight: 500;">-</span></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Aplikasi</label>
                                <textarea name="application" class="form-control" rows="3" placeholder="Contoh: Skincare - Face Cream">{{ old('application') }}</textarea>
                                @error('application')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Lainnya</label>
                                <textarea name="other_notes" class="form-control" rows="3" placeholder="Catatan tambahan...">{{ old('other_notes') }}</textarea>
                                @error('other_notes')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> Lampiran foto sediaan, kemasan primer, kemasan sekunder, dan mockup dapat ditambahkan setelah dokumen disimpan.
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                        <a href="{{ route('product-approvals.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2
    $('#customer_id, #brand_id, #sample_request_id, #formula_id, #manufacture_id').select2({
        placeholder: function() {
            return $(this).data('placeholder') || 'Pilih...';
        },
        allowClear: true,
        width: '100%'
    });

    // Load customers on page load
    loadCustomers();

    // Customer change event
    $('#customer_id').on('change', function() {
        const customerId = $(this).val();
        
        $('#brand_id').prop('disabled', true).html('<option value="">Loading...</option>');
        $('#sample_request_id').prop('disabled', true).html('<option value="">Pilih Brand terlebih dahulu</option>');
        $('#formula_id').prop('disabled', true).html('<option value="">Pilih Sample Request terlebih dahulu</option>');
        clearFormulaData();
        
        if (customerId) {
            loadBrands(customerId);
        } else {
            $('#brand_id').html('<option value="">Pilih Customer terlebih dahulu</option>');
        }
    });

    // Brand change event
    $('#brand_id').on('change', function() {
        const brandId = $(this).val();
        
        $('#sample_request_id').prop('disabled', true).html('<option value="">Loading...</option>');
        $('#formula_id').prop('disabled', true).html('<option value="">Pilih Sample Request terlebih dahulu</option>');
        clearFormulaData();
        
        if (brandId) {
            loadSampleRequests(brandId);
        } else {
            $('#sample_request_id').html('<option value="">Pilih Brand terlebih dahulu</option>');
        }
    });

    // Sample Request change event
    $('#sample_request_id').on('change', function() {
        const sampleRequestId = $(this).val();
        const selectedOption = $(this).find('option:selected');
        const productName = selectedOption.data('product') || '';
        
        $('#formula_id').prop('disabled', true).html('<option value="">Loading...</option>');
        clearFormulaData();
        
        if (productName) {
            $('#product_name_display').text(productName);
            $('#product_notif_name_display').text(productName);
        }
        
        if (sampleRequestId) {
            loadFormulas(sampleRequestId);
        } else {
            $('#formula_id').html('<option value="">Pilih Sample Request terlebih dahulu</option>');
        }
    });

    // Formula change event
    $('#formula_id').on('change', function() {
        const formulaId = $(this).val();
        
        if (formulaId) {
            loadFormulaSpecification(formulaId);
        } else {
            clearSpecification();
        }
    });

    function loadCustomers() {
        $.ajax({
            url: '/portal/api/customers-with-approved-samples',
            method: 'GET',
            success: function(response) {
                if (response.success && response.customers.length > 0) {
                    let options = '<option value="">Pilih Customer</option>';
                    response.customers.forEach(function(customer) {
                        options += '<option value="' + customer.id + '">' + customer.full_name + '</option>';
                    });
                    $('#customer_id').html(options);
                } else {
                    $('#customer_id').html('<option value="">Tidak ada customer tersedia</option>');
                }
            },
            error: function() {
                $('#customer_id').html('<option value="">Error loading customers</option>');
            }
        });
    }

    function loadBrands(customerId) {
        $.ajax({
            url: '/portal/api/customer/' + customerId + '/brands-with-approved-samples',
            method: 'GET',
            success: function(response) {
                if (response.success && response.brands.length > 0) {
                    let options = '<option value="">Pilih Brand</option>';
                    response.brands.forEach(function(brand) {
                        options += '<option value="' + brand.id + '">' + brand.brand_name + '</option>';
                    });
                    $('#brand_id').html(options).prop('disabled', false);
                } else {
                    $('#brand_id').html('<option value="">Tidak ada brand tersedia</option>').prop('disabled', true);
                }
            },
            error: function() {
                $('#brand_id').html('<option value="">Error loading brands</option>').prop('disabled', true);
            }
        });
    }

    function loadSampleRequests(brandId) {
        $.ajax({
            url: '/portal/api/brand/' + brandId + '/sample-requests-with-received-formulas',
            method: 'GET',
            success: function(response) {
                if (response.success && response.sampleRequests.length > 0) {
                    let options = '<option value="">Pilih Sample Request</option>';
                    response.sampleRequests.forEach(function(sr) {
                        options += '<option value="' + sr.id + '" data-product="' + (sr.product_name || '') + '">' + sr.no_request + ' - ' + (sr.product_name || '') + '</option>';
                    });
                    $('#sample_request_id').html(options).prop('disabled', false);
                } else {
                    $('#sample_request_id').html('<option value="">Tidak ada sample request tersedia</option>').prop('disabled', true);
                }
            },
            error: function() {
                $('#sample_request_id').html('<option value="">Error loading sample requests</option>').prop('disabled', true);
            }
        });
    }

    function loadFormulas(sampleRequestId) {
        $.ajax({
            url: '/portal/api/sample-request/' + sampleRequestId + '/formulas-received',
            method: 'GET',
            success: function(response) {
                if (response.success && response.formulas.length > 0) {
                    let options = '<option value="">Pilih Formula</option>';
                    response.formulas.forEach(function(formula) {
                        options += '<option value="' + formula.id + '" data-product="' + (formula.product_name || '') + '">' + formula.formula_no + '</option>';
                    });
                    $('#formula_id').html(options).prop('disabled', false);
                } else {
                    $('#formula_id').html('<option value="">Tidak ada formula tersedia</option>').prop('disabled', true);
                }
            },
            error: function() {
                $('#formula_id').html('<option value="">Error loading formulas</option>').prop('disabled', true);
            }
        });
    }

    function loadFormulaSpecification(formulaId) {
        $.ajax({
            url: '/portal/api/formula/' + formulaId + '/specification',
            method: 'GET',
            success: function(response) {
                if (response.success && response.specification) {
                    const spec = response.specification;
                    
                    // Bentuk
                    let formType = spec.form_types || spec.form || '-';
                    $('#spec_form_display').text(formType);
                    
                    // Warna
                    $('#spec_color_display').text(spec.color || '-');
                    
                    // Aroma
                    $('#spec_odor_display').text(spec.odor || '-');
                    
                    // pH
                    $('#spec_ph_display').text(spec.ph_result || '-');
                    
                    // Viskositas - gabungkan rotor dan hasil
                    let viscosity = '-';
                    if (spec.viscosity_result_rotor) {
                        viscosity = spec.viscosity_result_rotor;
                        if (spec.revs_result) {
                            viscosity += ' @ ' + spec.revs_result + ' RPM';
                        }
                    } else if (spec.viscosity) {
                        viscosity = spec.viscosity;
                    }
                    $('#spec_viscosity_display').text(viscosity);
                    
                    // Update product notif name jika ada data dari BPOM
                    if (response.product_notif_name) {
                        $('#product_notif_name_display').text(response.product_notif_name);
                        $('#bpom_status_info').hide();
                    } else {
                        // Jika tidak ada di BPOM, tampilkan info proses pendaftaran
                        $('#bpom_status_info').show();
                    }
                } else {
                    clearSpecification();
                }
            },
            error: function() {
                clearSpecification();
            }
        });
    }

    function clearFormulaData() {
        $('#product_name_display').text('-');
        $('#product_notif_name_display').text('-');
        $('#bpom_status_info').hide();
        clearSpecification();
    }

    function clearSpecification() {
        $('#spec_form_display').text('-');
        $('#spec_color_display').text('-');
        $('#spec_odor_display').text('-');
        $('#spec_ph_display').text('-');
        $('#spec_viscosity_display').text('-');
    }

    @if(old('sample_request_id'))
        $('#sample_request_id').trigger('change');
        setTimeout(function() {
            $('#formula_id').val('{{ old('formula_id') }}').trigger('change');
        }, 500);
    @endif
});
</script>
@endpush
